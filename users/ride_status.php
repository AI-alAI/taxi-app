<?php
session_start();
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
  header("Location: login.php");
  exit;
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>حالة الرحلة | Ride Status</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Tajawal', sans-serif;
    }
    .status-box {
      max-width: 500px;
      margin: 80px auto;
      background: white;
      padding: 30px;
      border-radius: 20px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    .driver-info {
      margin-top: 20px;
      display: none;
    }
    .status-message {
      font-size: 20px;
      font-weight: bold;
      color: #333;
    }
  </style>
</head>
<body>

<div class="status-box text-center">
  <h3 class="mb-4">🚕 حالة رحلتك</h3>
  <p class="status-message" id="ride-status">🔄 جاري البحث عن سائق...</p>

  <div class="driver-info text-start" id="driver-info">
    <hr>
    <p>👤 <strong>السائق:</strong> <span id="driver-name"></span></p>
    <p>📞 <strong>رقم الهاتف:</strong> <span id="driver-phone"></span></p>
    <p>🚗 <strong>السيارة:</strong> <span id="driver-car"></span></p>
  </div>

  <button class="btn btn-danger mt-4" id="cancel-btn">❌ إلغاء الرحلة</button>
</div>

<script>
function updateRideStatus() {
  fetch('check_ride_status.php')
    .then(response => response.json())
    .then(data => {
      document.getElementById('ride-status').textContent = data.status;

      if (data.status === 'تم تعيين سائق!' || data.status === 'السائق في الطريق إليك') {
        document.getElementById('driver-info').style.display = 'block';
        document.getElementById('driver-name').textContent = data.driver.name;
        document.getElementById('driver-phone').textContent = data.driver.phone;
        document.getElementById('driver-car').textContent = data.driver.car;
      }

      if (data.status === 'تم إلغاء الرحلة' || data.status === 'انتهت الرحلة') {
        document.getElementById('cancel-btn').style.display = 'none';
      }
    });
}

// تحديث كل 5 ثواني
setInterval(updateRideStatus, 5000);
updateRideStatus();

// زر الإلغاء
document.getElementById('cancel-btn').addEventListener('click', () => {
  fetch('cancel_ride.php', { method: 'POST' })
    .then(() => {
      alert("تم إلغاء الرحلة.");
      updateRideStatus();
    });
});
</script>

</body>
</html>
