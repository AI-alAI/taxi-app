<?php
require_once '../confing.php';
header('Content-Type: application/json');

try {
    $stmt = $conn->query("
        SELECT COUNT(*) AS total 
        FROM rides 
        WHERE status IN ('pending', 'requested') 
        AND driver_id IS NULL
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['new_rides' => $result['total']]);
} catch (PDOException $e) {
    echo json_encode(['new_rides' => 0]);
}
