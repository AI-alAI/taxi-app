<?php
session_start();
require_once '../confing.php';

// Check if user is logged in (you need to implement authentication)
// Example: if (!isset($_SESSION['user_id'])) { header('Location: login.php'); }

// Get current user data
$user_id = $_SESSION['user_id'] ?? 1; // Replace with actual user ID from session
$error = '';
$success = '';

try {
    // Get user information
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update Profile Info
        if (isset($_POST['update_profile'])) {
            $fullname = $_POST['fullname'];
            $email = $_POST['email'];
            $phone = $_POST['phone'];
            $payment_method = $_POST['payment_method'];

            $stmt = $conn->prepare("UPDATE users SET 
                fullname = ?, 
                email = ?, 
                phone = ?, 
                payment_method = ? 
                WHERE id = ?");
            $stmt->execute([$fullname, $email, $phone, $payment_method, $user_id]);
            $success = "تم تحديث الملف الشخصي بنجاح";
        }

        // Change Password
        if (isset($_POST['change_password'])) {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if (password_verify($current_password, $user['password'])) {
                if ($new_password === $confirm_password) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed_password, $user_id]);
                    $success = "تم تغيير كلمة المرور بنجاح";
                } else {
                    $error = "كلمة المرور الجديدة غير متطابقة";
                }
            } else {
                $error = "كلمة المرور الحالية غير صحيحة";
            }
        }
    }

} catch (PDOException $e) {
    $error = "خطأ في النظام: " . $e->getMessage();
}
require_once 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات - نظام النقل</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .settings-card { 
            max-width: 800px; 
            margin: 2rem auto;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
            border-radius: 15px;
        }
        .nav-link.active { 
            background-color: #0d6efd!important;
            color: white!important;
        }
        .password-toggle { cursor: pointer; }
    </style>
</head>
<body>

<div class="container">
    <div class="card settings-card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-gear-fill"></i> إعدادات الحساب</h4>
        </div>
        
        <div class="card-body">
            <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>

            <nav>
                <div class="nav nav-tabs mb-4" id="nav-tab">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profile">
                        <i class="bi bi-person-circle"></i> الملف الشخصي
                    </button>
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#security">
                        <i class="bi bi-shield-lock"></i> الأمان
                    </button>
                </div>
            </nav>

            <div class="tab-content">
                <!-- Profile Tab -->
                <div class="tab-pane fade show active" id="profile">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">الاسم الكامل</label>
                                <input type="text" name="fullname" 
                                    value="<?= htmlspecialchars($user['fullname']) ?>" 
                                    class="form-control" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">البريد الإلكتروني</label>
                                <input type="email" name="email" 
                                    value="<?= htmlspecialchars($user['email']) ?>" 
                                    class="form-control" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">رقم الهاتف</label>
                                <input type="tel" name="phone" 
                                    value="<?= htmlspecialchars($user['phone']) ?>" 
                                    class="form-control" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">طريقة الدفع المفضلة</label>
                                <select name="payment_method" class="form-select">
                                    <option value="cash" <?= $user['payment_method'] == 'cash' ? 'selected' : '' ?>>نقدي</option>
                                    <option value="card" <?= $user['payment_method'] == 'card' ? 'selected' : '' ?>>بطاقة</option>
                                    <option value="wallet" <?= $user['payment_method'] == 'wallet' ? 'selected' : '' ?>>محفظة إلكترونية</option>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="bi bi-save"></i> حفظ التغييرات
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Security Tab -->
                <div class="tab-pane fade" id="security">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">كلمة المرور الحالية</label>
                                <div class="input-group">
                                    <input type="password" name="current_password" 
                                        class="form-control" required>
                                    <span class="input-group-text password-toggle">
                                        <i class="bi bi-eye-slash"></i>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">كلمة المرور الجديدة</label>
                                <div class="input-group">
                                    <input type="password" name="new_password" 
                                        class="form-control" required>
                                    <span class="input-group-text password-toggle">
                                        <i class="bi bi-eye-slash"></i>
                                    </span>
                                </div>
                                <small class="text-muted">يجب أن تحتوي على 8 أحرف على الأقل</small>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">تأكيد كلمة المرور</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" 
                                        class="form-control" required>
                                    <span class="input-group-text password-toggle">
                                        <i class="bi bi-eye-slash"></i>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    <i class="bi bi-key"></i> تغيير كلمة المرور
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle password visibility
document.querySelectorAll('.password-toggle').forEach(item => {
    item.addEventListener('click', e => {
        const input = e.target.closest('.input-group').querySelector('input');
        const icon = e.target.closest('.password-toggle').querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        } else {
            input.type = 'password';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        }
    });
});
</script>

</body>
</html>