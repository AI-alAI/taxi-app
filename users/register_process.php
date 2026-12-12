<?php
session_start();
require '../confing.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // التحقق من البيانات المدخلة
    $required = ['fullname', 'email', 'phone', 'password', 'confirm_password'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $_SESSION['error'] = "يرجى ملء جميع الحقول";
            header("Location: register.php");
            exit;
        }
    }

    // التحقق من تطابق كلمات المرور
    if ($_POST['password'] !== $_POST['confirm_password']) {
        $_SESSION['error'] = "كلمات المرور غير متطابقة";
        header("Location: register.php");
        exit;
    }

    try {
        // التحقق من البريد الإلكتروني الموجود
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$_POST['email']]);
        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = "البريد الإلكتروني مسجل مسبقاً";
            header("Location: register.php");
            exit;
        }

        // تسجيل المستخدم الجديد
        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, phone, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $_POST['fullname'],
            $_POST['email'],
            $_POST['phone'],
            $hashed_password
        ]);

        $_SESSION['success'] = "تم التسجيل بنجاح! يرجى تسجيل الدخول";
        header("Location: login.php");
        exit;

    } catch (PDOException $e) {
        $_SESSION['error'] = "خطأ في قاعدة البيانات: " . $e->getMessage();
        header("Location: register.php");
        exit;
    }
} else {
    header("Location: register.php");
    exit;
}
