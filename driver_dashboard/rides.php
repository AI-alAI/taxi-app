
<?php
// rides.php
ob_start();
//header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once '../confing.php'; // Fixed typo in 'config'

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start();
    header('Content-Type: application/json');
    
    try {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }

        // Validate input
        if (!isset($_POST['ride_id'], $_POST['action']) || !is_numeric($_POST['ride_id'])) {
            throw new Exception('Invalid request data');
        }

        $ride_id = (int)$_POST['ride_id'];
        $action = $_POST['action'];

        // Start transaction
        $conn->beginTransaction();

        // Get ride data with lock
        $stmt = $conn->prepare("SELECT * FROM rides WHERE id = ? FOR UPDATE");
        $stmt->execute([$ride_id]);
        $ride = $stmt->fetch();

        if (!$ride) throw new Exception('Ride not found');

        // State transitions
        $state_machine = [
            'accept' => [
                'from' => ['requested'],
                'to' => 'accepted',
                'sql' => 'SET driver_id = :driver, status = :status, created_at = NOW()'
            ],
            'start' => [
                'from' => ['accepted'],
                'to' => 'in_progress',
                'sql' => 'SET status = :status, started_at = NOW()'
            ],
            'complete' => [
                'from' => ['in_progress'],
                'to' => 'completed',
                'sql' => 'SET status = :status, completed_at = NOW()'
            ],
            'cancel' => [
                'from' => ['requested', 'accepted', 'in_progress'],
                'to' => 'canceled',
                'sql' => 'SET status = :status, canceled_at = NOW()'
            ]
        ];
        
$state_machine = [
    'accept' => [
        'from' => ['requested'],
        'to' => 'accepted',
        'sql' => 'SET driver_id = :driver, status = :status, created_at = NOW()'
    ],
    'start' => [
        'from' => ['accepted'],
        'to' => 'in_progress',
        'sql' => 'SET status = :status, started_at = NOW()'
    ],
    'complete' => [
        'from' => ['in_progress'],
        'to' => 'completed',
        'sql' => 'SET status = :status, completed_at = NOW()'
    ],
    'cancel' => [
        'from' => ['requested', 'accepted', 'in_progress'], // NEW: allowed statuses
        'to' => 'canceled',
        'sql' => 'SET status = :status, canceled_at = NOW()'
    ]
];

        if (!isset($state_machine[$action])) {
            throw new Exception('Invalid action');
        }

        $transition = $state_machine[$action];

        if (!in_array($ride['status'], $transition['from'])) {
            throw new Exception('Invalid status transition');
        }

        // Update ride
        $sql = "UPDATE rides {$transition['sql']} WHERE id = :id";
        $stmt = $conn->prepare($sql);
        
        $params = [':status' => $transition['to'], ':id' => $ride_id];
        if ($action === 'accept') $params[':driver'] = $_SESSION['driver_id'];
        
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            throw new Exception('No changes made');
        }

        // Update driver position on completion
        if ($action === 'complete') {
            $stmt = $conn->prepare("UPDATE drivers 
                                  SET current_lat = :lat, current_lng = :lng
                                  WHERE id = :id");
            $stmt->execute([
                ':lat' => $ride['dest_lat'],
                ':lng' => $ride['dest_lng'],
                ':id' => $_SESSION['driver_id']
            ]);
        }

        $conn->commit();
        
        // Return response
        echo json_encode([
            'success' => true,
            'new_status' => $transition['to'],
            'new_status_badge' => get_status_badge($transition['to'])
        ]);

    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'error_code' => $e->getCode(),
            'debug' => [
                'driver_id' => $_SESSION['driver_id'] ?? 'not_set',
                'post_data' => $_POST
            ]
        ]);
    }
    
    ob_end_flush();
    exit();
}

// Fetch last 10 active rides
try {
    $query = "SELECT 
        r.id AS ride_id,
        r.pickup_location,
        r.destination,
        r.fare,
        r.status AS ride_status,
        r.created_at AS ride_created,
        TIMESTAMPDIFF(MINUTE, r.created_at, NOW()) AS minutes_since_request,
        r.pickup_lat,
        r.pickup_lng,
        r.dest_lat,
        r.dest_lng,
        u.fullname AS user_name,
        u.phone AS user_phone,
        d.car_model,
        d.car_plate
    FROM rides r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN drivers d ON r.driver_id = d.id
    WHERE 
        (r.driver_id = :driver_id OR r.driver_id IS NULL)
        AND r.status IN ('requested', 'accepted', 'in_progress')
    ORDER BY 
        r.created_at DESC
    LIMIT 10";

    $stmt = $conn->prepare($query);
    $stmt->execute([':driver_id' => $_SESSION['driver_id']]);
    $rides = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching rides: " . $e->getMessage());
}

