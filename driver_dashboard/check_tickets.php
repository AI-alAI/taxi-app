<?php
session_start();
require_once '../confing.php';

$lastUpdate = $_GET['lastUpdate'] ?? date('Y-m-d H:i:s');
$driver_id = $_SESSION['driver_id'];

$stmt = $conn->prepare("SELECT COUNT(*) FROM support_tickets 
                       WHERE driver_id = ? AND updated_at > ?");
$stmt->execute([$driver_id, $lastUpdate]);
$count = $stmt->fetchColumn();

echo json_encode(['updated' => $count > 0]);
?>