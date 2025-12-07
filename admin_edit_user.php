<?php
global $pdo;
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied.");
}

$id = $_GET['id'] ?? null;
if (!$id) {
    die("User ID is required.");
}

// جلب بيانات المستخدم الحالي
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role'] ?? 'user';
    $newPassword = $_POST['newPassword'] ?? '';

    $errors = [];

    if ($name === '' || $email === '') {
        $errors[] = "Name and email are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email.";
    }

    if (!in_array($role, ['admin','user'])) {
        $errors[] = "Invalid role.";
    }

    // تحديث الصورة لو تم رفع صورة جديدة
    $photoPath = $user['photo_path'];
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
        // تحديث الاسم والإيميل والدور والصورة
        $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, photo_path=? WHERE id=?");
        $stmt->execute([$name,$email,$role,$photoPath,$id]);

        // لو الأدمن حط باسورد جديد → نغيّره
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?");
            $stmt->execute([$hash,$id]);
        }

        echo "<p style='color:green'>User updated.</p>";
        echo "<a href='admin_users.php'>Back to users</a>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
</head>
<body>
<h1>Edit User</h1>

<form action="" method="POST" enctype="multipart/form-data">
    <div>
        <label>Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
    </div>

    <div>
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
    </div>

    <div>
        <label>Role</label>
        <select name="role">
            <option value="user"  <?= $user['role']==='user'  ? 'selected' : '' ?>>User</option>
            <option value="admin" <?= $user['role']==='admin' ? 'selected' : '' ?>>Admin</option>
        </select>
    </div>

    <div>
        <label>Current Photo</label><br>
        <?php if ($user['photo_path']): ?>
            <img src="<?= htmlspecialchars($user['photo_path']) ?>" width="80">
        <?php else: ?>
            <span>No photo</span>
        <?php endif; ?>
    </div>

    <div>
        <label>New Photo (optional)</label>
        <input type="file" name="photo" accept="image/*">
    </div>

    <div>
        <label>New Password (optional)</label>
        <input type="password" name="newPassword">
        <small>Leave empty to keep current password.</small>
    </div>

    <button type="submit">Save changes</button>
</form>

<p><a href="admin_users.php">Back</a></p>
</body>
</html>