function get_status_badge($status) {
    $status_config = [
        'requested' => ['icon' => '🕒', 'class' => 'warning', 'label' => 'بانتظار القبول'],
        'accepted' => ['icon' => '✅', 'class' => 'primary', 'label' => 'مقبوضة'],
        'in_progress' => ['icon' => '🚕', 'class' => 'info', 'label' => 'جارية'],
        'completed' => ['icon' => '🏁', 'class' => 'success', 'label' => 'مكتملة'],
        'canceled' => ['icon' => '❌', 'class' => 'danger', 'label' => 'ملغية']
    ];
    
    $config = $status_config[$status] ?? ['icon' => '', 'class' => 'secondary', 'label' => $status];

    return sprintf(
        '<span class="badge bg-%s">%s %s</span>',
        $config['class'],
        $config['icon'],
        $config['label']
    );
}

function renderChat($rideId) {
    global $conn;
    $chat_stmt = $conn->prepare("
        SELECT m.*, u.fullname 
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.ride_id = ?
        ORDER BY m.timestamp ASC
    ");
    $chat_stmt->execute([$rideId]);
    $chats = $chat_stmt->fetchAll();
    
    $html = '<div class="chat-container" id="chatContainer_'.$rideId.'">';
    foreach ($chats as $chat) {
        $isDriver = ($chat['sender_type'] === 'driver');
        $html .= '
        <div class="message '.($isDriver ? 'driver' : 'client').'">
            <div class="avatar">'.mb_substr($chat['fullname'], 0, 1).'</div>
            <div class="content">
                <p>'.htmlspecialchars($chat['message']).'</p>
                <span class="time">'.date('H:i', strtotime($chat['timestamp'])).'</span>
            </div>
        </div>';
    }
    $html .= '
        <div class="input-group mt-3">
            <input type="text" id="messageInput_'.$rideId.'" class="form-control" placeholder="اكتب رسالتك...">
            <button class="btn btn-primary" onclick="sendMessage('.$rideId.')">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>';
    return $html;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة السائق - الطلبات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/openlayers/openlayers.github.io@master/en/v6.5.0/css/ol.css">
   <style>
    /* Updated CSS */
    body {
        background-color: #f8f9fa;
        font-family: 'Tajawal', sans-serif;
    }

    .ride-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background: linear-gradient(145deg, #ffffff, #f8f9fa);
    }

    .ride-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
    }

    .card-header {
        background: #007bff;
        color: white;
        border-radius: 15px 15px 0 0 !important;
        padding: 1.2rem;
    }

    .card-title {
        font-weight: 700;
        font-size: 1.4rem;
    }

    .badge {
        font-size: 0.9rem;
        padding: 0.7rem 1rem;
        border-radius: 25px;
        font-weight: 500;
        letter-spacing: 0.5px;
    }

    .bg-primary {
        background-color: #2a5afd !important;
    }

    .bg-success {
        background-color: #00c853 !important;
    }

    .bg-danger {
        background-color: #ff5252 !important;
    }

    .map-container {
        height: 250px;
        border-radius: 12px;
        overflow: hidden;
        position: relative;
        border: 2px solid #e0e0e0;
    }

    .route-btn {
        position: absolute;
        bottom: 15px;
        left: 15px;
        z-index: 1000;
        padding: 8px 15px;
        border-radius: 25px;
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(5px);
        border: 1px solid rgba(0, 0, 0, 0.1);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .action-buttons .btn {
        padding: 12px 20px;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-success {
        background: #00c853;
        border-color: #00c853;
    }

    .btn-danger {
        background: #ff5252;
        border-color: #ff5252;
    }

    .btn-primary {
        background: #2a5afd;
        border-color: #2a5afd;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .communication-buttons .btn {
        border-radius: 10px;
        padding: 10px 15px;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        background: #007bff;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-weight: 600;
    }

    .status-badge {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 15px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(5px);
    }

    .price-tag {
        background: #4CAF50;
        color: white;
        padding: 6px 15px;
        border-radius: 20px;
        font-weight: 600;
    }

    .time-badge {
        background: #607D8B;
        color: white;
        padding: 6px 15px;
        border-radius: 20px;
        font-weight: 500;
    }

    .divider {
        border-top: 2px dashed #eee;
        margin: 1.5rem 0;
    }

    .chat-container {
        border: 2px solid #e0e0e0;
        border-radius: 15px;
        background: white;
    }

    .message .avatar {
        width: 40px;
        height: 40px;
        font-size: 1.1rem;
    }
</style>

</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h4">الطلبات النشطة</h1>
                    <div class="btn-group">
                        <a href="?online_status=1" class="btn btn-success btn-sm <?= $driver['is_online'] ? 'active' : '' ?>">
                            <i class="fas fa-signal"></i> متصل
                        </a>
                        <a href="?online_status=0" class="btn btn-danger btn-sm <?= !$driver['is_online'] ? 'active' : '' ?>">
                            <i class="fas fa-signal-slash"></i> غير متصل
                        </a>
                    </div>
                </div>

               
<!-- Updated HTML Structure -->
<div class="row">
    <?php foreach ($rides as $ride): ?>
    <div class="col-md-6 mb-4">
        <div class="ride-card card" id="ride-<?= $ride['ride_id'] ?>">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="user-avatar">
                        <?= mb_substr($ride['user_name'], 0, 1) ?>
                    </div>
                    <h5 class="card-title mb-0">رحلة #<?= $ride['ride_id'] ?></h5>
                </div>
                <?= get_status_badge($ride['ride_status']) ?>
            </div>
            
                            
                            <div class="card-body">
                                <!-- Map Container -->
                                <div class="map-container mb-3" 
                                    id="map-<?= $ride['ride_id'] ?>"
                                    data-pickup-lat="<?= $ride['pickup_lat'] ?>" 
                                    data-pickup-lng="<?= $ride['pickup_lng'] ?>"
                                    data-dest-lat="<?= $ride['dest_lat'] ?>" 
                                    data-dest-lng="<?= $ride['dest_lng'] ?>">
                                    <a href="route.php?ride_id=<?= $ride['ride_id'] ?>" 
                                       class="btn btn-sm btn-primary route-btn">
                                        <i class="fas fa-route"></i> عرض المسار
                                    </a>
                                </div>
                                
                                <!-- Ride Details -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex flex-column gap-2">
                            <div class="d-flex align-items-center gap-2 text-primary">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?= $ride['pickup_location'] ?></span>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-success">
                                <i class="fas fa-flag-checkered"></i>
                                <span><?= $ride['destination'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="divider"></div>

                <!-- User Info -->
         
<!-- Inside the User Info section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-user text-muted"></i>
                <span><?= $ride['user_name'] ?></span>
            </div>
            <div>
                <a href="tel:<?= $ride['user_phone'] ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-phone"></i>
                </a>
                <!-- Add this button for chat -->
                <a href="chat_driver.php?ride_id=<?= $ride['ride_id'] ?>" 
                   class="btn btn-sm btn-outline-primary ms-2">
                    <i class="fas fa-comments"></i>
                </a>
            </div>
        </div>
    </div>
</div>
                <!-- Status Badges -->
                <div class="d-flex justify-content-between mb-4">
                    <div class="price-tag">
                        <i class="fas fa-coins"></i>
                        <?= $ride['fare'] ?> ر.س
                    </div>
                    <div class="time-badge">
                        <i class="fas fa-clock"></i>
                        منذ <?= $ride['minutes_since_request'] ?> دقيقة
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons d-grid gap-3">
                    <?php if ($ride['ride_status'] === 'requested'): ?>
                    <button class="btn btn-success" onclick="handleRideAction(<?= $ride['ride_id'] ?>, 'accept')">
                        <i class="fas fa-check-circle"></i>
                        قبول الرحلة
                    </button>
                    <?php endif; ?>

                    <?php if (in_array($ride['ride_status'], ['requested', 'accepted', 'in_progress'])): ?>
                    <button class="btn btn-danger" 
                            onclick="handleRideAction(<?= $ride['ride_id'] ?>, 'cancel')"
                            data-bs-toggle="tooltip" 
                            title="يمكنك الإلغاء حتى بدء الرحلة">
                        <i class="fas fa-times-circle"></i>
                        إلغاء الرحلة
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/gh/openlayers/openlayers.github.io@master/en/v6.5.0/build/ol.js"></script>
    <script>
        // Initialize maps with routes
        document.querySelectorAll('.map-container').forEach(container => {
            const pickupLat = parseFloat(container.dataset.pickupLat);
            const pickupLng = parseFloat(container.dataset.pickupLng);
            const destLat = parseFloat(container.dataset.destLat);
            const destLng = parseFloat(container.dataset.destLng);

            // Convert coordinates to OpenLayers format (longitude, latitude)
            const pickupCoords = ol.proj.fromLonLat([pickupLng, pickupLat]);
            const destCoords = ol.proj.fromLonLat([destLng, destLat]);

            // Create route line
            const routeLine = new ol.geom.LineString([pickupCoords, destCoords]);
            
            // Create vector source with features
            const vectorSource = new ol.source.Vector({
                features: [
                    new ol.Feature({
                        geometry: new ol.geom.Point(pickupCoords),
                        name: 'Pickup'
                    }),
                    new ol.Feature({
                        geometry: new ol.geom.Point(destCoords),
                        name: 'Destination'
                    }),
                    new ol.Feature({
                        geometry: routeLine
                    })
                ]
            });

            // Create vector layer
            const vectorLayer = new ol.layer.Vector({
                source: vectorSource,
                style: new ol.style.Style({
                    image: new ol.style.Circle({
                        radius: 7,
                        fill: new ol.style.Fill({color: '#007bff'}),
                        stroke: new ol.style.Stroke({
                            color: '#fff', 
                            width: 2
                        })
                    }),
                    stroke: new ol.style.Stroke({
                        color: '#ff5722',
                        width: 3
                    })
                })
            });

            // Create map
            const map = new ol.Map({
                target: container.id,
                layers: [
                    new ol.layer.Tile({
                        source: new ol.source.OSM()
                    }),
                    vectorLayer
                ],
                view: new ol.View({
                    center: ol.extent.getCenter(routeLine.getExtent()),
                    zoom: 12
                })
            });

            // Fit view to route
            map.getView().fit(routeLine.getExtent(), {
                padding: [50, 50, 50, 50]
            });
        });

        
async function handleRideAction(rideId, action) {
    try {
        const formData = new FormData();
        formData.append('ride_id', rideId);
        formData.append('action', action);
        formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

        const response = await fetch('', {
            method: 'POST',
            headers: {
                'Accept': 'application/json'
            },
            body: formData
        });
        
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            throw new Error(`Invalid response: ${text.substring(0, 100)}`);
        }
        
        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.message || `HTTP error! status: ${response.status}`);
        }
        
        if (result.success) {
            // Update the status badge
            const badge = document.querySelector(`#ride-${rideId} .badge`);
            if (badge) {
                badge.innerHTML = result.new_status_badge;
            }
            // Reload to update other elements (optional)
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('حدث خطأ: ' + error.message);
    }
}

async function handleRideAction(rideId, action) {
    try {
        const formData = new FormData();
        formData.append('ride_id', rideId);
        formData.append('action', action);
        formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

        const response = await fetch('', {
            method: 'POST',
            headers: {
                'Accept': 'application/json'
            },
            body: formData
        });
        
        const contentType = response.headers.get('content-type');
        if (!contentType?.includes('application/json')) {
            const text = await response.text();
            throw new Error(`استجابة غير صالحة: ${text.substring(0, 100)}`);
        }
        
        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.message || `خطأ في الخادم: ${response.status}`);
        }
        
        if (result.success) {
            // تحديث البادج
            const badge = document.querySelector(`#ride-${rideId} .badge`);
            if (badge) {
                badge.innerHTML = result.new_status_badge;
            }
            
            // إعادة تحميل الصفحة بعد ثانية
            setTimeout(() => {
                window.location.reload();
            }, 1000);
            if (action === 'cancel' && !confirm('هل أنت متأكد من إلغاء هذه الرحلة؟ لا يمكن التراجع عن هذا الإجراء.')) {
            return;
        }

        const formData = new FormData();
        formData.append('ride_id', rideId);
        formData.append('action', action);
        formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

   
        } else {
            alert('خطأ: ' + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('حدث خطأ: ' + error.message);
    }
}
            // تحديث واجهة 
// دالة مساعدة لتحديث الحالة
function getStatusBadge(status) {
    const statusConfig = {
        requested: ['🕒', 'warning', 'بانتظار القبول'],
        accepted: ['✅', 'primary', 'مقبوضة'],
        in_progress: ['🚕', 'info', 'جارية'],
        completed: ['🏁', 'success', 'مكتملة'],
        canceled: ['❌', 'danger', 'ملغية']
    };
    
    const [icon, cls, label] = statusConfig[status] || ['❓', 'secondary', status];
    return `<span class="badge bg-${cls}">${icon} ${label}</span>`;
}
   
        // Chat functionality
        async function sendMessage(rideId) {
            const input = document.getElementById(`messageInput_${rideId}`);
            const message = input.value.trim();
            
            if (message) {
                const formData = new FormData();
                formData.append('ride_id', rideId);
                formData.append('message', message);
                formData.append('sender_type', 'driver');
                formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

                try {
                    await fetch('send_message.php', {
                        method: 'POST',
                        body: formData
                    });
                    input.value = '';
                    location.reload();
                } catch (error) {
                    console.error('Error sending message:', error);
                }
            }
        }
    </script>
</body>
</html>