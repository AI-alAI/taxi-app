<?php
session_start();
require_once '../confing.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $phone = trim($_POST['phone']);
    $license = trim($_POST['license']);
    $car_model = trim($_POST['car_model']);
    $car_plate = trim($_POST['car_plate']);

    // Basic validation
    if (empty($fullname) || empty($email) || empty($password) || empty($phone) || empty($license)) {
        $_SESSION['error'] = "Please fill all required fields!";
        header("Location: register_driver.php");
        exit();
    }

    try {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = "Email already registered!";
            header("Location: register_driver.php");
            exit();
        }

        // Start transaction
        $conn->beginTransaction();

        // Insert into users table
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, phone) VALUES (?, ?, ?, ?)");
        $stmt->execute([$fullname, $email, $hashed_password, $phone]);
        $user_id = $conn->lastInsertId();

        // Insert into drivers table
        $stmt = $conn->prepare("INSERT INTO drivers (user_id, license_number, car_model, car_plate) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $license, $car_model, $car_plate]);

        $conn->commit();
        $_SESSION['success'] = "Registration successful! Please login.";
        header("Location: driver_login.php");
        exit();

    } catch(PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Registration failed: " . $e->getMessage();
        header("Location: register_driver.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل سائق جديد</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --main-blue: #1977D2;
            --dark-black: #2A2A2A;
            --input-border: #e0e0e0;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .registration-card {
            background: #ffffff;
            max-width: 700px;
            width: 90%;
            margin: 2rem auto;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .registration-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .registration-title {
            color: var(--dark-black);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .registration-subtitle {
            color: #666;
            font-size: 1rem;
        }

        .form-label {
            color: var(--dark-black);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-control {
            border: 2px solid var(--input-border);
            border-radius: 8px;
            padding: 0.8rem 1rem;
            margin-bottom: 1.2rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--main-blue);
            box-shadow: none;
        }

        .btn-primary {
            background-color: var(--main-blue);
            border: none;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            width: 100%;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #1565b8;
        }

        .alert {
            border-radius: 8px;
            text-align: center;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .login-link {
            color: var(--main-blue);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link:hover {
            color: #1565b8;
        }

        @media (max-width: 768px) {
            .registration-card {
                padding: 1.5rem;
            }
            
            .registration-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

<div class="registration-card">
    <div class="registration-header">
        <h1 class="registration-title">تسجيل سائق جديد</h1>
        <p class="registration-subtitle">املأ النموذج أدناه لإنشاء حساب جديد</p>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="row">
            <!-- Column 1 -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">الاسم الكامل</label>
                    <input type="text" class="form-control" name="fullname" required placeholder="أدخل الاسم الكامل">
                </div>

                <div class="mb-3">
                    <label class="form-label">البريد الإلكتروني</label>
                    <input type="email" class="form-control" name="email" required >
                </div>

                <div class="mb-3">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" class="form-control" name="password" >
                </div>
            </div>

            <!-- Column 2 -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">رقم الهاتف</label>
                    <input type="tel" class="form-control" name="phone" required placeholder="0xXXXXXXXX">
                </div>

                <div class="mb-3">
                    <label class="form-label">رقم الرخصة</label>
                    <input type="text" class="form-control" name="license" required placeholder="أدخل رقم الرخصة">
                </div>

                <div class="mb-3">
                    <label class="form-label">موديل السيارة</label>
                    <input type="text" class="form-control" name="car_model" placeholder="أدخل موديل السيارة">
                </div>

                <div class="mb-3">
                    <label class="form-label">رقم لوحة السيارة</label>
                    <input type="text" class="form-control" name="car_plate" placeholder="أدخل رقم اللوحة">
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary mt-3">تسجيل الحساب</button>
    </form>

    <p class="text-center mt-4" style="color: var(--dark-black);">
        لديك حساب بالفعل؟ 
        <a href="driver_login.php" class="login-link">سجل الدخول هنا</a>
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>