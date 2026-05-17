<?php
// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'together_we_give');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// تشغيل وضع التقارير الصارم
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // إنشاء الاتصال مع خيارات إضافية
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    // تعيين ترميز الاتصال
    $conn->set_charset(DB_CHARSET);
    
    // تعيين وضع SQL الصارم
    $conn->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    
} catch (mysqli_sql_exception $e) {
    // تسجيل الخطأ
    error_log('Database connection error: ' . $e->getMessage());
    
    // رسالة آمنة للمستخدم
    die('عذراً، حدث خطأ في الاتصال بقاعدة البيانات. الرجاء المحاولة لاحقاً.');
}

// تعريف ثابت للسماح بالوصول
define('SECURE_ACCESS', true);
?>