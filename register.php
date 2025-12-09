<?php
global $pdo;
session_start();
require 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <!--fonts-->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
            href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&display=swap"
            rel="stylesheet"
    />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poiret+One&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poiret+One&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/admin.css"/>
</head>
<body>
<div class="container my-5 py-5 text-center d-flex flex-column align-items-center">
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // 1. Get Data
        $name     = trim($_POST['userName'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['ConfirmPassword'] ?? '';

        $errors = [];

        // 2. Validation
        if ($name === '' || $email === '' || $password === '' || $confirm === '') {
            $errors[] = "All fields are required.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format.";
        }

        if ($password !== $confirm) {
            $errors[] = "Passwords do not match.";
        }

        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Profile photo is required.";
        }

        // 3. Check if email exists
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already exists.";
            }
        }

        // 4. If there are errors, show them and stop
        if (!empty($errors)) {
            foreach ($errors as $e) {
                echo "<p class='text-danger fs-4'>" . htmlspecialchars($e) . "</p>";
            }
            echo "<a href='index.html' class='btn btn-outline-dark mt-3'>Back to register</a>";
        }
        else {
            // 5. Upload Photo
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $originalName = basename($_FILES['photo']['name']);
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];

            if (!in_array($ext, $allowed)) {
                echo "<p class='text-danger fs-4'>Invalid image type.</p>";
                echo "<a href='index.html' class='btn btn-outline-dark mt-3'>Back to register</a>";
                exit;
            }

            $newFileName = time() . '_' . uniqid() . '.' . $ext;
            $targetPath = $uploadDir . $newFileName;

            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
                echo "<p class='text-danger fs-4'>Failed to upload image.</p>";
                exit;
            }

            // 6. Hash Password & Insert User
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password_hash, role, photo_path)
                VALUES (?, ?, ?, 'user', ?)
            ");

            if ($stmt->execute([$name, $email, $passwordHash, $targetPath])) {
                ?>
                <h3 class="fs-2">Success!</h3>
                <p>Account created successfully.</p>
                <a href='login.html' class="btn btn-primary mt-3">Go to Login</a>
                <?php
            } else {
                echo "<p class='text-danger'>Database error. Please try again.</p>";
            }
        }

    } else {
        // If someone opens register.php directly without submitting the form
        header('Location: index.html');
        exit;
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</div>
</body>
</html>