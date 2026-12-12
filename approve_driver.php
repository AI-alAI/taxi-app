<?php
session_start();
require_once 'confing.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $driver_id = $_GET['id'];

    try {
      
        $stmt = $conn->prepare("UPDATE drivers SET status = 'approved' WHERE id = :id");
        $stmt->bindParam(':id', $driver_id, PDO::PARAM_INT);
        $stmt->execute();

    
        header("Location: admin_dashboard.php?status=approved");
        exit();
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    die("Error: No driver ID provided.");
}
?>
