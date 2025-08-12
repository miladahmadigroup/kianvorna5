<?php
/**
 * صفحه نصب خودکار سیستم ویتومیکس
 * نسخه: 1.0
 * شرکت: کیان ورنا
 */

// بررسی اینکه آیا سیستم قبلاً نصب شده یا نه
if (file_exists('config.php')) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = '';
$success = '';

// پردازش فرم نصب
if ($_POST) {
    try {
        // اعتبارسنجی ورودی‌ها
        $db_host = trim($_POST['db_host']);
        $db_name = trim($_POST['db_name']);
        $db_user = trim($_POST['db_user']);
        $db_pass = $_POST['db_pass'];
        $admin_user = trim($_POST['admin_user']);
        $admin_pass = $_POST['admin_pass'];
        
        if (empty($db_host) || empty($db_name) || empty($db_user) || empty($admin_user) || empty($admin_pass)) {
            throw new Exception('لطفاً همه فیلدها را پر کنید');
        }
        
        // تست اتصال به پایگاه داده
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // ایجاد فایل config.php
        $config_content = "<?php
/**
 * فایل تنظیمات سیستم ویتومیکس
 * تولید شده در: " . date('Y-m-d H:i:s') . "
 */

// تنظیمات پایگاه داده
\$db_host = '$db_host';
\$db_name = '$db_name';
\$db_user = '$db_user';
\$db_pass = '$db_pass';

// تنظیمات ادمین
\$admin_user = '$admin_user';
\$admin_pass = '" . password_hash($admin_pass, PASSWORD_DEFAULT) . "';

// اتصال به پایگاه داده
try {
    \$pdo = new PDO(\"mysql:host=\$db_host;dbname=\$db_name;charset=utf8mb4\", \$db_user, \$db_pass);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    \$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException \$e) {
    die('خطا در اتصال به پایگاه داده: ' . \$e->getMessage());
}

// شروع session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>";
        
        file_put_contents('config.php', $config_content);
        
        // خواندن و اجرای فایل SQL
        if (file_exists('database.sql')) {
            $sql = file_get_contents('database.sql');
            $pdo->exec($sql);
        }
        
        $success = 'نصب با موفقیت انجام شد! در حال هدایت به پنل مدیریت...';
        echo "<script>
            setTimeout(function() {
                window.location.href = 'admin/login.php';
            }, 2000);
        </script>";
        
    } catch (Exception $e) {
        $error = 'خطا در نصب: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نصب سیستم ویتومیکس - کیان ورنا</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazir-font@v30.1.0/dist/font-face.css">
    <style>
        body { 
            font-family: 'Vazir', sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .install-container {
            max-width: 600px;
            margin: 50px auto;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .card-header {
            background: linear-gradient(90deg, #2c5aa0, #1e3d6f);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 25px;
            text-align: center;
        }
        .btn-primary {
            background: linear-gradient(90deg, #2c5aa0, #1e3d6f);
            border: none;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="container install-container">
        <div class="card">
            <div class="card-header">
                <h2><i class="bi bi-heart-pulse"></i> نصب سیستم ویتومیکس</h2>
                <p class="mb-0">شرکت کیان ورنا - سیستم مدیریت دستگاه‌های پزشکی</p>
            </div>
            <div class="card-body p-4">
                
                <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php else: ?>
                
                <form method="post" class="needs-validation" novalidate>
                    <h5 class="mb-3 text-primary">🗄️ تنظیمات پایگاه داده</h5>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">آدرس سرور دیتابیس</label>
                            <input type="text" name="db_host" class="form-control" value="localhost" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نام پایگاه داده</label>
                            <input type="text" name="db_name" class="form-control" placeholder="vitomix_db" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نام کاربری دیتابیس</label>
                            <input type="text" name="db_user" class="form-control" placeholder="root" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">رمز عبور دیتابیس</label>
                            <input type="password" name="db_pass" class="form-control" placeholder="(اختیاری)">
                        </div>
                    </div>
                    
                    <h5 class="mb-3 text-primary">👤 تنظیمات حساب ادمین</h5>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">نام کاربری ادمین</label>
                            <input type="text" name="admin_user" class="form-control" value="admin" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">رمز عبور ادمین</label>
                            <input type="password" name="admin_pass" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            🚀 نصب سیستم
                        </button>
                    </div>
                </form>
                
                <?php endif; ?>
            </div>
            
            <div class="card-footer text-center text-muted">
                <small>نسخه 1.0 - شرکت کیان ورنا © <?= date('Y') ?></small>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>