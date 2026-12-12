<?php
// accept_rides.php
require_once '../confing.php';
header('Content-Type: application/json');

session_start();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('طريقة الطلب غير مسموحة', 405);
    }

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        throw new Exception('رمز الأمان غير صالح', 403);
    }

    $required_fields = ['ride_id', 'action'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field])) {
            throw new Exception("الحقل $field مطلوب", 400);
        }
    }

    $ride_id = (int)$_POST['ride_id'];
    $action = $_POST['action'];
    $driver_id = $_SESSION['driver_id'];

    $conn->beginTransaction();

    // الحصول على بيانات الرحلة مع قفل السجل
    $stmt = $conn->prepare("SELECT * FROM rides WHERE id = ? FOR UPDATE");
    $stmt->execute([$ride_id]);
    $ride = $stmt->fetch();

    if (!$ride) throw new Exception('الرحلة غير موجودة', 404);

    switch ($action) {
        case 'accept':
            if ($ride['status'] !== 'requested') {
                throw new Exception('لا يمكن قبول هذه الرحلة', 400);
            }
            $stmt = $conn->prepare("UPDATE rides 
                                   SET driver_id = ?, status = 'accepted', accepted_at = NOW() 
                                   WHERE id = ?");
            $stmt->execute([$driver_id, $ride_id]);
            break;

        case 'cancel':
            if (!in_array($ride['status'], ['requested', 'accepted', 'in_progress'])) {
                throw new Exception('لا يمكن إلغاء هذه الرحلة', 400);
            }
            $stmt = $conn->prepare("UPDATE rides 
                                   SET status = 'canceled', canceled_at = NOW() 
                                   WHERE id = ? AND driver_id = ?");
            $stmt->execute([$ride_id, $driver_id]);
            break;

        default:
            throw new Exception('إجراء غير معروف', 400);
    }

    if ($stmt->rowCount() === 0) {
        throw new Exception('لم يتم إجراء أي تغيير', 400);
    }

    $conn->commit();
    
    echo json_encode([
        'status' => 'success',
        'new_status' => $action === 'accept' ? 'accepted' : 'canceled'
    ]);

} catch (Exception $e) {
    $conn->rollBack();
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'error_code' => $e->getCode()
    ]);
}