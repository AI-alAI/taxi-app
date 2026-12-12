<?php
session_start();
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once '../confing.php';

if (!isset($_SESSION['driver_id'])) {
    header("Location: login_driver.php");
    exit();
}

$driver_id = $_SESSION['driver_id'];
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

// التحقق من ملكية التذكرة
$stmt = $conn->prepare("SELECT * FROM support_tickets WHERE id = ? AND driver_id = ?");
$stmt->execute([$ticket_id, $driver_id]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    die("التذكرة غير موجودة أو ليس لديك صلاحية الوصول إليها.");
}

// حفظ رد جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        $stmt = $conn->prepare("INSERT INTO ticket_replies (ticket_id, sender, message, created_at) VALUES (?, 'driver', ?, NOW())");
        if ($stmt->execute([$ticket_id, $message])) {
            $success = "تم إرسال الرد بنجاح.";
        } else {
            $error = "فشل في إرسال الرد.";
        }
    } else {
        $error = "يرجى كتابة رسالة قبل الإرسال.";
    }
}

// جلب الردود
$stmt = $conn->prepare("SELECT * FROM ticket_replies WHERE ticket_id = ? ORDER BY created_at ASC");
$stmt->execute([$ticket_id]);
$replies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>متابعة التذكرة</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #F4F6F8;
        }
        .chat-box {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            border: 1px solid #E2E8F0;
        }
        .message {
            padding: 1rem;
            border-radius: 1rem;
            margin-bottom: 1rem;
            max-width: 75%;
            word-wrap: break-word;
        }
        .message.driver {
            background-color: #DBEAFE;
            margin-right: auto;
        }
        .message.support {
            background-color: #FDE68A;
            margin-left: auto;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="mb-4 text-center">
        <h4><i class="bi bi-ticket me-2"></i>متابعة تذكرة: <?= htmlspecialchars($ticket['subject']) ?></h4>
        <p class="text-muted"><?= htmlspecialchars($ticket['description']) ?></p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <div class="chat-box mb-4">
        <?php if (empty($replies)): ?>
            <div class="text-center text-muted">لا توجد ردود بعد</div>
        <?php else: ?>
            <?php foreach ($replies as $reply): ?>
                <div class="message <?= $reply['sender'] ?>">
                    <div><?= nl2br(htmlspecialchars($reply['message'])) ?></div>
                    <div class="text-muted small text-end mt-2"><?= date('d/m/Y H:i', strtotime($reply['created_at'])) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form method="post">
        <div class="mb-3">
            <textarea name="message" rows="4" class="form-control" placeholder="اكتب ردك هنا..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-send me-1"></i>إرسال الرد
        </button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
