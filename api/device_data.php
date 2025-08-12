<?php
/**
 * API دریافت داده از دستگاه‌های ویتومیکس
 * شرکت کیان ورنا
 */

// تنظیم هدرهای CORS و JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-KEY');

// پاسخ به درخواست OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// فقط درخواست POST پذیرفته می‌شود
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'فقط درخواست POST مجاز است',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// بارگذاری تنظیمات
require_once '../config.php';

// تنظیمات API
$api_config = [
    'auth_required' => false, // در صورت نیاز به احراز هویت
    'rate_limit' => true,
    'max_requests_per_minute' => 60
];

try {
    // بررسی Rate Limiting
    if ($api_config['rate_limit']) {
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!checkApiRateLimit($client_ip)) {
            http_response_code(429);
            echo json_encode([
                'success' => false,
                'message' => 'تعداد درخواست‌ها بیش از حد مجاز',
                'timestamp' => date('Y-m-d H:i:s')
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    
    // دریافت داده‌های JSON
    $json_input = file_get_contents('php://input');
    $input_data = json_decode($json_input, true);
    
    // بررسی صحت JSON
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('فرمت JSON نامعتبر است: ' . json_last_error_msg());
    }
    
    // اعتبارسنجی فیلدهای اجباری
    $required_fields = ['device_serial', 'pump_runtime', 'set_pressure'];
    foreach ($required_fields as $field) {
        if (!isset($input_data[$field]) || $input_data[$field] === '') {
            throw new Exception("فیلد {$field} اجباری است");
        }
    }
    
    // اعتبارسنجی انواع داده
    if (!is_numeric($input_data['pump_runtime']) || $input_data['pump_runtime'] < 0) {
        throw new Exception('کارکرد پمپ باید عدد مثبت باشد');
    }
    
    if (!is_numeric($input_data['set_pressure']) || $input_data['set_pressure'] <= 0) {
        throw new Exception('فشار تنظیم شده باید عدد مثبت باشد');
    }
    
    // بررسی وجود دستگاه
    $device_serial = $input_data['device_serial'];
    $stmt = $pdo->prepare("SELECT * FROM devices WHERE serial = ?");
    $stmt->execute([$device_serial]);
    $device = $stmt->fetch();
    
    if (!$device) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'دستگاه با این سریال یافت نشد',
            'device_serial' => $device_serial,
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // شروع تراکنش
    $pdo->beginTransaction();
    
    try {
        // ایجاد رکورد لاگ اصلی
        $log_data = [
            'device_serial' => $device_serial,
            'pump_runtime' => (int)$input_data['pump_runtime'],
            'device_location' => $input_data['device_location'] ?? null,
            'set_pressure' => (float)$input_data['set_pressure'],
            'total_errors' => (int)($input_data['total_errors'] ?? 0)
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO device_logs (device_serial, pump_runtime, device_location, set_pressure, total_errors) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $log_data['device_serial'],
            $log_data['pump_runtime'],
            $log_data['device_location'],
            $log_data['set_pressure'],
            $log_data['total_errors']
        ]);
        
        $log_id = $pdo->lastInsertId();
        
        // پردازش تاریخچه خطاها
        $error_ids = [];
        if (isset($input_data['error_history']) && is_array($input_data['error_history'])) {
            
            foreach ($input_data['error_history'] as $error) {
                // اعتبارسنجی فیلدهای اجباری خطا
                $required_error_fields = ['error_type', 'set_pressure', 'device_pressure', 'error_date', 'error_time'];
                
                foreach ($required_error_fields as $field) {
                    if (!isset($error[$field]) || $error[$field] === '') {
                        throw new Exception("فیلد {$field} در تاریخچه خطا اجباری است");
                    }
                }
                
                // اعتبارسنجی فرمت تاریخ و زمان
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $error['error_date'])) {
                    throw new Exception('فرمت تاریخ خطا نامعتبر است (YYYY-MM-DD)');
                }
                
                if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $error['error_time'])) {
                    throw new Exception('فرمت زمان خطا نامعتبر است (HH:MM:SS)');
                }
                
                // اعتبارسنجی مقادیر عددی
                if (!is_numeric($error['set_pressure']) || !is_numeric($error['device_pressure'])) {
                    throw new Exception('مقادیر فشار باید عددی باشند');
                }
                
                // ایجاد رکورد خطا
                $stmt = $pdo->prepare("
                    INSERT INTO device_errors (log_id, error_type, set_pressure, device_pressure, error_date, error_time, resolution_duration) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $log_id,
                    $error['error_type'],
                    (float)$error['set_pressure'],
                    (float)$error['device_pressure'],
                    $error['error_date'],
                    $error['error_time'],
                    isset($error['resolution_duration']) ? (int)$error['resolution_duration'] : null
                ]);
                
                $error_ids[] = $pdo->lastInsertId();
            }
        }
        
        // تأیید تراکنش
        $pdo->commit();
        
        // لاگ کردن درخواست موفق
        error_log("Device data received: Serial={$device_serial}, LogID={$log_id}, Errors=" . count($error_ids));
        
        // پاسخ موفقیت‌آمیز
        $response = [
            'success' => true,
            'message' => 'داده‌های دستگاه با موفقیت دریافت و ذخیره شد',
            'data' => [
                'device_serial' => $device_serial,
                'log_id' => $log_id,
                'errors_count' => count($error_ids),
                'error_ids' => $error_ids,
                'received_at' => date('Y-m-d H:i:s'),
                'server_time' => date('Y-m-d H:i:s')
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        http_response_code(201);
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        
    } catch (Exception $e) {
        // بازگردانی تراکنش در صورت خطا
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    // لاگ کردن خطا
    error_log("API Error in device_data.php: " . $e->getMessage());
    
    // تعیین کد وضعیت HTTP مناسب
    $status_code = 400;
    if (strpos($e->getMessage(), 'یافت نشد') !== false) {
        $status_code = 404;
    } elseif (strpos($e->getMessage(), 'دسترسی') !== false) {
        $status_code = 403;
    }
    
    http_response_code($status_code);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

/**
 * بررسی محدودیت نرخ درخواست
 */
function checkApiRateLimit($client_ip, $max_requests = 60, $time_window = 60) {
    $cache_file = sys_get_temp_dir() . '/api_rate_' . md5($client_ip);
    
    $now = time();
    $requests = [];
    
    if (file_exists($cache_file)) {
        $content = file_get_contents($cache_file);
        $requests = $content ? json_decode($content, true) : [];
        if (!is_array($requests)) {
            $requests = [];
        }
    }
    
    // حذف درخواست‌های قدیمی
    $requests = array_filter($requests, function($timestamp) use ($now, $time_window) {
        return ($now - $timestamp) < $time_window;
    });
    
    // بررسی محدودیت
    if (count($requests) >= $max_requests) {
        return false;
    }
    
    // اضافه کردن درخواست جدید
    $requests[] = $now;
    file_put_contents($cache_file, json_encode($requests));
    
    return true;
}

/**
 * دریافت اطلاعات دستگاه برای پاسخ
 */
function getDeviceInfo($pdo, $device_serial) {
    $stmt = $pdo->prepare("
        SELECT d.*, 
               COUNT(dl.id) as total_logs,
               MAX(dl.created_at) as last_log
        FROM devices d
        LEFT JOIN device_logs dl ON d.serial = dl.device_serial
        WHERE d.serial = ?
        GROUP BY d.id
    ");
    $stmt->execute([$device_serial]);
    return $stmt->fetch();
}

/**
 * تبدیل خطا به فرمت JSON مناسب
 */
function formatApiError($message, $code = null, $details = []) {
    $error = [
        'success' => false,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($code) {
        $error['error_code'] = $code;
    }
    
    if (!empty($details)) {
        $error['details'] = $details;
    }
    
    return $error;
}

/**
 * اعتبارسنجی داده‌های ورودی
 */
function validateDeviceData($data) {
    $errors = [];
    
    // بررسی سریال دستگاه
    if (empty($data['device_serial'])) {
        $errors[] = 'سریال دستگاه اجباری است';
    } elseif (strlen($data['device_serial']) < 5) {
        $errors[] = 'سریال دستگاه باید حداقل 5 کاراکتر باشد';
    }
    
    // بررسی کارکرد پمپ
    if (!isset($data['pump_runtime'])) {
        $errors[] = 'کارکرد پمپ اجباری است';
    } elseif (!is_numeric($data['pump_runtime']) || $data['pump_runtime'] < 0) {
        $errors[] = 'کارکرد پمپ باید عدد مثبت باشد';
    } elseif ($data['pump_runtime'] > 999999) {
        $errors[] = 'کارکرد پمپ خیلی زیاد است';
    }
    
    // بررسی فشار
    if (!isset($data['set_pressure'])) {
        $errors[] = 'فشار تنظیم شده اجباری است';
    } elseif (!is_numeric($data['set_pressure']) || $data['set_pressure'] <= 0) {
        $errors[] = 'فشار تنظیم شده باید عدد مثبت باشد';
    } elseif ($data['set_pressure'] > 300) {
        $errors[] = 'فشار تنظیم شده خیلی زیاد است';
    }
    
    // بررسی تعداد خطاها
    if (isset($data['total_errors'])) {
        if (!is_numeric($data['total_errors']) || $data['total_errors'] < 0) {
            $errors[] = 'تعداد خطاها باید عدد غیرمنفی باشد';
        } elseif ($data['total_errors'] > 1000) {
            $errors[] = 'تعداد خطاها خیلی زیاد است';
        }
    }
    
    // بررسی موقعیت دستگاه
    if (isset($data['device_location']) && strlen($data['device_location']) > 255) {
        $errors[] = 'موقعیت دستگاه خیلی طولانی است';
    }
    
    return $errors;
}

/**
 * اعتبارسنجی تاریخچه خطاها
 */
function validateErrorHistory($errors) {
    $validation_errors = [];
    
    if (!is_array($errors)) {
        return ['تاریخچه خطاها باید آرایه باشد'];
    }
    
    if (count($errors) > 100) {
        return ['تعداد خطاها در هر درخواست نباید بیش از 100 باشد'];
    }
    
    foreach ($errors as $index => $error) {
        $prefix = "خطا شماره " . ($index + 1) . ": ";
        
        // بررسی فیلدهای اجباری
        $required = ['error_type', 'set_pressure', 'device_pressure', 'error_date', 'error_time'];
        foreach ($required as $field) {
            if (!isset($error[$field]) || $error[$field] === '') {
                $validation_errors[] = $prefix . "فیلد {$field} اجباری است";
            }
        }
        
        // بررسی طول نوع خطا
        if (isset($error['error_type']) && strlen($error['error_type']) > 100) {
            $validation_errors[] = $prefix . "نوع خطا خیلی طولانی است";
        }
        
        // بررسی مقادیر فشار
        if (isset($error['set_pressure']) && (!is_numeric($error['set_pressure']) || $error['set_pressure'] <= 0)) {
            $validation_errors[] = $prefix . "فشار تنظیم شده نامعتبر است";
        }
        
        if (isset($error['device_pressure']) && !is_numeric($error['device_pressure'])) {
            $validation_errors[] = $prefix . "فشار دستگاه نامعتبر است";
        }
        
        // بررسی مدت زمان رفع خطا
        if (isset($error['resolution_duration']) && $error['resolution_duration'] !== null) {
            if (!is_numeric($error['resolution_duration']) || $error['resolution_duration'] < 0) {
                $validation_errors[] = $prefix . "مدت زمان رفع خطا نامعتبر است";
            }
        }
    }
    
    return $validation_errors;
}
?>