<?php
require_once '../confing.php';

$ride_id = $_GET['id'] ?? 0;

try {
    $stmt = $conn->prepare("
        SELECT 
            r.*,
            u.fullname AS user_name,
            u.phone AS user_phone,
            d.car_model,
            d.car_plate,
            dr.fullname AS driver_name,
            dr.phone AS driver_phone
        FROM rides r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN drivers d ON r.driver_id = d.id
        LEFT JOIN users dr ON d.user_id = dr.id
        WHERE r.id = ?
    ");
    $stmt->execute([$ride_id]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$ride) {
        $_SESSION['error'] = "الرحلة غير موجودة";
        header("Location: rides.php");
        exit();
    }
} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "خطأ في قاعدة البيانات";
    header("Location: rides.php");
    exit();
}

function formatDuration($start, $end) {
    if(!$start || !$end) return 'غير متوفر';
    $diff = strtotime($end) - strtotime($start);
    $hours = floor($diff / 3600);
    $minutes = floor(($diff % 3600) / 60);
    return sprintf("%02d س %02d د", $hours, $minutes);
}

$duration = formatDuration($ride['created_at'], $ride['end_time']);
require_once 'includes/header.php';
//requireAdminAuth();
?>

<div class="container-fluid">
    <div class="card shadow-sm border-primary mx-auto" style="max-width: 1200px;">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">تفاصيل الرحلة #<?= $ride['id'] ?></h4>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">معلومات الرحلة</h5>
                        <dl class="row">
                            <dt class="col-sm-4">الحالة:</dt>
                            <dd class="col-sm-8">
                                <span class="badge bg-<?= getStatusColor($ride['status']) ?>">
                                    <?= getStatusText($ride['status']) ?>
                                </span>
                            </dd>
                            <dt class="col-sm-4">التكلفة:</dt>
                            <dd class="col-sm-8"><?= number_format($ride['fare'], 2) ?> MAD</dd>
                            <dt class="col-sm-4">مدة الرحلة:</dt>
                            <dd class="col-sm-8"><?= $duration ?></dd>
                            <dt class="col-sm-4">طريقة الدفع:</dt>
                            <dd class="col-sm-8">
                                <?php if($ride['payment_method']): ?>
                                    <i class="fas <?= getPaymentIcon($ride['payment_method']) ?> me-2"></i>
                                    <?= getPaymentMethod($ride['payment_method']) ?>
                                <?php else: ?> - <?php endif; ?>
                            </dd>
                            <dt class="col-sm-4">تاريخ الطلب:</dt>
                            <dd class="col-sm-8"><?= date('Y/m/d H:i', strtotime($ride['created_at'])) ?></dd>
                            <dt class="col-sm-4">تاريخ الانتهاء:</dt>
                            <dd class="col-sm-8"><?= $ride['end_time'] ? date('Y/m/d H:i', strtotime($ride['end_time'])) : '-' ?></dd>
                        </dl>
                    </div>

                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">العميل</h5>
                        <dl class="row">
                            <dt class="col-sm-4">الاسم:</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($ride['user_name']) ?></dd>
                            <dt class="col-sm-4">الهاتف:</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($ride['user_phone']) ?></dd>
                        </dl>
                    </div>

                    <?php if($ride['driver_name']): ?>
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">السائق</h5>
                        <dl class="row">
                            <dt class="col-sm-4">الاسم:</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($ride['driver_name']) ?></dd>
                            <dt class="col-sm-4">الهاتف:</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($ride['driver_phone']) ?></dd>
                            <dt class="col-sm-4">السيارة:</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($ride['car_model']) ?> (<?= $ride['car_plate'] ?>)</dd>
                        </dl>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- الخريطة -->
               <div class="col-md-6">
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">مسار الرحلة</h5>
                        <div id="map" style="height: 400px; border-radius: 8px;" class="mb-3"></div>
                        <dl class="row">
                            <dt class="col-sm-4">نقطة الانطلاق:</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($ride['pickup_location']) ?></dd>
                            <dt class="col-sm-4">الوجهة:</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($ride['destination']) ?></dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="text-end mt-4">
                <a href="rides.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-right me-2"></i>رجوع للقائمة
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<!-- Leaflet Routing Machine -->
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.css" />
<script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    <?php if($ride['pickup_lat'] && $ride['pickup_lng'] && $ride['dest_lat'] && $ride['dest_lng']): ?>
    // إحداثيات البداية والنهاية
    const start = [<?= $ride['pickup_lat'] ?>, <?= $ride['pickup_lng'] ?>];
    const end = [<?= $ride['dest_lat'] ?>, <?= $ride['dest_lng'] ?>];

    // تهيئة الخريطة
    const map = L.map('map').setView(start, 13);

    // إضافة طبقة الخريطة الأساسية
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // إضافة علامات خاصة
    const startIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41]
    });

    const endIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41]
    });

    // إضافة علامات البداية والنهاية
    L.marker(start, {icon: startIcon})
        .addTo(map)
        .bindPopup("نقطة الانطلاق: <?= $ride['pickup_location'] ?>");

    L.marker(end, {icon: endIcon})
        .addTo(map)
        .bindPopup("الوجهة: <?= $ride['destination'] ?>");

    // إضافة مسار الرحلة
    L.Routing.control({
        waypoints: [
            L.latLng(start[0], start[1]),
            L.latLng(end[0], end[1])
        ],
        routeWhileDragging: false,
        lineOptions: {
            styles: [{color: '#ff4444', weight: 5}]
        },
        show: false,
        addWaypoints: false,
        createMarker: function() { return null; }
    }).addTo(map);

    <?php else: ?>
    document.getElementById('map').innerHTML = `
        <div class="alert alert-warning m-3">
            <i class="fas fa-map-marked-alt"></i>
            لا توجد بيانات خرائط متاحة لهذه الرحلة
        </div>
    `;
    <?php endif; ?>
});
</script>

<style>
/* تنسيقات الخريطة */
#map {
    border: 2px solid #e0e0e0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.leaflet-routing-container {
    background: white !important;
    border-radius: 8px !important;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1) !important;
}

.leaflet-routing-line {
    stroke: #ff4444 !important;
    stroke-width: 5px !important;
    stroke-opacity: 0.8 !important;
    animation: route-pulse 1.5s infinite;
}

@keyframes route-pulse {
    0% { stroke-width: 5px; }
    50% { stroke-width: 7px; }
    100% { stroke-width: 5px; }
}
</style>

<?php 

function getStatusColor($status) {
    switch ($status) {
        case 'completed': return 'success';
        case 'accepted': return 'primary';
        case 'pending': return 'warning';
        case 'requested': return 'info';
        case 'canceled': return 'danger';
        default: return 'secondary';
    }
}

function getStatusText($status) {
    $statuses = [
        'requested' => 'مطلوبة',
        'pending' => 'قيد الانتظار',
        'accepted' => 'مقبولة',
        'completed' => 'مكتملة',
        'canceled' => 'ملغاة'
    ];
    return $statuses[$status] ?? 'غير معروف';
}

function getPaymentMethod($method) {
    $methods = [
        'cash' => 'نقدي',
        'card' => 'بطاقة',
        'wallet' => 'محفظة'
    ];
    return $methods[$method] ?? 'غير معروف';
}

function getPaymentIcon($method) {
    $icons = [
        'cash' => 'fa-money-bill-wave',
        'card' => 'fa-credit-card',
        'wallet' => 'fa-wallet'
    ];
    return $icons[$method] ?? 'fa-question';
}

require_once 'includes/footer.php'; 
?>
