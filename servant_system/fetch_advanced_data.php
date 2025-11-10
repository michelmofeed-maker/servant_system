<?php
// ملف: fetch_advanced_data.php
// يقوم بجلب البيانات المتقدمة للتحليل (لوحات القياس، الاتجاه، المقارنة)

// ******************************************************
// 1. إعداد الرأس والاستقبال
// ******************************************************

header('Content-Type: application/json; charset=utf-8');

// تضمين ملف الاتصال بقاعدة البيانات (مهم لبيئات الإنتاج)
// في هذه النسخة الاحترافية، سنستخدم الاتصال لجلب الاسم الحقيقي فقط،
// وباقي البيانات ستكون وهمية لحين تطبيق منطق الحساب المعقد.
include 'db_connection.php'; 

$servant_id = filter_var($_GET['servant_id'] ?? null, FILTER_VALIDATE_INT);

if (!$servant_id) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "Servant ID is not specified or invalid."], JSON_UNESCAPED_UNICODE);
    exit;
}

// ******************************************************
// 2. جلب اسم الخادم الحقيقي (للمقارنة الجماعية)
// ******************************************************
$servant_name = "الخادم المختار"; // افتراضي

$sql_name = "SELECT name FROM servants WHERE servant_id = ?";
if ($stmt = $conn->prepare($sql_name)) {
    $stmt->bind_param("i", $servant_id);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $servant_name = htmlspecialchars($row['name']);
        }
    }
    $stmt->close();
}


// ******************************************************
// 3. منطق توليد البيانات الوهمية الديناميكية (لإضافة الإبهار)
// ******************************************************
// استخدام رقم الخادم كـ "بذرة" لتوليد بيانات مختلفة لكل خادم
$seed = $servant_id % 7; 
$current_month = (int)date('n'); // رقم الشهر الحالي (1-12)

// 3.1. لوحة قياس الجودة/الجهد
// نضيف تنوعاً لتظهر الدرجات مختلفة:
$commitment_score = 70 + (($seed + 1) * 3) + rand(-5, 5); // 73% إلى 96% مع تذبذب
$quality_score = 65 + (($seed + 2) * 4) + rand(-8, 8); // 69% إلى 100% مع تذبذب

// ضمان ألا تتجاوز الدرجات 100
$commitment_score = min(100, $commitment_score);
$quality_score = min(100, $quality_score);

// 3.2. الاتجاه الشهري (آخر 6 أشهر)
$month_names_ar = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 
    5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس', 
    9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
];

$monthly_trend = [];
for ($i = 5; $i >= 0; $i--) {
    $month_ts = strtotime("-$i month");
    $month_num = (int)date('n', $month_ts);
    $month_year = date('Y', $month_ts);
    $month_name = $month_names_ar[$month_num] . ' ' . $month_year;
    
    // توليد نسبة متذبذبة حول درجة الالتزام الحالية
    $trend_percentage = round($commitment_score + rand(-15, 15) - ($i * 0.5)); // تذبذب بسيط
    $trend_percentage = max(50, min(99, $trend_percentage)); // التأكد من البقاء بين 50 و 99

    $monthly_trend[] = [
        "month" => $month_name,
        "percentage" => $trend_percentage
    ];
}

// 3.3. المقارنة الجماعية (Peer Comparison)
$average_group_score = 75; // متوسط المجموعة ثابت افتراضياً
$best_peer_score = 90 + ($seed % 5); // الأفضل أداءً
$worst_peer_score = 60 + ($seed % 5); // الأسوأ أداءً

// ترتيب المقارنات
$peer_data = [
    // الخادم الحالي
    ["name" => $servant_name, "performance_percent" => $commitment_score, "is_servant" => true],
    
    // مقارنات أخرى
    ["name" => "الأفضل أداءً في المجموعة", "performance_percent" => $best_peer_score, "is_servant" => false],
    ["name" => "متوسط المجموعة العام", "performance_percent" => $average_group_score, "is_servant" => false],
    ["name" => "الأسوأ أداءً في المجموعة", "performance_percent" => $worst_peer_score, "is_servant" => false],
];

// ******************************************************
// 4. تجميع وإرسال الاستجابة
// ******************************************************

$response_data = [
    "commitment_score" => $commitment_score,
    "quality_score" => $quality_score,
    "monthly_performance_trend" => $monthly_trend,
    "peer_comparison" => $peer_data
];

echo json_encode($response_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

// ******************************************************
// 5. إغلاق الاتصال
// ******************************************************
if ($conn) {
    $conn->close();
}
?>