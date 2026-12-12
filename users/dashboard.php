<?php
// بدء الجلسة مرة واحدة فقط
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../confing.php'; // تم التصحيح هنا
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// جلب بيانات المستخدم والرحلات
try {
    // بيانات المستخدم
    $user_stmt = $conn->prepare("
        SELECT users.*, 
        COUNT(rides.id) AS total_rides,
        COALESCE(SUM(CASE WHEN rides.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_rides
        FROM users
        LEFT JOIN rides ON users.id = rides.user_id
        WHERE users.id = ?
    ");
    $user_stmt->execute([$_SESSION['user_id']]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);

    // الرحلات الحديثة (تم التعديل هنا)
    $rides_stmt = $conn->prepare("
        SELECT 
            id,
            pickup_location,
            COALESCE(destination, 'لم يتم التحديد') AS destination,
            status,
            created_at 
        FROM rides 
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $rides_stmt->execute([$_SESSION['user_id']]);
    $rides = $rides_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("حدث خطأ في النظام: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - رايد</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --gradient-primary: linear-gradient(135deg, #6366f1, #4f46e5);
            --bg-color: #ffffff;
            --card-bg: #f8fafc;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Cairo', sans-serif;
            color: var(--text-primary);
            min-height: 100vh;
        }

        .nav-header {
            background: var(--gradient-primary);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .metric-card {
            background: var(--bg-color);
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid var(--border-color);
            transition: transform 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .metric-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .metric-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gradient-primary);
        }

        .ride-list-item {
            background: var(--bg-color);
            border-radius: 12px;
            padding: 1.25rem;
            margin: 0.75rem 0;
            border-left: 4px solid #6366f1;
            border: 1px solid var(--border-color);
            transition: all 0.2s ease;
        }

        .ride-list-item:hover {
            transform: translateX(5px);
        }

        .status-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-left: 1rem;
        }

        .status-completed { background: #10b981; }
        .status-pending { background: #f59e0b; }

        .new-ride-btn {
            background: var(--gradient-primary);
            color: white;
            padding: 1.25rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            width: 100%;
            box-shadow: 0 4px 6px rgba(99, 102, 241, 0.1);
        }

        .new-ride-btn:hover {
            opacity: 0.9;
            transform: scale(1.02);
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            background: var(--card-bg);
            border-radius: 20px;
            border: 2px dashed var(--border-color);
        }

        .badge-custom {
            background: rgba(99, 102, 241, 0.1);
            color: #6366f1;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
        }
    </style>
</head>
<body>

<style>
:root {
    /* ... keep existing variables ... */
    --nav-bg: #000000; /* Added new variable for navigation */
}

.nav-header {
    background: var(--nav-bg); /* Changed from gradient to solid black */
    padding: 1.5rem 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Darker shadow */
    border-bottom: 1px solid rgba(255, 255, 255, 0.1); /* Add subtle border */
}

/* Rest of your existing CSS remains the same */
</style>

<!-- Updated Navigation Header -->
<nav class="nav-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0 text-white"><i class="fas fa-car"></i> Allo Taxi</h4>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white"><?= htmlspecialchars($user['fullname'] ?? 'مستخدم') ?></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</nav>
<main class="container py-4">
    <!-- Metrics Section -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="metric-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="metric-icon">
                        <i class="fas fa-road fa-lg text-white"></i>
                    </div>
                    <div>
                        <h5 class="mb-1 text-secondary">إجمالي الرحلات</h5>
                        <h2 class="mb-0"><?= $user['total_rides'] ?? 0 ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="metric-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="metric-icon">
                        <i class="fas fa-check-circle fa-lg text-white"></i>
                    </div>
                    <div>
                        <h5 class="mb-1 text-secondary">الرحلات المكتملة</h5>
                        <h2 class="mb-0"><?= $user['completed_rides'] ?? 0 ?></h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- New Ride Section -->
    <!-- New Ride Section -->
<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <a href="book_ride.php" class="new-ride-btn">
                <div class="d-flex align-items-center justify-content-center gap-3">
                    <div class="icon-container">
                        <i class="fas fa-plus"></i>
                    </div>
                    <div>
                        <span class="btn-text">ابدأ رحلتك الآن</span>
                        <small class="d-block mt-1">اضغط لطلب سيارة فوراً</small>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
.new-ride-btn {
    background: linear-gradient(135deg, #6366f1, #4f46e5);
    color: white !important;
    padding: 2rem 3rem;
    border-radius: 20px;
    font-weight: 700;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: none;
    width: 100%;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 20px rgba(99, 102, 241, 0.2);
    font-size: 1.5rem;
    text-decoration: none !important;
    display: block;
}

.new-ride-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 30px rgba(99, 102, 241, 0.3);
    opacity: 0.95;
}

.new-ride-btn::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(
        45deg,
        transparent,
        rgba(255, 255, 255, 0.1),
        transparent
    );
    transform: rotate(45deg);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.new-ride-btn:hover::after {
    left: 150%;
}

.icon-container {
    background: rgba(255, 255, 255, 0.15);
    border-radius: 12px;
    padding: 1rem;
    transition: transform 0.3s ease;
}

.new-ride-btn:hover .icon-container {
    transform: scale(1.1);
}

.fa-plus {
    font-size: 1.8rem;
    vertical-align: middle;
    animation: pulse 2s infinite;
}

.btn-text {
    letter-spacing: -0.5px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

@media (max-width: 768px) {
    .new-ride-btn {
        padding: 1.5rem;
        font-size: 1.2rem;
    }
}
</style>
    <!-- Recent Rides -->
    <div class="metric-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">سجل الرحلات</h4>
            <small class="text-secondary">آخر 5 رحلات</small>
        </div>

        <?php if(empty($rides)): ?>
            <div class="empty-state">
                <i class="fas fa-car fa-3x text-secondary mb-4"></i>
                <h5 class="text-secondary">لا توجد رحلات سابقة</h5>
            </div>
        <?php else: ?>
            <?php foreach($rides as $ride): ?>
                <div class="ride-list-item">
                    <div class="d-flex align-items-center">
                        <div class="status-dot status-<?= $ride['status'] ?>"></div>
                        <div>
                            <h6 class="mb-1"><?= htmlspecialchars($ride['pickup_location']) ?></h6>
                            <small class="text-secondary">
                                <?= date('Y/m/d H:i', strtotime($ride['created_at'])) ?>
                            </small>
                        </div>
                    </div>
                    <span class="badge-custom">
                        <?= $ride['status'] === 'completed' ? 'مكتملة' : 'قيد الانتظار' ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>