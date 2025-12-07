<?php
global $pdo;
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. قراءة البيانات من الفورم
    $name     = trim($_POST['userName'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['ConfirmPassword'] ?? '';


    // 2. فحص بسيط
    $errors = [];

    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $errors[] = "All fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // 3. فحص الصورة
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Profile photo is required.";
    }

    // إذا في أخطاء، نطبعها (ممكن ترجعلها بشكل أحلى داخل HTML)
    if (!empty($errors)) {
        foreach ($errors as $e) {
            echo "<p style='color:red'>$e</p>";
        }
        echo "<a href='index.html'>Back to register</a>";
        exit;
    }

    // 4. التأكد إن الإيميل مش مستخدم من قبل
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "<p style='color:red'>Email already exists.</p>";
        echo "<a href='index.html'>Back to register</a>";
        exit;
    }

    // 5. رفع الصورة
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $originalName = basename($_FILES['photo']['name']);
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $allowed = ['jpg','jpeg','png','gif','webp'];

    if (!in_array(strtolower($ext), $allowed)) {
        echo "<p style='color:red'>Invalid image type.</p>";
        exit;
    }

    $newFileName = time() . '_' . uniqid() . '.' . $ext;
    $targetPath = $uploadDir . $newFileName;

    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
        echo "<p style='color:red'>Failed to upload image.</p>";
        exit;
    }

    // 6. تشفير كلمة السر
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // 7. إدخال المستخدم في قاعدة البيانات
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, role, photo_path)
        VALUES (?, ?, ?, 'user', ?)
    ");
    $stmt->execute([$name, $email, $passwordHash, $targetPath]);

    // 8. ممكن تسجله مباشرة وتوديه لصفحة login أو home
    echo "<p style='color:green'>Account created successfully.</p>";
    echo "<a href='login.html'>Go to login</a>";
} else {
    header('Location: index.html');
    exit;
}
