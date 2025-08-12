<?php
/**
 * توابع کمکی سیستم ویتومیکس
 * شرکت کیان ورنا
 */

/**
 * بررسی ورود ادمین
 */
function checkAdminLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
    
    // بررسی انقضای session (4 ساعت)
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 14400) {
        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }
}

/**
 * تبدیل تاریخ میلادی به شمسی
 */
function jdate($format, $timestamp = null) {
    if ($timestamp === null) {
        $timestamp = time();
    }
    
    // تبدیل ساده (برای نمایش)
    $gregorian = date('Y-m-d H:i:s', $timestamp);
    
    // اگر extension intl موجود باشد
    if (class_exists('IntlDateFormatter')) {
        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::FULL,
            IntlDateFormatter::FULL,
            'Asia/Tehran',
            IntlDateFormatter::TRADITIONAL
        );
        
        $formatter->setPattern($format);
        return $formatter->format($timestamp);
    }
    
    // fallback به تاریخ میلادی
    return date($format, $timestamp);
}

/**
 * محاسبه زمان گذشته (time ago)
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) {
        return 'اکنون';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . ' دقیقه پیش';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . ' ساعت پیش';
    } elseif ($time < 2592000) {
        $days = floor($time / 86400);
        return $days . ' روز پیش';
    } else {
        return jdate('Y/m/d', strtotime($datetime));
    }
}

/**
 * دریافت آمار داشبورد
 */
function getDashboardStats($pdo) {
    $stats = [];
    
    // تعداد کل دستگاه‌ها
    $stmt = $pdo->query("SELECT COUNT(*) FROM devices");
    $stats['total_devices'] = $stmt->fetchColumn();
    
    // لاگ‌های امروز
    $stmt = $pdo->query("SELECT COUNT(*) FROM device_logs WHERE DATE(created_at) = CURDATE()");
    $stats['recent_logs'] = $stmt->fetchColumn();
    
    // خطاهای امروز
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM device_errors de
        INNER JOIN device_logs dl ON de.log_id = dl.id
        WHERE DATE(dl.created_at) = CURDATE()
    ");
    $stats['total_errors'] = $stmt->fetchColumn();
    
    // دستگاه‌های اجاره‌ای
    $stmt = $pdo->query("SELECT COUNT(*) FROM devices WHERE rent_type = 'rent'");
    $stats['rent_devices'] = $stmt->fetchColumn();
    
    return $stats;
}

/**
 * دریافت آخرین لاگ‌ها
 */
