<?php
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once '../confing.php';

$driver_id = $_SESSION['driver_id'];
$earnings = [
    'total' => 0,
    'peak' => 0,
    'off_peak' => 0,
    'weekly' => [],
    'monthly' => [],
    'yearly' => [],
    'today' => 0,
    'yesterday' => 0
];

try {
    // Total earnings
    $stmt = $conn->prepare("SELECT SUM(fare) as total FROM rides WHERE driver_id = ?");
    $stmt->execute([$driver_id]);
    $earnings['total'] = $stmt->fetchColumn() ?: 0;

    // Peak hours earnings (5pm-9pm)
    $stmt = $conn->prepare("SELECT SUM(fare) as peak FROM rides WHERE driver_id = ? AND HOUR(start_time) BETWEEN 17 AND 21");
    $stmt->execute([$driver_id]);
    $earnings['peak'] = $stmt->fetchColumn() ?: 0;
    $earnings['off_peak'] = $earnings['total'] - $earnings['peak'];

    // Today's earnings
    $stmt = $conn->prepare("SELECT SUM(fare) as today FROM rides WHERE driver_id = ? AND DATE(start_time) = CURDATE()");
    $stmt->execute([$driver_id]);
    $earnings['today'] = $stmt->fetchColumn() ?: 0;

    // Yesterday's earnings
    $stmt = $conn->prepare("SELECT SUM(fare) as yesterday FROM rides WHERE driver_id = ? AND DATE(start_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
    $stmt->execute([$driver_id]);
    $earnings['yesterday'] = $stmt->fetchColumn() ?: 0;

    // Weekly earnings
    $stmt = $conn->prepare("SELECT DATE(start_time) as date, SUM(fare) as total 
                            FROM rides 
                            WHERE driver_id = ? AND start_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                            GROUP BY date 
                            ORDER BY date");
    $stmt->execute([$driver_id]);
    
    // Fill missing days with 0
    $last7Days = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $last7Days[$date] = 0;
    }
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $last7Days[$row['date']] = (float)$row['total'];
    }
    
    foreach ($last7Days as $date => $total) {
        $dayName = date('D', strtotime($date));
        $earnings['weekly'][$dayName] = $total;
    }

    // Monthly earnings (last 12 months)
    $stmt = $conn->prepare("SELECT DATE_FORMAT(start_time, '%Y-%m') as month, SUM(fare) as total 
                            FROM rides 
                            WHERE driver_id = ? AND start_time >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                            GROUP BY month 
                            ORDER BY month");
    $stmt->execute([$driver_id]);
    
    // Fill missing months with 0
    $last12Months = [];
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $last12Months[$month] = 0;
    }
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $last12Months[$row['month']] = (float)$row['total'];
    }
    
    foreach ($last12Months as $month => $total) {
        $monthName = date('M', strtotime($month));
        $earnings['monthly'][$monthName] = $total;
    }

    // Yearly earnings (last 5 years)
    $stmt = $conn->prepare("SELECT YEAR(start_time) as year, SUM(fare) as total 
                            FROM rides 
                            WHERE driver_id = ? AND start_time >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR)
                            GROUP BY year 
                            ORDER BY year");
    $stmt->execute([$driver_id]);
    
    // Fill missing years with 0
    $last5Years = [];
    $currentYear = date('Y');
    for ($i = 4; $i >= 0; $i--) {
        $year = $currentYear - $i;
        $last5Years[$year] = 0;
    }
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $last5Years[$row['year']] = (float)$row['total'];
    }
    
    foreach ($last5Years as $year => $total) {
        $earnings['yearly'][$year] = $total;
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم السائق - الإيرادات</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #1e40af;
            --accent: #3b82f6;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --background: #f8fafc;
            --card-bg: #ffffff;
            --text: #1f2937;
            --text-light: #6b7280;
            --border: #e2e8f0;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --radius: 12px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--background);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            background-color: var(--background);
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .dashboard-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .stat-trend {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .trend-up {
            color: var(--success);
        }

        .trend-down {
            color: var(--danger);
        }

        .performance-section {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1.4rem;
            font-weight: 600;
        }

        .period-selector {
            display: flex;
            gap: 0.5rem;
            background: #f1f5f9;
            padding: 0.5rem;
            border-radius: 8px;
        }

        .period-btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            border: none;
            background: none;
            color: var(--text-light);
            cursor: pointer;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        .period-btn.active {
            background: var(--primary);
            color: white;
        }

        .comparison-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }

        .change-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 24px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .positive {
            background: #dcfce7;
            color: #16a34a;
        }

        .negative {
            background: #fee2e2;
            color: #dc2626;
        }

        .chart-container {
            height: 350px;
            margin-top: 2rem;
            position: relative;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .summary-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
        }

        .summary-card h3 {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            color: var(--text-light);
        }

        .summary-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .english-numbers {
            font-family: 'Courier New', monospace;
            letter-spacing: 1px;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .comparison-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .period-selector {
                width: 100%;
            }
            
            .period-btn {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php require_once 'includes/sidebar.php'; ?>
        
        <div class="main-content">
            <div class="dashboard-header">
                <h1>لوحة تحكم الإيرادات</h1>
                <div class="period-selector">
                    <button class="period-btn active" data-period="week">أسبوع</button>
                    <button class="period-btn" data-period="month">شهر</button>
                    <button class="period-btn" data-period="year">سنة</button>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon"><i class="fas fa-wallet"></i></div>
                        <div>
                            <div class="stat-label">إجمالي الأرباح</div>
                            <div class="stat-value english-numbers"><?php echo number_format($earnings['total'], 2); ?> درهم</div>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-arrow-up"></i>
                                <span>12% عن الشهر الماضي</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                            <i class="fas fa-sun"></i>
                        </div>
                        <div>
                            <div class="stat-label">أرباح اليوم</div>
                            <div class="stat-value english-numbers"><?php echo number_format($earnings['today'], 2); ?> درهم</div>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-arrow-up"></i>
                                <span>8% عن أمس</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div>
                            <div class="stat-label">أرباح الذروة</div>
                            <div class="stat-value english-numbers"><?php echo number_format($earnings['peak'], 2); ?> درهم</div>
                            <div class="stat-trend">
                                <span>متوسط: <?php echo number_format($earnings['peak'] / 7, 2); ?> درهم/يوم</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="performance-section">
                <div class="section-header">
                    <h2 class="section-title">تحليل الأرباح</h2>
                </div>

                <div class="comparison-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">مقارنة مع الأمس</div>
                                <div class="stat-value english-numbers"><?php echo number_format($earnings['today'], 2); ?> درهم</div>
                                <?php 
                                $difference = $earnings['today'] - $earnings['yesterday'];
                                $percentage = $earnings['yesterday'] > 0 ? ($difference / $earnings['yesterday']) * 100 : 100;
                                ?>
                                <div class="change-indicator <?php echo $difference >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo $difference >= 0 ? '<i class="fas fa-arrow-up"></i>' : '<i class="fas fa-arrow-down"></i>'; ?> 
                                    <?php echo number_format(abs($percentage), 2); ?>%
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">أمس</div>
                                <div class="stat-value english-numbers"><?php echo number_format($earnings['yesterday'], 2); ?> درهم</div>
                                <div class="stat-label">متوسط الذروة: <?php echo number_format($earnings['peak'] / 7, 2); ?> درهم</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="chart-container">
                    <canvas id="earningsChart"></canvas>
                </div>
            </div>

            <div class="summary-cards">
                <div class="summary-card">
                    <h3>أفضل شهر</h3>
                    <?php 
                    $bestMonth = 'يناير';
                    $bestMonthValue = 0;
                    if (!empty($earnings['monthly'])) {
                        $bestMonthValue = max($earnings['monthly']);
                        $bestMonth = array_search($bestMonthValue, $earnings['monthly']);
                    }
                    ?>
                    <div class="summary-value english-numbers"><?php echo number_format($bestMonthValue, 2); ?> درهم</div>
                    <div class="stat-label"><?php echo $bestMonth; ?></div>
                </div>
                
                <div class="summary-card">
                    <h3>متوسط الأرباح اليومية</h3>
                    <div class="summary-value english-numbers"><?php echo number_format($earnings['total'] / 30, 2); ?> درهم</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        <span>15% عن الشهر الماضي</span>
                    </div>
                </div>
                
                <div class="summary-card">
                    <h3>أفضل سنة</h3>
                    <?php 
                    $bestYear = date('Y');
                    $bestYearValue = 0;
                    if (!empty($earnings['yearly'])) {
                        $bestYearValue = max($earnings['yearly']);
                        $bestYear = array_search($bestYearValue, $earnings['yearly']);
                    }
                    ?>
                    <div class="summary-value english-numbers"><?php echo number_format($bestYearValue, 2); ?> درهم</div>
                    <div class="stat-label"><?php echo $bestYear; ?></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get chart context
            const ctx = document.getElementById('earningsChart').getContext('2d');
            
            // Weekly data from PHP
            const weeklyData = {
                labels: <?= json_encode(array_keys($earnings['weekly'])) ?>,
                data: <?= json_encode(array_values($earnings['weekly'])) ?>
            };
            
            // Monthly data from PHP
            const monthlyData = {
                labels: <?= json_encode(array_keys($earnings['monthly'])) ?>,
                data: <?= json_encode(array_values($earnings['monthly'])) ?>
            };
            
            // Yearly data from PHP
            const yearlyData = {
                labels: <?= json_encode(array_keys($earnings['yearly'])) ?>,
                data: <?= json_encode(array_values($earnings['yearly'])) ?>
            };
            
            // Chart configuration
            const chartConfig = {
                type: 'line',
                data: {
                    labels: weeklyData.labels,
                    datasets: [{
                        label: 'الأرباح',
                        data: weeklyData.data,
                        borderColor: '#2563eb',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true,
                        backgroundColor: function(ctx) {
                            const gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, 400);
                            gradient.addColorStop(0, 'rgba(37, 99, 235, 0.15)');
                            gradient.addColorStop(1, 'rgba(37, 99, 235, 0.01)');
                            return gradient;
                        },
                        pointStyle: 'circle',
                        pointRadius: 5,
                        pointHoverRadius: 8,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#2563eb',
                        pointBorderWidth: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#ffffff',
                            titleColor: '#1f2937',
                            bodyColor: '#6b7280',
                            borderColor: '#e5e7eb',
                            borderWidth: 1,
                            padding: 12,
                            titleFont: { size: 14, weight: 'bold' },
                            bodyFont: { size: 13 },
                            callbacks: {
                                label: (ctx) => `درهم ${ctx.raw?.toFixed(2) || '0.00'}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { 
                                color: '#e5e7eb',
                                drawBorder: false
                            },
                            ticks: {
                                color: '#6b7280',
                                callback: (value) => `درهم ${value}`
                            }
                        },
                        x: {
                            grid: { 
                                display: false,
                                drawBorder: false
                            },
                            ticks: { 
                                color: '#6b7280',
                                font: { size: 12 }
                            }
                        }
                    },
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    hover: {
                        mode: 'nearest',
                        intersect: true
                    }
                }
            };
            
            // Create initial chart
            const earningsChart = new Chart(ctx, chartConfig);
            
            // Period selector functionality
            const periodButtons = document.querySelectorAll('.period-btn');
            periodButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    periodButtons.forEach(btn => btn.classList.remove('active'));
                    
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    // Get selected period
                    const period = this.getAttribute('data-period');
                    
                    // Update chart based on selected period
                    let newData, newLabel;
                    
                    switch(period) {
                        case 'week':
                            newData = weeklyData;
                            newLabel = 'الأرباح اليومية';
                            break;
                        case 'month':
                            newData = monthlyData;
                            newLabel = 'الأرباح الشهرية';
                            break;
                        case 'year':
                            newData = yearlyData;
                            newLabel = 'الأرباح السنوية';
                            break;
                        default:
                            newData = weeklyData;
                            newLabel = 'الأرباح اليومية';
                    }
                    
                    // Update chart data
                    earningsChart.data.labels = newData.labels;
                    earningsChart.data.datasets[0].data = newData.data;
                    earningsChart.data.datasets[0].label = newLabel;
                    earningsChart.update();
                });
            });
            
            // Toggle sidebar on mobile
            const sidebarToggle = document.querySelector('.sidebar-toggle');
            const sidebar = document.querySelector('.sidebar');
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                });
            }
        });
    </script>
</body>
</html>

<?php require_once 'includes/footer.php'; ?>