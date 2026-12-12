<?php
// Verify session status
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم الإدارية</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #2563eb;    /* الأزرق الأساسي */
            --dark-bg: #000000;          /* الخلفية السوداء */
            --text-light: #ffffff;       /* النص الأبيض */
            --hover-bg: #1a1a1a;         /* خلفية الهوفر */
        }

        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f8f9fa;
        }

        .admin-header {
            background: var(--dark-bg);
            color: var(--text-light);
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .sidebar {
            width: 250px;
            background: var(--dark-bg);
            height: 100vh;
            position: fixed;
            right: 0;
            top: 0;
            color: var(--text-light);
            border-left: 1px solid #333;
        }

        .sidebar-header {
            padding: 1.5rem;
            background: #111;
            border-bottom: 1px solid #333;
        }

        .nav-link {
            color: var(--text-light) !important;
            padding: 12px 20px;
            margin: 4px 0;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: var(--hover-bg);
            transform: translateX(-5px);
        }

        .nav-link.active {
            background: var(--primary-color);
            font-weight: bold;
        }

        .nav-link i {
            width: 25px;
            margin-left: 10px;
        }

        .main-content {
            margin-right: 250px;
            padding: 20px;
            background-color: #f8f9fa;
            min-height: 100vh;
        }

        .logo {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="admin-header d-flex justify-content-between align-items-center">
        <div class="logo">
            <i class="fas fa-car"></i>
            إدارة التاكسي
        </div>
        <div>
            <a href="logout.php" class="btn btn-outline-light">
                <i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج
            </a>
        </div>
    </div>

    <div class="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0 text-center">القائمة الرئيسية</h4>
        </div>
        <nav class="nav flex-column p-3">
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-home"></i>
                الرئيسية
            </a>
            <a class="nav-link" href="drivers.php">
                <i class="fas fa-car"></i>
                إدارة السائقين
            </a>
            <a class="nav-link" href="users.php">
                <i class="fas fa-users"></i>
                إدارة المستخدمين
            </a>
            <a class="nav-link" href="rides.php">
                <i class="fas fa-route"></i>
                إدارة الرحلات
            </a>
            <a class="nav-link" href="reports.php">
                <i class="fas fa-chart-bar"></i>
                التقارير
            </a>
            <a class="nav-link" href="settings.php">
                <i class="fas fa-cog"></i>
                الإعدادات
            </a>
        </nav>
    </div>
    <div class="main-content">