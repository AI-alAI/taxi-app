<?php

require_once '../confing.php';

// Handle filters and search
$status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Build base query
$query = "SELECT 
    r.*, 
    u.fullname AS user_name,
    d.car_model,
    d.car_plate,
    dr.fullname AS driver_name
    FROM rides r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN drivers d ON r.driver_id = d.id
    LEFT JOIN users dr ON d.user_id = dr.id
    WHERE 1=1";

$params = [];

// Apply filters
if ($status !== 'all') {
    $query .= " AND r.status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $query .= " AND (u.fullname LIKE ? OR d.car_plate LIKE ? OR r.pickup_location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($start_date)) {
    $query .= " AND DATE(r.created_at) >= ?";
    $params[] = $start_date;
}

if (!empty($end_date)) {
    $query .= " AND DATE(r.created_at) <= ?";
    $params[] = $end_date;
}

$query .= " ORDER BY r.created_at DESC";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $rides = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $rides = [];
}
require_once 'includes/header.php';
//requireAdminAuth();
?>

<div class="container-fluid">
    <h3 class="text-dark mb-4">إدارة الرحلات</h3>

    <!-- Filters Card -->
    <div class="card shadow-sm mb-4 border-primary">
        <div class="card-body">
            <form method="GET">
                <div class="row g-3">
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>جميع الحالات</option>
                            <option value="requested" <?= $status === 'requested' ? 'selected' : '' ?>>مطلوبة</option>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>قيد الانتظار</option>
                            <option value="accepted" <?= $status === 'accepted' ? 'selected' : '' ?>>مقبولة</option>
                            <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>مكتملة</option>
                            <option value="canceled" <?= $status === 'canceled' ? 'selected' : '' ?>>ملغاة</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
                    </div>
                    <div class="col-md-3">
                        <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
                    </div>
                    <div class="col-md-3">
                        <input type="text" 
                            name="search" 
                            class="form-control"
                            placeholder="بحث بالعميل أو السائق أو العنوان"
                            value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-12 text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-2"></i>تصفية
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Rides Table -->
    <div class="card shadow-sm border-primary">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="ridesTable">
                    <thead class="table-light">
                        <tr>
                            <th>العميل</th>
                            <th>السائق</th>
                            <th>نقطة الانطلاق</th>
                            <th>الوجهة</th>
                            <th>التكلفة</th>
                            <th>الحالة</th>
                            <th>تاريخ الطلب</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rides as $ride): ?>
                        <tr>
                            <td><?= htmlspecialchars($ride['user_name']) ?></td>
                            <td>
                                <?php if ($ride['driver_name']): ?>
                                    <?= htmlspecialchars($ride['driver_name']) ?><br>
                                    <small class="text-muted"><?= $ride['car_model'] ?> (<?= $ride['car_plate'] ?>)</small>
                                <?php else: ?>
                                    <span class="text-muted">لا يوجد سائق</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($ride['pickup_location']) ?></td>
                            <td><?= htmlspecialchars($ride['destination']) ?></td>
                            <td><?= number_format($ride['fare'], 2) ?> MAD</td>
                            <td>
                                <span class="badge bg-<?= getStatusColor($ride['status']) ?>">
                                    <?= getStatusText($ride['status']) ?>
                                </span>
                            </td>
                            <td><?= date('Y/m/d H:i', strtotime($ride['created_at'])) ?></td>
                            <td>
                                <a href="ride_details.php?id=<?= $ride['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($ride['status'] !== 'completed' && $ride['status'] !== 'canceled'): ?>
                                    <button class="btn btn-sm btn-danger" 
                                        onclick="confirmCancel(<?= $ride['id'] ?>)">
                                        <i class="fas fa-times"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function confirmCancel(rideId) {
    if (confirm('هل أنت متأكد من إلغاء هذه الرحلة؟')) {
        window.location = `cancel_ride.php?id=${rideId}`;
    }
}

// Initialize DataTable
$(document).ready(function() {
    $('#ridesTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/ar.json'
        },
        order: [[6, 'desc']],
        columnDefs: [
            { orderable: false, targets: [7] }
        ]
    });
});
</script>

<style>
.table-hover tbody tr:hover {
    background-color: #f8f9fa;
}

.badge {
    font-weight: 500;
    padding: 0.5em 0.75em;
}

#ridesTable th {
    background-color: #2563eb;
    color: white;
}

.status-badge {
    font-size: 0.9em;
    min-width: 80px;
    display: inline-block;
    text-align: center;
}
</style>

<?php 
// Helper functions
function getStatusColor($status) {
    switch ($status) {
        case 'completed': return 'success';
        case 'accepted': return 'primary';
        case 'pending': return 'warning';
        case 'requested': return 'info';
        case 'canceled': return 'danger';
        default: return 'secondary';
    }
}

function getStatusText($status) {
    $statuses = [
        'requested' => 'مطلوبة',
        'pending' => 'قيد الانتظار',
        'accepted' => 'مقبولة',
        'completed' => 'مكتملة',
        'canceled' => 'ملغاة'
    ];
    return $statuses[$status] ?? 'غير معروف';
}

require_once 'includes/footer.php'; 
?>