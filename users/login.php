<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : "";
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - رايد</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --main-blue: #1977D2;
            --dark-black: #2A2A2A;
        }
        
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #FFFFFF;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .login-container {
            max-width: 500px;
            width: 100%;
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
            text-align: right;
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
        
        label {
            color: var(--dark-black);
            margin-bottom: 8px;
            display: block;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <h2 class="form-title">تسجيل الدخول</h2>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form action="authenticate_user.php" method="POST">
            <div class="mb-3">
                <label for="email">البريد الإلكتروني</label>
                <input type="email" class="form-control" id="email" name="email" required autofocus>
            </div>
            <div class="mb-3">
                <label for="password">كلمة المرور</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
        </form>

        <p class="text-center mt-4" style="color: var(--dark-black);">
            ليس لديك حساب؟ 
            <a href="register.php" class="register-link">سجل هنا</a>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>