<?php
// track_ride.php
declare(strict_types=1);
session_start();

require '../confing.php';

// الدوال المساعدة
function calculateMetrics(float $lat1, float $lon1, float $lat2, float $lon2): array {
    $R = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $R * $c;
    $eta = round(($distance / 40) * 60);
    
    return [
        'distance' => (float)number_format($distance, 2),
        'eta' => (int)round($eta)
    ];
}

function isPeakHour(): bool {
    $hour = (int)date('H');
    return ($hour >= 7 && $hour <= 9) || ($hour >= 17 && $hour <= 19);
}

function getCarMultiplier(string $carType): float {
    $multipliers = [
        'standard' => 1.0,
        'premium' => 1.5,
        'luxury' => 2.0,
        'van' => 1.8
    ];
    return $multipliers[strtolower($carType)] ?? 1.0;
}

function calculateFare(float $distance, int $duration, string $carType = 'standard'): float {
    $baseFare = 10.0;              // السعر الابتدائي للرحلة
    $perKm = 2.0;                  // السعر لكل كيلومتر
    $perMin = 0.5;                 // السعر لكل دقيقة

    $distanceCost = $distance * $perKm;
    $timeCost = $duration * $perMin;

    $total = $baseFare + $distanceCost + $timeCost;

    $peakHourMultiplier = isPeakHour() ? 1.2 : 1.0;          // زيادة السعر في أوقات الذروة
    $carTypeMultiplier = getCarMultiplier($carType);         // مضاعف حسب نوع السيارة

    return round($total * $peakHourMultiplier * $carTypeMultiplier, 2);
}


// المصادقة والتحقق
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$ride_id = filter_input(INPUT_GET, 'ride_id', FILTER_VALIDATE_INT) ?? 0;

try {
    // معالجة الطلبات
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new Exception('طلب غير صالح');
        }

        // إلغاء الرحلة
        if (isset($_POST['cancel_ride'])) {
            $stmt = $conn->prepare("UPDATE rides SET status = 'cancelled' WHERE id = ? AND user_id = ?");
            $stmt->execute([$ride_id, $_SESSION['user_id']]);
            header("Location: ".filter_var($_SERVER['REQUEST_URI'], FILTER_SANITIZE_URL));
            exit();
        }

        // معالجة التقييم
        if (isset($_POST['rating'])) {
            $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 5]
            ]);
            $review = filter_input(INPUT_POST, 'review', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

            if ($rating) {
                $stmt = $conn->prepare("INSERT INTO ratings (ride_id, user_id, rating, review) 
                                      VALUES (?, ?, ?, ?)
                                      ON DUPLICATE KEY UPDATE rating = ?, review = ?");
                $stmt->execute([$ride_id, $_SESSION['user_id'], $rating, $review, $rating, $review]);
                header("Location: ".filter_var($_SERVER['REQUEST_URI'], FILTER_SANITIZE_URL));
                exit();
            }
        }
    }

    // جلب بيانات الرحلة
    $stmt = $conn->prepare("
        SELECT 
            r.*,
            u.fullname AS user_name,
            u.phone AS user_phone,
            d.car_model,
            d.car_plate,
     
            du.fullname AS driver_name,
            du.phone AS driver_phone,
            rt.rating AS user_rating,
            rt.review AS user_review,
            d.current_lat,
            d.current_lng
        FROM rides r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN drivers d ON r.driver_id = d.id
        LEFT JOIN users du ON d.user_id = du.id
        LEFT JOIN ratings rt ON r.id = rt.ride_id AND rt.user_id = ?
        WHERE r.id = ? AND r.status != 'cancelled'
    ");
    $stmt->execute([$_SESSION['user_id'], $ride_id]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ride) throw new Exception("الرحلة غير موجودة");
    if ($ride['status'] === 'cancelled') throw new Exception("تم إلغاء الرحلة");
    if ($ride['user_id'] != $_SESSION['user_id'] && ($ride['driver_id'] ?? null) != $_SESSION['user_id']) {
        throw new Exception("وصول مرفوض");
    }

    // الحسابات
    $metrics = calculateMetrics(
        (float)$ride['pickup_lat'],
        (float)$ride['pickup_lng'],
        (float)$ride['dest_lat'],
        (float)$ride['dest_lng']
    );

    // حساب التكلفة
    $fare = calculateFare(
        $metrics['distance'],
        $metrics['eta'],
        $ride['car_type'] ?? 'standard'
    );

    // تحديث التكلفة إذا لزم الأمر
    if (empty($ride['fare']) || $ride['fare'] != $fare) {
        $updateStmt = $conn->prepare("UPDATE rides SET fare = ? WHERE id = ?");
        $updateStmt->execute([$fare, $ride_id]);
        $ride['fare'] = $fare;
    }

    // إعدادات الحالة
    $statusConfig = [
        'requested' => ['icon' => '📩', 'label' => 'مطلوبة', 'color' => 'secondary'],
        'pending' => ['icon' => '⏳', 'label' => 'في الانتظار', 'color' => 'warning'],
        'accepted' => ['icon' => '✅', 'label' => 'تم القبول', 'color' => 'primary'],
        'on_the_way' => ['icon' => '🚗', 'label' => 'في الطريق', 'color' => 'info'],
        'completed' => ['icon' => '🎉', 'label' => 'مكتملة', 'color' => 'success'],
        'cancelled' => ['icon' => '❌', 'label' => 'ملغاة', 'color' => 'danger'],
        'unknown' => ['icon' => '❓', 'label' => 'حالة غير معروفة', 'color' => 'dark']
    ];

    $currentStatus = $ride['status'] ?? 'unknown';
    $statusData = $statusConfig[$currentStatus] ?? $statusConfig['unknown'];

} catch (Exception $e) {
    die("<div class='alert alert-danger m-4'>خطأ: {$e->getMessage()}</div>");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تتبع الرحلة #<?= $ride_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>
<style>
    .chat-container {
        height: 300px;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow-y: auto;
        padding: 15px;
        background: #f8f9fa;
    }
    .message-bubble {
        max-width: 80%;
        padding: 10px 15px;
        margin: 8px 0;
        border-radius: 15px;
    }
    .user-message {
        background: #e9ecef;
        margin-left: auto;
    }
    .driver-message {
        background: #3B82F6;
        color: white;
    }
</style>
    <style>
        :root {
            --primary-color: #3B82F6;
            --secondary-color: #1D4ED8;
            --accent-color: #10B981;
            --text-dark: #1F2937;
            --text-light: #F9FAFB;
        }

        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            overflow: hidden;
        }

        .ride-container {
            display: grid;
            grid-template-columns: 1fr minmax(320px, 25%);
            height: 100vh;
        }

        #map {
            height: 100vh;
            z-index: 1;
            background: #f8f9fa;
        }

        .sidebar {
            padding: 1.5rem;
            overflow-y: auto;
            background: var(--text-light);
            box-shadow: -2px 0 15px rgba(0,0,0,0.05);
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .driver-marker {
            filter: drop-shadow(0 0 8px rgba(0,0,0,0.2));
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(0.9); }
            50% { transform: scale(1.1); }
            100% { transform: scale(0.9); }
        }
        .leaflet-container {
    direction: ltr !important;
    text-align: left !important;
}
    </style>
