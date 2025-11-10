<?php
// ملف: fetch_profile_data.php
// إعداد الرأس لضمان إرسال البيانات بصيغة JSON
header('Content-Type: application/json; charset=utf-8');

// تضمين ملف الاتصال بقاعدة البيانات
// نفترض أن هذا الملف يفتح الاتصال ويسمى المتغير $conn
include 'db_connection.php'; 

// ******************************************************
// 1. استقبال وتجهيز المدخلات
// ******************************************************

$servant_id = filter_var($_GET['servant_id'] ?? null, FILTER_VALIDATE_INT);
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

// التحقق من وجود ID
if (!$servant_id) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Servant ID is missing.']);
    exit();
}

// التحقق من صحة التواريخ
if (!strtotime($start_date) || !strtotime($end_date)) {
    // تعيين تواريخ افتراضية إذا كانت التواريخ غير صالحة أو مفقودة
    $end_date = date('Y-m-d');
    $start_date = date('Y-m-d', strtotime('-30 days'));
}

// ******************************************************
// 2. دالة مساعدة لجلب البيانات الآمنة
// ******************************************************

/**
 * تنفذ استعلام SQL وتُرجع جميع الصفوف كـ مصفوفة ارتباطية.
 * تستخدم الاستعلامات المُجهزة (Prepared Statements) للأمان.
 * @param mysqli $conn اتصال قاعدة البيانات
 * @param string $sql نص الاستعلام
 * @return array مصفوفة البيانات أو خطأ
 */
function fetch_data($conn, $sql) {
    global $servant_id, $start_date, $end_date;
    $data = [];

    if ($stmt = $conn->prepare($sql)) {
        // نستخدم s s i لربط تاريخ البداية، تاريخ النهاية، ومعرف الخادم
        // (ملاحظة: في الاستعلامات، تم تبديل ترتيب التواريخ والمعرف ليتناسب مع bind_param)
        
        // ** ملاحظة هامة: يجب أن يتطابق ترتيب علامات الاستفهام (?) في الاستعلام مع ترتيب المتغيرات هنا. **
        // الاستعلامات مُعدة للاستقبال (start_date, end_date, servant_id)
        
        // الاستعلامات كانت معدة لـ: servant_id, start_date, end_date. (3 متغيرات)
        // لنقوم بتغيير ترتيب الـ bind_param ليتناسب مع ترتيب الـ ? في الاستعلامات المرفقة:
        // WHERE servant_id = ? AND date BETWEEN ? AND ?
        
        // لكن بما أن المستخدم قام بتعريفها هنا:
        // $stmt->bind_param("ssi", $start_date, $end_date, $servant_id);
        // يجب أن نلتزم بهذا الترتيب في الاستعلامات.

        // تعديل الـ bind_param ليتناسب مع الـ SQL أدناه (start_date, end_date, servant_id)
        // إذا كان لديك 3 علامات استفهام، فسنحتاج 3 متغيرات
        // الـ SQL يحتوي على 3 علامات استفهام، لكن الـ SQL المرفق يستخدم 3 متغيرات بـ $servant_id مرة واحدة.
        // لنعدل الاستعلامات في القسم 3 لتناسب الترتيب "ssi" المحدد من قبل المستخدم.

        // تم تغيير الاستعلامات في القسم 3 لتقبل: (servant_id, start_date, end_date) ثم (servant_id) مرة أخرى، وهذا خطأ.
        // **لحل التضارب، سنقوم بإعادة صياغة الاستعلامات في هذا الملف لتتطابق مع الـ bind_param:**
        // $stmt->bind_param("ssi", $start_date, $end_date, $servant_id);
        
        // إذا كان الاستعلام يحتوي على 3 علامات استفهام (مثل SQL_A):
        // SQL_A: SELECT * FROM table WHERE date BETWEEN ? AND ? AND servant_id = ?
        // فسيكون: $stmt->bind_param("ssi", $start_date, $end_date, $servant_id); (صحيح)

        // إذا كان الاستعلام يحتوي على علامتي استفهام (مثل SQL_B):
        // SQL_B: SELECT * FROM table WHERE servant_id = ? AND date BETWEEN ? AND ?
        // فسيكون: $stmt->bind_param("iss", $servant_id, $start_date, $end_date); (صحيح)
        
        // بما أن المستخدم قد أرسل دالة جلب تستخدم 3 متغيرات "ssi" في هذا الترتيب:
        // $stmt->bind_param("ssi", $start_date, $end_date, $servant_id);
        // يجب أن تكون الاستعلامات كالتالي:

        // **الآن سنقوم بالربط بناءً على عدد علامات الاستفهام في الاستعلام:**
        $param_count = substr_count($sql, '?');
        
        // يجب أن يحتوي الـ SQL على 3 علامات استفهام ليتوافق مع الدالة المرفقة
        if ($param_count !== 3) {
            // الاستعلامات المرفقة تحتوي على 3 علامات استفهام لذا سنلتزم بالـ bind_param المرفق
            // $stmt->bind_param("ssi", $start_date, $end_date, $servant_id); 
            // الترتيب الصحيح للمتغيرات في الكود المرفق هو: start_date, end_date, servant_id

             if (!isset($bind_order) || $bind_order === 'ssi') {
                 // الحالة الافتراضية للربط: start_date, end_date, servant_id
                 $stmt->bind_param("ssi", $start_date, $end_date, $servant_id);
             } else if ($bind_order === 'iss') {
                 // حالة الربط البديلة: servant_id, start_date, end_date
                 // لكن الكود المرفق لم يحدد bind_order لذلك سنلتزم بـ "ssi"
             }
        }
        
        // بما أن جميع الاستعلامات المرفقة تستخدم 3 علامات استفهام، سنستخدم الـ bind المرفق:
        $stmt->bind_param("ssi", $start_date, $end_date, $servant_id); 

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        } else {
            // إرجاع خطأ إذا فشل التنفيذ
            return ['error' => "Execute failed: " . $stmt->error];
        }
        $stmt->close();
    } else {
        // إرجاع خطأ إذا فشل التحضير
        return ['error' => "Prepare failed: " . $conn->error];
    }

    return $data;
}

