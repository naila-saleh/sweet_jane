<?php
global $pdo;
session_start();
require 'db.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Users</title>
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
    <!--bootstrap-->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="./assets/css/admin.css"/>
</head>
<body>
    <div class="container my-5 py-5 text-center d-flex flex-column align-items-center">
        <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email    = trim($_POST['userEmail'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($email === '' || $password === '') {
        ?>
        <p style='color:red' class="pb-3 fs-2">Please fill all fields.</p>
        <a href='login.html' class="btn btn-outline-dark">Back to login</a>
        <?php
                exit;
            }
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
        ?>
        <p style='color:red' class="pb-3 fs-2">Invalid email or password.</p>
        <a href='login.html' class="btn btn-outline-dark">Back to login</a>
        <?php
            exit;
        }

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['name']    = $user['name'];

                if ($user['role'] === 'admin') {
                    header('Location: admin_users.php');
                } else {
                    header('Location: home.html');
                }
                exit;
            } else {
                header('Location: login.html');
                exit;
            }
        ?>
    </div>
</body>