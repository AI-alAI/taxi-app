<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../confing.php';

if (!isset($_SESSION['driver_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['ride_id']) || !is_numeric($_GET['ride_id'])) {
    header("Location: rides.php");
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT r.*, u.fullname AS user_name, u.phone AS user_phone, d.car_model, d.car_plate
        FROM rides r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN drivers d ON r.driver_id = d.id
        WHERE r.id = ?
    ");
    $stmt->execute([$_GET['ride_id']]);
    $ride = $stmt->fetch();

    if (!$ride) {
        header("Location: rides.php");
        exit();
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

function get_payment_method_badge($method) {
    $methods = [
        'cash' => ['icon' => 'fas fa-money-bill-wave', 'label' => 'نقدي', 'color' => 'success'],
        'credit_card' => ['icon' => 'fas fa-credit-card', 'label' => 'بطاقة ائتمان', 'color' => 'primary'],
        'wallet' => ['icon' => 'fas fa-wallet', 'label' => 'محفظة إلكترونية', 'color' => 'info']
    ];
    $config = $methods[$method] ?? ['icon' => 'fas fa-question-circle', 'label' => 'غير معروف', 'color' => 'secondary'];
    return "<span class='badge bg-{$config['color']} py-2 px-3'><i class='{$config['icon']} me-1'></i> {$config['label']}</span>";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تفاصيل الرحلة #<?= $ride['id'] ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Tajawal', sans-serif;
        }
        #map {
            height: 400px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .ride-info-card {
            border-radius: 15px;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
            padding: 25px;
        }
        .ride-header {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .ride-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .ride-item:last-child {
            border-bottom: none;
        }
        .ride-item span {
            color: #6c757d;
        }
        .back-btn {
            text-decoration: none;
            color: #333;
            font-weight: 500;
        }
        .back-btn i {
            margin-left: 5px;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="ride-header">تفاصيل الرحلة #<?= $ride['id'] ?></h2>
        <a href="rides.php" class="back-btn"><i class="fas fa-arrow-left"></i> رجوع</a>
    </div>

    <div id="map"></div>

    <div class="ride-info-card">
        <div class="ride-item">
            <span>الحالة:</span>
            <strong><?= htmlspecialchars($ride['status']) ?></strong>
        </div>
        <div class="ride-item">
            <span>المسافة:</span>
            <strong id="distance">جاري الحساب...</strong>
        </div>
        <div class="ride-item">
            <span>المدة المقدرة:</span>
            <strong id="duration">جاري الحساب...</strong>
        </div>
        <div class="ride-item">
            <span>طريقة الدفع:</span>
            <?= get_payment_method_badge($ride['payment_method']) ?>
        </div>
        <div class="ride-item">
            <span>الزبون:</span>
            <strong><?= htmlspecialchars($ride['user_name']) ?> (<?= htmlspecialchars($ride['user_phone']) ?>)</strong>
        </div>
        <div class="ride-item">
            <span>معلومات السيارة:</span>
            <strong><?= htmlspecialchars($ride['car_model']) ?> | <?= htmlspecialchars($ride['car_plate']) ?></strong>
        </div>
    </div>
</div>

<!-- JS -->
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-routing-machine/3.2.12/leaflet-routing-machine.min.js"></script>

    <script>
    const pickup = [<?= $ride['pickup_lat'] ?>, <?= $ride['pickup_lng'] ?>];
    const drop = [<?= $ride['dest_lat'] ?>, <?= $ride['dest_lng'] ?>];

    const map = L.map('map');

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // أيقونات مخصصة
    const startIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png',
        iconSize: [35, 35],
        iconAnchor: [17, 35]
    });

    const endIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/149/149059.png',
        iconSize: [35, 35],
        iconAnchor: [17, 35]
    });

    const startMarker = L.marker(pickup, { icon: startIcon }).addTo(map).bindPopup("نقطة الانطلاق");
    const endMarker = L.marker(drop, { icon: endIcon }).addTo(map).bindPopup("الوجهة");

    // التحكم في عرض الخريطة حسب المسار
    const bounds = L.latLngBounds([pickup, drop]);
    map.fitBounds(bounds.pad(0.2)); // نضيف مسافة بسيطة حول المسار

    L.Routing.control({
        waypoints: [
            L.latLng(...pickup),
            L.latLng(...drop)
        ],
        routeWhileDragging: false,
        draggableWaypoints: false,
        addWaypoints: false,
        createMarker: () => null,
        lineOptions: {
            styles: [{ color: '#28a745', weight: 6, opacity: 0.8 }]
        }
    }).on('routesfound', function (e) {
        const route = e.routes[0].summary;
        document.getElementById('distance').textContent = (route.totalDistance / 1000).toFixed(2) + ' كم';
        document.getElementById('duration').textContent = Math.round(route.totalTime / 60) + ' دقيقة';
    }).addTo(map);
</script>

</body>
</html>
