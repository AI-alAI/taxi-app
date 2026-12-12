<?php
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once '../confing.php';


// التحقق من إرسال النموذج
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // استلام البيانات من النموذج
    $driver_id = $_SESSION['driver_id']; // تأكد من أن السائق قد سجل دخوله وحصل على معرف السائق
    $license_number = $_POST['license_number'];
    $car_model = $_POST['car_model'];
    $car_plate = $_POST['car_plate'];

    // استعلام التحديث
    $sql = "UPDATE drivers SET license_number = ?, car_model = ?, car_plate = ? WHERE id = ?";

    // تحضير وتنفيذ الاستعلام
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sssi", $license_number, $car_model, $car_plate, $driver_id);
        if ($stmt->execute()) {
            $message = "تم تحديث البيانات بنجاح!";
        } else {
            $message = "خطأ في تحديث البيانات. حاول مرة أخرى.";
        }
    } else {
        $message = "خطأ في الاستعلام.";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل بيانات السائق</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 50%;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-top: 50px;
        }

        h2 {
            text-align: center;
            color: #333;
        }

        label {
            font-size: 16px;
            margin: 10px 0 5px;
            display: block;
        }

        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin: 5px 0 15px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 10px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background-color: #45a049;
        }

        .message {
            text-align: center;
            color: green;
            margin-top: 10px;
        }

        .error {
            color: red;
        }
    </style>
</head>
<body>

    <div class="container">
        <h2>تعديل بيانات السائق</h2>

        <?php if (isset($message)): ?>
            <div class="message <?php echo isset($error) ? 'error' : ''; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <label for="license_number">رقم الرخصة:</label>
            <input type="text" id="license_number" name="license_number" required value="">

            <label for="car_model">نوع السيارة:</label>
            <input type="text" id="car_model" name="car_model" required value="">

            <label for="car_plate">رقم لوحة السيارة:</label>
            <input type="text" id="car_plate" name="car_plate" required value="">

            <button type="submit">تحديث البيانات</button>
        </form>
    </div>

</body>
</html>
