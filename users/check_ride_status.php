<?php
session_start();
require '../confing.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['status' => 'error', 'message' => 'غير مصرح']));
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("
        SELECT r.*, d.fullname, d.phone 
        FROM rides r
        LEFT JOIN drivers d ON r.driver_id = d.id
        WHERE r.user_id = ?
        ORDER BY r.created_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([$user_id]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ride) {
        echo json_encode([
            'status' => 'success',
            'ride_status' => $ride['status'],
            'driver' => [
                'name' => $ride['fullname'],
                'phone' => $ride['phone'],
                'car' => $ride['car_model']
            ]
        ]);
    } else {
        echo json_encode(['status' => 'pending']);
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['status' => 'error']);
}
?>