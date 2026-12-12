<?php
include('confing.php'); // استدعاء الاتصال بقاعدة البيانات

if (isset($_GET['ride_id'])) {
    $ride_id = $_GET['ride_id'];

    $stmt = $pdo->prepare("SELECT r.status FROM rides r WHERE r.id = ?");
    $stmt->execute([$ride_id]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ride) {
        echo json_encode([
            'status' => 'success',
            'ride_status' => $ride['status']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Ride not found']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ride ID']);
}
?>