</head>
<body>
    
    <div class="loading-overlay" id="loading">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">جار التحميل...</span>
        </div>
    </div>

    <div class="ride-container">
        <div id="map"></div>
        
        <div class="sidebar">
          <!-- Ride Header -->
<div class="card border-0 mb-4" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
    <div class="card-body text-white">
        <h2 class="card-title h4 mb-3">
            <i class="bi bi-geo-alt-fill"></i> الرحلة #<?= $ride_id ?>
        </h2>
        <div class="d-flex justify-content-between align-items-center">
            <span class="badge bg-<?= $statusData['color'] ?> text-white fs-6">
                <?= $statusData['icon'] ?> 
                <?= $statusData['label'] ?>
            </span>
            <div class="h5 mb-0">
                <?= number_format((float)$ride['fare'], 2) ?> درهم
            </div>
        </div>
    </div>
</div>

<!-- Driver Section -->
<?php if (!empty($ride['driver_id'])): ?>
<div class="card border-0 shadow-lg mb-4">
    <div class="card-body">
        <h3 class="h5 mb-3 text-dark">
            <i class="bi bi-person-badge-fill"></i> معلومات السائق
        </h3>
        
        <!-- Driver Info -->
        <div class="d-flex gap-3 align-items-center mb-3">
            <div class="driver-avatar" 
                 style="background-image: url('https://api.dicebear.com/6.x/lorelei/svg?seed=<?= md5($ride['driver_name']) ?>&backgroundColor=3B82F6&hairColor=1D4ED8&clothingColor=ffffff&accessories=roundGlasses')">
            </div>
            <div>
                <h4 class="h6 mb-1 text-dark"><?= htmlspecialchars($ride['driver_name']) ?></h4>
                <p class="text-muted small mb-1"><?= htmlspecialchars($ride['car_model']) ?></p>
                <p class="text-muted small mb-0"><?= htmlspecialchars($ride['car_plate']) ?></p>
            </div>
        </div>

        <!-- Contact Buttons -->
        <?php if (!empty($ride['driver_phone'])): 
            $phone = preg_replace('/[^0-9+]/', '', $ride['driver_phone']);
            $whatsapp = preg_replace('/\D/', '', $phone);
        ?>
        <div class="d-grid gap-2">
            <a href="tel:<?= $phone ?>" class="btn btn-outline-primary rounded-pill">
                <i class="bi bi-telephone me-2"></i> اتصال
            </a>
            <a href="https://wa.me/<?= $whatsapp ?>" 
               class="btn btn-primary rounded-pill" 
               target="_blank"
               rel="noopener noreferrer">
               <i class="bi bi-whatsapp me-2"></i> واتساب
            </a>
        </div>
        
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Chat Section -->
<div class="card mt-4 shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-chat-dots"></i> دردشة الرحلة</h5>
    </div>
    <div class="card-body text-center">
        <a href="chat_client.php?ride_id=<?= $ride_id ?>" 
           class="btn btn-primary btn-lg w-100">
           <i class="bi bi-chat-dots-fill"></i> فتح الدردشة في صفحة منفصلة
        </a>
    </div>
