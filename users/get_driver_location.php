<?php
include('confing.php'); // استدعاء الاتصال بقاعدة البيانات

if (isset($_GET['ride_id'])) {
    $ride_id = $_GET['ride_id'];

    $stmt = $pdo->prepare("SELECT d.current_lat, d.current_lng FROM rides r 
                           LEFT JOIN drivers d ON r.driver_id = d.id
                           WHERE r.id = ?");
    $stmt->execute([$ride_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($driver) {
        echo json_encode([
            'status' => 'success',
            'current_lat' => $driver['current_lat'],
            'current_lng' => $driver['current_lng']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Driver not found']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ride ID']);
}
?>
