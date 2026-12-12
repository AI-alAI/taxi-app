<?php
session_start();
require '../confing.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['status' => 'error', 'message' => 'غير مصرح']));
}

try {
    $stmt = $conn->prepare("
        UPDATE rides 
        SET status = 'canceled', canceled_at = NOW() 
        WHERE user_id = ? AND status IN ('pending', 'accepted')
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    
    $stmt->execute([$_SESSION['user_id']]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'لا يوجد رحلة قابلة للإلغاء']);
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['status' => 'error']);
}
?>