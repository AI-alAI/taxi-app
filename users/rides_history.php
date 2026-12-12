<?php
session_start();
require_once '../confing.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM rides WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->execute([':user_id' => $user_id]);
$runs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سجل الرحلات</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
</head>
<body>
<div class="container mt-5">
    <div class="card p-4">
        <h3 class="text-center mb-4">سجل الرحلات</h3>

        <?php if (empty($runs)): ?>
            <p class="text-center">لم تقم بأي رحلات حتى الآن.</p>
        <?php else: ?>
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>من</th>
                        <th>إلى</th>
                        <th>الحالة</th>
                        <th>التقييم</th>
                        <th>المبلغ المدفوع</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($runs as $run): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($run['ride_date']) . ' ' . htmlspecialchars($run['ride_time']); ?></td>
                            <td><?php echo htmlspecialchars($run['pickup_location']); ?></td>
                            <td><?php echo htmlspecialchars($run['destination']); ?></td>
                            <td><?php echo ucfirst(htmlspecialchars($run['status'])); ?></td>
                            <td><?php echo $run['rating'] ? htmlspecialchars($run['rating']) : 'لم يتم التقييم بعد'; ?></td>
                            <td><?php echo number_format($run['fare'], 2); ?> درهم</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
