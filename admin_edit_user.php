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

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role'] ?? 'user';
    $newPassword = $_POST['newPassword'] ?? '';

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

    // Only proceed if there are no errors
    if (empty($errors)) {
        // تحديث الاسم والإيميل والدور والصورة
        $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, photo_path=? WHERE id=?");
        $stmt->execute([$name,$email,$role,$photoPath,$id]);

        // لو الأدمن حط باسورد جديد → نغيّره
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?");
            $stmt->execute([$hash,$id]);
        }

        $success = true;
        // Refresh user data to show updated info in form if needed, or we just show success message
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <!--fonts-->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&display=swap" rel="stylesheet"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poiret+One&display=swap" rel="stylesheet">
    <!--bootstrap-->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="./assets/css/admin.css"/>
</head>
<body>

<?php if ($success): ?>
    <div class="container pt-5 text-center">
        <p style='color:green' class='pb-3 fs-2'>User updated successfully.</p>
        <a href='admin_users.php' class='btn btn-outline-dark'>Back to users</a>
        <a href='admin_edit_user.php?id=<?= $id ?>' class='btn btn-outline-primary'>Continue Editing</a>
    </div>
<?php else: ?>
    <div class="container w-50 p-4">
        <h1>Edit User</h1>

        <!-- Display Errors Here -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <p class="m-0"><?= htmlspecialchars($e) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="form">
            <div class="mb-3">
                <label class="form-label" for="name">Name</label>
                <input class="form-control" id="name" type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label" for="role">Role</label>
                <select name="role" id="role" class="form-select">
                    <option value="user"  <?= $user['role']==='user'  ? 'selected' : '' ?>>User</option>
                    <option value="admin" <?= $user['role']==='admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Current Photo</label><br>
                <?php if ($user['photo_path']): ?>
                    <img src="<?= htmlspecialchars($user['photo_path']) ?>" width="80" alt="user photo" class="rounded w-100"/>
                <?php else: ?>
                    <span>No photo</span>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="photo">New Photo (optional)</label>
                <input class="form-control" type="file" name="photo" accept="image/*" id="photo"/>
            </div>

            <div>
                <label class="form-label" for="newPassword">New Password (optional)</label>
                <input class="form-control" type="password" name="newPassword" id="newPassword"/>
                <small class="text-success">Leave empty to keep current password.</small>
            </div>

            <button type="submit" class="btn btn-outline-primary mt-3">Save changes</button>
        </form>

        <a href="admin_users.php" class="btn btn-outline-dark mt-3">Back</a>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>