<?php
session_start();
require_once '../confing.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    try {
        // 1. Check if user exists and get their data
        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Validate credentials
        if (!$user) {
            $_SESSION['error'] = "البريد الإلكتروني أو كلمة المرور غير صحيحة!";
            header("Location: driver_login.php");
            exit();
        }

        if (!password_verify($password, $user['password'])) {
            $_SESSION['error'] = "البريد الإلكتروني أو كلمة المرور غير صحيحة!";
            header("Location: driver_login.php");
            exit();
        }

        // 3. Check if the user is a driver
        if ($user['role'] !== 'driver') {
            $_SESSION['error'] = "هذا الحساب ليس حساب سائق.";
            header("Location: driver_login.php");
            exit();
        }

        // 4. Get or create the driver record
        $stmt_driver = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
        $stmt_driver->execute([$user['id']]);
        $driver = $stmt_driver->fetch(PDO::FETCH_ASSOC);

        if (!$driver) {
            $insert = $conn->prepare("INSERT INTO drivers (user_id) VALUES (?)");
            $insert->execute([$user['id']]);
            $driver_id = $conn->lastInsertId();
        } else {
            $driver_id = $driver['id'];
        }

        // 5. Login Successful - Set Sessions
        $_SESSION['driver_id'] = $driver_id;
        $_SESSION['user_id'] = $user['id'];
        
        // Redirect to the dashboard
        header("Location: dashboard.php"); 
        exit();

    } catch(PDOException $e) {
        $_SESSION['error'] = "خطأ في النظام: " . $e->getMessage();
        header("Location: driver_login.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل دخول السائق</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --main-blue: #1977D2;
            --dark-black: #2A2A2A;
        }
        
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #FFFFFF;
        }
        
        .login-container {
            max-width: 500px;
            margin: 5% auto;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border: 1px solid #eee;
        }
        
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 20px;
            margin-bottom: 15px;
        }
        
        .btn-primary {
            background-color: var(--main-blue);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            width: 100%;
            border-radius: 8px;
        }
        
        .form-title {
            color: var(--dark-black);
            font-weight: 600;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .alert {
            border-radius: 8px;
            text-align: center;
        }
        
        .register-link {
            color: var(--main-blue);
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2 class="form-title">تسجيل دخول السائق</h2>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <input type="email" class="form-control" name="email" placeholder="البريد الإلكتروني" required autofocus>
            </div>
            <div class="mb-3">
                <input type="password" class="form-control" name="password" placeholder="كلمة المرور" required>
            </div>
            <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
        </form>

        <p class="text-center mt-4" style="color: var(--dark-black);">
            ليس لديك حساب؟ 
            <a href="register_driver.php" class="register-link">سجل هنا</a>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>