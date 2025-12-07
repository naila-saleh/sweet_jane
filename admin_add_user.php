<?php
global $pdo;
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'user';

    $errors = [];

    if ($name === '' || $email === '' || $password === '') {
        $errors[] = "All fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email.";
    }

    if (!in_array($role, ['admin','user'])) {
        $errors[] = "Invalid role.";
    }

    // رفع صورة (اختياري للأدمن؟ نخليها optional)
    $photoPath = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $originalName = basename($_FILES['photo']['name']);
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];

        if (in_array($ext, $allowed)) {
            $newFileName = time() . '_' . uniqid() . '.' . $ext;
            $photoPath = $uploadDir . $newFileName;
            move_uploaded_file($_FILES['photo']['tmp_name'], $photoPath);
        }
    }

    if (!empty($errors)) {
        foreach ($errors as $e) {
            echo "<p style='color:red'>$e</p>";
        }
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,photo_path) VALUES (?,?,?,?,?)");
        $stmt->execute([$name,$email,$hash,$role,$photoPath]);

        echo "<p style='color:green'>User added.</p>";
        echo "<a href='admin_users.php'>Back to users</a>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add User</title>
</head>
<body>
<h1>Add User (Admin)</h1>
<form action="" method="POST" enctype="multipart/form-data">
    <div>
        <label>Name</label>
        <input type="text" name="name" required>
    </div>

    <div>
        <label>Email</label>
        <input type="email" name="email" required>
    </div>

    <div>
        <label>Password</label>
        <input type="password" name="password" required>
    </div>

    <div>
        <label>Role</label>
        <select name="role">
            <option value="user">User</option>
            <option value="admin">Admin</option>
        </select>
    </div>

    <div>
        <label>Photo (optional)</label>
        <input type="file" name="photo" accept="image/*">
    </div>

    <button type="submit">Save</button>
</form>

<p><a href="admin_users.php">Back</a></p>
</body>
</html>