<?php
// تضمين ملف الاتصال بقاعدة البيانات
include 'db_connection.php';

$message = '';
$redirect_url = null;

// معالجة البيانات عند إرسال النموذج
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $report_date = $_POST['service_date'];
    $servants_data = $_POST['attendance'];
    
    if (empty($report_date)) {
        $message = "الرجاء تحديد تاريخ الخدمة.";
    } else {
        $conn->begin_transaction();
        
        $sql = "INSERT INTO service_attendance (servant_id, lesson_date, is_present, notes) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE is_present = VALUES(is_present), notes = VALUES(notes)";
        $stmt = $conn->prepare($sql);
        
        try {
            foreach ($servants_data as $servant_id => $data) {
                $is_present = $data['is_present'];
                $notes = $data['notes'] ?? '';
                
                $stmt->bind_param("isis", $servant_id, $report_date, $is_present, $notes);
                $stmt->execute();
            }
            $conn->commit();
            $message = "تم تسجيل حضور الخدمة بنجاح!";
            $redirect_url = 'service_attendance_report.php?date=' . $report_date;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $message = "حدث خطأ أثناء التسجيل: " . $e->getMessage();
        }
        $stmt->close();
    }
    
    if ($redirect_url) {
        header("refresh:2; url=$redirect_url");
    }
}

// جلب كل أسماء الخدام لعرضها في الجدول
$servants_sql = "SELECT servant_id, name FROM servants ORDER BY name ASC";
$servants_result = $conn->query($servants_sql);

