<?php
header('Content-Type: application/json');
require_once '../confing.php';

// تفعيل تقارير الأخطاء
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// طريقة استقبال البيانات (GET/POST)
$data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// 1. التحقق من البيانات المدخلة
if (
    empty($data['pickup_lat']) || 
    empty($data['pickup_lng']) || 
    !is_numeric($data['pickup_lat']) || 
    !is_numeric($data['pickup_lng'])
) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'الإحداثيات المطلوبة غير صالحة أو مفقودة'
    ]);
    exit;
}

// 2. استخراج البيانات
$user_lat = (float)$data['pickup_lat'];
$user_lng = (float)$data['pickup_lng'];
$max_distance = 20; // الحد الأقصى للمسافة بالكيلومترات

try {
    // 3. استعلام قاعدة البيانات (Haversine formula)
    $query = "
        SELECT 
            d.id,
            u.fullname,
            d.car_model,
            d.current_lat,
            d.current_lng,
            (6371 * ACOS(
                COS(RADIANS(:user_lat)) *
                COS(RADIANS(d.current_lat)) *
                COS(RADIANS(d.current_lng) - RADIANS(:user_lng)) +
                SIN(RADIANS(:user_lat)) *
                SIN(RADIANS(d.current_lat))
            )) AS distance
        FROM drivers d
        JOIN users u ON d.user_id = u.id
        WHERE 
            d.is_online = 1 AND
            d.status = 'approved'
        HAVING distance < :max_distance
        ORDER BY distance ASC
        LIMIT 1
    ";

    $stmt = $conn->prepare($query);
    $stmt->execute([
        ':user_lat' => $user_lat,
        ':user_lng' => $user_lng,
        ':max_distance' => $max_distance
    ]);

    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    // 4. إرجاع النتيجة
    if ($driver) {
        echo json_encode([
            'status' => 'success',
            'driver' => [
                'id' => $driver['id'],
                'name' => $driver['fullname'],
                'car' => $driver['car_model'],
                'distance' => round($driver['distance'], 2) . ' كم'
            ]
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'لا يوجد سائقين متاحين في نطاقك'
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'خطأ في الخادم: ' . $e->getMessage()
    ]);
}
?>