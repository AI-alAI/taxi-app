<?php
require '../confing.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ride_id'], $_SESSION['user_id'])) {
    $ride_id = $_POST['ride_id'];
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("UPDATE rides SET status = 'canceled' WHERE id = ? AND user_id = ? AND status IN ('requested','pending')");
    $stmt->execute([$ride_id, $user_id]);

    echo $stmt->rowCount() > 0 ? "تم إلغاء الرحلة بنجاح." : "تعذر إلغاء الرحلة.";
}
