<?php
require_once 'includes/header.php';
require_once '../confing.php';

$stats = [
    'total_users' => 0,
    'total_drivers' => 0,
    'total_rides' => 0,
    'total_earnings' => 0,
    'weekly_earnings' => [],
    'ride_statuses' => []
];

try {
    $stats['total_users'] = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['total_drivers'] = $conn->query("SELECT COUNT(*) FROM drivers")->fetchColumn();
    $result = $conn->query("SELECT COUNT(*), SUM(fare) FROM rides")->fetch(PDO::FETCH_NUM);
    $stats['total_rides'] = $result[0];
    $stats['total_earnings'] = $result[1] ?? 0;

    $stmt = $conn->query("SELECT YEARWEEK(created_at) AS week, SUM(fare) AS total FROM rides GROUP BY YEARWEEK(created_at) ORDER BY week DESC LIMIT 6");
    $stats['weekly_earnings'] = $stmt->fetchAll();

    $stmt = $conn->query("SELECT status, COUNT(*) AS count FROM rides GROUP BY status");
    $stats['ride_statuses'] = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة التحكم</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Tajawal', sans-serif;
        }
        .stat-card {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            padding: 1.5rem;
            border-radius: 1rem;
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
        }
        .chart-header {
            border-bottom: 2px solid #f1f5f9;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
        }
    </style>
</head>
<body>

<div class="container-fluid py-4 px-4">
    <div class="row g-4">
        <!-- Header -->
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h3 class="text-dark">لوحة التحكم</h3>
            <div class="text-muted"><i class="fas fa-calendar-alt me-2"></i><?= date('Y/m/d') ?></div>
        </div>

        <!-- Stats Cards -->
        <?php
        $cards = [
            ['label' => 'المستخدمين', 'value' => $stats['total_users'], 'icon' => 'fa-users'],
            ['label' => 'السائقين', 'value' => $stats['total_drivers'], 'icon' => 'fa-car'],
            ['label' => 'الرحلات', 'value' => $stats['total_rides'], 'icon' => 'fa-route'],
            ['label' => 'الأرباح', 'value' => number_format($stats['total_earnings'], 2) . ' MAD', 'icon' => 'fa-coins']
        ];
        foreach ($cards as $c): ?>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card d-flex justify-content-between align-items-center">
                <div>
                    <div class="mb-2"><?= $c['label'] ?></div>
                    <h3><?= $c['value'] ?></h3>
                </div>
                <div class="stat-icon"><i class="fas <?= $c['icon'] ?> fa-lg"></i></div>
            </div>
        </div>
        <?php endforeach; ?>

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
    </div>
</div>

<!-- Chart Scripts -->
<script>
    // Weekly Earnings Chart
    const weeklyEarnings = document.getElementById('weeklyEarningsChart').getContext('2d');
    new Chart(weeklyEarnings, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(function($w) {
                $y = substr($w['week'], 0, 4);
                $wN = substr($w['week'], 4);
                return "أسبوع $wN - $y";
            }, $stats['weekly_earnings'])) ?>,
            datasets: [{
                label: 'الأرباح بالدرهم',
                data: <?= json_encode(array_column($stats['weekly_earnings'], 'total')) ?>,
                backgroundColor: '#6366f1',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.parsed.y.toFixed(2)} درهم`
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: '#64748b' },
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: v => `${v} درهم`,
                        color: '#64748b'
                    },
                    grid: { color: '#e2e8f0' }
                }
            }
        }
    });

    // Ride Statuses Chart
    const rideStatus = document.getElementById('rideStatusChart').getContext('2d');
    new Chart(rideStatus, {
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
            }, $stats['ride_statuses'])) ?>,
            datasets: [{
                data: <?= json_encode(array_column($stats['ride_statuses'], 'count')) ?>,
                backgroundColor: ['#10b981', '#6366f1', '#f59e0b', '#ef4444', '#8b5cf6'],
                borderWidth: 2,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'left',
                    labels: { color: '#1e293b' }
                }
            }
        }
    });
</script>

</body>
</html>
