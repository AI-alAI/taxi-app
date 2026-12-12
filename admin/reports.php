<?php
require_once '../confing.php';

// Handle filters
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

try {
    // Base query for ride reports
    $sql = "SELECT 
                r.id AS ride_id,
                u.fullname AS passenger_name,
                du.fullname AS driver_name,
                r.pickup_location,
                r.destination,
                r.fare,
                r.ride_date,
                r.status,
                r.payment_method
            FROM rides r
            JOIN users u ON r.user_id = u.id
            JOIN drivers d ON r.driver_id = d.id
            JOIN users du ON d.user_id = du.id
            WHERE 1=1";
    
    $params = [];

    // Add date filters
    if ($start_date) {
        $sql .= " AND DATE(r.ride_date) >= ?";
        $params[] = $start_date;
    }
    if ($end_date) {
        $sql .= " AND DATE(r.ride_date) <= ?";
        $params[] = $end_date;
    }

    // Prepare and execute query
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rides = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Report error: " . $e->getMessage());
    die("خطأ في توليد التقرير: " . $e->getMessage());
}
require_once 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقارير الرحلات - نظام النقل الذكي</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Tahoma', Arial, sans-serif;
        }
        .report-header {
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            padding: 1rem;
            margin-bottom: 2rem;
        }
        .status-badge {
            padding: 0.25rem 0.6rem;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,.03);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="report-header">
            <h1 class=" mb-4">تقارير الرحلات</h1>
            
            <!-- Filter Form -->
            <form method="GET" class="bg-white p-4 rounded shadow-sm mb-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">تاريخ البدء:</label>
                        <input type="date" name="start_date" 
                               value="<?= htmlspecialchars($start_date) ?>" 
                               class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">تاريخ الانتهاء:</label>
                        <input type="date" name="end_date" 
                               value="<?= htmlspecialchars($end_date) ?>" 
                               class="form-control">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel-fill"></i> تطبيق الفلتر
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Report Table -->
        <div class="card shadow">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#ID</th>
                                <th>الراكب</th>
                                <th>السائق</th>
                                <th>موقع التوصيل</th>
                                <th>الوجهة</th>
                                <th>المبلغ</th>
                                <th>الحالة</th>
                                <th>طريقة الدفع</th>
                                <th>تاريخ الرحلة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($rides)): ?>
                                <?php foreach ($rides as $ride): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($ride['ride_id']) ?></td>
                                        <td><?= htmlspecialchars($ride['passenger_name']) ?></td>
                                        <td><?= htmlspecialchars($ride['driver_name']) ?></td>
                                        <td><?= htmlspecialchars($ride['pickup_location']) ?></td>
                                        <td><?= htmlspecialchars($ride['destination']) ?></td>
                                        <td><?= number_format($ride['fare'], 2) ?> ر.س</td>
                                        <td>
                                            <span class="status-badge 
                                                <?= $ride['status'] == 'completed' ? 'bg-success' : '' ?>
                                                <?= $ride['status'] == 'canceled' ? 'bg-danger' : 'bg-secondary' ?>">
                                                <?= htmlspecialchars(ucfirst($ride['status'])) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars(ucfirst($ride['payment_method'])) ?></td>
                                        <td><?= htmlspecialchars($ride['ride_date']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4">لا توجد رحلات متاحة</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Export Buttons -->
        <div class="mt-4 text-center">
            <button class="btn btn-success me-2" onclick="window.print()">
                <i class="bi bi-printer-fill"></i> طباعة
            </button>
            <a href="export.php" class="btn btn-warning">
                <i class="bi bi-file-earmark-excel-fill"></i> تصدير Excel 
            </a>
        </div>
    </div>

    <!-- Bootstrap 5 JS + Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">

    <!-- DataTables -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs5/dt-1.12.1/datatables.min.css"/>
    <script type="text/javascript" src="https://cdn.datatables.net/v/bs5/dt-1.12.1/datatables.min.js"></script>

    <!-- Initialize DataTable -->
    <script>
        $(document).ready(function() {
            $('table').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.12.1/i18n/ar.json'
                },
                dom: '<"row"<"col-md-6"l><"col-md-6"f>>rtip',
                pageLength: 10
            });
        });
    </script>
</body>
</html>