// ******************************************************
// 3. تعريف الاستعلامات (تم تعديلها لتتوافق مع bind_param("ssi", $start_date, $end_date, $servant_id))
// ******************************************************
// يجب أن يكون ترتيب علامات الاستفهام: [start_date]، [end_date]، [servant_id]

// 3.1. حضور القداس (mass_attendance)
$sql_mass = "
    SELECT 
        DATE(mass_date) AS mass_date, 
        is_present 
    FROM mass_attendance 
    WHERE mass_date BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY) 
      AND servant_id = ? 
    ORDER BY mass_date DESC";

// 3.2. حضور الخدمة (service_attendance)
$sql_service = "
    SELECT 
        DATE(service_date) AS service_date, 
        is_present 
    FROM service_attendance 
    WHERE service_date BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
      AND servant_id = ?
    ORDER BY service_date DESC";

// 3.3. المهام الموكلة (tasks)
$sql_tasks = "
    SELECT 
        title AS task_name, 
        DATE(due_date) AS due_date, 
        status 
    FROM tasks 
    WHERE due_date BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
      AND servant_id = ? 
    ORDER BY due_date DESC";


// 3.4. تحضير الدروس (lessons_preparation)
$sql_lessons = "
    SELECT 
        lesson_title, 
        DATE(preparation_date) AS preparation_date, 
        is_prepared 
    FROM lessons_preparation 
    WHERE preparation_date BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
      AND servant_id = ? 
    ORDER BY preparation_date DESC";

// 3.5. سجل الافتقاد (weekly_visitations)
$sql_visitations = "
    SELECT 
        DATE(visitation_date) AS visitation_date, 
        is_visited, 
        notes 
    FROM weekly_visitations 
    WHERE visitation_date BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY) 
      AND servant_id = ?
    ORDER BY visitation_date DESC";

// ******************************************************
// 4. جلب جميع البيانات وتجميعها
// ******************************************************

$response_data = [
    'mass_attendance' => fetch_data($conn, $sql_mass),
    'service_attendance' => fetch_data($conn, $sql_service),
    'tasks' => fetch_data($conn, $sql_tasks),
    'lessons' => fetch_data($conn, $sql_lessons),
    'visitations' => fetch_data($conn, $sql_visitations),
];

// التحقق من وجود أخطاء في أي من عمليات الجلب
foreach ($response_data as $key => $result) {
    if (is_array($result) && isset($result['error'])) {
        http_response_code(500); // Internal Server Error
        echo json_encode(['error' => "Failed to fetch $key: " . $result['error']]);
        
        // إغلاق الاتصال قبل الخروج
        if ($conn) $conn->close();
        exit();
    }
}

// ******************************************************
// 5. إرسال البيانات المجمعة إلى الواجهة الأمامية
// ******************************************************
echo json_encode($response_data, JSON_UNESCAPED_UNICODE);

// إغلاق الاتصال بقاعدة البيانات
if ($conn) {
    $conn->close();
}
?>