function getRecentLogs($pdo, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT dl.*, d.name as device_name
        FROM device_logs dl
        LEFT JOIN devices d ON dl.device_serial = d.serial
        ORDER BY dl.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * دریافت تمام دستگاه‌ها
 */
function getAllDevices($pdo) {
    $stmt = $pdo->query("
        SELECT * FROM devices 
        ORDER BY created_at DESC
    ");
    return $stmt->fetchAll();
}

/**
 * دریافت آمار دستگاه‌ها
 */
function getDeviceStats($pdo) {
    $stats = [];
    
    // کل دستگاه‌ها
    $stmt = $pdo->query("SELECT COUNT(*) FROM devices");
    $stats['total'] = $stmt->fetchColumn();
    
    // فروش رفته
    $stmt = $pdo->query("SELECT COUNT(*) FROM devices WHERE rent_type = 'sale'");
    $stats['sale'] = $stmt->fetchColumn();
    
    // اجاره داده شده
    $stmt = $pdo->query("SELECT COUNT(*) FROM devices WHERE rent_type = 'rent'");
    $stats['rent'] = $stmt->fetchColumn();
    
    // دارای موقعیت
    $stmt = $pdo->query("SELECT COUNT(*) FROM devices WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
    $stats['with_location'] = $stmt->fetchColumn();
    
    return $stats;
}

/**
 * بررسی وجود سریال دستگاه
 */
function deviceSerialExists($pdo, $serial, $excludeId = null) {
    $sql = "SELECT COUNT(*) FROM devices WHERE serial = ?";
    $params = [$serial];
    
    if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchColumn() > 0;
}

/**
 * دریافت اطلاعات دستگاه با شناسه
 */
function getDeviceById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM devices WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * دریافت اطلاعات دستگاه با سریال
 */
function getDeviceBySerial($pdo, $serial) {
    $stmt = $pdo->prepare("SELECT * FROM devices WHERE serial = ?");
    $stmt->execute([$serial]);
    return $stmt->fetch();
}

/**
 * حذف دستگاه
 */
function deleteDevice($pdo, $deviceId) {
    try {
        $pdo->beginTransaction();
        
        // حذف خطاها
        $pdo->prepare("
            DELETE de FROM device_errors de
            INNER JOIN device_logs dl ON de.log_id = dl.id
            INNER JOIN devices d ON dl.device_serial = d.serial
            WHERE d.id = ?
        ")->execute([$deviceId]);
        
        // حذف لاگ‌ها
        $pdo->prepare("
            DELETE dl FROM device_logs dl
            INNER JOIN devices d ON dl.device_serial = d.serial
            WHERE d.id = ?
        ")->execute([$deviceId]);
        
        // حذف دستگاه
        $stmt = $pdo->prepare("DELETE FROM devices WHERE id = ?");
        $result = $stmt->execute([$deviceId]);
        
        $pdo->commit();
        return $result;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

/**
 * دریافت لاگ‌های دستگاه
 */
function getDeviceLogs($pdo, $deviceSerial, $limit = 50) {
    $stmt = $pdo->prepare("
        SELECT * FROM device_logs 
        WHERE device_serial = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$deviceSerial, $limit]);
    return $stmt->fetchAll();
}

/**
 * دریافت خطاهای دستگاه
 */
function getDeviceErrors($pdo, $deviceSerial, $limit = 50) {
    $stmt = $pdo->prepare("
        SELECT de.*, dl.created_at as log_created_at
        FROM device_errors de
        INNER JOIN device_logs dl ON de.log_id = dl.id
        WHERE dl.device_serial = ?
        ORDER BY de.error_date DESC, de.error_time DESC
        LIMIT ?
    ");
    $stmt->execute([$deviceSerial, $limit]);
    return $stmt->fetchAll();
}

/**
 * دریافت خطاهای مربوط به یک لاگ
 */
function getLogErrors($pdo, $logId) {
    $stmt = $pdo->prepare("
        SELECT * FROM device_errors 
        WHERE log_id = ? 
        ORDER BY error_date DESC, error_time DESC
    ");
    $stmt->execute([$logId]);
    return $stmt->fetchAll();
}

/**
 * تمیز کردن ورودی
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * اعتبارسنجی ایمیل
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * اعتبارسنجی شماره تلفن ایرانی
 */
function isValidIranianPhone($phone) {
    // حذف کاراکترهای غیرضروری
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // بررسی فرمت
    return preg_match('/^(0|\+98)?9[0-9]{9}$|^(0|\+98)?[1-9][0-9]{7,10}$/', $phone);
}

/**
 * تولید سریال خودکار
 */
function generateDeviceSerial($pdo) {
    $year = date('Y');
    $attempts = 0;
    $maxAttempts = 100;
    
    do {
        $number = rand(1, 999);
        $serial = sprintf('VTX-%s-%03d', $year, $number);
        $attempts++;
    } while (deviceSerialExists($pdo, $serial) && $attempts < $maxAttempts);
    
    if ($attempts >= $maxAttempts) {
        throw new Exception('خطا در تولید سریال منحصر به فرد');
    }
    
    return $serial;
}

/**
 * فرمت کردن عدد به صورت فارسی
 */
function numberFormat($number, $decimals = 0) {
    $formatted = number_format($number, $decimals);
    
    // تبدیل اعداد انگلیسی به فارسی
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    
    return str_replace($english, $persian, $formatted);
}

/**
 * محاسبه فاصله بین دو نقطه جغرافیایی (کیلومتر)
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // شعاع زمین به کیلومتر
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

/**
 * لاگ کردن فعالیت
 */
function logActivity($pdo, $action, $details = '') {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (admin_user, action, details, ip_address, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        
        $adminUser = $_SESSION['admin_username'] ?? 'unknown';
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        $stmt->execute([$adminUser, $action, $details, $ipAddress]);
    } catch (Exception $e) {
        // در صورت خطا، لاگ نکردن سیستم را متوقف نکند
        error_log("Log activity failed: " . $e->getMessage());
    }
}

/**
 * ارسال پاسخ JSON
 */
function jsonResponse($success = true, $message = '', $data = []) {
    header('Content-Type: application/json; charset=utf-8');
    
    $response = [
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if (!empty($data)) {
        $response['data'] = $data;
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * دریافت IP واقعی کلاینت
 */
function getRealIpAddr() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

/**
 * تبدیل بایت به واحد قابل خواندن
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * بررسی امنیت رمز عبور
 */
function isStrongPassword($password) {
    // حداقل 8 کاراکتر
    if (strlen($password) < 8) {
        return false;
    }
    
    // حداقل یک حرف بزرگ
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    // حداقل یک حرف کوچک
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    
    // حداقل یک عدد
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    return true;
}

/**
 * پاکسازی نام فایل برای آپلود
 */
function sanitizeFileName($filename) {
    // حذف کاراکترهای خطرناک
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    
    // جلوگیری از نام‌های خطرناک
    $dangerous = ['..', '/', '\\', ':', '*', '?', '"', '<', '>', '|'];
    $filename = str_replace($dangerous, '_', $filename);
    
    return $filename;
}

/**
 * تولید توکن امنیتی
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * بررسی محدودیت نرخ درخواست (Rate Limiting)
 */
function checkRateLimit($identifier, $maxRequests = 10, $timeWindow = 60) {
    $cacheFile = sys_get_temp_dir() . '/rate_limit_' . md5($identifier);
    
    $now = time();
    $requests = [];
    
    if (file_exists($cacheFile)) {
        $requests = json_decode(file_get_contents($cacheFile), true) ?: [];
    }
    
    // حذف درخواست‌های قدیمی
    $requests = array_filter($requests, function($timestamp) use ($now, $timeWindow) {
        return ($now - $timestamp) < $timeWindow;
    });
    
    // بررسی محدودیت
    if (count($requests) >= $maxRequests) {
        return false;
    }
    
    // اضافه کردن درخواست جدید
    $requests[] = $now;
    file_put_contents($cacheFile, json_encode($requests));
    
    return true;
}
?>