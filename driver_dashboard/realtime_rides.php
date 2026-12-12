<?php
require_once '../confing.php';

$lat = $_GET['lat'] ?? 0;
$lng = $_GET['lng'] ?? 0;

$stmt = $conn->prepare("SELECT 
    r.*, 
    u.fullname AS user_name,
    (6371 * ACOS(
        COS(RADIANS(?)) * COS(RADIANS(r.pickup_lat)) *
        COS(RADIANS(r.pickup_lng) - RADIANS(?)) +
        SIN(RADIANS(?)) * SIN(RADIANS(r.pickup_lat))
    )) AS distance
FROM rides r
JOIN users u ON r.user_id = u.id
WHERE r.status = 'requested' AND r.driver_id IS NULL
HAVING distance < 50
ORDER BY distance ASC");

$stmt->execute([$lat, $lng, $lat]);
$rides = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($rides);
