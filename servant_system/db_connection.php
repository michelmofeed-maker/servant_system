<?php
// ملف: db_connection.php
// إعداد الاتصال بقاعدة البيانات (MySQLi) بأمان.

$servername = "localhost"; // أو اسم خادم قاعدة البيانات
$username = "root";       // اسم مستخدم قاعدة البيانات
$password = "";           // كلمة مرور قاعدة البيانات
$dbname = "servant_db"; // **✅ تم التعديل ليناسب قاعدة بياناتك الحالية**

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// تعيين ترميز الأحرف (مهم جدًا للغة العربية)
if ($conn) {
    $conn->set_charset("utf8mb4");
}

// التحقق من الاتصال
if ($conn->connect_error) {
    // يمكن تعديل رسالة الخطأ لأسباب أمنية في بيئة الإنتاج
    die("Connection failed: " . $conn->connect_error);
}

// الاتصال ناجح
?>