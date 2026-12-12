<?php
session_start();
require_once '../confing.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ride_id'])) {
    $ride_id = intval($_POST['ride_id']);

    try {
        $stmt = $conn->prepare("UPDATE rides SET status = 'accepted' WHERE id = :ride_id");
        $stmt->bindParam(':ride_id', $ride_id, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Ride accepted']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to accept ride']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