</div>

<!-- Map Controls -->
<div class="card border-0 shadow-sm my-4">
    <div class="card-body">
        <h3 class="h5 mb-3 text-dark">
            <i class="bi bi-map-fill"></i> تحكم بالخريطة
        </h3>
        <div class="row g-2">
            <div class="col-6">
                <button class="btn btn-outline-primary w-100 rounded-pill" onclick="map.zoomIn()">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div class="col-6">
                <button class="btn btn-outline-primary w-100 rounded-pill" onclick="map.zoomOut()">
                    <i class="bi bi-dash-lg"></i>
                </button>
            </div>
            <div class="col-12">
                <button class="btn btn-primary w-100 rounded-pill" onclick="locateUser()">
                    <i class="bi bi-geo-alt-fill me-2"></i>موقعي الحالي
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Ride Metrics -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h3 class="h5 mb-3 text-dark">
            <i class="bi bi-speedometer2"></i> تفاصيل الرحلة
        </h3>
        <div class="row g-3">
            <div class="col-6">
                <div class="bg-light p-3 rounded text-center">
                    <div class="text-muted small">المسافة</div>
                    <div class="h4 text-primary fw-bold"><?= $metrics['distance'] ?> كم</div>
                </div>
            </div>
            <div class="col-6">
                <div class="bg-light p-3 rounded text-center">
                    <div class="text-muted small">الوقت المتوقع</div>
                    <div class="h4 text-primary fw-bold"><?= $metrics['eta'] ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Ride -->
<?php if ($currentStatus === 'requested' || $currentStatus === 'pending' || $currentStatus === 'accepted'): ?>
<form method="POST" onsubmit="return confirm('هل أنت متأكد من إلغاء الرحلة؟');" class="mb-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <button type="submit" name="cancel_ride" class="btn btn-danger w-100">
        <i class="bi bi-x-circle-fill"></i> إلغاء الرحلة
    </button>
</form>
<?php endif; ?>

<!-- Rating Form -->
<?php if ($currentStatus === 'completed'): ?>
<div class="card border-0 shadow">
    <div class="card-body">
        <h5 class="h6 mb-3 text-dark"><i class="bi bi-star-fill text-warning"></i> تقييم السائق</h5>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <div class="mb-2">
                <select name="rating" class="form-select" required>
                    <option value="">اختر التقييم</option>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>" <?= ($ride['user_rating'] == $i) ? 'selected' : '' ?>>
                            <?= str_repeat('★', $i) ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="mb-2">
                <textarea name="review" rows="2" class="form-control" placeholder="اكتب ملاحظتك هنا"><?= htmlspecialchars($ride['user_review']) ?></textarea>
            </div>
            <button type="submit" class="btn btn-success w-100">
                <i class="bi bi-check2-circle"></i> حفظ التقييم
            </button>
        </form>
    </div>
