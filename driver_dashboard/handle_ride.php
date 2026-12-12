<?php
session_start();
require_once '../confing.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        $conn->beginTransaction();
        
        if ($data['action'] === 'accept') {
            $stmt = $conn->prepare("UPDATE rides 
                                  SET status = 'accepted', 
                                      driver_id = ?,
                                      accepted_at = NOW()
                                  WHERE id = ? AND status = 'requested'");
            $stmt->execute($data['driver_id'], $data['ride_id']);

            $conn->prepare("UPDATE drivers 
                          SET current_ride = ?, 
                              is_online = 0 
                          WHERE id = ?")
                 ->execute($data['ride_id'], $data['driver_id']);
        }
        elseif ($data['action'] === 'decline') {
            $conn->prepare("UPDATE rides SET status = 'canceled' WHERE id = ?")
                 ->execute([$data['ride_id']]);
        }

        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}