
<?php
session_start();
require_once '../confing.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ride_id'])) {
    $ride_id = intval($_POST['ride_id']);

    $stmt = $conn->prepare("UPDATE rides SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $ride_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Ride rejected']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to reject ride']);
    }

    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$conn->close();
