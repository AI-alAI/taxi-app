<?php
session_start();
require '../confing.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "🔐 يرجى تسجيل الدخول أولاً";
    header("Location: login.php");
    exit();
}

// التحقق من وجود معرّف الرحلة
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "❌ معرّف الرحلة غير صالح";
    header("Location: my_rides.php");
    exit();
}

$ride_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

try {
    // جلب تفاصيل الرحلة
    $stmt = $conn->prepare("
        SELECT 
            r.*, 
            d.fullname AS driver_name,
            d.car_model,
            d.car_plate
        FROM rides r
        LEFT JOIN drivers d ON r.driver_id = d.id
        WHERE r.id = ? AND r.user_id = ?
    ");
    
    $stmt->execute([$ride_id, $user_id]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ride) {
        $_SESSION['error'] = "🚕 الرحلة غير موجودة أو غير مصرّح بها";
        header("Location: my_rides.php");
        exit();
    }

} catch (PDOException $e) {
    $_SESSION['error'] = "⚠️ خطأ في قاعدة البيانات: " . $e->getMessage();
    header("Location: my_rides.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تفاصيل الرحلة #<?= $ride_id ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Bootstrap RTL -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        :root {
            --primary-color: #1a1a1a;
            --secondary-color: #ffc107;
        }
        
        .ride-timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline-step {
            position: relative;
            padding-left: 30px;
            margin-bottom: 40px;
        }
        
        .timeline-icon {
            position: absolute;
            left: -15px;
            top: 0;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--secondary-color);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        #miniMap {
            height: 250px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0">
                    <i class="fas fa-road me-2"></i>
                    تفاصيل الرحلة #<?= $ride_id ?>
                </h3>
            </div>
            
            <div class="card-body">
                <!-- الخط الزمني -->
                <div class="ride-timeline">
                    <div class="timeline-step">
                        <div class="timeline-icon">
                            <i class="fas fa-map-marker-alt text-white"></i>
                        </div>
                        <h5>نقطة الانطلاق</h5>
                        <p class="text-muted"><?= htmlspecialchars($ride['pickup_location']) ?></p>
                    </div>
                    
                    <div class="timeline-step">
                        <div class="timeline-icon">
                            <i class="fas fa-flag-checkered text-white"></i>
                        </div>
                        <h5>نقطة الوصول</h5>
                        <p class="text-muted"><?= htmlspecialchars($ride['dropoff_location']) ?></p>
                    </div>
                </div>

                <!-- الخريطة المصغرة -->
                <div class="mb-4">
                    <div id="miniMap"></div>
                </div>

                <!-- معلومات الرحلة -->
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="bg-white p-4 rounded shadow-sm">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-info-circle me-2"></i>
                                المعلومات الأساسية
                            </h5>
                            <dl class="row">
                                <dt class="col-sm-4">الحالة</dt>
                                <dd class="col-sm-8">
                                    <span class="badge bg-<?= getStatusColor($ride['status']) ?>">
                                        <?= getStatusText($ride['status']) ?>
                                    </span>
                                </dd>
                                
                                <dt class="col-sm-4">تاريخ الرحلة</dt>
                                <dd class="col-sm-8"><?= date('Y/m/d H:i', strtotime($ride['ride_date'] . ' ' . $ride['ride_time'])) ?></dd>
                                
                                <dt class="col-sm-4">طريقة الدفع</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($ride['payment_method']) ?></dd>
                            </dl>
                        </div>
                    </div>
                    
                    <?php if ($ride['driver_id']): ?>
                    <div class="col-md-6">
                        <div class="bg-white p-4 rounded shadow-sm">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-user-tie me-2"></i>
                                معلومات السائق
                            </h5>
                            <dl class="row">
                                <dt class="col-sm-4">الاسم</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($ride['driver_name']) ?></dd>
                                
                                <dt class="col-sm-4">المركبة</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($ride['car_model']) ?></dd>
                                
                                <dt class="col-sm-4">رقم اللوحة</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($ride['car_plate']) ?></dd>
                            </dl>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        // تهيئة الخريطة
        const map = L.map('miniMap').setView([
            <?= $ride['pickup_lat'] ?>, 
            <?= $ride['pickup_lng'] ?>
        ], 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

        // إضافة علامات
        L.marker([
            <?= $ride['pickup_lat'] ?>, 
            <?= $ride['pickup_lng'] ?>
        ]).addTo(map)
        .bindPopup('نقطة الانطلاق');

        L.marker([
            <?= $ride['dest_lat'] ?>, 
            <?= $ride['dest_lng'] ?>
        ]).addTo(map)
        .bindPopup('نقطة الوصول');
    </script>

    <?php
    // دالات مساعدة
    function getStatusColor($status) {
        switch ($status) {
            case 'completed': return 'success';
            case 'canceled': return 'danger';
            case 'in_progress': return 'warning';
            default: return 'secondary';
        }
    }

    function getStatusText($status) {
        $statuses = [
            'pending' => 'قيد الانتظار',
            'accepted' => 'تم القبول',
            'in_progress' => 'جاري التنفيذ',
            'completed' => 'مكتملة',
            'canceled' => 'ملغية'
        ];
        return $statuses[$status] ?? 'غير معروف';
    }
    ?>
</body>
</html>
