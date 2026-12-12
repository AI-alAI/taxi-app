<?php
// sidebar.php - تم التحديث
?>
<nav class="nav-sidebar text-white p-3">
    <div class="text-center mb-4">
        <img src="assets/img/uber-logo.png" alt="RideHub" class="mb-3" style="height: 40px;">
        <div class="d-flex align-items-center justify-content-center mb-2">
            <div class="status-indicator online"></div>
            <span class="ms-2">متصل الآن</span>
        </div>
        <small class="text-muted">الحالة: نشط</small>
    </div>
    
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                <i class="fas fa-home me-2"></i> الرئيسية
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'earnings.php' ? 'active' : '' ?>" href="earnings.php">
                <i class="fas fa-wallet me-2"></i> الأرباح
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'rides.php' ? 'active' : '' ?>" href="rides.php">
                <i class="fas fa-car me-2"></i> الرحلات
            </a>
        </li>
        </li>
        <li class="nav-item">
    <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'promotions.php' ? 'active' : '' ?>" href="promotions.php">
        <i class="fas fa-tags me-2"></i> العروض الترويجية
    </a>
</li>

        <li class="nav-item">
            <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'support.php' ? 'active' : '' ?>" href="support.php">
                <i class="fas fa-headset me-2"></i> الدعم
            </a>
        </li>
        <li class="nav-item mt-4">
            <a class="nav-link text-danger" href="logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> تسجيل الخروج
            </a>
        </li>
    </ul>
</nav>