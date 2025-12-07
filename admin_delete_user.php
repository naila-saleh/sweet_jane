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

// حذف المستخدم
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

echo "<p style='color:green'>User deleted.</p>";
echo "<a href='admin_users.php'>Back to users</a>";