rack_ride.php
declare(strict_types=1);
session_start();

require '../confing.php';


// أعلى الملف
$chats = $chats ?? [];

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate ride ID
$ride_id = filter_input(INPUT_GET, 'ride_id', FILTER_VALIDATE_INT) ?? 0;

try {
    // Process actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // CSRF validation
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new Exception('Invalid request');
        }
try {
    $chat_stmt = $conn->prepare("
        SELECT 
            m.*,
            CASE 
                WHEN m.sender_type = 'client' THEN u.fullname
                ELSE du.fullname 
            END AS sender_name
        FROM messages m
        LEFT JOIN users u 
            ON m.sender_type = 'client' AND m.sender_id = u.id
        LEFT JOIN drivers d 
            ON m.sender_type = 'driver' AND m.sender_id = d.id
        LEFT JOIN users du 
            ON d.user_id = du.id
        WHERE m.ride_id = ?
        ORDER BY m.timestamp ASC
    ");
    
    if (!$chat_stmt->execute([$ride_id])) {
        throw new Exception('فشل في جلب الرسائل');
    }
    
    $chats = $chat_stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    
} catch (PDOException $e) {
    error_log("خطأ في قاعدة البيانات: " . $e->getMessage());
    $chats = [];
}
        // Cancel ride
        if (isset($_POST['cancel_ride'])) {
            $stmt = $conn->prepare("UPDATE rides SET status = 'cancelled' WHERE id = ? AND user_id = ?");
            $stmt->execute([$ride_id, $_SESSION['user_id']]);
            header("Location: ".filter_var($_SERVER['REQUEST_URI'], FILTER_SANITIZE_URL));
            exit();
        }

        // Handle rating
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

    // Fetch ride details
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

    // Validate ride existence and permissions
    if (!$ride) throw new Exception("Ride not found");
    if ($ride['status'] === 'cancelled') throw new Exception("Ride was cancelled");
    if ($ride['user_id'] != $_SESSION['user_id'] && ($ride['driver_id'] ?? null) != $_SESSION['user_id']) {
        throw new Exception("Access denied");
    }

    // Calculate metrics
    function calculateMetrics(float $lat1, float $lon1, float $lat2, float $lon2): array {
        $R = 6371; // Earth radius in km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $R * $c;
        $eta = round(($distance / 40) * 60); // Assuming 40 km/h average speed
        
        return [
            'distance' => number_format($distance, 1),
            'eta' => sprintf('%02dh %02dm', floor($eta/60), $eta%60)
        ];
    }

    $metrics = calculateMetrics(
        (float)$ride['pickup_lat'],
        (float)$ride['pickup_lng'],
        (float)$ride['dest_lat'],
        (float)$ride['dest_lng']
    );

    // Status configuration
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
    error_log($e->getMessage());
    die("<div class='alert alert-danger m-4'>Error: {$e->getMessage()}</div>");
}
$sampleMessages = [
    ['message' => 'مرحباً!', 'sender_type' => 'client'],
    ['message' => 'أهلاً بك!', 'sender_type' => 'driver']
];
$chats = $sampleMessages; 
?>