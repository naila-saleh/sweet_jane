<?php
global $pdo;
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['userEmail'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        echo "<p style='color:red'>Please fill all fields.</p>";
        echo "<a href='login.html'>Back to login</a>";
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        echo "<p style='color:red'>Invalid email or password.</p>";
        echo "<a href='login.html'>Back to login</a>";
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