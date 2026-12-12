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
$stmt = $conn->prepare("SELECT * FROM support_tickets WHERE driver_id = ? ORDER BY created_at DESC");
$stmt->execute([$driver_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>الدعم الفني - نظام السائقين</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2196F3;  /* Blue color */
            --secondary-color: #1976D2; /* Darker blue */
            --accent-color: #00c853;
            --text-light: #f8f9fa;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: #f8f9fa;
        }

        .ticket-card {
            background: white;
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            margin-bottom: 1.5rem;
        }

        .ticket-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(33, 150, 243, 0.12); /* Blue shadow */
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-open {
            background: #e8f5e9;
            color: #00c853;
        }

        .status-in_progress {
            background: #fff3e0;
            color: #2196F3; /* Blue color */
        }

        .status-resolved {
            background: #f5f5f5;
            color: #616161;
        }

        .ticket-date {
            color: #757575;
            font-size: 0.9rem;
        }

        .btn-uber {
            background: var(--primary-color);
            color: white;
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid var(--secondary-color);
        }

        .btn-uber:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .btn-outline-dark {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline-dark:hover {
            background: var(--primary-color);
            color: white;
        }

        .empty-state {
            background: white;
            border-radius: 16px;
            padding: 3rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h2 class="fw-bold mb-0"><i class="fas fa-headset me-2"></i>مركز الدعم</h2>
        <a href="new_ticket.php" class="btn btn-uber">
            <i class="fas fa-plus-circle me-2"></i>تذكرة جديدة
        </a>
    </div>

    <?php if (count($tickets) > 0): ?>
        <div class="row">
            <?php foreach ($tickets as $ticket): ?>
                <div class="col-12">
                    <div class="ticket-card p-4">
                        <div class="row align-items-center">
                            <!-- Ticket Type -->
                            <div class="col-md-2 mb-3 mb-md-0">
                                <div class="d-flex align-items-center">
                                    <div class="me-2">
                                        <?php if ($ticket['ticket_type'] === 'technical'): ?>
                                            <i class="fas fa-tools text-primary fs-5"></i>
                                        <?php elseif ($ticket['ticket_type'] === 'financial'): ?>
                                            <i class="fas fa-wallet text-success fs-5"></i>
                                        <?php else: ?>
                                            <i class="fas fa-question-circle text-secondary fs-5"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">النوع</small>
                                        <span class="fw-bold">
                                            <?php switch($ticket['ticket_type']) {
                                                case 'technical': echo 'فني'; break;
                                                case 'financial': echo 'مالي'; break;
                                                default: echo 'عام'; 
                                            } ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Ticket Content -->
                            <div class="col-md-5 mb-3 mb-md-0">
                                <h5 class="fw-bold mb-1"><?= htmlspecialchars($ticket['subject']) ?></h5>
                                <p class="text-muted mb-0">
                                    <?= htmlspecialchars(mb_strimwidth($ticket['description'], 0, 60, "...")) ?>
                                </p>
                            </div>

                            <!-- Status & Date -->
                            <div class="col-md-3 mb-3 mb-md-0">
                                <div class="d-flex align-items-center justify-content-md-center">
                                    <div>
                                        <div class="status-badge <?= 'status-' . $ticket['status'] ?>">
                                            <?php switch($ticket['status']) {
                                                case 'open': echo 'مفتوحة'; break;
                                                case 'in_progress': echo 'قيد المعالجة'; break;
                                                default: echo 'تم الحل'; 
                                            } ?>
                                        </div>
                                        <div class="ticket-date mt-1">
                                            <?= date('d/m/Y - H:i', strtotime($ticket['created_at'])) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action -->
                            <div class="col-md-2 text-end">
                                <a href="reply_ticket.php?id=<?= $ticket['id'] ?>" 
                                   class="btn btn-outline-dark btn-sm px-4 py-2 rounded-pill">
                                   <i class="fas fa-chevron-left me-2"></i>عرض
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <div class="empty-state text-center py-5">
            <div class="mb-4">
                <i class="fas fa-inbox fa-3x text-muted mb-4"></i>
                <h4 class="fw-bold mb-3">لا توجد تذاكر حتى الآن</h4>
                <p class="text-muted mb-4">يمكنك فتح تذكرة جديدة للاستفسار عن أي مشكلة تواجهك</p>
                <a href="new_ticket.php" class="btn btn-uber">
                    <i class="fas fa-plus-circle me-2"></i>فتح تذكرة جديدة
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>