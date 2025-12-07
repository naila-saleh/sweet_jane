<?php
global $pdo;
session_start();
require 'db.php';

// فقط الأدمن يدخل
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. <a href='login.html'>Login</a>");
}

// جلب كل المستخدمين
$stmt = $pdo->query("SELECT * FROM users ORDER BY id ASC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Users</title>
</head>
<body>
<h1>Admin - Manage Users</h1>

<p>Welcome, <?= htmlspecialchars($_SESSION['name']) ?> (Admin)</p>
<p><a href="admin_add_user.php">Add User</a> | <a href="logout.php">Logout</a></p>

<table border="1" cellpadding="5" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Photo</th>
        <th>Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td>
                <?php if ($u['photo_path']): ?>
                    <img src="<?= htmlspecialchars($u['photo_path']) ?>" alt="photo" width="50">
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['role']) ?></td>
            <td>
                <a href="admin_edit_user.php?id=<?= $u['id'] ?>">Edit</a> |
                <a href="admin_delete_user.php?id=<?= $u['id'] ?>" onclick="return confirm('Delete this user?');">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</body>
</html>