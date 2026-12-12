<?php
include('confing.php'); // استدعاء الاتصال بقاعدة البيانات

if (isset($_POST['ride_id']) && isset($_POST['user_id']) && isset($_POST['rating'])) {
    $ride_id = $_POST['ride_id'];
    $user_id = $_POST['user_id'];
    $rating = $_POST['rating'];

    // تأكد من أن الراكب هو من يرسل التقييم
    $stmt = $pdo->prepare("SELECT * FROM rides WHERE id = ? AND user_id = ?");
    $stmt->execute([$ride_id, $user_id]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ride) {
        // إدخال التقييم في جدول التقييمات
        $stmt = $pdo->prepare("INSERT INTO ratings (ride_id, user_id, rating) VALUES (?, ?, ?)");
        $stmt->execute([$ride_id, $user_id, $rating]);

        echo json_encode(['status' => 'success', 'message' => 'Rating submitted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Ride not found or unauthorized']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
}
?>
