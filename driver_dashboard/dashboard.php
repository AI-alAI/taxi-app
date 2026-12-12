<?php
ob_start();
session_start();

require_once '../confing.php';
require_once 'includes/header.php';

// Authentication check
if (!isset($_SESSION['driver_id'])) {
    header('Location: login.php');
    exit();
}

// Initialize CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$driver_id = $_SESSION['driver_id'];

try {
    // Get driver profile
    $stmt = $conn->prepare("SELECT * FROM drivers WHERE id = ?");
    $stmt->execute([$driver_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$driver) {
        throw new Exception("Driver not found");
    }

    // Initialize stats array
    $stats = [
        'total_trips' => 0,
        'total_earnings' => 0.00,
        'avg_rating' => 0.0,
        'active_trips' => 0
    ];

    // Get stats data
    $stmt = $conn->prepare("SELECT COUNT(id) AS total_trips, 
                           COALESCE(SUM(fare), 0) AS total_earnings 
                           FROM rides 
                           WHERE driver_id = ? AND status = 'completed'");
    $stmt->execute([$driver_id]);
    $trips_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats = array_merge($stats, $trips_data);

    $stmt = $conn->prepare("SELECT COALESCE(AVG(rating), 0) AS avg_rating 
                           FROM ratings 
                           WHERE driver_id = ?");
    $stmt->execute([$driver_id]);
    $rating_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['avg_rating'] = round($rating_data['avg_rating'], 1);

    $stmt = $conn->prepare("SELECT COUNT(id) AS active_trips 
                           FROM rides 
                           WHERE driver_id = ? 
                           AND status IN ('accepted', 'started')");
    $stmt->execute([$driver_id]);
    $active_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['active_trips'] = $active_data['active_trips'] ?? 0;

    // Get chart data
    $weekly_earnings = $conn->prepare("SELECT YEARWEEK(created_at) AS week, SUM(fare) AS total 
                                      FROM rides 
                                      WHERE driver_id = ? 
                                      GROUP BY YEARWEEK(created_at) 
                                      ORDER BY week DESC LIMIT 6");
    $weekly_earnings->execute([$driver_id]);
    $weekly_earnings_data = $weekly_earnings->fetchAll();

    $ride_statuses = $conn->prepare("SELECT status, COUNT(*) AS count 
                                    FROM rides 
                                    WHERE driver_id = ? 
                                    GROUP BY status");
    $ride_statuses->execute([$driver_id]);
    $ride_status_data = $ride_statuses->fetchAll();

     if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new Exception("Invalid CSRF token");
        }

        $valid_actions = ['accept', 'start', 'complete', 'cancel'];
        $action = $_POST['action'];
        $ride_id = (int)($_POST['ride_id'] ?? 0);

        if (in_array($action, $valid_actions) ){
            $status_map = [
                'accept' => 'accepted',
                'start' => 'started',
                'complete' => 'completed',
                'cancel' => 'canceled'
            ];

            $stmt = $conn->prepare("UPDATE rides 
                                   SET status = ? 
                                   WHERE id = ? 
                                   AND driver_id = ? 
                                   AND status NOT IN ('completed', 'canceled')");
            $stmt->execute([$status_map[$action], $ride_id, $driver_id]);
            
            // Redirect to prevent form resubmission
            header("Location: dashboard.php");
            exit();
        }
    }

    // Get current ride and requests
    $current_ride = [];
    $stmt = $conn->prepare("SELECT * FROM rides 
                           WHERE driver_id = ? 
                           AND status IN ('accepted', 'started') 
                           ORDER BY created_at DESC 
                           LIMIT 1");
    $stmt->execute([$driver_id]);
    $current_ride = $stmt->fetch(PDO::FETCH_ASSOC);

    $requests = [];
    $stmt = $conn->prepare("SELECT * FROM rides 
                           WHERE status = 'requested' 
                           ORDER BY created_at DESC 
                           LIMIT 5");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
} catch (Exception $e) {
    $error = $e->getMessage();
}
// جلب بيانات السائق مع الjoin
$stmt = $conn->prepare("
    SELECT drivers.*, users.fullname 
    FROM drivers 
    INNER JOIN users ON drivers.user_id = users.id 
    WHERE drivers.id = ?
");
$stmt->execute([$_SESSION['driver_id']]);
$driver = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة تحكم السائق</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --secondary: #64748b;
            --success: #16a34a;
            --warning: #f59e0b;
            --danger: #dc2626;
            --light: #f8fafc;
            --dark: #1e293b;
        }

        body {
            background-color: #f8fafc;
            font-family: 'Tajawal', sans-serif;
        }

        .stat-card {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            padding: 1.5rem;
            border-radius: 1rem;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .dashboard-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .chart-header {
            border-bottom: 2px solid #f1f5f9;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
        }

        .ride-card {
            border-left: 4px solid var(--primary);
            position: relative;
            overflow: hidden;
            background: white;
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .btn-action {
            border-radius: 8px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.2s;
            color: white;
        }

        .btn-accept { background-color: var(--success); }
        .btn-start { background-color: var(--primary); }
        .btn-complete { background-color: var(--warning); }
        .btn-cancel { background-color: var(--danger); }

        .btn-action:hover {
            filter: brightness(90%);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            background-color: white;
            border-radius: 1rem;
            color: #64748b;
        }
        .ride-card {
    background: #fff;
    border-radius: 12px;
    padding: 1.25rem;
    margin-bottom: 1rem;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    border-left: 4px solid var(--primary);
    transition: transform 0.2s;
}

.ride-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.truncate {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 200px;
}

.empty-state {
    text-align: center;
    padding: 2rem;
    background: #f8f9fa;
    border-radius: 12px;
    color: #64748b;
}

.border-start {
    border-left: 1px solid #e2e8f0 !important;
}

.btn-action {
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-action.btn-sm {
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
}
.bg-black {
    background-color: #000000;
}
    </style>
</head>
<body>

 <?php include 'includes/header.php'; ?>

 <?php include 'includes/sidebar.php'; ?>

<div class="container-fluid py-4 px-4">
    <div class="row g-4">
        <!-- Header -->
  <!-- Header -->
<div class="col-12 d-flex justify-content-between align-items-center bg-black text-white p-3 rounded">
    <h3 class="text-white mb-0">
        <i class="fas fa-user-circle me-2"></i>
        مرحباً <?= htmlspecialchars($driver['fullname'] ?? 'السائق') ?>
    </h3>
    <div class="text-white-50">
        <i class="fas fa-calendar-alt me-2"></i>
        <?= date('Y/m/d') ?>
    </div>
</div>
        <!-- Stats Cards -->
        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card d-flex justify-content-between align-items-center">
                <div>
                    <div class="mb-2">الرحلات المكتملة</div>
                    <h3><?= $stats['total_trips'] ?></h3>
                </div>
                <div class="stat-icon"><i class="fas fa-road fa-lg"></i></div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card d-flex justify-content-between align-items-center">
                <div>
                    <div class="mb-2">إجمالي الأرباح</div>
                    <h3><?= number_format($stats['total_earnings'], 2) ?> د.إ</h3>
                </div>
                <div class="stat-icon"><i class="fas fa-coins fa-lg"></i></div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card d-flex justify-content-between align-items-center">
                <div>
                    <div class="mb-2">متوسط التقييم</div>
                    <h3><?= number_format($stats['avg_rating'], 1) ?>/5</h3>
                </div>
                <div class="stat-icon"><i class="fas fa-star fa-lg"></i></div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card d-flex justify-content-between align-items-center">
                <div>
                    <div class="mb-2">الرحلات النشطة</div>
                    <h3><?= $stats['active_trips'] ?></h3>
                </div>
                <div class="stat-icon"><i class="fas fa-bolt fa-lg"></i></div>
            </div>
        </div>

        <!-- Weekly Earnings Chart -->
        <div class="col-12 col-xl-8">
            <div class="dashboard-card">
                <div class="chart-header">
                    <h6>الإيرادات الأسبوعية</h6>
                    <small class="text-muted">آخر 6 أسابيع</small>
                </div>
                <canvas id="weeklyEarningsChart" height="120"></canvas>
            </div>
        </div>

        <!-- Ride Statuses Chart -->
        <div class="col-12 col-xl-4">
            <div class="dashboard-card">
                <div class="chart-header">
                    <h6>حالات الرحلات</h6>
                    <small class="text-muted">حسب الحالة</small>
                </div>
                <canvas id="rideStatusChart" height="220"></canvas>
            </div>
        </div>

        <!-- Current Ride -->
        <!-- Current Ride Section -->
<div class="col-12 col-xl-8">
    <div class="dashboard-card">
        <div class="chart-header">
            <h6>الرحلة الحالية</h6>
            <small class="text-muted">تفاصيل الرحلة الجارية</small>
        </div>
        
        <?php if (!empty($current_ride)): ?>
        <div class="ride-card">
            <div class="row g-3">
                <!-- Ride Details -->
                <div class="col-md-8">
                    <div class="d-flex align-items-center mb-3">
                        <h5 class="mb-0">الرحلة #<?= $current_ride['id'] ?></h5>
                        <span class="badge bg-primary ms-2"><?= $current_ride['fare'] ?> د.إ</span>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-map-marker-alt text-danger me-2"></i>
                            <div>
                                <small class="text-muted">نقطة الالتقاط</small>
                                <p class="mb-0"><?= $current_ride['pickup_location'] ?></p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-center">
                            <i class="fas fa-flag-checkered text-success me-2"></i>
                            <div>
                                <small class="text-muted">الوجهة</small>
                                <p class="mb-0"><?= $current_ride['destination'] ?? 'لم يتم تحديد' ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-2">
                        <div class="col-6">
                            <small class="text-muted">وقت الرحلة</small>
                            <p class="mb-0"><?= date('H:i', strtotime($current_ride['ride_time'])) ?></p>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">طريقة الدفع</small>
                            <p class="mb-0"><?= $current_ride['payment_method'] ?? 'نقدي' ?></p>
                        </div>
                    </div>
                </div>

                <!-- Ride Actions -->
                <div class="col-md-4 border-start">
                    <form method="post" class="h-100 d-flex flex-column justify-content-between">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="ride_id" value="<?= $current_ride['id'] ?>">
                        
                        <div>
                            <small class="text-muted">حالة الرحلة</small>
                            <div class="badge bg-<?= $current_ride['status'] === 'accepted' ? 'warning' : 'primary' ?>">
                                <?= [
                                    'accepted' => 'مقبولة',
                                    'started' => 'قيد التنفيذ'
                                ][$current_ride['status']] ?>
                            </div>
                        </div>

                        <?php if ($current_ride['status'] === 'accepted'): ?>
                            <button type="submit" name="action" value="start" 
                                    class="btn btn-action btn-primary w-100 mt-3">
                                <i class="fas fa-play me-1"></i> بدء الرحلة
                            </button>
                        <?php else: ?>
                            <button type="submit" name="action" value="complete" 
                                    class="btn btn-action btn-success w-100 mt-3">
                                <i class="fas fa-check me-1"></i> إنهاء الرحلة
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-car fa-3x mb-3 text-muted"></i>
            <p class="text-muted">لا توجد رحلة نشطة حالياً</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Ride Requests -->
<div class="col-12 col-xl-4">
    <div class="dashboard-card">
        <div class="chart-header">
            <h6>طلبات الرحلات الجديدة</h6>
            <small class="text-muted">آخر 5 طلبات</small>
        </div>

        <?php if (!empty($requests)): ?>
        <div class="ride-list">
            <?php foreach ($requests as $request): ?>
            <div class="ride-card mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="mb-0">الرحلة #<?= $request['id'] ?></h6>
                        <small class="text-muted">
                            <?= date('H:i', strtotime($request['created_at'])) ?>
                        </small>
                    </div>
                    <span class="badge bg-primary"><?= $request['fare'] ?> د.إ</span>
                </div>

                <div class="mb-3">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-map-marker-alt text-danger me-2"></i>
                        <p class="mb-0 truncate"><?= $request['pickup_location'] ?></p>
                    </div>
                    
                    <div class="d-flex align-items-center">
                        <i class="fas fa-flag-checkered text-success me-2"></i>
                        <p class="mb-0 truncate"><?= $request['destination'] ?? 'لم يتم تحديد' ?></p>
                    </div>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="ride_id" value="<?= $request['id'] ?>">
                    <div class="d-grid gap-2">
                        <button type="submit" name="action" value="accept" 
                                class="btn btn-action btn-primary btn-sm">
                            <i class="fas fa-check me-1"></i> قبول الطلب
                        </button>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-bell-slash fa-3x mb-3 text-muted"></i>
            <p class="text-muted">لا توجد طلبات جديدة</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Weekly Earnings Chart
    const weeklyEarnings = new Chart(document.getElementById('weeklyEarningsChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(function($w) {
                $y = substr($w['week'], 0, 4);
                $wN = substr($w['week'], 4);
                return "أسبوع $wN - $y";
            }, $weekly_earnings_data)) ?>,
            datasets: [{
                label: 'الأرباح بالدرهم',
                data: <?= json_encode(array_column($weekly_earnings_data, 'total')) ?>,
                backgroundColor: '#6366f1',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => `${ctx.parsed.y.toFixed(2)} درهم` } }
            },
            scales: {
                x: { ticks: { color: '#64748b' }, grid: { display: false } },
                y: { 
                    beginAtZero: true,
                    ticks: { callback: v => `${v} درهم`, color: '#64748b' },
                    grid: { color: '#e2e8f0' }
                }
            }
        }
    });

    // Ride Status Chart
    const rideStatus = new Chart(document.getElementById('rideStatusChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_map(function($s) {
                return [
                    'completed' => 'مكتملة',
                    'in_progress' => 'قيد التنفيذ',
                    'pending' => 'قيد الانتظار',
                    'canceled' => 'ملغاة',
                    'accepted' => 'مقبولة'
                ][$s['status']] ?? $s['status'];
            }, $ride_status_data)) ?>,
            datasets: [{
                data: <?= json_encode(array_column($ride_status_data, 'count')) ?>,
                backgroundColor: ['#10b981', '#6366f1', '#f59e0b', '#ef4444', '#8b5cf6'],
                borderWidth: 2,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'left', labels: { color: '#1e293b' } } }
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>
</body>
</html>





