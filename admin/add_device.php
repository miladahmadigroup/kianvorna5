<?php
/**
 * صفحه افزودن دستگاه جدید
 */

require_once '../config.php';
require_once '../includes/functions.php';

checkAdminLogin();

$errors = [];
$success = '';

// پردازش فرم افزودن دستگاه
if ($_POST) {
    // دریافت و تمیز کردن داده‌ها
    $serial = trim($_POST['serial']);
    $name = trim($_POST['name']);
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    $rent_type = $_POST['rent_type'];
    $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
    $notes = trim($_POST['notes']);

    // اعتبارسنجی
    if (empty($serial)) {
        $errors[] = 'سریال دستگاه الزامی است';
    } elseif (strlen($serial) < 5) {
        $errors[] = 'سریال دستگاه باید حداقل 5 کاراکتر باشد';
    } elseif (deviceSerialExists($pdo, $serial)) {
        $errors[] = 'این سریال قبلاً ثبت شده است';
    }

    if (empty($name)) {
        $errors[] = 'نام دستگاه الزامی است';
    }

    if (empty($customer_name)) {
        $errors[] = 'نام مشتری الزامی است';
    }

    if (!in_array($rent_type, ['sale', 'rent'])) {
        $errors[] = 'نوع قرارداد نامعتبر است';
    }

    // بررسی مختصات جغرافیایی
    if (($latitude && !$longitude) || (!$latitude && $longitude)) {
        $errors[] = 'هر دو مختصات عرض و طول جغرافیایی باید وارد شوند';
    }

    if ($latitude && ($latitude < -90 || $latitude > 90)) {
        $errors[] = 'عرض جغرافیایی باید بین -90 تا 90 باشد';
    }

    if ($longitude && ($longitude < -180 || $longitude > 180)) {
        $errors[] = 'طول جغرافیایی باید بین -180 تا 180 باشد';
    }

    // در صورت عدم وجود خطا، دستگاه را ذخیره کن
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO devices (serial, name, customer_name, customer_phone, rent_type, latitude, longitude, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$serial, $name, $customer_name, $customer_phone, $rent_type, $latitude, $longitude, $notes])) {
                $_SESSION['success'] = 'دستگاه با موفقیت افزوده شد';
                header('Location: devices.php');
                exit;
            } else {
                $errors[] = 'خطا در ذخیره اطلاعات';
            }
        } catch (PDOException $e) {
            $errors[] = 'خطا در پایگاه داده: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- هدر صفحه -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-primary mb-1">
                <i class="bi bi-plus-circle"></i>
                افزودن دستگاه جدید
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">داشبورد</a></li>
                    <li class="breadcrumb-item"><a href="devices.php">دستگاه‌ها</a></li>
                    <li class="breadcrumb-item active">افزودن دستگاه</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="devices.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i>
                بازگشت
            </a>
        </div>
    </div>

    <!-- نمایش خطاها -->
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h6><i class="bi bi-exclamation-triangle"></i> خطاهای زیر رخ داده:</h6>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- فرم افزودن دستگاه -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-info-circle"></i>
                        اطلاعات دستگاه جدید
                    </h5>
                </div>
                <div class="card-body">
                    <form method="post" class="needs-validation" novalidate>
                        
                        <!-- اطلاعات اصلی دستگاه -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="serial" class="form-label">
                                    <i class="bi bi-hash"></i>
                                    سریال دستگاه *
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="serial" 
                                       name="serial" 
                                       placeholder="مثال: VTX-2024-006"
                                       value="<?= htmlspecialchars($_POST['serial'] ?? '') ?>"
                                       required>
                                <div class="form-text">سریال منحصر به فرد دستگاه</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="name" class="form-label">
                                    <i class="bi bi-tag"></i>
                                    نام دستگاه *
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="name" 
                                       name="name" 
                                       placeholder="مثال: ویتومیکس شماره 6"
                                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                       required>
                            </div>
                        </div>

                        <!-- اطلاعات مشتری -->
                        <h6 class="text-primary mb-3">
                            <i class="bi bi-person"></i>
                            اطلاعات مشتری
                        </h6>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="customer_name" class="form-label">نام مشتری *</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="customer_name" 
                                       name="customer_name" 
                                       placeholder="مثال: بیمارستان امام خمینی"
                                       value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>"
                                       required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="customer_phone" class="form-label">شماره تماس</label>
                                <input type="tel" 
                                       class="form-control" 
                                       id="customer_phone" 
                                       name="customer_phone" 
                                       placeholder="مثال: 021-12345678"
                                       value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>">
                            </div>
                        </div>

                        <!-- نوع قرارداد -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="rent_type" class="form-label">
                                    <i class="bi bi-clipboard-check"></i>
                                    نوع قرارداد *
                                </label>
                                <select class="form-select" id="rent_type" name="rent_type" required>
                                    <option value="">انتخاب کنید</option>
                                    <option value="sale" <?= ($_POST['rent_type'] ?? '') === 'sale' ? 'selected' : '' ?>>
                                        فروش
                                    </option>
                                    <option value="rent" <?= ($_POST['rent_type'] ?? '') === 'rent' ? 'selected' : '' ?>>
                                        اجاره
                                    </option>
                                </select>
                            </div>
                        </div>

                        <!-- موقعیت جغرافیایی -->
                        <h6 class="text-primary mb-3">
                            <i class="bi bi-geo-alt"></i>
                            موقعیت جغرافیایی (اختیاری)
                        </h6>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="latitude" class="form-label">عرض جغرافیایی (Latitude)</label>
                                <input type="number" 
                                       class="form-control" 
                                       id="latitude" 
                                       name="latitude" 
                                       step="0.00000001"
                                       min="-90" 
                                       max="90"
                                       placeholder="مثال: 35.6892"
                                       value="<?= htmlspecialchars($_POST['latitude'] ?? '') ?>">
                                <div class="form-text">بین -90 تا 90</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="longitude" class="form-label">طول جغرافیایی (Longitude)</label>
                                <input type="number" 
                                       class="form-control" 
                                       id="longitude" 
                                       name="longitude" 
                                       step="0.00000001"
                                       min="-180" 
                                       max="180"
                                       placeholder="مثال: 51.3890"
                                       value="<?= htmlspecialchars($_POST['longitude'] ?? '') ?>">
                                <div class="form-text">بین -180 تا 180</div>
                            </div>
                        </div>

                        <!-- دکمه‌های کمکی برای مختصات -->
                        <div class="mb-4">
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-info btn-sm" onclick="getCurrentLocation()">
                                    <i class="bi bi-geo"></i>
                                    موقعیت فعلی من
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="openMapPicker()">
                                    <i class="bi bi-map"></i>
                                    انتخاب از نقشه
                                </button>
                                <button type="button" class="btn btn-outline-warning btn-sm" onclick="clearLocation()">
                                    <i class="bi bi-x-circle"></i>
                                    پاک کردن
                                </button>
                            </div>
                            <div class="form-text">
                                برای دریافت مختصات دقیق، می‌توانید از نقشه گوگل یا GPS استفاده کنید
                            </div>
                        </div>

                        <!-- یادداشت -->
                        <div class="mb-4">
                            <label for="notes" class="form-label">
                                <i class="bi bi-journal-text"></i>
                                یادداشت
                            </label>
                            <textarea class="form-control" 
                                      id="notes" 
                                      name="notes" 
                                      rows="3"
                                      placeholder="توضیحات اضافی در مورد دستگاه..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                        </div>

                        <!-- دکمه‌های عملیات -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-check-circle"></i>
                                    ذخیره دستگاه
                                </button>
                            </div>
                            <div class="col-md-6">
                                <a href="devices.php" class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-x-circle"></i>
                                    انصراف
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// دریافت موقعیت فعلی کاربر
function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            document.getElementById('latitude').value = position.coords.latitude.toFixed(8);
            document.getElementById('longitude').value = position.coords.longitude.toFixed(8);
            
            // نمایش پیام موفقیت
            showToast('موقعیت فعلی با موفقیت دریافت شد', 'success');
        }, function(error) {
            let message = 'خطا در دریافت موقعیت';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    message = 'دسترسی به موقعیت مکانی رد شد';
                    break;
                case error.POSITION_UNAVAILABLE:
                    message = 'اطلاعات موقعیت در دسترس نیست';
                    break;
                case error.TIMEOUT:
                    message = 'زمان درخواست موقعیت به پایان رسید';
                    break;
            }
            showToast(message, 'danger');
        });
    } else {
        showToast('مرورگر شما از GPS پشتیبانی نمی‌کند', 'warning');
    }
}

