<?php
// بدء الجلسة
session_start();

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'confing.php';

// التحقق من أن الطلب POST وأن السائق مسجل دخوله
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['driver_id'])) {

    try {
        // تنظيف البيانات المدخلة
        $status = trim($_POST['status']);
        
        // التحقق من القيم المسموحة
        $allowed_statuses = ['online', 'offline'];
        
        if (!in_array($status, $allowed_statuses)) {
            throw new Exception("الحالة المحددة غير صالحة!");
        }

        // تحديث حالة السائق باستخدام PDO
        $stmt = $conn->prepare("UPDATE drivers 
                              SET status = :status 
                              WHERE id = :driver_id");
                              
        $stmt->execute([
            ':status' => $status,
            ':driver_id' => $_SESSION['driver_id']
        ]);

        // إرسال رسالة نجاح
        $_SESSION['success'] = "✅ تم تحديث حالتك إلى: " . ($status == 'online' ? 'متاح' : 'غير متاح');

    } catch (PDOException $e) {
        // في حالة خطأ في قاعدة البيانات
        $_SESSION['error'] = "خطأ في النظام: " . $e->getMessage();
    } catch (Exception $e) {
        // في حالة أخطاء التحقق
        $_SESSION['error'] = $e->getMessage();
    }
}

// إعادة التوجيه إلى لوحة التحكم
header("Location: dashboard_driver.php");
exit();
?>