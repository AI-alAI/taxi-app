<?php
session_start();
require '../confing.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT * FROM rides 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ride) {
        throw new Exception("لم يتم العثور على آخر رحلة.");
    }
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تم الحجز بنجاح - تاكسي تونات</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- Google Font Tajawal -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            background: #f5f5f5;
        }

        .uber-header {
            background: #000;
            color: white;
            padding: 1rem 2rem;
        }

        .success-card {
            max-width: 750px;
            margin: 2rem auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .status-bar {
            background: #00cc66;
            color: white;
            text-align: center;
            padding: 2rem;
        }

        .check-icon {
            font-size: 3.5rem;
            animation: bounce 1.5s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        #map {
            height: 250px;
            border-radius: 12px;
            margin-top: 1rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .detail-icon {
            background: #00cc66;
            color: white;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .btn-uber {
            padding: 0.8rem 1.5rem;
            font-weight: bold;
            border-radius: 30px;
        }

        .btn-dark {
            background: #000;
            color: white;
            border: none;
        }

        .btn-outline-dark {
            border: 2px solid #000;
            color: #000;
        }

        .btn-outline-dark:hover {
            background: #000;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="uber-header d-flex justify-content-between align-items-center">
    <h4 class="mb-0">تاكسي تونات</h4>
    <a href="dashboard.php" class="text-white"><i class="fas fa-arrow-left"></i> رجوع</a>
</div>

<div class="success-card p-4">
    <div class="status-bar">
        <i class="fas fa-check-circle check-icon"></i>
        <h3 class="mt-3">تم تأكيد حجزك!</h3>
        <p>رحلتك تم تسجيلها بنجاح، سيتم تعيين سائق قريبًا.</p>
    </div>

    <?php if ($ride['pickup_lat'] && $ride['pickup_lng']): ?>
    <div id="map"></div>
    <?php endif; ?>

    <div class="ride-details mt-4">
        <div class="detail-item">
            <div class="detail-icon"><i class="fas fa-map-marker-alt"></i></div>
            <div>
                <h6 class="mb-1">نقطة الانطلاق</h6>
                <p class="mb-0"><?php echo htmlspecialchars($ride['pickup_location']); ?></p>
            </div>
        </div>

        <div class="detail-item">
            <div class="detail-icon"><i class="fas fa-flag-checkered"></i></div>
            <div>
                <h6 class="mb-1">الوجهة</h6>
                <p class="mb-0"><?php echo htmlspecialchars($ride['dropoff_location']); ?></p>
            </div>
        </div>

        <div class="row g-2 my-3">
            <div class="col-md-6">
                <div class="detail-item text-center">
                    <div>
                        <h6>📅 التاريخ</h6>
                        <p><?php echo date('d/m/Y', strtotime($ride['ride_date'])); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-item text-center">
                    <div>
                        <h6>🕒 الوقت</h6>
                        <p><?php echo date('H:i', strtotime($ride['ride_time'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center d-grid gap-2 mt-4">
        <a href="track_ride.php?ride_id=<?php echo $ride['id']; ?>" class="btn btn-uber btn-dark">
            <i class="fas fa-location-arrow"></i> تتبع الرحلة
        </a>
        <a href="book_ride.php" class="btn btn-uber btn-outline-dark">
            <i class="fas fa-plus"></i> حجز جديد
        </a>
    </div>
</div>

<!-- Scripts -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php if ($ride['pickup_lat'] && $ride['pickup_lng'] && $ride['dropoff_lat'] && $ride['dropoff_lng']): ?>
<script>
    const map = L.map('map').setView([<?php echo $ride['pickup_lat']; ?>, <?php echo $ride['pickup_lng']; ?>], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap'
    }).addTo(map);

    L.marker([<?php echo $ride['pickup_lat']; ?>, <?php echo $ride['pickup_lng']; ?>])
        .addTo(map)
        .bindPopup('📍 نقطة الانطلاق')
        .openPopup();

    L.marker([<?php echo $ride['dropoff_lat']; ?>, <?php echo $ride['dropoff_lng']; ?>])
        .addTo(map)
        .bindPopup('🏁 الوجهة');
</script>
<?php endif; ?>

</body>
</html>
