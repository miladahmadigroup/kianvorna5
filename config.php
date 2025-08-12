<?php
/**
 * فایل تنظیمات دستی سیستم ویتومیکس
 */

// تنظیمات پایگاه داده
$db_host = 'localhost';
$db_name = 'kianvarna_db2';
$db_user = 'root';
$db_pass = '';

// تنظیمات ادمین
$admin_user = 'admin';
$admin_pass = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // رمز: password

// اتصال به پایگاه داده
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('خطا در اتصال به پایگاه داده: ' . $e->getMessage());
}

// شروع session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>