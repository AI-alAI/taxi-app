<?php
require_once '../confing.php';
session_start(); // ضروري قبل استخدام $_SESSION

$user_id = $_GET['id'] ?? 0;

// Fetch user data
$user = [];
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$user) {
        $_SESSION['error'] = "المستخدم غير موجود";
        header("Location: users.php");
        exit();
    }
} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "خطأ في قاعدة البيانات";
    header("Location: users.php");
    exit();
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate inputs
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $payment_method = $_POST['payment_method'] ?? 'cash';

    if(empty($fullname)) {
        $errors['fullname'] = "الاسم الكامل مطلوب";
    }

    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "بريد إلكتروني غير صحيح";
    }

    if(!empty($phone) && !preg_match('/^[0-9+ ]+$/', $phone)) {
        $errors['phone'] = "رقم الهاتف غير صحيح";
    }

    if(empty($errors)) {
        try {
            $stmt = $conn->prepare("UPDATE users SET 
                fullname = :fullname,
                email = :email,
                phone = :phone,
                role = :role,
                payment_method = :payment_method
                WHERE id = :id");

            $stmt->execute([
                ':fullname' => $fullname,
                ':email' => $email,
                ':phone' => $phone,
                ':role' => $role,
                ':payment_method' => $payment_method,
                ':id' => $user_id
            ]);

            $_SESSION['success'] = "تم تحديث بيانات المستخدم بنجاح";
            header("Location: users.php");
            exit();

        } catch(PDOException $e) {
            error_log("Update error: " . $e->getMessage());
            $errors['database'] = "خطأ في تحديث البيانات: " . $e->getMessage();
        }
    }
}

// ✅ بعد معالجة كل شيء، الآن أدرج واجهة HTML
include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="card shadow-sm border-primary mx-auto" style="max-width: 600px;">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">تعديل مستخدم</h4>
        </div>
        <div class="card-body">
            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']) ?>
            <?php endif; ?>

            <?php if(!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">الاسم الكامل</label>
                    <input type="text" 
                        name="fullname" 
                        class="form-control"
                        value="<?= htmlspecialchars($user['fullname']) ?>"
                        required>
                </div>

                <div class="mb-3">
                    <label class="form-label">البريد الإلكتروني</label>
                    <input type="email" 
                        name="email" 
                        class="form-control"
                        value="<?= htmlspecialchars($user['email']) ?>"
                        required>
                </div>

                <div class="mb-3">
                    <label class="form-label">رقم الهاتف</label>
                    <input type="tel" 
                        name="phone" 
                        class="form-control"
                        value="<?= htmlspecialchars($user['phone']) ?>"
                        pattern="[0-9+ ]+">
                </div>

                <div class="mb-3">
                    <label class="form-label">صلاحية المستخدم</label>
                    <select name="role" class="form-select" required>
                        <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>مستخدم عادي</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>مشرف</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">طريقة الدفع المفضلة</label>
                    <select name="payment_method" class="form-select" required>
                        <option value="cash" <?= $user['payment_method'] === 'cash' ? 'selected' : '' ?>>نقدي</option>
                        <option value="card" <?= $user['payment_method'] === 'card' ? 'selected' : '' ?>>بطاقة</option>
                        <option value="wallet" <?= $user['payment_method'] === 'wallet' ? 'selected' : '' ?>>محفظة</option>
                    </select>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="users.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-right me-2"></i>رجوع
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>حفظ التغييرات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.card {
    margin-top: 2rem;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}

.form-label {
    font-weight: 600;
    color: #1e40af;
}

.form-control:focus, .form-select:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37,99,235,0.1);
}

.alert {
    border-radius: 8px;
}
</style>

<?php require_once 'includes/footer.php'; ?>