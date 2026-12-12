<?php
session_start();
require_once '../confing.php';

$data = json_decode(file_get_contents('php://input'), true);

try {
    $stmt = $conn->prepare("INSERT INTO ticket_replies (ticket_id, sender, message) VALUES (?, 'driver', ?)");
    $stmt->execute([$data['ticket_id'], $data['message']]);
    
    $conn->prepare("UPDATE support_tickets SET status = 'in_progress' WHERE id = ?")->execute([$data['ticket_id']]);
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>