<?php
/**
 * صفحه لیست دستگاه‌ها
 */

require_once '../config.php';
require_once '../includes/functions.php';

checkAdminLogin();

// پردازش حذف دستگاه
if (isset($_GET['delete']) && $_GET['delete']) {
    $deviceId = (int)$_GET['delete'];
    
    if (deleteDevice($pdo, $deviceId)) {
        $_SESSION['success'] = 'دستگاه با موفقیت حذف شد';
    } else {
        $_SESSION['error'] = 'خطا در حذف دستگاه';
    }
    
    header('Location: devices.php');
    exit;
}

// دریافت لیست دستگاه‌ها
$devices = getAllDevices($pdo);
$stats = getDeviceStats($pdo);

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- هدر صفحه -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-primary mb-1">
                <i class="bi bi-cpu"></i>
                مدیریت دستگاه‌ها
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">داشبورد</a></li>
                    <li class="breadcrumb-item active">دستگاه‌ها</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="add_device.php" class="btn btn-success">
                <i class="bi bi-plus-circle"></i>
                افزودن دستگاه جدید
            </a>
        </div>
    </div>

    <!-- نمایش پیام‌ها -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i>
        <?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle"></i>
        <?= $_SESSION['error'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <!-- آمار سریع -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?= $stats['total'] ?></h4>
                    <p class="mb-0">کل دستگاه‌ها</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?= $stats['sale'] ?></h4>
                    <p class="mb-0">فروش رفته</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h4><?= $stats['rent'] ?></h4>
                    <p class="mb-0">اجاره داده شده</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h4><?= $stats['with_location'] ?></h4>
                    <p class="mb-0">دارای موقعیت</p>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول دستگاه‌ها -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-list"></i>
                لیست دستگاه‌ها (<?= count($devices) ?>)
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($devices)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                <h4 class="text-muted mt-3">هیچ دستگاهی ثبت نشده</h4>
                <p class="text-muted">اولین دستگاه خود را اضافه کنید</p>
                <a href="add_device.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-plus-circle"></i>
                    افزودن دستگاه
                </a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>سریال دستگاه</th>
                            <th>نام دستگاه</th>
                            <th>اطلاعات مشتری</th>
                            <th>نوع قرارداد</th>
                            <th>موقعیت جغرافیایی</th>
                            <th>تاریخ ثبت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($devices as $device): ?>
                        <tr>
                            <td>
                                <span class="font-monospace text-primary fw-bold">
                                    <?= htmlspecialchars($device['serial']) ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($device['name']) ?></strong>
                                <?php if ($device['notes']): ?>
                                <br><small class="text-muted">
                                    <?= htmlspecialchars(mb_substr($device['notes'], 0, 50)) ?>
                                    <?= mb_strlen($device['notes']) > 50 ? '...' : '' ?>
                                </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div>
                                    <strong><?= htmlspecialchars($device['customer_name']) ?></strong>
                                    <?php if ($device['customer_phone']): ?>
                                    <br><small class="text-muted">
                                        <i class="bi bi-telephone"></i>
                                        <a href="tel:<?= htmlspecialchars($device['customer_phone']) ?>" 
                                           class="text-decoration-none">
                                            <?= htmlspecialchars($device['customer_phone']) ?>
                                        </a>
                                    </small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-<?= $device['rent_type'] === 'sale' ? 'success' : 'warning' ?> fs-6">
                                    <?= $device['rent_type'] === 'sale' ? 'فروش' : 'اجاره' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($device['latitude'] && $device['longitude']): ?>
                                <button class="btn btn-sm btn-outline-primary" 
                                        onclick="showOnMap(<?= $device['latitude'] ?>, <?= $device['longitude'] ?>, '<?= htmlspecialchars($device['name']) ?>')">
                                    <i class="bi bi-geo-alt"></i>
                                    ردیابی
                                </button>
                                <br><small class="text-muted">
                                    <?= number_format($device['latitude'], 4) ?>, 
                                    <?= number_format($device['longitude'], 4) ?>
                                </small>
                                <?php else: ?>
                                <span class="text-muted">
                                    <i class="bi bi-geo-alt-slash"></i>
                                    موقعیت ثبت نشده
                                </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?= jdate('Y/m/d', strtotime($device['created_at'])) ?>
                                    <br>
                                    <?= jdate('H:i', strtotime($device['created_at'])) ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="device_details.php?id=<?= $device['id'] ?>" 
                                       class="btn btn-outline-primary" title="مشاهده جزئیات">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="edit_device.php?id=<?= $device['id'] ?>" 
                                       class="btn btn-outline-secondary" title="ویرایش">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button class="btn btn-outline-danger" 
                                            onclick="deleteDevice(<?= $device['id'] ?>, '<?= htmlspecialchars($device['serial']) ?>')"
                                            title="حذف">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// نمایش روی نقشه
function showOnMap(lat, lng, deviceName) {
    const mapUrl = `https://www.google.com/maps?q=${lat},${lng}&hl=fa&z=15&t=m`;
    const newWindow = window.open(mapUrl, '_blank');
    newWindow.focus();
}

// حذف دستگاه
function deleteDevice(deviceId, deviceSerial) {
    if (confirm(`آیا از حذف دستگاه "${deviceSerial}" اطمینان دارید؟\n\nاین عملیات قابل بازگشت نیست و تمام داده‌های مرتبط حذف خواهد شد.`)) {
        window.location.href = `devices.php?delete=${deviceId}`;
    }
}

// جستجوی زنده در جدول
function searchTable() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const table = document.querySelector('table');
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length; j++) {
            const cell = cells[j];
            if (cell.textContent.toLowerCase().indexOf(filter) > -1) {
                found = true;
                break;
            }
        }

        row.style.display = found ? '' : 'none';
    }
}

// اضافه کردن فیلد جستجو
document.addEventListener('DOMContentLoaded', function() {
    const cardHeader = document.querySelector('.card-header h5');
    const searchDiv = document.createElement('div');
    searchDiv.className = 'd-flex justify-content-between align-items-center';
    searchDiv.innerHTML = `
        <div>${cardHeader.outerHTML}</div>
        <div class="ms-3">
            <input type="text" id="searchInput" class="form-control" 
                   placeholder="جستجو در دستگاه‌ها..." 
                   onkeyup="searchTable()" style="width: 250px;">
        </div>
    `;
    
    cardHeader.parentNode.replaceChild(searchDiv, cardHeader);
});
</script>

<?php include '../includes/footer.php'; ?>