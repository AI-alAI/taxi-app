<?php
session_start();
require_once '../confing.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id        = $_SESSION['user_id'];
    $pickup_lat     = $_POST['pickup_lat'];
    $pickup_lng     = $_POST['pickup_lng'];
    $dest_lat       = $_POST['dest_lat'];
    $dest_lng       = $_POST['dest_lng'];
    $pickup_location = $_POST['pickup_location'];
    $destination     = $_POST['destination'];
    $dropoff_location = $destination; // ✅ الحل
    $ride_date      = $_POST['ride_date'];
    $ride_time      = $_POST['ride_time'];
    $payment_method = $_POST['payment_method'];
    $status         = 'requested';
    $created_at     = date('Y-m-d H:i:s');

    try {
        $stmt = $conn->prepare("
            INSERT INTO rides (
                user_id,
                pickup_location,
                destination,
                dropoff_location,
                pickup_lat,
                pickup_lng,
                dest_lat,
                dest_lng,
                ride_date,
                ride_time,
                payment_method,
                status,
                created_at
            ) VALUES (
                :user_id,
                :pickup_location,
                :destination,
                :dropoff_location,
                :pickup_lat,
                :pickup_lng,
                :dest_lat,
                :dest_lng,
                :ride_date,
                :ride_time,
                :payment_method,
                :status,
                :created_at
            )
        ");

        $stmt->execute([
            ':user_id'         => $user_id,
            ':pickup_location' => $pickup_location,
            ':destination'     => $destination,
            ':dropoff_location'=> $dropoff_location,
            ':pickup_lat'      => $pickup_lat,
            ':pickup_lng'      => $pickup_lng,
            ':dest_lat'        => $dest_lat,
            ':dest_lng'        => $dest_lng,
            ':ride_date'       => $ride_date,
            ':ride_time'       => $ride_time,
            ':payment_method'  => $payment_method,
            ':status'          => $status,
            ':created_at'      => $created_at
        ]);

        $ride_id = $conn->lastInsertId();
        header("Location: track_ride.php?ride_id=" . $ride_id);
        exit();

    } catch (PDOException $e) {
        echo "خطأ في تنفيذ الحجز: " . $e->getMessage();
    }
} else {
    echo "طلب غير صالح.";
}
?>