// جلب إحصائيات الحضور والغياب لليوم الحالي
$today_date = date("Y-m-d");
$summary_sql = "
    SELECT 
        SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END) AS present_count,
        SUM(CASE WHEN is_present = 0 THEN 1 ELSE 0 END) AS absent_count,
        COUNT(id) as total_records
    FROM service_attendance
    WHERE lesson_date = ?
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
    <title>تسجيل حضور الخدمة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-start: #1c2a4a;
            --bg-end: #0f1a30;
            --card-bg: #2a3c5a;
            --text-primary: #ecf0f1;
            --text-secondary: #c0c9d7;
            --accent-color: #f39c12; /* لون برتقالي جديد */
            --accent-gradient: linear-gradient(135deg, #f39c12, #e67e22);
            --success-color: #2ecc71;
            --error-color: #e74c3c;
            --shadow-light: 0 5px 20px rgba(0, 0, 0, 0.2);
            --shadow-dark: 0 10px 40px rgba(0, 0, 0, 0.4);
        }
        body {
            font-family: 'Cairo', sans-serif;
            background: var(--bg-start);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            color: var(--text-primary);
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 280px;
            background: var(--bg-end);
            color: var(--text-primary);
            padding: 20px;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.5);
        }
        .sidebar h2 {
            font-size: 1.6rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 2px solid rgba(255,255,255,0.1);
            padding-bottom: 15px;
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
            color: var(--text-secondary);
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
            background-color: var(--card-bg);
            color: var(--accent-color);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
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
            background: var(--bg-start);
        }
        .attendance-form-container {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 20px;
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
            color: var(--accent-color);
            margin-bottom: 30px;
            font-weight: 700;
            font-size: 2.2em;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        .summary-card {
            background: #202d45;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            box-shadow: var(--shadow-light);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-dark);
        }
        .summary-card h3 {
            font-size: 1.3em;
            color: var(--text-secondary);
            margin-bottom: 10px;
        }
        .summary-card p {
            font-size: 3em;
            font-weight: bold;
            color: white;
            margin: 0;
        }
        .report-button-container {
            position: absolute;
            top: 20px;
            left: 20px;
        }
        .report-button {
            background: var(--accent-gradient);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-light);
        }
        .report-button:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-dark);
        }
        .message {
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
            animation: messageAnim 0.5s ease-in-out;
        }
        @keyframes messageAnim {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }
        .message.success {
            background-color: #1a5e35;
            color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #8a343a;
            color: #f8d7da;
            border: 1px solid #f5c6cb;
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
            color: var(--text-primary);
            margin-left: 15px;
        }
        .date-input-container input[type="date"] {
            padding: 12px;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            width: 250px;
            background: #202d45;
            color: var(--text-primary);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3);
            transition: box-shadow 0.3s ease;
        }
        .date-input-container input[type="date"]:focus {
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.5), 0 0 10px var(--accent-color);
            outline: none;
        }
        .select-all-btn {
            background: #4a2d8a;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            display: block;
            width: fit-content;
            margin-right: auto;
            box-shadow: var(--shadow-light);
        }
        .select-all-btn:hover {
            background: #5c399b;
            transform: translateY(-2px);
            box-shadow: var(--shadow-dark);
        }
        .servant-list {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }
        .attendance-row {
            background: #2a3c5a;
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--shadow-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
            position: relative;
        }
        .attendance-row:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-dark);
        }
        .servant-info {
            display: flex;
            align-items: center;
        }
        .servant-avatar {
            font-size: 1.8em;
            margin-left: 15px;
            color: var(--accent-color);
        }
        .servant-name {
            font-size: 1.2em;
            font-weight: 700;
        }
        .attendance-buttons {
            display: flex;
            gap: 10px;
        }
        .attendance-btn {
            padding: 12px 30px;
            font-size: 1em;
            font-weight: bold;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .present {
            background: #1a7d4a;
            color: white;
        }
        .absent {
            background: #8a343a;
            color: white;
        }
        .selected-present {
            background: var(--success-color);
            box-shadow: 0 0 15px rgba(46, 204, 113, 0.5);
            transform: scale(1.05);
        }
        .selected-absent {
            background: var(--error-color);
            box-shadow: 0 0 15px rgba(231, 76, 60, 0.5);
            transform: scale(1.05);
        }
        textarea.notes-field {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-size: 0.9em;
            min-height: 50px;
            background-color: #202d45;
            color: var(--text-primary);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3);
            resize: vertical;
        }
        .submit-button-container {
            text-align: center;
            margin-top: 40px;
        }
        .submit-button {
            background: var(--accent-gradient);
            color: white;
            padding: 18px 60px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 1.3em;
            font-weight: bold;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(243, 156, 18, 0.3);
        }
        .submit-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(243, 156, 18, 0.5);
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
                flex-direction: column;
                align-items: stretch;
            }
            .main-content {
                margin-right: 0;
                padding: 20px;
            }
            .attendance-form-container {
                padding: 20px;
            }
            .summary-cards {
                grid-template-columns: 1fr;
            }
            .report-button-container {
                position: static;
                text-align: center;
                margin-bottom: 20px;
            }
            .attendance-row {
                flex-direction: column;
                align-items: flex-start;
            }
            .attendance-buttons {
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>نظام إدارة الخدام</h2>
    <ul>
        <li><a href="index.php"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
        <li><a href="mass_attendance.php"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
        <li><a href="service_attendance.php" class="active"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الخدمة</span></a></li>
        <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
        <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-line"></i> <span>تقارير الأداء</span></a></li>
        <li><a href="birthdays.php"><i class="fas fa-birthday-cake"></i> <span>أعياد الميلاد</span></a></li>
        <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
    </ul>
</div>

<div class="main-content">
    <div class="attendance-form-container">
        <h2 class="form-title">تسجيل حضور الخدمة</h2>

        <div class="report-button-container">
            <a href="service_attendance_report.php" class="report-button">
                <i class="fas fa-chart-line"></i> عرض التقارير
            </a>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h3>عدد الحاضرين اليوم (<?php echo htmlspecialchars($today_date); ?>)</h3>
                <p><?php echo $summary_data['present_count'] ?? 0; ?></p>
            </div>
            <div class="summary-card">
                <h3>عدد الغائبين اليوم (<?php echo htmlspecialchars($today_date); ?>)</h3>
                <p><?php echo $summary_data['absent_count'] ?? 0; ?></p>
            </div>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'بنجاح') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form action="service_attendance.php" method="POST">
            <div class="date-input-container">
                <label for="service_date">تاريخ الخدمة:</label>
                <input type="date" id="service_date" name="service_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <button type="button" class="select-all-btn" onclick="selectAllPresent()">
                <i class="fas fa-check-double"></i> تحديد الكل كحاضر
            </button>
            
            <div class="servant-list">
                <?php
                if ($servants_result->num_rows > 0) {
                    $icons = ['user', 'user-circle', 'star', 'crown', 'dove', 'heart', 'cross', 'ankh'];
                    $icon_index = 0;
                    while($row = $servants_result->fetch_assoc()) {
                        $servant_id = $row['servant_id'];
                        $current_icon = $icons[$icon_index % count($icons)];
                        $icon_index++;
                        echo "
                        <div class='attendance-row'>
                            <div class='servant-info'>
                                <i class='fas fa-{$current_icon} servant-avatar'></i>
                                <span class='servant-name'>" . htmlspecialchars($row['name']) . "</span>
                            </div>
                            <div class='attendance-actions'>
                                <div class='attendance-buttons'>
                                    <button type='button' class='attendance-btn present selected-present' onclick='setAttendance($servant_id, 1, this)'>حضر</button>
                                    <button type='button' class='attendance-btn absent' onclick='setAttendance($servant_id, 0, this)'>لم يحضر</button>
                                </div>
                                <input type='hidden' name='attendance[$servant_id][is_present]' id='is_present_$servant_id' value='1'>
                                <input type='hidden' name='attendance[$servant_id][servant_id]' value='$servant_id'>
                                <textarea class='notes-field' name='attendance[$servant_id][notes]' rows='1' placeholder='أضف ملاحظات (اختياري)...'></textarea>
                            </div>
                        </div>";
                    }
                } else {
                    echo "<div style='text-align: center; padding: 20px; color: var(--text-secondary);'>لا توجد أسماء خدام في قاعدة البيانات.</div>";
                }
                ?>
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
        document.getElementById('service_date').value = new Date().toISOString().slice(0, 10);

        // تحديد الحاضر افتراضيًا عند تحميل الصفحة
        document.querySelectorAll('.attendance-btn.present').forEach(button => {
            button.classList.add('selected-present');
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
            const servantId = row.querySelector('input[name*="servant_id"]').value;
            const presentButton = row.querySelector('.attendance-btn.present');
            const absentButton = row.querySelector('.attendance-btn.absent');

            document.getElementById('is_present_' + servantId).value = 1;
            
            if (presentButton && absentButton) {
                presentButton.classList.add('selected-present');
                absentButton.classList.remove('selected-absent');
            }
        });
    }
</script>

</body>
</html>