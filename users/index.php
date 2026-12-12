<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تطبيق رايد - الرئيسية</title>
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
        
        .welcome-container {
            max-width: 800px;
            width: 90%;
            text-align: center;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border: 1px solid #eee;
        }
        
        .btn-primary {
            background-color: var(--main-blue);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            margin: 10px;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #1260a5;
        }
        
        .btn-secondary {
            background-color: var(--dark-black);
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            margin: 10px;
        }
        
        .btn-secondary:hover {
            background-color: #1a1a1a;
        }
        
        h1 {
            color: var(--dark-black);
            font-weight: 700;
            margin-bottom: 20px;
            font-size: 2.5rem;
        }
        
        p.lead {
            color: #666;
            font-size: 1.2rem;
            margin-bottom: 40px;
        }
    </style>
</head>
<body>

    <div class="welcome-container">
        <h1>مرحبًا بكم في تطبيق رايد</h1>
        <p class="lead">احجز رحلتك بسهولة وسرعة!</p>
        <div class="d-flex justify-content-center flex-wrap">
            <a href="login.php" class="btn btn-primary">تسجيل الدخول</a>
            <a href="register.php" class="btn btn-secondary">إنشاء حساب</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>