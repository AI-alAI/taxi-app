<?php
// وظائف مساعدة للوحة السائق

function getDriverStats($conn, $driver_id) {
    $stats = [
        'total_earnings' => 0,
        'completed_rides' => 0,
        'avg_rating' => 0,
        'avg_time' => 0,
        'total_rides' => 0,
        'cancelled_rides' => 0
    ];

    // إحصائيات الأرباح
    $sql = "SELECT 
            SUM(fare) as total_earnings,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_rides,
            COUNT(*) as total_rides,
            COUNT(CASE WHEN status = 'canceled' THEN 1 END) as cancelled_rides
            FROM rides 
            WHERE driver_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats = array_merge($stats, $row);
    }

    // متوسط التقييم
    $sql = "SELECT AVG(rating) as avg_rating FROM ratings WHERE driver_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['avg_rating'] = $row['avg_rating'] ?? 0;
    }

    return $stats;
}

function getActiveRides($conn, $driver_id) {
    $rides = [];
    $sql = "SELECT r.*, u.fullname as user_name, u.profile_image as user_image 
            FROM rides r
            JOIN users u ON r.user_id = u.id
            WHERE r.driver_id = ? 
            AND r.status IN ('accepted', 'in_progress')
            ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rides[] = $row;
    }
    return $rides;
}

function getMonthlyEarnings($conn, $driver_id) {
    $earnings = [];
    $sql = "SELECT 
            DATE_FORMAT(ride_date, '%Y-%m') as month,
            SUM(fare) as total
            FROM rides
            WHERE driver_id = ? 
            AND status = 'completed'
            GROUP BY DATE_FORMAT(ride_date, '%Y-%m')
            ORDER BY month DESC
            LIMIT 12";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $earnings[$row['month']] = $row['total'];
    }
    return $earnings;
}

function getDriverProfile($conn, $driver_id) {
    $sql = "SELECT d.*, u.fullname, u.profile_image, u.phone 
            FROM drivers d
            JOIN users u ON d.user_id = u.id
            WHERE d.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?? [];
}