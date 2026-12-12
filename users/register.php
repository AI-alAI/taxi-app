<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب جديد - رايد</title> <!-- ✅ تم تصحيح وتوضيح العنوان -->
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
            margin: 0;
        }
        
        .register-container {
            max-width: 500px;
            width: 90%;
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
        
        .btn-primary:hover {
            background-color: #1260a5;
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
        
        .login-link {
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

    <div class="register-container">
        <h2 class="form-title">إنشاء حساب جديد</h2>
        
        <form action="register_process.php" method="POST">
            <h2 class="form-title">إنشاء حساب جديد</h2>
            <div class="mb-3">
                <label for="fullname">الاسم الكامل</label>
                <input type="text" class="form-control" id="fullname" name="fullname" required autofocus>
            </div>
            <div class="mb-3">
                <label for="email">البريد الإلكتروني</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="phone">رقم الهاتف</label>
                <input type="tel" class="form-control" id="phone" name="phone" required pattern="[0-9]{10,15}">
            </div>
            <div class="mb-3">
                <label for="password">كلمة المرور</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="mb-3">
                <label for="confirm_password">تأكيد كلمة المرور</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-primary">إنشاء حساب</button>
        </form>

        <p class="text-center mt-4" style="color: var(--dark-black);">
            لديك حساب بالفعل؟ 
            <a href="login.php" class="login-link">سجل الدخول هنا</a>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
