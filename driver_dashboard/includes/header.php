<?php
// التحقق من الجلسة
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['driver_id'])) {
    header("Location: driver_login.php");
    exit();
}

// جلب بيانات السائق
require_once '../confing.php';
$stmt = $conn->prepare("SELECT * FROM drivers WHERE id = ?");
$stmt->execute([$_SESSION['driver_id']]);
$driver = $stmt->fetch(PDO::FETCH_ASSOC);

$page_title = $page_title ?? 'لوحة تحكم السائق';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- روابط خارجية -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #00cc66;
            --dark: #000;
            --light: #f8f9fa;
            --sidebar-width: 280px;
            --header-height: 60px;
        }

        body {
            font-family: 'Tajawal', sans-serif;
            background: var(--light);
            padding-right: var(--sidebar-width);
            min-height: 100vh;
            transition: all 0.3s ease-in-out;
        }

        /* الهيدر للجوال */
        .main-header {
            position: fixed;
            top: 0;
            right: 0;
            left: 0;
            height: var(--header-height);
            background: var(--dark);
            color: #fff;
            display: flex;
            align-items: center;
            padding: 0 1rem;
            z-index: 1050;
            display: none;
        }

        .main-header .btn {
            color: #fff;
            font-size: 1.2rem;
            background: transparent;
            border: none;
        }

        /* الشريط الجانبي */
        .nav-sidebar {
            width: var(--sidebar-width);
            background: var(--dark);
            color: #fff;
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 1000;
            transition: right 0.3s ease-in-out;
            box-shadow: -2px 0 10px rgba(26, 47, 123, 0.3);
            padding-top: var(--header-height);
        }

        .nav-sidebar .nav-link {
            color: #fff;
            padding: 12px 20px;
            margin: 4px 10px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .nav-sidebar .nav-link:hover,
        .nav-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.1);
            color: var(--primary);
            transform: translateX(-5px);
        }

        .nav-sidebar .nav-link i {
            margin-left: 8px;
        }

        .close-sidebar {
            background: transparent;
            border: none;
            color: #fff;
        }

        /* عند عرض الجوال */
        @media (max-width: 992px) {
            body {
                padding-right: 0;
            }

            .nav-sidebar {
                right: -100%;
            }

            body.sidebar-open .nav-sidebar {
                right: 0;
            }

            .main-header {
                display: flex;
            }
        }

        .content {
            padding: 80px 20px 20px 20px;
        }
    </style>
</head>
<body>

    <!-- هيدر الجوال -->
    <header class="main-header d-lg-none">
        <button class="mobile-menu-toggle"><i class="fas fa-bars"></i></button>
        <h5 class="ms-3 my-0"><?= htmlspecialchars($page_title) ?></h5>
    </header>

    <!-- الشريط الجانبي -->
    <aside class="nav-sidebar">
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom border-secondary">
            <span class="fw-bold fs-5">تطبيق السائق</span>
            <button class="close-sidebar d-lg-none"><i class="fas fa-times"></i></button>
        </div>
        <nav class="nav flex-column mt-3">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i>الرئيسية</a>
            <a href="rides.php" class="nav-link"><i class="fas fa-car"></i>رحلاتي</a>
            <a href="earning.php" class="nav-link"><i class="fas fa-wallet"></i>الأرباح</a>
            <a href="support.php" class="nav-link"><i class="fas fa-headset"></i>الدعم</a>
            <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i>تسجيل الخروج</a>
        </nav>
    </aside>


    <!-- جافاسكريبت -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const body = document.body;
            const openBtn = document.querySelector(".mobile-menu-toggle");
            const closeBtn = document.querySelector(".close-sidebar");

            openBtn?.addEventListener("click", () => {
                body.classList.add("sidebar-open");
            });

            closeBtn?.addEventListener("click", () => {
                body.classList.remove("sidebar-open");
            });
        });
    </script>

</body>
</html>
