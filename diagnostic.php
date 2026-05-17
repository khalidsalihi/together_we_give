<?php
// ============================================
// ملف تشخيص المشاكل - diagnostic.php
// ============================================

// تشغيل عرض جميع الأخطاء
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// بدء الجلسة
session_start();

// ============================================
// 1. معلومات أساسية
// ============================================
echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Diagnostic - معان نعطي</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: #2a9d8f;
            text-align: center;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #1a5f7a;
            margin-top: 0;
            border-bottom: 2px solid #2a9d8f;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #2a9d8f;
            color: white;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .success {
            color: #2a9d8f;
            font-weight: bold;
        }
        .error {
            color: #e76f51;
            font-weight: bold;
        }
        .warning {
            color: #e9c46a;
            font-weight: bold;
        }
        .info {
            color: #1a5f7a;
            font-weight: bold;
        }
        .code {
            background: #f0f0f0;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            overflow-x: auto;
        }
        .button {
            background: #2a9d8f;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        .button:hover {
            background: #1a5f7a;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔍 Diagnostic du système - معان نعطي</h1>";

// ============================================
// 2. معلومات المسارات
// ============================================
echo "<div class='card'>
    <h2>📁 معلومات المسارات (Paths)</h2>
    <table>
        <tr><th>المعلومات</th><th>القيمة</th></tr>
        <tr><td>__DIR__</td><td class='code'>" . __DIR__ . "</td></tr>
        <tr><td>__FILE__</td><td class='code'>" . __FILE__ . "</td></tr>
        <tr><td>DOCUMENT_ROOT</td><td class='code'>" . $_SERVER['DOCUMENT_ROOT'] . "</td></tr>
        <tr><td>SCRIPT_FILENAME</td><td class='code'>" . $_SERVER['SCRIPT_FILENAME'] . "</td></tr>
        <tr><td>REQUEST_URI</td><td class='code'>" . $_SERVER['REQUEST_URI'] . "</td></tr>
    </table>
</div>";

// ============================================
// 3. التحقق من وجود الملفات المهمة
// ============================================
echo "<div class='card'>
    <h2>📄 التحقق من وجود الملفات</h2>
    <table>
        <tr><th>الملف</th><th>الحالة</th><th>المسار الكامل</th></tr>";

$files_to_check = [
    'Config.php',
    'add_program.php',
    'programmes.php',
    'login_dashbord.php'
];

foreach ($files_to_check as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        $status = "<span class='success'>✅ موجود</span>";
        $size = filesize($path);
        $perms = substr(sprintf('%o', fileperms($path)), -4);
        $status .= "<br><small>Taille: $size octets, Permissions: $perms</small>";
    } else {
        $status = "<span class='error'>❌ غير موجود</span>";
    }
    echo "<tr><td>$file</td><td>$status</td><td class='code'>$path</td></tr>";
}

echo "</table></div>";

// ============================================
// 4. اختبار استيراد Config.php
// ============================================
echo "<div class='card'>
    <h2>🔌 اختبار استيراد Config.php</h2>";

