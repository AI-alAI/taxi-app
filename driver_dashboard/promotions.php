<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id'])) {
    header("Location: login_driver.php");
    exit();
}

require_once '../confing.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$driver_id = $_SESSION['driver_id'];

// Fetch promotions with additional calculations
try {
    $stmt = $conn->prepare("
        SELECT 
            p.*,
            DATEDIFF(p.end_date, p.start_date) + 1 AS total_days,
            DATEDIFF(NOW(), p.start_date) + 1 AS days_passed,
            DATEDIFF(p.end_date, NOW()) AS days_left,
            CONCAT(FLOOR(HOUR(TIMEDIFF(NOW(), p.start_date)/24), ' أيام ', 
            MOD(HOUR(TIMEDIFF(NOW(), p.start_date)), ' ساعات ') AS time_elapsed
        FROM promotions p
        WHERE p.start_date <= NOW() AND p.end_date >= NOW()
        ORDER BY p.start_date DESC
    ");
    $stmt->execute();
    $promotions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $promotions = [];
}

// Handle ticket submission
$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject'], $_POST['message'])) {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (!empty($subject) && !empty($message)) {
        try {
            $insert = $conn->prepare("INSERT INTO support_tickets (driver_id, subject, message) VALUES (?, ?, ?)");
            $insert->execute([$driver_id, $subject, $message]);
            $success = "تم إرسال التذكرة بنجاح! سيتم الرد خلال 24 ساعة";
            
            // Reset form fields on success
            $_POST['subject'] = $_POST['message'] = '';
        } catch (PDOException $e) {
            $error = "خطأ في إرسال التذكرة: " . $e->getMessage();
        }
    } else {
        $error = "الرجاء تعبئة جميع الحقول المطلوبة";
    }
}

// Fetch previous tickets with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 5;
$offset = ($page - 1) * $perPage;

try {
    $tickets = $conn->prepare("SELECT *, 
        CASE 
            WHEN status = 'open' THEN 'مفتوحة'
            WHEN status = 'in_progress' THEN 'قيد المعالجة'
            ELSE 'مغلقة'
        END AS status_text
        FROM support_tickets 
        WHERE driver_id = ? 
        ORDER BY created_at DESC
        LIMIT $perPage OFFSET $offset");
    $tickets->execute([$driver_id]);
    $tickets = $tickets->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $tickets = [];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>العروض والدعم - نظام السائقين</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-dark: #09091A;
            --primary-blue: #00B2FF;
            --gradient-blue: linear-gradient(135deg, #00B2FF 0%, #0066FF 100%);
            --status-open: #00C853;
            --status-in-progress: #FF9100;
            --status-closed: #757575;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: #f8f9fa;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .promo-badge {
            background: var(--gradient-blue);
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 0.9rem;
        }

        .progress-bar-animated {
            animation: progress-stripes 1s linear infinite;
        }

        .ticket-status {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .ticket-status.open { background: #e8f5e9; color: var(--status-open); }
        .ticket-status.in-progress { background: #fff3e0; color: var(--status-in-progress); }
        .ticket-status.closed { background: #f5f5f5; color: var(--status-closed); }

        .floating-button {
            position: fixed;
            bottom: 30px;
            left: 30px;
            z-index: 1000;
            box-shadow: 0 8px 20px rgba(0, 178, 255, 0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-in {
            animation: fadeIn 0.6s ease forwards;
        }

        .hover-scale {
            transition: transform 0.3s ease;
        }

        .hover-scale:hover {
            transform: scale(1.02);
        }

        .char-counter {
            position: absolute;
            right: 15px;
            bottom: 10px;
            font-size: 0.8rem;
            color: #666;
        }
    </style>
</head>
<body class="bg-light">

<main class="container py-5">
    <!-- Header Section -->
    <div class="glass-card p-4 mb-5 animate-fade-in">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="fw-bold mb-3 text-primary">مركز السائقين</h1>
                <p class="lead text-muted">استفد من العروض الحصرية وأدارة تذاكر الدعم الفني</p>
            </div>
            <div class="col-md-6 text-end">
                <div class="d-inline-block bg-light p-3 rounded-3">
                    <div class="text-muted small">تاريخ اليوم</div>
                    <div class="h4 fw-bold mb-0 text-dark"><?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Promotions Section -->
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold"><i class="fas fa-rocket me-2 text-primary"></i>العروض النشطة</h2>
            <button class="btn btn-primary" onclick="scrollToSupport()">
                <i class="fas fa-headset me-2"></i>طلب الدعم
            </button>
        </div>

        <?php if (empty($promotions)): ?>
            <div class="glass-card p-5 text-center">
                <i class="fas fa-gift fa-4x text-muted mb-4"></i>
                <h4 class="fw-bold mb-3">لا توجد عروض حالية</h4>
                <p class="text-muted">سيتم إعلامك فور توفر أي عروض جديدة</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($promotions as $promo): 
                    $progress = min(100, max(0, ($promo['days_passed'] / $promo['total_days']) * 100));
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="glass-card p-4 h-100 hover-scale">
                        <div class="d-flex align-items-center mb-3">
                            <div class="promo-badge me-3">
                                <i class="fas fa-bolt me-2"></i>عرض نشط
                            </div>
                            <div class="ms-auto text-muted small">
                                <i class="fas fa-clock me-1"></i><?= $promo['days_left'] ?> أيام متبقية
                            </div>
                        </div>
                        
                        <h4 class="fw-bold mb-3"><?= htmlspecialchars($promo['title']) ?></h4>
                        <p class="text-muted mb-4"><?= htmlspecialchars($promo['description']) ?></p>
                        
                        <div class="progress mb-3" style="height: 8px;">
                            <div class="progress-bar bg-primary progress-bar-animated" 
                                 role="progressbar" 
                                 style="width: <?= $progress ?>%" 
                                 aria-valuenow="<?= $progress ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                            </div>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="text-muted small">البداية</div>
                                <div class="fw-bold"><?= date('d/m/Y', strtotime($promo['start_date'])) ?></div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">الوقت المنقضي</div>
                                <div class="fw-bold"><?= $promo['time_elapsed'] ?></div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">النهاية</div>
                                <div class="fw-bold"><?= date('d/m/Y', strtotime($promo['end_date'])) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Support Section -->
    <section id="support" class="mb-5">
        <div class="row g-4">
            <!-- Ticket Form -->
            <div class="col-lg-5">
                <div class="glass-card p-4 h-100">
                    <h3 class="fw-bold mb-4"><i class="fas fa-plus-circle me-2 text-primary"></i>تذكرة جديدة</h3>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger animate-fade-in"><?= $error ?></div>
                    <?php elseif ($success): ?>
                        <div class="alert alert-success animate-fade-in"><?= $success ?></div>
                    <?php endif; ?>

                    <form method="post" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label class="form-label fw-bold">عنوان التذكرة</label>
                            <input type="text" name="subject" class="form-control" 
                                   value="<?= isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : '' ?>" 
                                   required>
                        </div>
                        
                        <div class="mb-4 position-relative">
                            <label class="form-label fw-bold">تفاصيل المشكلة</label>
                            <textarea name="message" class="form-control" rows="5" 
                                      maxlength="500" required
                                      ><?= isset($_POST['message']) ? htmlspecialchars($_POST['message']) : '' ?></textarea>
                            <div class="char-counter"><span id="charCount">0</span>/500</div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-paper-plane me-2"></i>إرسال التذكرة
                        </button>
                    </form>
                </div>
            </div>

            <!-- Previous Tickets -->
            <div class="col-lg-7">
                <div class="glass-card p-4 h-100">
                    <h3 class="fw-bold mb-4"><i class="fas fa-history me-2 text-primary"></i>التذاكر السابقة</h3>
                    
                    <?php if (empty($tickets)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">لا توجد تذاكر سابقة</p>
                        </div>
                    <?php else: ?>
                        <div class="ticket-list">
                            <?php foreach ($tickets as $ticket): ?>
                            <div class="glass-card p-3 mb-3 hover-scale">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="w-75">
                                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($ticket['subject']) ?></h5>
                                        <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars(truncate($ticket['description'], 100))) ?></p>
                                    </div>
                                    <span class="ticket-status <?= str_replace(' ', '-', $ticket['status_text']) ?>">
                                        <?= $ticket['status_text'] ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?>
                                    </small>
                                    <a href="reply_ticket.php?id=<?= $ticket['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        التفاصيل <i class="fas fa-chevron-left ms-2"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pagination -->
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php if($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>#support">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <li class="page-item active"><a class="page-link" href="#"><?= $page ?></a></li>
                                
                                <?php if(count($tickets) === $perPage): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>#support">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Floating Refresh Button -->
<button class="btn btn-primary rounded-circle floating-button" onclick="refreshContent()">
    <i class="fas fa-sync-alt"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Form Validation and Character Counter
    document.addEventListener('DOMContentLoaded', () => {
        const messageField = document.querySelector('textarea[name="message"]');
        const charCount = document.getElementById('charCount');
        
        messageField.addEventListener('input', () => {
            const length = messageField.value.length;
            charCount.textContent = length;
            charCount.style.color = length > 500 ? '#dc3545' : '#6c757d';
        });

        // Initialize character count on page load
        charCount.textContent = messageField.value.length;
    });

    // Smooth Scroll
    function scrollToSupport() {
        document.getElementById('support').scrollIntoView({
            behavior: 'smooth'
        });
    }

    // Auto Refresh Content
    async function refreshContent() {
        try {
            const response = await fetch(window.location.href);
            const newContent = await response.text();
            const parser = new DOMParser();
            const newDoc = parser.parseFromString(newContent, 'text/html');
            
            // Update promotions
            document.querySelector('#support').outerHTML = 
                newDoc.querySelector('#support').outerHTML;
            
            // Show refresh feedback
            showToast('تم تحديث المحتوى بنجاح', 'success');
        } catch (error) {
            showToast('فشل في تحديث المحتوى', 'danger');
        }
    }

    // Toast Notification
    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.style.position = 'fixed';
        toast.style.bottom = '20px';
        toast.style.left = '20px';
        toast.style.zIndex = '9999';
        
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" 
                    data-bs-dismiss="toast"></button>
            </div>
        `;
        
        document.body.appendChild(toast);
        new bootstrap.Toast(toast, { autohide: true, delay: 3000 }).show();
    }

    // Auto-check for updates every 2 minutes
    setInterval(refreshContent, 120000);
</script>

<?php
function truncate($text, $length) {
    if (mb_strlen($text) > $length) {
        return mb_substr($text, 0, $length) . '...';
    }
    return $text;
}

require_once 'includes/footer.php';
?>