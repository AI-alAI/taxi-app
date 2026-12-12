<?php
require '../confing.php';

$ride_id = $_GET['ride_id'];
$stmt = $conn->prepare("SELECT r.*, u.fullname, u.phone FROM rides r
                      JOIN users u ON r.user_id = u.id WHERE r.id = ?");
$stmt->execute([$ride_id]);
$ride = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ride) die('Ride not found');
?>

<div class="row">
    <div class="col-md-6">
        <h5><i class="fas fa-user me-2"></i>معلومات الراكب</h5>
        <p>الاسم: <?= $ride['fullname'] ?></p>
        <p>الهاتف: <?= $ride['phone'] ?></p>
        <p>طريقة الدفع: <?= $ride['payment_method'] ?></p>
    </div>
    
    <div class="col-md-6">
        <h5><i class="fas fa-road me-2"></i>تفاصيل الرحلة</h5>
        <p>التاريخ: <?= date('Y/m/d H:i', strtotime($ride['ride_date'])) ?></p>
        <p>السعر: <?= number_format($ride['fare'], 2) ?> ر.س</p>
        <p>الحالة: <?= get_status_text($ride['status']) ?></p>
    </div>
</div>

<div class="mt-4 map-container">
    <!-- Add your map integration here -->
    <p class="text-center text-muted my-5">خريطة الموقع ستظهر هنا</p>
</div>