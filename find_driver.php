<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    require_once 'config.php'; 

    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['latitude']) || !isset($data['longitude'])) {
        http_response_code(400);
        die(json_encode(["success" => false, "message" => "Location data is required"]));
    }

    $latitude = filter_var($data['latitude'], FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($data['longitude'], FILTER_VALIDATE_FLOAT);

    if ($latitude === false || $longitude === false) {
        http_response_code(400);
        die(json_encode(["success" => false, "message" => "Invalid coordinates"]));
    }
    error_log("Received Latitude: " . $latitude . " | Longitude: " . $longitude);


    try {
        
        $query = "
            SELECT id, user_id, latitude, longitude,
            (6371 * ACOS(
                COS(RADIANS(?)) * COS(RADIANS(latitude)) * 
                COS(RADIANS(longitude) - RADIANS(?)) + 
                SIN(RADIANS(?)) * SIN(RADIANS(latitude))
            )) AS distance 
            FROM drivers 
            WHERE status = 'approved' 
            HAVING distance < 10 
            ORDER BY distance ASC 
            LIMIT 1";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("ddd", $latitude, $longitude, $latitude);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            die(json_encode(["success" => false, "message" => "No drivers available nearby"]));
        }

        $driver = $result->fetch_assoc();

        // Send notification to driver
        $notificationStmt = $conn->prepare("INSERT INTO notifications (driver_id, message) VALUES (?, ?)");
        $message = "🚖 New ride request near your location!";
        $notificationStmt->bind_param("is", $driver['id'], $message);
        $notificationStmt->execute();

        echo json_encode([
            "success" => true,
            "driver" => [
                "id" => $driver['id'],
                "user_id" => $driver['user_id'],
                "latitude" => $driver['latitude'],
                "longitude" => $driver['longitude'],
                "distance_km" => round($driver['distance'], 2)
            ]
        ]);
    } catch (mysqli_sql_exception $e) {
        http_response_code(500);
        die(json_encode(["success" => false, "message" => "Database error"]));
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Nearest Driver</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #f8f9fa;
        }
        h2 {
            color: #333;
        }
        button {
            padding: 10px 20px;
            font-size: 16px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        #result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 5px;
        }
        .success {
            background: #d4edda;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>

    <h2>🔍 Find Nearest Driver</h2>
    <button onclick="findDriver()">Find Driver 🚖</button>
    <div id="result"></div>

    <script>
        function findDriver() {
            if (!navigator.geolocation) {
                showResult("Geolocation is not supported by this browser.", "error");
                return;
            }

            navigator.geolocation.getCurrentPosition(
                position => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ latitude: lat, longitude: lng })
                    })
                    .then(response => {
                        if (!response.ok) throw new Error('Network response was not ok');
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            showResult(
                                `✅ Driver found!<br>
                                🚖 Distance: ${data.driver.distance_km} km<br>
                                📍 Driver location: (${data.driver.latitude}, ${data.driver.longitude})`,
                                "success"
                            );
                        } else {
                            showResult(`❌ ${data.message}`, "error");
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showResult('Error finding driver. Please try again.', "error");
                    });
                },
                error => {
                    showResult(`Geolocation error: ${error.message}`, "error");
                }
            );
        }

        function showResult(message, type) {
            const resultDiv = document.getElementById("result");
            resultDiv.innerHTML = message;
            resultDiv.className = type;
        }
    </script>

</body>
</html>
