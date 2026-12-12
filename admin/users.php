<?php
require_once 'includes/header.php';
//requireAdminAuth();
require_once '../confing.php';

// Handle search and filters
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? 'all';
$payment_method = $_GET['payment_method'] ?? 'all';

// Build query
$query = "SELECT 
    u.*,
    COUNT(r.id) AS total_rides,
    SUM(r.fare) AS total_spent
    FROM users u
    LEFT JOIN rides r ON u.id = r.user_id
    WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (u.fullname LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($role !== 'all') {
    $query .= " AND u.role = ?";
    $params[] = $role;
}

if ($payment_method !== 'all') {
    $query .= " AND u.payment_method = ?";
    $params[] = $payment_method;
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $users = [];
}
?>

<div class="container-fluid">
    <h3 class="text-dark mb-4">إدارة المستخدمين</h3>

    <!-- Filters Card -->
    <div class="card shadow-sm mb-4 border-primary">
        <div class="card-body">
            <form method="GET">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" 
                            name="search" 
                            class="form-control"
                            placeholder="بحث بالاسم، البريد أو الهاتف"
                            value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="role" class="form-select">
                            <option value="all" <?= $role === 'all' ? 'selected' : '' ?>>جميع الصلاحيات</option>
                            <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>مستخدم عادي</option>
                            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>مشرف</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="payment_method" class="form-select">
                            <option value="all" <?= $payment_method === 'all' ? 'selected' : '' ?>>جميع طرق الدفع</option>
                            <option value="cash" <?= $payment_method === 'cash' ? 'selected' : '' ?>>نقدي</option>
                            <option value="card" <?= $payment_method === 'card' ? 'selected' : '' ?>>بطاقة</option>
                            <option value="wallet" <?= $payment_method === 'wallet' ? 'selected' : '' ?>>محفظة</option>
                        </select>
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

    <!-- Users Table -->
    <div class="card shadow-sm border-primary">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped" id="usersTable">
                    <thead class="table-light">
                        <tr>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الهاتف</th>
                            <th>تاريخ التسجيل</th>
                            <th>الصلاحية</th>
                            <th>طريقة الدفع</th>
                            <th>عدد الرحلات</th>
                            <th>إجمالي الإنفاق</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['fullname']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['phone']) ?></td>
                            <td><?= date('Y/m/d H:i', strtotime($user['created_at'])) ?></td>
                            <td>
                                <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                    <?= $user['role'] === 'admin' ? 'مشرف' : 'مستخدم' ?>
                                </span>
                            </td>
                            <td>
                                <?php switch($user['payment_method']) {
                                    case 'cash': echo '<i class="fas fa-money-bill-wave text-success me-2"></i>نقدي'; break;
                                    case 'card': echo '<i class="fas fa-credit-card text-info me-2"></i>بطاقة'; break;
                                    case 'wallet': echo '<i class="fas fa-wallet text-warning me-2"></i>محفظة'; break;
                                    default: echo 'غير محدد';
                                } ?>
                            </td>
                            <td><?= $user['total_rides'] ?></td>
                            <td><?= number_format($user['total_spent'] ?? 0, 2) ?> MAD</td>
                            <td>
                                <a href="edit_user.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-sm btn-danger" 
                                    onclick="confirmDelete(<?= $user['id'] ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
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
function confirmDelete(userId) {
    if (confirm('هل أنت متأكد من حذف هذا المستخدم؟ سيتم حذف جميع بياناته المرتبطة!')) {
        window.location = `delete_user.php?id=${userId}`;
    }
}

// Initialize DataTable
$(document).ready(function() {
    $('#usersTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/ar.json'
        },
        order: [[3, 'desc']],
        columnDefs: [
            { orderable: false, targets: [8] }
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

#usersTable th {
    background-color: #2563eb;
    color: white;
}

#usersTable_wrapper .dataTables_filter input {
    border-radius: 20px;
    padding: 0.375rem 0.75rem;
    border: 1px solid #dee2e6;
}
</style>

<?php require_once 'includes/footer.php'; ?>