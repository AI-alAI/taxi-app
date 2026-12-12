<?php
session_start();
require 'confing.php';

// Check if the user is logged in (driver should be logged in)
if (!isset($_SESSION['user_id'])) {
    header("Location: driver_login.php");
    exit();
}

// Get the ride ID from the URL parameter
if (!isset($_GET['ride_id']) || empty($_GET['ride_id'])) {
    die("Ride ID is missing.");
}

$ride_id = $_GET['ride_id'];

// Fetch the ride details based on the ride ID and driver ID
$driver_id = $_SESSION['user_id'];  // Assuming the driver is logged in and we can fetch their user ID from the session
$stmt = $conn->prepare("SELECT * FROM rides WHERE id = ? AND driver_id = ?");  // Changed 'ride_id' to 'id'
$stmt->execute([$ride_id, $driver_id]);
$ride = $stmt->fetch(PDO::FETCH_ASSOC);

// If no ride found or ride is not assigned to the current driver
if (!$ride) {
    die("This ride is not assigned to you or does not exist.");
}

// If the ride status is already confirmed or completed, don't allow confirmation
if ($ride['status'] == 'confirmed' || $ride['status'] == 'completed') {
    die("This ride has already been confirmed or completed.");
}

// Update the ride status to 'confirmed'
$stmt = $conn->prepare("UPDATE rides SET status = 'confirmed', confirmed_at = NOW() WHERE id = ?");  // Changed 'ride_id' to 'id'
$stmt->execute([$ride_id]);

// Send notification to the passenger and driver (you can customize this)
$passenger_id = $ride['passenger_id'];
$stmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) 
                        VALUES (?, ?, NOW())");
$stmt->execute([$passenger_id, "تم تأكيد حجزك للرحلة. السائق في طريقه إليك."]);

// Notify the driver
$stmt->execute([$driver_id, "لقد قمت بتأكيد الحجز للرحلة. توجه إلى الراكب."]);

// Redirect to the driver dashboard with a success message
header("Location: driver_dashboard.php?success=تم تأكيد الحجز بنجاح.");
exit();
?>
