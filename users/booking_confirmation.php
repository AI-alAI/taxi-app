<?php
session_start();
require_once '../confing.php';

// التحقق من وجود حجز فعال
if (!isset($_SESSION['booking_id'])) {
    header("Location: book_ride.php");
    exit();
}

try {
    // جلب تفاصيل الحجز من قاعدة البيانات
    $stmt = $conn->prepare("SELECT * FROM table WHERE id = :id");
    $stmt->execute([':id' => $id]);
  
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        throw new Exception("الحجز غير موجود");
    }
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header("Location: book_ride.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد الحجز - خدمة التاكسي</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <style>
        :root {
            --primary-color: #000000;
            --secondary-color: #00cc66;
        }
        body {
            background: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Tajawal', sans-serif;
        }
        .confirmation-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid var(--secondary-color);
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        .details-box {
            margin: 1.5rem 0;
        }
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin: 1rem 0;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .badge-success {
            background: var(--secondary-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="confirmation-card">
            <div class="header">
                <h2 class="mb-3">تم تأكيد حجزك بنجاح! 🎉</h2>
                <span class="badge-success">رقم الحجز: #<?= htmlspecialchars($_SESSION['booking_id']) ?></span>
            </div>

            <div class="details-box">
                <div class="detail-item">
                    <span>موقع الانطلاق:</span>
                    <strong><?= htmlspecialchars($booking['pickup_location']) ?></strong>
                </div>
                
                <div class="detail-item">
    <span>الوجهة النهائية:</span>
    <strong><?= htmlspecialchars($booking['dropoff_location']) ?></strong> <!-- ✅ -->
</div>

                <div class="detail-item">
                    <span>التاريخ:</span>
                    <strong><?= date('d/m/Y', strtotime($booking['ride_date'])) ?></strong>
                </div>

                <div class="detail-item">
                    <span>الوقت:</span>
                    <strong><?= date('H:i', strtotime($booking['ride_time'])) ?></strong>
                </div>

                <div class="detail-item">
                    <span>طريقة الدفع:</span>
                    <strong><?= htmlspecialchars($booking['payment_method']) ?></strong>
                </div>
            </div>

            <div class="text-center mt-4">
                <p class="text-muted">سيصلك إشعار عند وصول السائق</p>
                <a href="book_ride.php" class="btn btn-lg btn-dark">
                    <i class="fas fa-arrow-left me-2"></i>عودة للرئيسية
                </a>
            </div>
        </div>
    </div>

    <?php unset($_SESSION['booking_id']); // مسح رقم الحجز من الجلسة ?>
    
    <script src="https://kit.fontawesome.com/your-fontawesome-kit.js"></script>
</body>
</html>