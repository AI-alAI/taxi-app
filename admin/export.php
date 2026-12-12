<?php
require_once '../confing.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="ride_reports.csv"');

$output = fopen('php://output', 'w');

// CSV headers
fputcsv($output, ['Ride ID', 'Passenger', 'Driver', 'Pickup Location', 'Dropoff Location', 'Fare', 'Date']);

try {
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;

    $sql = "SELECT ..."; // Use the same SQL query from reports.php

    $params = [];
    if ($start_date) $params[] = $start_date;
    if ($end_date) $params[] = $end_date;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['ride_id'],
            $row['passenger_name'],
            $row['driver_name'],
            $row['pickup_location'],
            $row['dropoff_location'],
            number_format($row['fare'], 2),
            $row['ride_date']
        ]);
    }

} catch (PDOException $e) {
    error_log("Export error: " . $e->getMessage());
    die("Error generating export");
}

fclose($output);
exit;