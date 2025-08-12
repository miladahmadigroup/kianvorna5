<?php
/**
 * داشبورد مدیریت سیستم ویتومیکس
 */

require_once '../config.php';
require_once '../includes/functions.php';

// بررسی ورود ادمین
checkAdminLogin();

// دریافت آمار کلی
$stats = getDashboardStats($pdo);
$recentLogs = getRecentLogs($pdo, 5);
$devices = getAllDevices($pdo);

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- هدر صفحه -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-primary mb-1">
                <i class="bi bi-speedometer2"></i>
                داشبورد مدیریت
            </h2>
            <p class="text-muted mb-0">خوش آمدید <?= htmlspecialchars($_SESSION['admin_username']) ?></p>
        </div>
        <div>
            <span class="text-muted">
                <i class="bi bi-clock"></i>
                <?= jdate('Y/m/d - H:i') ?>
            </span>
        </div>
    </div>

    <!-- کارت‌های آمار کلی -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?= $stats['total_devices'] ?></div>
                            <div class="fs-6">کل دستگاه‌ها</div>
                        </div>
                <div class="card-footer bg-transparent">
                    <small>فعالیت‌های جاری</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-warning text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?= $stats['total_errors'] ?></div>
                            <div class="fs-6">خطاهای امروز</div>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <small>نیاز به بررسی</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?= $stats['rent_devices'] ?></div>
                            <div class="fs-6">دستگاه اجاره‌ای</div>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <small>قراردادهای فعال</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- لیست دستگاه‌ها -->
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-list"></i>
                        دستگاه‌ها
                    </h5>
                    <a href="add_device.php" class="btn btn-sm btn-success">
                        <i class="bi bi-plus-circle"></i>
                        افزودن دستگاه
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($devices)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <h5 class="text-muted mt-3">هیچ دستگاهی ثبت نشده</h5>
                        <p class="text-muted">اولین دستگاه خود را اضافه کنید</p>
                        <a href="add_device.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i>
                            افزودن دستگاه
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>سریال</th>
                                    <th>نام دستگاه</th>
                                    <th>مشتری</th>
                                    <th>نوع</th>
                                    <th>موقعیت</th>
                                    <th>عملیات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($devices as $device): ?>
                                <tr>
                                    <td>
                                        <span class="font-monospace text-primary">
                                            <?= htmlspecialchars($device['serial']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($device['name']) ?></td>
                                    <td>
                                        <div>
                                            <small class="fw-bold"><?= htmlspecialchars($device['customer_name']) ?></small>
                                            <?php if ($device['customer_phone']): ?>
                                            <br><small class="text-muted">
                                                <i class="bi bi-telephone"></i>
                                                <?= htmlspecialchars($device['customer_phone']) ?>
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $device['rent_type'] === 'sale' ? 'success' : 'warning' ?>">
                                            <?= $device['rent_type'] === 'sale' ? 'فروش' : 'اجاره' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($device['latitude'] && $device['longitude']): ?>
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="showOnMap(<?= $device['latitude'] ?>, <?= $device['longitude'] ?>)">
                                            <i class="bi bi-geo-alt"></i>
                                            ردیابی
                                        </button>
                                        <?php else: ?>
                                        <span class="text-muted">نامشخص</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="device_details.php?id=<?= $device['id'] ?>" 
                                               class="btn btn-outline-primary" title="جزئیات">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="edit_device.php?id=<?= $device['id'] ?>" 
                                               class="btn btn-outline-secondary" title="ویرایش">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (count($devices) > 5): ?>
                    <div class="text-center mt-3">
                        <a href="devices.php" class="btn btn-outline-primary">
                            مشاهده همه دستگاه‌ها (<?= count($devices) ?>)
                        </a>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- آخرین فعالیت‌ها -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history"></i>
                        آخرین فعالیت‌ها
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recentLogs)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                        <p class="text-muted mt-2 mb-0">هنوز فعالیتی ثبت نشده</p>
                    </div>
                    <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($recentLogs as $log): ?>
                        <div class="timeline-item mb-3">
                            <div class="d-flex">
                                <div class="timeline-marker bg-primary"></div>
                                <div class="timeline-content ms-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1">
                                                <?= htmlspecialchars($log['device_serial']) ?>
                                            </h6>
                                            <p class="mb-1 text-muted small">
                                                کارکرد: <?= number_format($log['pump_runtime']) ?> دقیقه
                                                | فشار: <?= $log['set_pressure'] ?> mmHg
                                            </p>
                                            <?php if ($log['total_errors'] > 0): ?>
                                            <span class="badge bg-warning">
                                                <?= $log['total_errors'] ?> خطا
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted">
                                            <?= timeAgo($log['created_at']) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نقشه Modal -->
<div class="modal fade" id="mapModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-geo-alt"></i>
                    موقعیت دستگاه
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="map" style="height: 400px; width: 100%;"></div>
            </div>
        </div>
    </div>
</div>

<script>
// نمایش روی نقشه
function showOnMap(lat, lng) {
    // باز کردن گوگل مپ در تب جدید
    const mapUrl = `https://www.google.com/maps?q=${lat},${lng}&hl=fa&z=15`;
    window.open(mapUrl, '_blank');
}

// بروزرسانی خودکار هر 30 ثانیه
setInterval(function() {
    if (document.visibilityState === 'visible') {
        location.reload();
    }
}, 30000);
</script>

<?php include '../includes/footer.php'; ?>        <div class="stats-icon">
                            <i class="bi bi-cpu"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="devices.php" class="text-white text-decoration-none">
                        <small>مشاهده همه <i class="bi bi-arrow-left"></i></small>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?= $stats['recent_logs'] ?></div>
                            <div class="fs-6">لاگ‌های امروز</div>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-activity"></i>
                        </div>
                    </div>
                </div>