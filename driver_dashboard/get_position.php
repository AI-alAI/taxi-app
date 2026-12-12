<?php
require '../confing.php';

$ride_id = $_GET['ride_id'];
$stmt = $conn->prepare("SELECT current_lat, current_lng FROM rides WHERE id = ?");
$stmt->execute([$ride_id]);
$position = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($position);
?>