</div>
<?php endif; ?>
<!-- JS Scripts -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.min.js"></script>
<script>
    const map = L.map('map').setView([<?= $ride['pickup_lat'] ?>, <?= $ride['pickup_lng'] ?>], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const pickup = L.marker([<?= $ride['pickup_lat'] ?>, <?= $ride['pickup_lng'] ?>]).addTo(map)
        .bindPopup("نقطة الانطلاق").openPopup();

    const destination = L.marker([<?= $ride['dest_lat'] ?>, <?= $ride['dest_lng'] ?>]).addTo(map)
        .bindPopup("الوجهة");

    L.Routing.control({
        waypoints: [
            L.latLng(<?= $ride['pickup_lat'] ?>, <?= $ride['pickup_lng'] ?>),
            L.latLng(<?= $ride['dest_lat'] ?>, <?= $ride['dest_lng'] ?>)
        ],
        routeWhileDragging: false,
        draggableWaypoints: false,
        addWaypoints: false,
        show: false
    }).addTo(map);

    // Driver Live Marker
    <?php if (!empty($ride['current_lat']) && !empty($ride['current_lng'])): ?>
    const driverIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png',
        iconSize: [40, 40],
        iconAnchor: [20, 40]
    });

    const driverMarker = L.marker([<?= $ride['current_lat'] ?>, <?= $ride['current_lng'] ?>], {
        icon: driverIcon,
        className: 'driver-marker'
    }).addTo(map).bindPopup("موقع السائق");

    // Optional: Set interval to simulate live update
    setInterval(() => {
        fetch('get_driver_location.php?ride_id=<?= $ride_id ?>')
            .then(res => res.json())
            .then(data => {
                if (data && data.lat && data.lng) {
                    driverMarker.setLatLng([data.lat, data.lng]);
                }
            });
    }, 5000);
    <?php endif; ?>

    // Hide loader after map is ready
    window.addEventListener('load', () => {
        document.getElementById('loading').style.display = 'none';
    });
    // مثال باستخدام fetch لجلب التعليمات من OpenRouteService
fetch('https://api.openrouteservice.org/v2/directions/driving-car', {
  method: 'POST',
  headers: {
    'Authorization': 'YOUR_API_KEY',
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    coordinates: [
      [startLng, startLat],
      [endLng, endLat]
    ]
  })
})
.then(res => res.json())
.then(data => {
  const instructions = data.features[0].properties.segments[0].steps;
  instructions.forEach((step, index) => {
    console.log(`${index + 1}. ${step.instruction} — ${step.distance.toFixed(1)} m`);
  });
});
// عند الحصول على التعليمات من API
const stepsContainer = document.getElementById('route-steps');
instructions.forEach((step, i) => {
  const li = document.createElement('li');
  li.className = 'list-group-item';
  li.textContent = `${i + 1}. ${step.instruction} — ${(step.distance / 1000).toFixed(2)} km`;
  stepsContainer.appendChild(li);
});
// إضافة تنبيهات تفاعلية
function showToast(message, type) {
    Toastify({
        text: message,
        className: type,
        duration: 3000
    }).showToast();
}


// الاتصال بـ Socket.io
const socket = io('http://localhost:3000', {
    auth: {
        token: '<?= session_id() ?>',
        userType: 'client',
        userId: <?= $_SESSION['user_id'] ?>
    }
});

// عند تحميل الصفحة
socket.on('connect', () => {
    socket.emit('join_ride', <?= $ride_id ?>);
});

// إرسال الرسائل
function sendMessage() {
    const messageInput = document.getElementById('messageInput');
    const message = messageInput.value.trim();
    
    if (message) {
        socket.emit('send_message', {
            ride_id: <?= $ride_id ?>,
            message: message,
            sender_type: 'client',
            sender_id: <?= $_SESSION['user_id'] ?>
        });
        messageInput.value = '';
    }
}

// استقبال الرسائل
socket.on('new_message', (data) => {
    const chatContainer = document.getElementById('chatContainer');
    const isClient = data.sender_type === 'client';
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message-bubble ${isClient ? 'user-message' : 'driver-message'}`;
    messageDiv.innerHTML = `
        <div class="message-header">
            <strong>${data.sender_name}</strong>
            <span class="badge bg-${isClient ? 'info' : 'primary'}">
                ${isClient ? 'عميل' : 'سائق'}
            </span>
            <span class="text-muted small">
                ${new Date(data.timestamp).toLocaleTimeString('ar-EG')}
            </span>
        </div>
        <div class="message-content">
            ${data.message}
        </div>
    `;

    chatContainer.appendChild(messageDiv);
    chatContainer.scrollTop = chatContainer.scrollHeight;
});
// إضافة إشعارات فورية
function showNotification(message, type = 'info') {
    Toastify({
        text: message,
        className: type,
        duration: 3000
    }).showToast();
}

// استخدامها عند حدث معين
socket.on('driver_update', (data) => {
    showNotification(`تم تحديث موقع السائق`, 'success');
});

// عند إرسال رسالة 

</script>