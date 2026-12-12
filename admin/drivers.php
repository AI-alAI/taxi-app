<?php
session_start();
require_once '../confing.php';

// Handle filters and actions
$status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $driver_id = $_POST['driver_id'];
    $new_status = $_POST['action'];
    
    if(in_array($new_status, ['approved', 'banned', 'pending'])) {
        try {
            $stmt = $conn->prepare("UPDATE drivers SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $driver_id]);
            $_SESSION['success'] = "تم تحديث حالة السائق بنجاح";
        } catch(PDOException $e) {
            $_SESSION['error'] = "خطأ في تحديث الحالة: " . $e->getMessage();
        }
        header("Location: drivers.php");
        exit();
    }
}

// Build query
$query = "SELECT 
    d.*, 
    u.fullname,
    u.email,
    u.phone,
    u.created_at AS user_created
    FROM drivers d
    JOIN users u ON d.user_id = u.id
    WHERE 1=1";

$params = [];

if ($status !== 'all') {
    $query .= " AND d.status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $query .= " AND (u.fullname LIKE ? OR d.car_plate LIKE ? OR d.license_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY d.created_at DESC";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $drivers = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $drivers = [];
}
require_once 'includes/header.php';

?>

<div class="container-fluid">
    <h3 class="text-dark mb-4">إدارة السائقين</h3>

    <!-- Filters Card -->
    <div class="card shadow-sm mb-4 border-primary">
        <div class="card-body">
            <form method="GET">
                <div class="row g-3">
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>جميع الحالات</option>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>قيد الانتظار</option>
                            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>مفعل</option>
                            <option value="banned" <?= $status === 'banned' ? 'selected' : '' ?>>محظور</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="text" 
                            name="search" 
                            class="form-control"
                            placeholder="ابحث بالاسم، رقم الرخصة أو لوحة السيارة"
                            value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-2"></i>تصفية
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Drivers Table -->
    <div class="card shadow-sm border-primary">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="driversTable">
                    <thead class="table-light">
                        <tr>
                            <th>الاسم</th>
                            <th>معلومات التواصل</th>
                            <th>معلومات السيارة</th>
                            <th>الحالة</th>
                            <th>تاريخ التسجيل</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($drivers as $driver): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($driver['fullname']) ?></div>
                                <small class="text-muted">رقم الرخصة: <?= $driver['license_number'] ?></small>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($driver['email']) ?></div>
                                <div><?= htmlspecialchars($driver['phone']) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($driver['car_model']) ?></div>
                                <div><?= $driver['car_plate'] ?></div>
                                <small class="text-muted"><?= $driver['car_color'] ?> - <?= $driver['car_year'] ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?= getStatusBadge($driver['status']) ?>">
                                    <?= getStatusText($driver['status']) ?>
                                </span>
                            </td>
                            <td><?= date('Y/m/d', strtotime($driver['user_created'])) ?></td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="edit_driver.php?id=<?= $driver['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="driver_id" value="<?= $driver['id'] ?>">
                                        <?php if($driver['status'] === 'approved'): ?>
                                            <button type="submit" name="action" value="banned" class="btn btn-sm btn-danger">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="approved" class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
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
$(document).ready(function() {
    $('#driversTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/ar.json'
        },
        order: [[4, 'desc']],
        columnDefs: [
            { orderable: false, targets: [5] }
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

#driversTable th {
    background-color: #2563eb;
    color: white;
}
</style>

<?php 
function getStatusBadge($status) {
    switch ($status) {
        case 'approved': return 'success';
        case 'pending': return 'warning';
        case 'banned': return 'danger';
        default: return 'secondary';
    }
}

function getStatusText($status) {
    $statuses = [
        'approved' => 'مفعل',
        'pending' => 'قيد المراجعة',
        'banned' => 'محظور'
    ];
    return $statuses[$status] ?? 'غير معروف';
}

require_once 'includes/footer.php'; 
?>