$config_path = __DIR__ . '/config/Config.php';
if (file_exists($config_path)) {
    echo "<p class='success'>✅ تم العثور على Config.php</p>";
    
    try {
        include $config_path;
        echo "<p class='success'>✅ تم استيراد Config.php بنجاح</p>";
        
        // التحقق من وجود متغير الاتصال
        if (isset($conn)) {
            echo "<p class='success'>✅ متغير الاتصال \$conn موجود</p>";
            
            // اختبار الاتصال بقاعدة البيانات
            if ($conn->ping()) {
                echo "<p class='success'>✅ الاتصال بقاعدة البيانات يعمل</p>";
                
                // معلومات قاعدة البيانات
                $db_info = $conn->query("SELECT DATABASE() as db")->fetch_assoc();
                echo "<p>📊 قاعدة البيانات الحالية: <strong>" . $db_info['db'] . "</strong></p>";
                
                // التحقق من وجود جدول programs
                $tables = $conn->query("SHOW TABLES LIKE 'programs'");
                if ($tables->num_rows > 0) {
                    echo "<p class='success'>✅ جدول 'programs' موجود</p>";
                    
                    // عدد السجلات
                    $count = $conn->query("SELECT COUNT(*) as total FROM programs")->fetch_assoc();
                    echo "<p>📊 عدد السجلات في جدول programs: <strong>" . $count['total'] . "</strong></p>";
                } else {
                    echo "<p class='error'>❌ جدول 'programs' غير موجود!</p>";
                }
                
            } else {
                echo "<p class='error'>❌ فشل الاتصال بقاعدة البيانات</p>";
            }
        } else {
            echo "<p class='error'>❌ متغير الاتصال \$conn غير موجود في Config.php</p>";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ خطأ في استيراد Config.php: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p class='error'>❌ ملف Config.php غير موجود في المسار: $config_path</p>";
}

echo "</div>";

// ============================================
// 5. معلومات الجلسة
// ============================================
echo "<div class='card'>
    <h2>👤 معلومات الجلسة (Session)</h2>
    <table>
        <tr><th>المتغير</th><th>القيمة</th></tr>
        <tr><td>session_id()</td><td>" . (session_id() ?: 'لا توجد جلسة') . "</td></tr>
        <tr><td>session_status()</td><td>" . session_status() . " (" . 
            (session_status() == PHP_SESSION_ACTIVE ? 'نشطة' : 'غير نشطة') . ")</td></tr>";

if (isset($_SESSION['user_id'])) {
    echo "<tr><td>\$_SESSION['user_id']</td><td>" . $_SESSION['user_id'] . "</td></tr>";
    echo "<tr><td>\$_SESSION['user_role']</td><td>" . ($_SESSION['user_role'] ?? 'غير محدد') . "</td></tr>";
} else {
    echo "<tr><td colspan='2' class='error'>❌ لا يوجد مستخدم مسجل الدخول</td></tr>";
}

echo "</table>";

// زر لتسجيل الدخول التجريبي
if (!isset($_SESSION['user_id'])) {
    echo "<p><a href='?test_login=1' class='button'>🔑 اختبار تسجيل الدخول التجريبي</a></p>";
}

echo "</div>";

// ============================================
// 6. اختبار تسجيل الدخول التجريبي
// ============================================
if (isset($_GET['test_login'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_role'] = 'admin';
    echo "<div class='card'><p class='success'>✅ تم تسجيل الدخول التجريبي بنجاح</p>";
    echo "<p><a href='diagnostic.php' class='button'>تحديث الصفحة</a></p></div>";
}

// ============================================
// 7. اختبار add_program.php مباشرة
// ============================================
echo "<div class='card'>
    <h2>🧪 اختبار add_program.php</h2>";

$add_program_path = __DIR__ . '/add_program.php';
if (file_exists($add_program_path)) {
    echo "<p class='success'>✅ ملف add_program.php موجود</p>";
    
    // محتوى الملف (أول 20 سطر)
    $content = file($add_program_path);
    echo "<p>📄 أول 10 أسطر من الملف:</p>";
    echo "<div class='code'>";
    for ($i = 0; $i < min(10, count($content)); $i++) {
        echo htmlspecialchars($content[$i]) . "<br>";
    }
    echo "</div>";
    
    // اختبار إرسال AJAX
    echo "<p>🔧 اختبار إرسال AJAX:</p>";
    echo "<button class='button' onclick='testAjax()'>🧪 اختبار AJAX</button>";
    echo "<div id='ajaxResult' style='margin-top: 10px; padding: 10px; border-radius: 5px;'></div>";
    
} else {
    echo "<p class='error'>❌ ملف add_program.php غير موجود!</p>";
}

echo "</div>";

// ============================================
// 8. سجل الأخطاء
// ============================================
echo "<div class='card'>
    <h2>📋 سجل الأخطاء (Error Log)</h2>";

$log_paths = [
    'XAMPP' => 'C:/xampp/apache/logs/error.log',
    'WAMP' => 'C:/wamp64/logs/php_error.log',
    'MAMP' => '/Applications/MAMP/logs/php_error.log'
];

foreach ($log_paths as $server => $path) {
    if (file_exists($path)) {
        echo "<p>📁 $server log موجود في: $path</p>";
        // قراءة آخر 10 أخطاء
        $logs = file($path);
        $last_logs = array_slice($logs, -10);
        echo "<div class='code'>";
        foreach ($last_logs as $log) {
            echo htmlspecialchars($log) . "<br>";
        }
        echo "</div>";
        break;
    }
}

echo "</div>";

// ============================================
// 9. اقتراحات للحل
// ============================================
echo "<div class='card'>
    <h2>💡 اقتراحات للحل</h2>
    <ul style='list-style-type: none; padding: 0;'>
        <li style='margin: 10px 0;'>🔹 <strong>إذا كانت الجلسة غير موجودة:</strong> سجل الدخول أولاً أو استخدم زر 'اختبار تسجيل الدخول التجريبي'</li>
        <li style='margin: 10px 0;'>🔹 <strong>إذا كان ملف Config.php غير موجود:</strong> تأكد من وجوده في المسار الصحيح</li>
        <li style='margin: 10px 0;'>🔹 <strong>إذا كان الاتصال بقاعدة البيانات فاشلاً:</strong> تحقق من إعدادات XAMPP/MySQL</li>
        <li style='margin: 10px 0;'>🔹 <strong>إذا كان جدول programs غير موجود:</strong> قم بإنشاء الجدول في قاعدة البيانات</li>
    </ul>
</div>";

// ============================================
// 10. جافاسكريبت لاختبار AJAX
// ============================================
echo "
<script>
function testAjax() {
    const resultDiv = document.getElementById('ajaxResult');
    resultDiv.innerHTML = '⏳ جاري الاختبار...';
    resultDiv.style.background = '#fff3cd';
    
    const testData = {
        title: 'Test Programme',
        shortDesc: 'Description courte test',
        longDesc: 'Description longue test',
        totalP: 100,
        totalC: 50,
        textP: 'Test P',
        textC: 'Test C'
    };
    
    // تجربة مسارات مختلفة
    const urls = [
        'add_program.php',
        './add_program.php',
        '/together_we_give/dashboard/add_program.php',
        window.location.href.replace(/[^/]*$/, '') + 'add_program.php'
    ];
    
    let currentUrlIndex = 0;
    
    function tryNextUrl() {
        if (currentUrlIndex >= urls.length) {
            resultDiv.innerHTML = '❌ جميع المسارات فشلت';
            resultDiv.style.background = '#f8d7da';
            return;
        }
        
        const url = urls[currentUrlIndex];
        resultDiv.innerHTML += `<br>⏳ محاولة: \${url}`;
        
        fetch(url, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(testData)
        })
        .then(response => {
            resultDiv.innerHTML += `<br>📡 Status: \${response.status}`;
            if (!response.ok) throw new Error(`HTTP \${response.status}`);
            return response.json();
        })
        .then(data => {
            resultDiv.innerHTML += `<br>✅ نجاح!`;
            resultDiv.innerHTML += `<br>📦 البيانات: \${JSON.stringify(data)}`;
            resultDiv.style.background = '#d4edda';
        })
        .catch(error => {
            resultDiv.innerHTML += `<br>❌ فشل: \${error.message}`;
            currentUrlIndex++;
            tryNextUrl();
        });
    }
    
    tryNextUrl();
}
</script>

</div>
</body>
</html>";