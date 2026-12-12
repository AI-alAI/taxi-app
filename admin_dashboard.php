<?php
session_start();
require_once 'confing.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
try {


$stmt = $conn->prepare("SELECT * FROM drivers WHERE status = 'pending'");
$stmt->execute();
$drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Manage Drivers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h1 class="text-center">Manage Drivers</h1>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User ID</th>
                    <th>License Number</th>
                    <th>Car Model</th>
                    <th>Car Plate</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($drivers as $driver): ?>
                    <tr>
                        <td><?php echo $driver['id']; ?></td>
                        <td><?php echo $driver['user_id']; ?></td>
                        <td><?php echo $driver['license_number']; ?></td>
                        <td><?php echo $driver['car_model']; ?></td>
                        <td><?php echo $driver['car_plate']; ?></td>
                        <td><?php echo ucfirst($driver['status']); ?></td>
                        <td>
                            <a href="approve_driver.php?id=<?php echo $driver['id']; ?>" class="btn btn-success">Approve</a>
                            <a href="reject_driver.php?id=<?php echo $driver['id']; ?>" class="btn btn-danger">Reject</a>
                            <a href="approve_driver.php?id=<?= $driver['id'] ?>&token=<?= $_SESSION['token'] ?>">Approve</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