// باز کردن انتخابگر نقشه
function openMapPicker() {
    const lat = document.getElementById('latitude').value || '35.6892';
    const lng = document.getElementById('longitude').value || '51.3890';
    const mapUrl = `https://www.google.com/maps/@${lat},${lng},15z`;
    
    showToast('نقشه گوگل باز شد. مختصات را کپی کرده و در فیلدها وارد کنید', 'info');
    window.open(mapUrl, '_blank');
}

// پاک کردن مختصات
function clearLocation() {
    document.getElementById('latitude').value = '';
    document.getElementById('longitude').value = '';
    showToast('مختصات پاک شد', 'info');
}

// تولید سریال خودکار
function generateSerial() {
    const year = new Date().getFullYear();
    const random = Math.floor(Math.random() * 999) + 1;
    const serial = `VTX-${year}-${random.toString().padStart(3, '0')}`;
    document.getElementById('serial').value = serial;
    showToast('سریال خودکار تولید شد', 'success');
}

// فرمت کردن شماره تلفن
document.getElementById('customer_phone').addEventListener('input', function() {
    let value = this.value.replace(/\D/g, '');
    if (value.startsWith('0')) {
        value = value.substring(1);
    }
    if (value.length >= 10) {
        if (value.startsWith('21')) {
            this.value = '021-' + value.substring(2);
        } else {
            this.value = '0' + value.substring(0, 2) + '-' + value.substring(2);
        }
    }
});

// اعتبارسنجی فرم
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// تابع نمایش Toast
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
    });
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '1055';
    document.body.appendChild(container);
    return container;
}

// اضافه کردن دکمه تولید سریال خودکار
document.addEventListener('DOMContentLoaded', function() {
    const serialInput = document.getElementById('serial');
    const generateBtn = document.createElement('button');
    generateBtn.type = 'button';
    generateBtn.className = 'btn btn-outline-primary btn-sm mt-1';
    generateBtn.innerHTML = '<i class="bi bi-magic"></i> تولید خودکار';
    generateBtn.onclick = generateSerial;
    
    serialInput.parentNode.appendChild(generateBtn);
});
</script>

<?php include '../includes/footer.php'; ?>