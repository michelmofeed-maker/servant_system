<?php
// mass_attendance.php

// تضمين ملف الاتصال بقاعدة البيانات
include 'db_connection.php';

$message = '';
$redirect_url = null;

// معالجة البيانات عند إرسال النموذج
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $report_date = $_POST['mass_date'];
    $servants_data = $_POST['attendance'];
    
    // التحقق من وجود تاريخ
    if (empty($report_date)) {
        $message = "الرجاء تحديد تاريخ القداس.";
    } else {
        $conn->begin_transaction();
        
        // نستخدم ON DUPLICATE KEY UPDATE لتحديث الحضور والملاحظات إذا كان السجل موجودًا مسبقًا
        $sql = "INSERT INTO mass_attendance (servant_id, mass_date, is_present, notes) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE is_present = VALUES(is_present), notes = VALUES(notes)";
        $stmt = $conn->prepare($sql);
        
        try {
            foreach ($servants_data as $servant_id => $data) {
                // التأكد من أن القيمة هي 1 أو 0 (حاضر أو غائب)
                $is_present = (int)$data['is_present']; 
                $notes = $data['notes'] ?? '';
                
                $stmt->bind_param("isis", $servant_id, $report_date, $is_present, $notes);
                $stmt->execute();
            }
            $conn->commit();
            $message = "تم تسجيل حضور القداس بنجاح!";
            $redirect_url = 'mass_attendance_report.php?date=' . $report_date;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $message = "حدث خطأ أثناء التسجيل: " . $e->getMessage();
        }
        $stmt->close();
    }
    
    // توجيه تلقائي بعد ثانيتين إذا كان هناك عنوان URL
    if ($redirect_url) {
        header("refresh:2; url=$redirect_url");
        exit;
    }
}

// جلب كل أسماء الخدام لعرضها في الجدول
$servants_sql = "SELECT servant_id, name FROM servants ORDER BY name ASC";
$servants_result = $conn->query($servants_sql);

// جلب إحصائيات الحضور والغياب لليوم الحالي لعرضها في أعلى الصفحة
$today_date = date("Y-m-d");
$summary_sql = "
    SELECT 
        SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END) AS present_count,
        SUM(CASE WHEN is_present = 0 THEN 1 ELSE 0 END) AS absent_count,
        COUNT(id) as total_records
    FROM mass_attendance
    WHERE mass_date = ?
