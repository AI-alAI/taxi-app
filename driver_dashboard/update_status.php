<?php
session_start();
require '../confing.php';

if (!isset($_SESSION['driver_id'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

header('Content-Type: application/json');

try {
    // التحقق من CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        throw new Exception('رمز الحماية غير صالح');
    }

    $ride_id = (int)($_POST['ride_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // تحديد الحالة الجديدة بناء على الإجراء
    $new_status = match($action) {
        'accept' => 'accepted',
        'start' => 'in-progress',
        'complete' => 'completed',
        'cancel' => 'canceled',
        default => throw new Exception('إجراء غير معروف')
    };

    // التحقق من الحالة الحالية
    $stmt = $conn->prepare("SELECT status FROM rides WHERE id = ?");
    $stmt->execute([$ride_id]);
    $current_status = $stmt->fetchColumn();

    // التحقق من التغيرات المسموحة
    $allowed_transitions = [
        'accept' => ['from' => 'requested', 'to' => 'accepted'],
        'start' => ['from' => 'accepted', 'to' => 'in-progress'],
        'complete' => ['from' => 'in-progress', 'to' => 'completed'],
        'cancel' => ['from' => ['requested','accepted','in-progress'], 'to' => 'canceled']
    ];

    if (!in_array($current_status, (array)$allowed_transitions[$action]['from'])) {
        throw new Exception('لا يمكن تنفيذ الإجراء في الحالة الحالية');
    }

    // تحديث الحالة مع الطابع الزمني
    $sql = "UPDATE rides SET 
            status = ?,
            driver_id = ?,
            " . ($action === 'start' ? 'started_at = NOW(),' : '') . "
            " . ($action === 'complete' ? 'completed_at = NOW(),' : '') . "
            updated_at = NOW()
            WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $params = [
        $new_status,
        $_SESSION['driver_id'],
        $ride_id
    ];

    $stmt->execute($params);

    echo json_encode([
        'success' => $stmt->rowCount() > 0,
        'message' => 'تم التحديث بنجاح'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}