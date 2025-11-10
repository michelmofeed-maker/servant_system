<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'db_connection.php'; 
// تضمين ملف الفئة Attendance
require_once 'Attendance.php';

// يرجى التأكد من أن db_connection.php يمرر كائن الاتصال باسم $pdo
// إذا كان اسم المتغير هو $conn (كما في index.php)، يجب استخدامه هنا
// سنستخدم $conn لكي يتناسب مع الكود الذي أرسلته لـ index.php
if (!isset($conn)) {
    // يمكنك تعديل هذه الرسالة إذا لم يتم تعريف $conn
    die("خطأ: لم يتم تعريف كائن الاتصال \$conn في db_connection.php");
}

// إنشاء كائن Attendance
// يجب تمرير كائن الاتصال. في الكود السابق استخدمت $conn (للـ MySQLi)، لذا نستخدمه هنا
$attendance = new Attendance($conn); 
$message = '';

// معالجة بيانات النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_name = trim($_POST['student_name'] ?? '');
    $lesson_name  = trim($_POST['lesson_name'] ?? '');
    $status       = $_POST['status'] ?? ''; 

    if (!empty($student_name) && !empty($lesson_name) && in_array($status, ['Present', 'Absent'])) {
        if ($attendance->recordAttendance($student_name, $lesson_name, $status)) {
            $message = "<div style='color: green; font-weight: bold;'>✅ تم تسجيل الحضور بنجاح!</div>";
        } else {
            $message = "<div style='color: red;'>❌ فشل تسجيل الحضور.</div>";
        }
    } else {
         $message = "<div style='color: orange;'>⚠️ يرجى ملء جميع الحقول بشكل صحيح.</div>";
    }
}

// جلب جميع سجلات الحضور للعرض
$records = $attendance->getAttendanceRecords();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام تسجيل حضور الدروس</title>
    <style>
        body { font-family: Tahoma, sans-serif; padding: 20px; background-color: #f4f4f4; }
        .container { max-width: 900px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1, h2 { color: #00897b; }
        /* ... (تنسيقات CSS المتبقية كما في المثال السابق) ... */
        form div { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #5cb85c; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: right; }
        th { background-color: #00897b; color: white; }
        .present { background-color: #d4edda; color: #155724; }
        .absent { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📝 تسجيل حضور الدروس</h1>
        
        <?php echo $message; ?>

        <h2>تسجيل حضور جديد</h2>
        <form method="POST" action="lessons_attendance.php">
            
            <div>
                <label for="student_name">اسم الطالب/الخادم:</label>
                <input type="text" id="student_name" name="student_name" required>
            </div>

            <div>
                <label for="lesson_name">اسم الدرس / المادة:</label>
                <input type="text" id="lesson_name" name="lesson_name" required>
            </div>

            <div>
                <label for="status">حالة الحضور:</label>
                <select id="status" name="status" required>
                    <option value="Present">حاضر</option>
                    <option value="Absent">غائب</option>
                </select>
            </div>

            <button type="submit">تسجيل الحضور</button>
        </form>

        <hr>

        <h2>سجلات الحضور الأخيرة</h2>
        <table>
            <thead>
                <tr>
                    <th>الاسم</th>
                    <th>الدرس</th>
                    <th>التاريخ</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($records) > 0): ?>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($record['lesson_name']); ?></td>
                            <td><?php echo $record['attendance_date']; ?></td>
                            <td class="<?php echo strtolower($record['status']); ?>">
                                **<?php echo $record['status'] == 'Present' ? 'حاضر' : 'غائب'; ?>**
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">لا توجد سجلات حضور حتى الآن.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>