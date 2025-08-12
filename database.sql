-- پایگاه داده سیستم ویتومیکس - شرکت کیان ورنا
-- تاریخ ایجاد: 2024-08-12
-- نسخه: 1.0

-- تنظیمات charset
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ====================
-- جدول دستگاه‌ها
-- ====================
CREATE TABLE IF NOT EXISTS `devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `serial` varchar(50) NOT NULL COMMENT 'سریال دستگاه',
  `name` varchar(100) NOT NULL COMMENT 'نام دستگاه',
  `customer_name` varchar(100) DEFAULT NULL COMMENT 'نام مشتری',
  `customer_phone` varchar(20) DEFAULT NULL COMMENT 'تلفن مشتری',
  `rent_type` enum('sale','rent') DEFAULT 'sale' COMMENT 'نوع قرارداد',
  `latitude` decimal(10,8) DEFAULT NULL COMMENT 'عرض جغرافیایی',
  `longitude` decimal(11,8) DEFAULT NULL COMMENT 'طول جغرافیایی',
  `notes` text DEFAULT NULL COMMENT 'یادداشت',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `serial` (`serial`),
  INDEX `idx_rent_type` (`rent_type`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================
-- جدول لاگ‌های دستگاه
-- ====================
CREATE TABLE IF NOT EXISTS `device_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_serial` varchar(50) NOT NULL COMMENT 'سریال دستگاه',
  `pump_runtime` int(11) NOT NULL COMMENT 'کارکرد پمپ (دقیقه)',
  `device_location` varchar(255) DEFAULT NULL COMMENT 'موقعیت فعلی دستگاه',
  `set_pressure` decimal(6,2) NOT NULL COMMENT 'فشار تنظیم شده',
  `total_errors` int(11) DEFAULT 0 COMMENT 'مجموع تعداد خطاها',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_device_logs_serial` (`device_serial`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_device_serial_created` (`device_serial`, `created_at`),
  CONSTRAINT `fk_device_logs_serial` FOREIGN KEY (`device_serial`) REFERENCES `devices` (`serial`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================
-- جدول خطاهای دستگاه
-- ====================
CREATE TABLE IF NOT EXISTS `device_errors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `log_id` int(11) NOT NULL COMMENT 'شناسه لاگ مرتبط',
  `error_type` varchar(100) NOT NULL COMMENT 'نوع خطا',
  `set_pressure` decimal(6,2) NOT NULL COMMENT 'فشار تنظیم شده',
  `device_pressure` decimal(6,2) NOT NULL COMMENT 'فشار دستگاه در زمان خطا',
  `error_date` date NOT NULL COMMENT 'تاریخ خطا',
  `error_time` time NOT NULL COMMENT 'زمان خطا',
  `resolution_duration` int(11) DEFAULT NULL COMMENT 'مدت زمان رفع خطا (دقیقه)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_device_errors_log` (`log_id`),
  INDEX `idx_error_date` (`error_date`),
  INDEX `idx_error_type` (`error_type`),
  INDEX `idx_log_id_error_date` (`log_id`, `error_date`),
  CONSTRAINT `fk_device_errors_log` FOREIGN KEY (`log_id`) REFERENCES `device_logs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================
-- داده‌های نمونه
-- ====================

-- دستگاه‌های نمونه
INSERT INTO `devices` (`serial`, `name`, `customer_name`, `customer_phone`, `rent_type`, `latitude`, `longitude`, `notes`) VALUES
('VTX-2024-001', 'ویتومیکس شماره 1', 'بیمارستان امام خمینی', '021-12345678', 'sale', 35.69926100, 51.33802700, 'دستگاه نصب شده در بخش جراحی'),
('VTX-2024-002', 'ویتومیکس شماره 2', 'کلینیک پزشکی البرز', '021-87654321', 'rent', 35.75838900, 51.41551700, 'دستگاه اجاره‌ای - قرارداد 6 ماهه'),
('VTX-2024-003', 'ویتومیکس شماره 3', 'مرکز درمانی پارسیان', '021-11223344', 'sale', 35.71532800, 51.34448200, 'نصب شده در بخش ترمیم زخم');

-- لاگ‌های نمونه
INSERT INTO `device_logs` (`device_serial`, `pump_runtime`, `device_location`, `set_pressure`, `total_errors`) VALUES
('VTX-2024-001', 1250, 'بیمارستان امام خمینی - اتاق 205', 125.50, 2),
('VTX-2024-001', 1275, 'بیمارستان امام خمینی - اتاق 205', 125.50, 2),
('VTX-2024-002', 875, 'کلینیک البرز - اتاق عمل شماره 1', 110.25, 1),
('VTX-2024-003', 2100, 'مرکز پارسیان - بخش ترمیم', 115.75, 0);

-- خطاهای نمونه
INSERT INTO `device_errors` (`log_id`, `error_type`, `set_pressure`, `device_pressure`, `error_date`, `error_time`, `resolution_duration`) VALUES
(1, 'فشار بالا', 125.50, 145.20, '2024-08-10', '10:15:30', 5),
(1, 'قطع برق موقت', 125.50, 0.00, '2024-08-11', '15:45:12', 15),
(3, 'انسداد فیلتر', 110.25, 95.30, '2024-08-09', '08:22:45', 12);

-- بازگردانی تنظیمات
SET FOREIGN_KEY_CHECKS = 1;