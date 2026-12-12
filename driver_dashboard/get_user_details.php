<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// ==================== الأمان الأساسي ====================
ini_set('display_errors', 0);
error_reporting(0);

// ==================== اتصال قاعدة البيانات ====================
require_once  '../confing.php';

// ==================== مصادقة السائق ====================


if (!isset($_SESSION['driver_id']) || !isset($_SESSION['driver_token'])) {
    http_response_code(401);
    die(json_encode([
        'status' => 'error',
        'message' => 'غير مصرح بالدخول'
    ]));
}

// ==================== معالجة الطلب ====================
try {
    // التحقق من طريقة الطلب
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('طريقة غير مسموحة', 405);
    }

    // فك تشفير البيانات الواردة
    $data = json_decode(file_get_contents('php://input'), true);

    // التحقق من وجود البيانات الأساسية
    if (empty($data['ride_id']) ){
        throw new Exception('معرّف الرحلة مطلوب', 400);
    }

    // ==================== الاستعلام الآمن ====================
    $query = "
        SELECT 
            u.id AS user_id,
            u.first_name,
            u.last_name,
            u.phone,
            u.rating,
            u.profile_picture,
            u.verified,
            COUNT(r.id) AS total_rides,
            r.pickup_location,
            r.dropoff_location,
            r.estimated_fare
        FROM rides r
        INNER JOIN users u ON r.user_id = u.id
        LEFT JOIN rides_history rh ON u.id = rh.user_id
        WHERE 
            r.id = ?
            AND r.driver_id = ?
            AND r.status = 'active'
        GROUP BY u.id
        LIMIT 1
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $data['ride_id'], $_SESSION['driver_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('لم يتم العثور على بيانات', 404);
    }

    $userData = $result->fetch_assoc();

    // ==================== تنسيق البيانات الحساسة ====================
    $response = [
        'status' => 'success',
        'data' => [
            'user' => [
                'id' => $userData['user_id'],
                'full_name' => $userData['first_name'] . ' ' . $userData['last_name'],
                'phone' => substr($userData['phone'], 0, 3) . '****' . substr($userData['phone'], -3),
                'rating' => (float) number_format($userData['rating'], 1),
                'profile_picture' => $userData['profile_picture'],
                'verified' => (bool) $userData['verified'],
                'total_rides' => (int) $userData['total_rides']
            ],
            'trip_details' => [
                'pickup' => $userData['pickup_location'],
                'dropoff' => $userData['dropoff_location'],
                'fare' => number_format($userData['estimated_fare'], 2)
            ]
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}