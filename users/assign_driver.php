<?php
session_start();
require '../confing.php';

// التحقق من صلاحية المدير
if (!isset($_SESSION['user_id']) ){
    die("يرجى تسجيل الدخول");
}

if ($_SESSION['role'] !== 'admin') {
    die("ليس لديك صلاحية التعيين");
}

// معالجة طلب التعيين
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ride_id = (int)$_POST['ride_id'];
    
    if (isset($_POST['assign'])) {
        $driver_id = (int)$_POST['driver_id'];
        
        try {
            // التحقق من توفر السائق
            $stmt = $conn->prepare("
                SELECT * FROM drivers 
                WHERE id = ? AND is_online = 1 AND status = 'approved'
            ");
            $stmt->execute([$driver_id]);
            
            if ($stmt->rowCount() > 0) {
                // تحديث الرحلة
                $conn->beginTransaction();
                
                $stmt = $conn->prepare("
                    UPDATE rides 
                    SET driver_id = ?, status = 'accepted', updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$driver_id, $ride_id]);
                
                $stmt = $conn->prepare("
                    UPDATE drivers 
                    SET is_online = 0 
                    WHERE id = ?
                ");
                $stmt->execute([$driver_id]);
                
                $conn->commit();
                $success = "تم تعيين السائق بنجاح";
            } else {
                $error = "السائق غير متاح";
            }
            
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = "خطأ في التعيين: " . $e->getMessage();
        }
        
    } elseif (isset($_POST['unassign'])) {
        try {
            $conn->beginTransaction();
            
            // الحصول على معرف السائق الحالي
            $stmt = $conn->prepare("SELECT driver_id FROM rides WHERE id = ?");
            $stmt->execute([$ride_id]);
            $driver_id = $stmt->fetchColumn();
            
            // تحديث الرحلة
            $stmt = $conn->prepare("
                UPDATE rides 
                SET driver_id = NULL, status = 'requested', updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$ride_id]);
            
            // تحديث حالة السائق
            if ($driver_id) {
                $stmt = $conn->prepare("
                    UPDATE drivers 
                    SET is_online = 1 
                    WHERE id = ?
                ");
                $stmt->execute([$driver_id]);
            }
            
            $conn->commit();
            $success = "تم إلغاء التعيين بنجاح";
            
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = "خطأ في الإلغاء: " . $e->getMessage();
        }
    }
}

// الحصول على بيانات الرحلة
$ride_id = (int)$_GET['ride_id'];
$stmt = $conn->prepare("
    SELECT r.*, u.fullname AS user_name, du.fullname AS driver_name 
    FROM rides r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN drivers d ON r.driver_id = d.id
    LEFT JOIN users du ON d.user_id = du.id
    WHERE r.id = ?
");
$stmt->execute([$ride_id]);
$ride = $stmt->fetch(PDO::FETCH_ASSOC);

// الحصول على السائقين المتاحين
$stmt = $conn->query("
    SELECT d.id, u.fullname, d.car_model, d.avg_rating 
    FROM drivers d
    JOIN users u ON d.user_id = u.id
    WHERE d.is_online = 1 AND d.status = 'approved'
");
$available_drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعيين السائقين</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <style>
        .driver-card {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .driver-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
<div class="container py-5">
    <?php if(isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <h2 class="mb-4">تعيين سائق للرحلة #<?= $ride_id ?></h2>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    معلومات الرحلة
                </div>
                <div class="card-body">
                    <p><strong>العميل:</strong> <?= $ride['user_name'] ?></p>
                    <p><strong>الوجهة:</strong> <?= $ride['destination'] ?></p>
                    <p><strong>الحالة:</strong> <?= $ride['status'] ?></p>
                    <p><strong>السائق الحالي:</strong> <?= $ride['driver_name'] ?? 'غير معين' ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    إدارة التعيين
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="ride_id" value="<?= $ride_id ?>">
                        
                        <?php if($ride['driver_id']): ?>
                            <button type="submit" name="unassign" class="btn btn-danger w-100">
                                إلغاء التعيين
                            </button>
                        <?php else: ?>
                            <div class="mb-3">
                                <label>اختر السائق:</label>
                                <select name="driver_id" class="form-select mb-3" required>
                                    <?php foreach($available_drivers as $driver): ?>
                                        <option value="<?= $driver['id'] ?>">
                                            <?= $driver['fullname'] ?> - <?= $driver['car_model'] ?> 
                                            (<?= $driver['avg_rating'] ?>⭐)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="assign" class="btn btn-primary w-100">
                                    تعيين السائق
                                </button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// تحديث الصفحة كل 30 ثانية للتحديث التلقائي
setTimeout(() => {
    window.location.reload();
}, 30000);
</script>

</body>
</html>