<?php
session_start();
require '../confing.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = "رحلاتي السابقة";
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?= $page_title ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <style>
        .ride-card {
            transition: all 0.3s;
            border-radius: 15px;
            overflow: hidden;
        }
        .ride-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.9em;
            padding: 8px 15px;
            border-radius: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 fw-bold">
                <i class="fas fa-history me-2"></i>
                <?= $page_title ?>
            </h1>
            <a href="book_ride.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>حجز جديد
            </a>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="row g-4">
            <?php
            try {
                $stmt = $conn->prepare("
                    SELECT 
                        r.id,
                        r.pickup_location,
                        r.dropoff_location,
                        r.status,
                        r.ride_date,
                        r.ride_time,
                        d.fullname AS driver_name
                    FROM rides r
                    LEFT JOIN drivers d ON r.driver_id = d.id
                    WHERE r.user_id = ?
                    ORDER BY r.created_at DESC
                ");
                
                $stmt->execute([$user_id]);
                $rides = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($rides)) {
                    echo '<div class="col-12">
                        <div class="alert alert-info text-center">لا توجد رحلات مسجلة</div>
                    </div>';
                }

                foreach ($rides as $ride):
                    $status_color = getStatusColor($ride['status']);
                    $status_text = getStatusText($ride['status']);
            ?>
                <div class="col-md-6 col-lg-4">
                    <a href="booking_details.php?id=<?= $ride['id'] ?>" class="text-decoration-none">
                        <div class="card ride-card h-100">
                            <div class="card-header bg-white border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge status-badge bg-<?= $status_color ?>">
                                        <?= $status_text ?>
                                    </span>
                                    <span class="text-muted">#<?= $ride['id'] ?></span>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <h6 class="card-title text-dark">
                                    <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                    <?= htmlspecialchars($ride['pickup_location']) ?>
                                </h6>
                                
                                <h6 class="card-title text-dark mt-3">
                                    <i class="fas fa-flag-checkered text-success me-2"></i>
                                    <?= htmlspecialchars($ride['dropoff_location']) ?>
                                </h6>
                                
                                <div class="mt-3 text-muted">
                                    <small>
                                        <i class="fas fa-calendar-alt me-2"></i>
                                        <?= date('Y/m/d', strtotime($ride['ride_date'])) ?>
                                        <i class="fas fa-clock ms-3 me-2"></i>
                                        <?= date('H:i', strtotime($ride['ride_time'])) ?>
                                    </small>
                                </div>
                                
                                <?php if ($ride['driver_name']): ?>
                                <div class="mt-3">
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-user-tie me-2"></i>
                                        <?= htmlspecialchars($ride['driver_name']) ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>

            <?php } catch (PDOException $e) {
                $_SESSION['error'] = "خطأ في عرض الرحلات: " . $e->getMessage();
                header("Location: index.php");
                exit();
            } ?>
        </div>
    </div>

    <?php
    // دالات مساعدة
    function getStatusColor($status) {
        $colors = [
            'pending' => 'warning',
            'accepted' => 'success',
            'in_progress' => 'info',
            'completed' => 'secondary',
            'canceled' => 'danger'
        ];
        return $colors[$status] ?? 'dark';
    }

    function getStatusText($status) {
        $texts = [
            'pending' => 'قيد الانتظار',
            'accepted' => 'تم التأكيد',
            'in_progress' => 'جارية الآن',
            'completed' => 'مكتملة',
            'canceled' => 'ملغاة'
        ];
        return $texts[$status] ?? 'غير معروفة';
    }
    ?>
</body>
</html>