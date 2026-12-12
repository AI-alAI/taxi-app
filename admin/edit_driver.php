<?php
require_once '../confing.php';


$driver_id = $_GET['id'] ?? 0;

// Fetch driver data with user details
try {
    $stmt = $conn->prepare("
        SELECT d.*, u.fullname, u.email, u.phone 
        FROM drivers d
        JOIN users u ON d.user_id = u.id
        WHERE d.id = ?
    ");
    $stmt->execute([$driver_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$driver) {
        $_SESSION['error'] = "السائق غير موجود";
        header("Location: drivers.php");
        exit();
    }
} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "خطأ في قاعدة البيانات";
    header("Location: drivers.php");
    exit();
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate inputs
    $license = trim($_POST['license'] ?? '');
    $car_model = trim($_POST['car_model'] ?? '');
    $car_plate = trim($_POST['car_plate'] ?? '');
    $status = $_POST['status'] ?? 'pending';
    $car_color = trim($_POST['car_color'] ?? '');
    $car_year = trim($_POST['car_year'] ?? '');
    $city = trim($_POST['city'] ?? '');

    if(empty($license)) {
        $errors['license'] = "رقم الرخصة مطلوب";
    }

    if(empty($car_model)) {
        $errors['car_model'] = "موديل السيارة مطلوب";
    }

    // Car plate validation with Arabic and English characters
    if(empty($car_plate)) {
        $errors['car_plate'] = "رقم اللوحة مطلوب";
    } elseif (!preg_match('/^[\p{Arabic}a-zA-Z0-9\-\s]+$/u', $car_plate)) {
        $errors['car_plate'] = "رقم اللوحة غير صحيح (يسمح بأحرف عربية/إنجليزية، أرقام، شرطات ومسافات)";
    }

    // Car year validation
    if(!empty($car_year)) {
        $current_year = date('Y');
        if(!preg_match('/^\d{4}$/', $car_year) || $car_year < 1900 || $car_year > ($current_year + 1)) {
            $errors['car_year'] = "سنة الصنع يجب أن تكون بين 1900 و" . ($current_year + 1);
        }
    } else {
        $car_year = null; // Set to NULL if empty
    }

    if(!in_array($status, ['pending', 'approved', 'banned'])) {
        $errors['status'] = "حالة غير صالحة";
    }

    if(empty($errors)) {
        try {
            $stmt = $conn->prepare("UPDATE drivers SET 
                license_number = :license,
                car_model = :model,
                car_plate = :plate,
                status = :status,
                car_color = :color,
                car_year = :year,
                city = :city
                WHERE id = :id");

            $stmt->execute([
                ':license' => $license,
                ':model' => $car_model,
                ':plate' => $car_plate,
                ':status' => $status,
                ':color' => $car_color,
                ':year' => $car_year ? (int)$car_year : null,
                ':city' => $city,
                ':id' => $driver_id
            ]);

            $_SESSION['success'] = "تم تحديث بيانات السائق بنجاح";
            header("Location: drivers.php");
            exit();

        } catch(PDOException $e) {
            error_log("Update error: " . $e->getMessage());
            $errors['database'] = "خطأ في تحديث البيانات: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="card shadow-sm border-primary mx-auto" style="max-width: 800px;">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">تعديل بيانات السائق</h4>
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
                <div class="row g-3">
                    <!-- User Info -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">الاسم الكامل</label>
                            <input type="text" 
                                class="form-control"
                                value="<?= htmlspecialchars($driver['fullname']) ?>"
                                disabled>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" 
                                class="form-control"
                                value="<?= htmlspecialchars($driver['email']) ?>"
                                disabled>
                        </div>
                    </div>

                    <!-- Driver Details -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">رقم الرخصة</label>
                            <input type="text" 
                                name="license"
                                class="form-control"
                                value="<?= htmlspecialchars($driver['license_number']) ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">موديل السيارة</label>
                            <input type="text" 
                                name="car_model"
                                class="form-control"
                                value="<?= htmlspecialchars($driver['car_model']) ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">رقم اللوحة</label>
                            <input type="text" 
                                name="car_plate"
                                class="form-control"
                                value="<?= htmlspecialchars($driver['car_plate']) ?>"
                                required
                                pattern="[\u0600-\u06FFa-zA-Z0-9\-\s]+"
                                title="يسمح بأحرف عربية/إنجليزية، أرقام، شرطات ومسافات">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">لون السيارة</label>
                            <input type="text" 
                                name="car_color"
                                class="form-control"
                                value="<?= htmlspecialchars($driver['car_color']) ?>">
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">سنة الصنع</label>
                                    <input type="number" 
                                        name="car_year"
                                        class="form-control"
                                        value="<?= htmlspecialchars($driver['car_year']) ?>"
                                        min="1900"
                                        max="<?= date('Y') + 1 ?>"
                                        placeholder="YYYY">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">المدينة</label>
                                    <input type="text" 
                                        name="city"
                                        class="form-control"
                                        value="<?= htmlspecialchars($driver['city']) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">حالة الحساب</label>
                            <select name="status" class="form-select" required>
                                <option value="pending" <?= $driver['status'] === 'pending' ? 'selected' : '' ?>>قيد الانتظار</option>
                                <option value="approved" <?= $driver['status'] === 'approved' ? 'selected' : '' ?>>مفعل</option>
                                <option value="banned" <?= $driver['status'] === 'banned' ? 'selected' : '' ?>>محظور</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="drivers.php" class="btn btn-secondary">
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