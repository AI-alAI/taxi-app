<?php
require_once '../confing.php';

$ticketId = $_GET['id'];
$driverId = $_SESSION['driver_id'];

$stmt = $conn->prepare("SELECT * FROM support_tickets WHERE id = ? AND driver_id = ?");
$stmt->execute([$ticketId, $driverId]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if ($ticket) {
    $stmt = $conn->prepare("SELECT * FROM ticket_replies WHERE ticket_id = ? ORDER BY created_at ASC");
    $stmt->execute([$ticketId]);
    $ticket['replies'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($ticket);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Ticket not found']);
}
?>