";
$summary_stmt = $conn->prepare($summary_sql);
$summary_stmt->bind_param("s", $today_date);
$summary_stmt->execute();
$summary_result = $summary_stmt->get_result();
$summary_data = $summary_result->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل حضور القداس</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* ... كود CSS كامل كما أرسلته سابقًا ... */
        :root {
            --bg-color: #F4F6F9;
            --card-bg: #FFFFFF;
            --text-dark: #2C3E50;
            --text-light: #5A6A7C;
            --text-muted: #8898A9;
            --main-color: #5D5BFF;
            --main-color-light: #9493FF;
            --success-color: #2ECC71;
            --success-color-light: #E8F5E9;
            --error-color: #FF6B6B;
            --error-color-light: #FFEBEB;
            --shadow-light: 0 4px 20px rgba(0, 0, 0, 0.05);
            --shadow-dark: 0 8px 40px rgba(0, 0, 0, 0.08);
            --border-color: #E0E6ED;
        }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            color: var(--text-dark);
            display: flex;
        }
        .sidebar {
            width: 280px;
            background: var(--card-bg);
            color: var(--text-dark);
            padding: 20px;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        .sidebar h2 {
            font-size: 1.6rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
            color: var(--main-color);
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar ul li {
            margin-bottom: 10px;
        }
        .sidebar ul li a {
            color: var(--text-light);
            text-decoration: none;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background-color: var(--bg-color);
            color: var(--main-color);
            box-shadow: var(--shadow-light);
            transform: translateX(-5px);
        }
        .sidebar ul li a .fas {
            font-size: 1.3rem;
            margin-left: 15px;
            width: 25px;
            text-align: center;
        }
        .main-content {
            flex: 1;
            padding: 40px;
            margin-right: 280px;
        }
        .attendance-form-container {
            background-color: var(--card-bg);
            padding: 40px;
            border-radius: 15px;
            box-shadow: var(--shadow-dark);
            animation: fadeIn 0.8s ease-in-out;
            position: relative;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        h2.form-title {
            text-align: center;
            color: var(--main-color);
            margin-bottom: 30px;
            font-weight: 700;
            font-size: 2em;
        }
        .attendance-form-container table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 15px;
        }
        .attendance-form-container th, .attendance-form-container td {
            padding: 15px;
            text-align: right;
            border: none;
            vertical-align: middle;
        }
        .attendance-form-container th {
            background-color: var(--bg-color);
            border-bottom: 2px solid var(--border-color);
            font-weight: bold;
            color: var(--text-dark);
        }
        .attendance-row {
            background-color: var(--card-bg);
            border-radius: 12px;
            box-shadow: var(--shadow-light);
            transition: all 0.3s ease;
        }
        .attendance-row:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }
        .servant-cell {
            display: flex;
            align-items: center;
            color: var(--text-dark);
        }
        .servant-avatar {
            font-size: 1.5em;
            margin-left: 15px;
            color: var(--main-color);
        }
        .attendance-buttons {
            display: flex;
            gap: 10px;
        }
        .attendance-btn {
            padding: 10px 25px;
            font-size: 1em;
            font-weight: bold;
            border: 2px solid var(--border-color);
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            background-color: transparent;
            color: var(--text-light);
        }
        .selected-present {
            background-color: var(--success-color);
            border-color: var(--success-color);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.2);
            transform: scale(1.05);
        }
        .selected-absent {
            background-color: var(--error-color);
            border-color: var(--error-color);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.2);
            transform: scale(1.05);
        }
        .submit-button-container {
            text-align: center;
            margin-top: 30px;
        }
        .submit-button {
            background-image: linear-gradient(45deg, var(--main-color), var(--main-color-light));
            color: white;
            padding: 18px 50px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 1.2em;
            font-weight: bold;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(93, 91, 255, 0.2);
        }
        .submit-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(93, 91, 255, 0.3);
            background-image: linear-gradient(45deg, var(--main-color-light), var(--main-color));
        }
        textarea.notes-field {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1em;
            min-height: 50px;
            transition: border-color 0.3s ease;
            background-color: var(--bg-color);
            color: var(--text-dark);
            resize: none;
        }
        textarea.notes-field:focus {
            border-color: var(--main-color);
            box-shadow: 0 0 5px rgba(93, 91, 255, 0.3);
            outline: none;
        }
        .date-input-container {
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .date-input-container label {
            font-size: 1.2em;
            font-weight: bold;
            color: var(--text-dark);
            margin-left: 15px;
        }
        .date-input-container input[type="date"] {
            padding: 12px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1.1em;
            width: 250px;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            background-color: var(--card-bg);
            color: var(--text-dark);
        }
        .date-input-container input[type="date"]:focus {
            border-color: var(--main-color);
            box-shadow: 0 0 10px rgba(93, 91, 255, 0.3);
            outline: none;
        }
        .summary-cards {
            display: flex;
            justify-content: space-around;
            gap: 20px;
            margin-bottom: 40px;
        }
        .summary-card {
            flex: 1;
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: var(--shadow-light);
            color: var(--text-dark);
            transition: transform 0.3s ease;
        }
        .summary-card:hover {
            transform: translateY(-5px);
        }
        .present-card { background-color: var(--success-color-light); }
        .absent-card { background-color: var(--error-color-light); }
        .summary-card h3 {
            font-size: 1.2em;
            color: var(--text-light);
            margin-bottom: 10px;
        }
        .summary-card p {
            font-size: 2.5em;
            font-weight: bold;
            color: var(--text-dark);
        }
        .summary-card .fas {
            font-size: 2em;
            margin-bottom: 10px;
        }
        .present-card .fas { color: var(--success-color); }
        .absent-card .fas { color: var(--error-color); }
        .report-button-container {
            position: absolute;
            top: 20px;
            left: 20px;
        }
        .report-button {
            background-color: var(--main-color);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .report-button:hover {
            background-color: var(--main-color-light);
            transform: translateY(-2px);
        }
        .message {
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .select-all-btn {
            background-color: var(--main-color);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            display: block;
            width: fit-content;
            margin-right: auto;
            box-shadow: 0 4px 15px rgba(93, 91, 255, 0.2);
        }
        .select-all-btn:hover {
            background-color: var(--main-color-light);
            transform: translateY(-2px);
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                box-shadow: none;
            }
            .sidebar h2 { display: none; }
            .sidebar ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
            }
            .sidebar ul li a {
                padding: 10px 15px;
                border-radius: 8px;
            }
            .main-content {
                margin-right: 0;
                padding: 20px;
            }
            .attendance-form-container {
                padding: 20px;
            }
            .summary-cards {
                flex-direction: column;
            }
            .report-button-container {
                position: static;
                text-align: center;
                margin-bottom: 20px;
            }
            .attendance-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>نظام إدارة الخدام</h2>
    <ul>
        <li><a href="index.php"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
        <li><a href="mass_attendance.php" class="active"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
        <li><a href="service_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الخدمة</span></a></li>
        <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
        <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-line"></i> <span>تقارير الأداء</span></a></li>
        <li><a href="birthdays.php"><i class="fas fa-birthday-cake"></i> <span>أعياد الميلاد</span></a></li>
        <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
    </ul>
</div>

<div class="main-content">
    <div class="attendance-form-container">
        <h2 class="form-title">تسجيل حضور القداس</h2>

        <div class="report-button-container">
            <a href="mass_attendance_report.php" class="report-button">
                <i class="fas fa-chart-line"></i> عرض التقارير
            </a>
        </div>

        <div class="summary-cards">
            <div class="summary-card present-card">
                <i class="fas fa-check-circle"></i>
                <h3>الحاضرين اليوم (<?php echo htmlspecialchars($today_date); ?>)</h3>
                <p><?php echo $summary_data['present_count'] ?? 0; ?></p>
            </div>
            <div class="summary-card absent-card">
                <i class="fas fa-times-circle"></i>
                <h3>الغياب اليوم (<?php echo htmlspecialchars($today_date); ?>)</h3>
                <p><?php echo $summary_data['absent_count'] ?? 0; ?></p>
            </div>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'بنجاح') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form action="mass_attendance.php" method="POST">
            <div class="date-input-container">
                <label for="mass_date">تاريخ القداس:</label>
                <input type="date" id="mass_date" name="mass_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <button type="button" class="select-all-btn" onclick="selectAllPresent()">
                <i class="fas fa-check-double"></i> تحديد الكل كحاضر
            </button>
            
            <div style="overflow-x: auto;">
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th>اسم الخادم</th>
                            <th>حالة الحضور</th>
                            <th>ملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($servants_result->num_rows > 0) {
                            $icons = ['user', 'user-circle', 'star', 'crown', 'dove', 'heart', 'cross', 'ankh'];
                            $icon_index = 0;
                            while($row = $servants_result->fetch_assoc()) {
                                $servant_id = $row['servant_id'];
                                $current_icon = $icons[$icon_index % count($icons)];
                                $icon_index++;
                                echo "
                                <tr class='attendance-row'>
                                    <td>
                                        <div class='servant-cell'>
                                            <i class='fas fa-{$current_icon} servant-avatar'></i>
                                            <span>" . htmlspecialchars($row['name']) . "</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class='attendance-buttons'>
                                            <button type='button' class='attendance-btn present' onclick='setAttendance($servant_id, 1, this)'>نعم، حضر</button>
                                            <button type='button' class='attendance-btn absent' onclick='setAttendance($servant_id, 0, this)'>لا، لم يحضر</button>
                                        </div>
                                        <input type='hidden' name='attendance[$servant_id][is_present]' id='is_present_$servant_id' value='1'>
                                        <input type='hidden' name='attendance[$servant_id][servant_id]' value='$servant_id'>
                                    </td>
                                    <td>
                                        <textarea class='notes-field' name='attendance[$servant_id][notes]' rows='1' placeholder='أضف ملاحظات (اختياري)...'></textarea>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' style='text-align: center;'>لا توجد أسماء خدام في قاعدة البيانات.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <div class="submit-button-container">
                <input type="submit" value="تسجيل البيانات" class="submit-button">
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', (event) => {
        // تحديد التاريخ الافتراضي لليوم الحالي
        document.getElementById('mass_date').value = new Date().toISOString().slice(0, 10);

        // تحديد الحاضر افتراضيًا عند تحميل الصفحة
        document.querySelectorAll('.attendance-row').forEach(row => {
            // نستخدم الفئة الجديدة .present للتحديد
            const presentButton = row.querySelector('.attendance-btn.present'); 
            if (presentButton) {
                presentButton.classList.add('selected-present');
            }
        });
    });

    function setAttendance(servantId, value, clickedButton) {
        document.getElementById('is_present_' + servantId).value = value;
        const buttonGroup = clickedButton.parentElement;
        
        buttonGroup.querySelectorAll('.attendance-btn').forEach(btn => {
            btn.classList.remove('selected-present', 'selected-absent');
        });
        
        if (value === 1) {
            clickedButton.classList.add('selected-present');
        } else {
            clickedButton.classList.add('selected-absent');
        }
    }

    function selectAllPresent() {
        document.querySelectorAll('.attendance-row').forEach(row => {
            // **التصحيح:** نحدد الأزرار باستخدام الفئات الجديدة .present و .absent
            const presentButton = row.querySelector('.attendance-btn.present');
            const absentButton = row.querySelector('.attendance-btn.absent');
            
            // نحدد الحقل المخفي بناءً على الـ ID
            const hiddenInput = row.querySelector('input[id^="is_present_"]'); 

            if (hiddenInput) {
                // تحديث قيمة الحقل المخفي إلى 1 (حاضر)
                hiddenInput.value = 1;
            }

            // تحديث تصميم الأزرار
            if (presentButton && absentButton) {
                presentButton.classList.add('selected-present');
                absentButton.classList.remove('selected-absent');
                // نضمن أن زر الحضور لا يحتوي على فئة الغياب
                presentButton.classList.remove('selected-absent');
            }
        });
    }
</script>

</body>
</html>