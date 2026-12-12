<?php
session_start();
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once '../confing.php';

// Authentication check
if (!isset($_SESSION['driver_id'])) {
    header("Location: login_driver.php");
    exit();
}

$driver_id = $_SESSION['driver_id'];
$success = $error = "";

// Form processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $ticket_type = trim($_POST['ticket_type']);

    if (empty($subject) || empty($description) || empty($ticket_type)) {
        $error = "الرجاء تعبئة جميع الحقول المطلوبة";
    } else {
        $stmt = $conn->prepare("INSERT INTO support_tickets 
                              (driver_id, subject, ticket_type, description, status, created_at) 
                              VALUES (?, ?, ?, ?, 'open', NOW())");
        if ($stmt->execute([$driver_id, $subject, $ticket_type, $description])) {
            $success = "تم إرسال التذكرة بنجاح! سيتم الرد في أقرب وقت ممكن";
        } else {
            $error = "حدث خطأ أثناء محاولة إرسال التذكرة، يرجى المحاولة مرة أخرى";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إنشاء تذكرة دعم جديدة</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #06d6a0;
            --danger-color: #ef476f;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
        }

        .main-card {
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            border: none;
            transition: transform 0.3s ease;
        }

        .main-card:hover {
            transform: translateY(-5px);
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .alert {
            border-radius: 10px;
            padding: 15px;
            border: none;
        }

        .back-link {
            color: var(--primary-color);
            transition: color 0.3s ease;
        }

        .back-link:hover {
            color: var(--secondary-color);
            text-decoration: none;
        }

        .form-label {
            color: #2b2d42;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .icon-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="main-card bg-white p-4 p-md-5">
                <!-- Header Section -->
                <div class="text-center mb-5">
                    <div class="icon-circle bg-primary text-white mb-3">
                        <i class="fas fa-ticket-alt fa-2x"></i>
                    </div>
                    <h2 class="mb-3 fw-bold">إنشاء تذكرة دعم جديدة</h2>
                    <p class="text-muted">يرجى وصف مشكلتك بالتفاصيل وسنقوم بالرد خلال 24 ساعة</p>
                </div>

                <!-- Status Messages -->
                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= $success ?>
                    </div>
                <?php elseif ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <!-- Ticket Form -->
                <form method="POST" action="">
                    <!-- Ticket Type -->
                    <div class="mb-4">
                        <label for="ticket_type" class="form-label">
                            <i class="fas fa-tag me-2"></i>نوع التذكرة
                        </label>
                        <select class="form-select" id="ticket_type" name="ticket_type" required>
                            <option value="" selected disabled>اختر نوع التذكرة</option>
                            <option value="technical">مشكلة فنية</option>
                            <option value="financial">مشكلة مالية</option>
                            <option value="general">استفسار عام</option>
                        </select>
                    </div>

                    <!-- Subject -->
                    <div class="mb-4">
                        <label for="subject" class="form-label">
                            <i class="fas fa-heading me-2"></i>عنوان التذكرة
                        </label>
                        <input type="text" class="form-control" id="subject" name="subject" 
                               placeholder="أدخل عنوان واضح للمشكلة" required>
                    </div>

                    <!-- Description -->
                    <div class="mb-4">
                        <label for="description" class="form-label">
                            <i class="fas fa-file-alt me-2"></i>تفاصيل المشكلة
                        </label>
                        <textarea class="form-control" id="description" name="description" 
                                  rows="6" placeholder="صف مشكلتك بتفاصيل كافية..." required></textarea>
                    </div>

                    <!-- Form Actions -->
                    <div class="d-grid gap-3">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>إرسال التذكرة
                        </button>
                        <a href="support.php" class="back-link text-center">
                            <i class="fas fa-arrow-left me-2"></i>العودة إلى قائمة التذاكر
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Dynamic input validation
    document.querySelectorAll('.form-control, .form-select').forEach(input => {
        input.addEventListener('input', () => {
            if (input.checkValidity()) {
                input.classList.remove('is-invalid');
                input.classList.add('is-valid');
            } else {
                input.classList.remove('is-valid');
                input.classList.add('is-invalid');
            }
        });
    });
</script>

</body>
</html>