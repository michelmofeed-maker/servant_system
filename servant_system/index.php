<?php
// تضمين ملف الاتصال بقاعدة البيانات
include 'db_connection.php';

// إجمالي عدد الخدام
$total_servants = $conn->query("SELECT COUNT(*) FROM servants")->fetch_row()[0];

// إجمالي عدد المهام المكتملة
$total_tasks_completed = $conn->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetch_row()[0];

// إجمالي عدد حضور القداسات (لكل مرة حضور وليس عدد الخدام)
$total_mass_attendance = $conn->query("SELECT COUNT(*) FROM mass_attendance")->fetch_row()[0];

// إجمالي عدد حضور الخدمة (لكل مرة حضور وليس عدد الخدام)
$total_service_attendance = $conn->query("SELECT COUNT(*) FROM service_attendance WHERE is_present = 1")->fetch_row()[0];

// إجمالي عدد الدروس المحضرة
$total_lessons_prepared = $conn->query("SELECT COUNT(*) FROM lesson_preparation WHERE is_prepared = 1")->fetch_row()[0];

// استعلام لجلب إحصائيات كل خادم بشكل مفصل لجدول الأداء (تم تصحيح الأخطاء هنا)
$sql_performance = "
    SELECT 
        s.servant_id,
        s.name AS servant_name,
        COUNT(DISTINCT ma.id) AS mass_attendance_count,
        COUNT(DISTINCT sa.id) AS service_attendance_count,
        COUNT(DISTINCT t.id) AS tasks_completed_count,
        COUNT(DISTINCT lp.id) AS lessons_prepared_count
    FROM servants s
    LEFT JOIN mass_attendance ma ON s.servant_id = ma.servant_id
    LEFT JOIN service_attendance sa ON s.servant_id = sa.servant_id AND sa.is_present = 1
    LEFT JOIN tasks t ON s.servant_id = t.servant_id AND t.status = 'completed'
    LEFT JOIN lesson_preparation lp ON s.servant_id = lp.servant_id AND lp.is_prepared = 1
    GROUP BY s.servant_id, s.name
    ORDER BY s.name ASC
"; // تم إزالة المسافات غير القياسية من داخل السلسلة النصية
$result_performance = $conn->query($sql_performance);

// استعلام لجلب بيانات أعلى 5 خدام في حضور القداسات (للرسم البياني) (تم تصحيح الأخطاء هنا)
$sql_top_mass_attendance = "
    SELECT s.name, COUNT(ma.id) as attendance_count 
    FROM servants s
    JOIN mass_attendance ma ON s.servant_id = ma.servant_id
    GROUP BY s.name
    ORDER BY attendance_count DESC
    LIMIT 5
"; // تم إزالة المسافات غير القياسية من داخل السلسلة النصية
$result_top_mass = $conn->query($sql_top_mass_attendance);
$top_mass_data = [];
while($row = $result_top_mass->fetch_assoc()) {
    $top_mass_data[] = $row;
}
$top_mass_labels = json_encode(array_column($top_mass_data, 'name'));
$top_mass_values = json_encode(array_column($top_mass_data, 'attendance_count'));

// استعلام لجلب بيانات أعلى 5 خدام في الدروس المحضرة (للرسم البياني) (تم تصحيح الأخطاء هنا)
$sql_top_lessons_prepared = "
    SELECT s.name, COUNT(lp.id) as prepared_count 
    FROM servants s
    JOIN lesson_preparation lp ON s.servant_id = lp.servant_id
    WHERE lp.is_prepared = 1
    GROUP BY s.name
    ORDER BY prepared_count DESC
    LIMIT 5
"; // تم إزالة المسافات غير القياسية من داخل السلسلة النصية
$result_top_lessons = $conn->query($sql_top_lessons_prepared);
$top_lessons_data = [];
while($row = $result_top_lessons->fetch_assoc()) {
    $top_lessons_data[] = $row;
}
$top_lessons_labels = json_encode(array_column($top_lessons_data, 'name'));
$top_lessons_values = json_encode(array_column($top_lessons_data, 'prepared_count'));

// جلب أعياد الميلاد القادمة خلال 30 يومًا (تم تصحيح الأخطاء هنا)
$today = date('Y-m-d');
$next_30_days = date('Y-m-d', strtotime('+30 days'));

$birthdays_sql = "
    SELECT name, birth_date, servant_id
    FROM servants
    WHERE DATE_FORMAT(birth_date, '%m-%d') BETWEEN DATE_FORMAT('$today', '%m-%d') AND DATE_FORMAT('$next_30_days', '%m-%d')
    ORDER BY MONTH(birth_date) ASC, DAY(birth_date) ASC
"; // تم إزالة المسافات غير القياسية من داخل السلسلة النصية
$birthdays_result = $conn->query($birthdays_sql);

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الخدام</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ---------------------- المتغيرات الأساسية ---------------------- */
        :root {
            --primary-color: #00897b; /* الأخضر الزمردي: لون أساسي قوي */
            --primary-color-light: #4db6ac;
            --secondary-color: #1e3d59; /* الأزرق الداكن: للـ Sidebar والخلفيات الداكنة */
            --accent-color: #ffc300; /* الذهبي/الأصفر: كلون مميز أو تنبيه */
            --bg-color: #f4f7f6; /* خلفية فاتحة ونظيفة */
            --card-bg: #ffffff; /* لون بطاقة ناصع */
            --text-dark: #2c3e50;
            --text-light: #ecf0f1;
            --shadow-elevation-1: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-elevation-2: 0 10px 30px rgba(0, 0, 0, 0.15);
            --birthday-bg: #fffbe6;
            --birthday-color: #e67e22; /* برتقالي لافت للنظر */
        }

        /* ---------------------- تنسيق الجسم والصفحة ---------------------- */
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            display: flex;
            min-height: 100vh;
            color: var(--text-dark);
            overflow-x: hidden;
        }
        .dashboard-container {
            display: flex;
            flex: 1;
        }
        
        /* ---------------------- الشريط الجانبي (Sidebar) ---------------------- */
        .sidebar {
            width: 280px;
            background: var(--secondary-color);
            color: var(--text-light);
            padding: 20px 0;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            transition: width 0.3s ease;
        }
        .sidebar h2 {
            font-size: 1.8rem;
            font-weight: 800;
            text-align: center;
            margin: 0 20px 40px 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid rgba(255,255,255,0.1);
            color: var(--primary-color-light);
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar ul li a {
            color: var(--text-light);
            text-decoration: none;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            padding: 18px 30px;
            margin: 5px 15px;
            border-radius: 10px;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94); /* انتقال احترافي */
        }
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background-color: var(--primary-color);
            color: var(--card-bg);
            box-shadow: 0 6px 20px rgba(0, 137, 123, 0.4);
            transform: scale(1.02);
        }
        .sidebar ul li a .fas {
            font-size: 1.4rem;
            margin-left: 15px;
            width: 25px;
            text-align: center;
        }

        /* ---------------------- المحتوى الرئيسي ---------------------- */
        .main-content {
            flex: 1;
            padding: 40px;
            margin-right: 280px;
            transition: margin-right 0.3s ease;
        }
        .main-content h1 {
            font-size: 2.8rem;
            color: var(--text-dark);
            position: relative;
            padding-bottom: 10px;
            margin-bottom: 40px;
            font-weight: 800;
        }
        .main-content h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 100px;
            height: 5px;
            background-color: var(--primary-color);
            border-radius: 5px;
        }

        /* ---------------------- بطاقات الملخص ---------------------- */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        .card {
            background-color: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow-elevation-1);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            text-decoration: none;
            color: var(--text-dark);
            position: relative;
            overflow: hidden;
            border-top: 5px solid var(--primary-color);
        }
        .card .icon {
            font-size: 3.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
            transition: transform 0.3s ease;
        }
        .card h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--secondary-color);
        }
        .card p {
            font-size: 2.2rem;
            font-weight: 800;
            margin: 0;
            color: var(--text-dark);
        }
        .card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-elevation-2);
        }
        .card:hover .icon {
            transform: scale(1.1) rotate(5deg);
            color: var(--primary-color-light);
        }
        .add-servant-card {
            background: linear-gradient(135deg, #2ecc71, #27ae60); /* لون جذاب ومختلف */
            border-top: 5px solid #27ae60;
            color: white;
            transition: all 0.4s ease;
        }
        .add-servant-card .icon, .add-servant-card h3, .add-servant-card p {
            color: white;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }
        .add-servant-card:hover {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            box-shadow: 0 12px 30px rgba(46, 204, 113, 0.5);
        }
        
        /* ---------------------- أقسام البيانات والرسوم ---------------------- */
        .data-table, .section-card, .chart-box {
            background-color: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow-elevation-1);
            margin-top: 40px;
        }
        .data-table h2, .section-card h2, .chart-box h2 {
            font-size: 2rem;
            color: var(--secondary-color);
            border-bottom: 3px solid var(--bg-color);
            padding-bottom: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            font-weight: 700;
        }
        .data-table h2 .fas, .section-card h2 .fas, .chart-box h2 .fas {
            margin-left: 10px;
            color: var(--primary-color);
        }

        /* ---------------------- تنسيق الجداول (أداء الخدام) ---------------------- */
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 12px; /* مسافة احترافية بين الصفوف */
        }
        th, td {
            padding: 18px;
            text-align: center;
            background-color: var(--card-bg);
            border: none;
            font-size: 1rem;
        }
        thead th {
            background-color: var(--secondary-color);
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        thead tr {
            border-radius: 12px;
            overflow: hidden;
        }
        thead th:first-child { border-top-right-radius: 12px; border-bottom-right-radius: 12px; }
        thead th:last-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }

        tbody tr {
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            overflow: hidden;
        }
        tbody tr:nth-child(even) {
            background-color: #f9f9f9; /* لون متناوب للصفوف */
        }
        tbody tr:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            background-color: #e8f8f7; /* لون عند التحويم */
        }
        td a:not(.profile-btn) {
            text-decoration: none;
            color: var(--primary-color);
            font-weight: bold;
            transition: color 0.3s;
        }
        td a:not(.profile-btn):hover {
            color: var(--primary-color-light);
        }
        
        /* ---------------------- أعياد الميلاد ---------------------- */
        .birthday-row {
            background-color: var(--birthday-bg) !important;
            border: 2px solid var(--accent-color) !important;
            color: var(--text-dark);
        }
        .birthday-row td {
            font-weight: bold;
            color: var(--birthday-color);
        }
        .birthday-row td a {
            color: var(--birthday-color);
        }
        .birthday-row:hover {
            background-color: #fff8e1 !important;
        }

        /* ---------------------- أزرار الإجراءات الاحترافية ---------------------- */
        .action-buttons {
            text-align: center;
        }
        .profile-btn {
            background-color: var(--primary-color);
            color: white !important;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(0, 137, 123, 0.3);
            border: 1px solid var(--primary-color);
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .profile-btn .fas {
            margin-left: 8px;
        }
        .profile-btn:hover {
            background-color: white;
            color: var(--primary-color) !important;
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(0, 137, 123, 0.5);
        }

        /* ---------------------- الرسوم البيانية ---------------------- */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        .chart-box {
            padding: 30px;
        }

        /* ---------------------- الاستجابة (Media Queries) ---------------------- */
        @media (max-width: 992px) {
            .sidebar {
                width: 90px;
                padding: 20px 0;
            }
            .sidebar h2 { display: none; }
            .sidebar ul li a span { display: none; }
            .sidebar ul li a {
                justify-content: center;
                border-radius: 0;
                padding: 15px 0;
                margin: 0;
            }
            .sidebar ul li a .fas {
                margin: 0;
            }
            .main-content {
                margin-right: 90px;
                padding: 20px;
            }
        }
        @media (max-width: 768px) {
            .dashboard-container { flex-direction: column; }
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
                border-bottom: 2px solid var(--primary-color);
            }
            .main-content { margin-right: 0; }
            .summary-cards { gap: 15px; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .card p { font-size: 1.8rem; }
            .chart-grid { grid-template-columns: 1fr; }
            .data-table h2, .section-card h2, .chart-box h2 { font-size: 1.5rem; }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <h2>نظام إدارة الخدام</h2>
        <ul>
            <li><a href="index.php" class="active"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
            <li><a href="mass_attendance.php"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
            <li><a href="service_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الخدمة</span></a></li>
            <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
            <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
            <li><a href="activities.php"><i class="fas fa-calendar-alt"></i> <span>الأنشطة والفعاليات</span></a></li>
            <li><a href="profile_list.php"><i class="fas fa-user-friends"></i> <span>ملفات الخدام</span></a></li>
            <li><a href="full_report.php"><i class="fas fa-chart-line"></i> <span>التقرير الشامل</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1>لوحة تحكم أداء الخدام</h1>

        <div class="summary-cards">
            <a href="servants.php" class="card add-servant-card">
                <i class="fas fa-user-plus icon"></i>
                <h3>إضافة خادم جديد</h3>
                <p>اضغط هنا</p>
            </a>
            <a href="servants.php" class="card">
                <i class="fas fa-users icon"></i>
                <h3>إجمالي عدد الخدام</h3>
                <p><?php echo $total_servants; ?></p>
            </a>
            <a href="tasks.php" class="card">
                <i class="fas fa-check-circle icon"></i>
                <h3>مهام مكتملة</h3>
                <p><?php echo $total_tasks_completed; ?></p>
            </a>
            <a href="mass_attendance.php" class="card">
                <i class="fas fa-church icon"></i>
                <h3>حضور قداس</h3>
                <p><?php echo $total_mass_attendance; ?></p>
            </a>
            <a href="service_attendance.php" class="card">
                <i class="fas fa-clipboard-check icon"></i>
                <h3>حضور خدمة</h3>
                <p><?php echo $total_service_attendance; ?></p>
            </a>
            <a href="lessons_preparation.php" class="card">
                <i class="fas fa-book-open icon"></i>
                <h3>دروس محضرة</h3>
                <p><?php echo $total_lessons_prepared; ?></p>
            </a>
        </div>
        
        <div class="chart-grid">
            <div class="chart-box">
                <h2><i class="fas fa-chart-bar"></i> أفضل 5 خدام في حضور القداس</h2>
                <canvas id="massAttendanceChart"></canvas>
            </div>
            <div class="chart-box">
                <h2><i class="fas fa-book-reader"></i> نسبة تحضير الدروس</h2>
                <canvas id="lessonsPreparationChart"></canvas>
            </div>
        </div>

        <div class="data-table">
            <h2><i class="fas fa-chart-line"></i> أداء الخدام</h2>
            <table>
                <thead>
                    <tr>
                        <th>اسم الخادم</th>
                        <th>حضور القداسات</th>
                        <th>حضور الخدمة</th>
                        <th>المهام المكتملة</th>
                        <th>الدروس المحضرة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result_performance->num_rows > 0) {
                        while($row = $result_performance->fetch_assoc()) {
                            echo "<tr>
                                <td><a href='servant_profile.php?servant_id=" . htmlspecialchars($row["servant_id"]) . "'>" . htmlspecialchars($row["servant_name"]) . "</a></td>
                                <td>" . htmlspecialchars($row["mass_attendance_count"]) . "</td>
                                <td>" . htmlspecialchars($row["service_attendance_count"]) . "</td>
                                <td>" . htmlspecialchars($row["tasks_completed_count"]) . "</td>
                                <td>" . htmlspecialchars($row["lessons_prepared_count"]) . "</td>
                                <td class='action-buttons'><a href='servant_profile.php?servant_id=" . htmlspecialchars($row["servant_id"]) . "' class='profile-btn'><i class='fas fa-user-circle'></i> الملف الشخصي</a></td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6'>لا توجد بيانات متاحة لعرضها.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <div class="section-card">
            <h2><i class="fas fa-birthday-cake"></i> أعياد الميلاد القادمة</h2>
            <div class="table-container">
                <table style="width: 100%; border-spacing: 0;">
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>تاريخ الميلاد</th>
                            <th>الأيام المتبقية</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($birthdays_result->num_rows > 0) {
                            while($row = $birthdays_result->fetch_assoc()) {
                                $birth_date_obj = new DateTime($row['birth_date']);
                                $current_year_birthdate = new DateTime(date('Y') . '-' . $birth_date_obj->format('m-d'));
                                
                                $today_obj = new DateTime();
                                // للتعامل مع أعياد الميلاد التي حدثت بالفعل هذا العام، نقوم بترحيلها للعام القادم
                                if ($current_year_birthdate < $today_obj) {
                                    $current_year_birthdate->modify('+1 year');
                                }
                                $days_left = $today_obj->diff($current_year_birthdate)->days;

                                // نتأكد أننا نعرض فقط الأعياد القادمة خلال 30 يوماً
                                if ($days_left <= 30) {
                                    echo "<tr class='birthday-row'>
                                            <td><a href='servant_profile.php?servant_id=" . htmlspecialchars($row['servant_id']) . "'>" . htmlspecialchars($row['name']) . "</a></td>
                                            <td>" . htmlspecialchars($row['birth_date']) . "</td>
                                            <td>" . htmlspecialchars($days_left) . " يوم" . "</td>
                                        </tr>";
                                }
                            }
                        } else {
                            echo "<tr><td colspan='3' style='text-align: center; padding: 15px;'>لا توجد أعياد ميلاد قادمة في الـ 30 يومًا القادمة.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // بيانات الرسم البياني لحضور القداس
    const massAttendanceData = {
        labels: <?php echo $top_mass_labels; ?>,
        datasets: [{
            label: 'عدد مرات الحضور',
            data: <?php echo $top_mass_values; ?>,
            backgroundColor: 'rgba(0, 137, 123, 0.8)', /* لون الزمرد الداكن */
            borderColor: 'rgba(0, 137, 123, 1)',
            borderWidth: 1,
            borderRadius: 8,
            hoverBackgroundColor: 'rgba(77, 182, 172, 1)' /* لون فاتح عند التحويم */
        }]
    };

    // إعدادات الرسم البياني لحضور القداس (أعمدة)
    const massAttendanceConfig = {
        type: 'bar',
        data: massAttendanceData,
        options: {
            responsive: true,
            maintainAspectRatio: true, 
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleFont: { size: 16, family: 'Cairo' },
                    bodyFont: { size: 14, family: 'Cairo' },
                    cornerRadius: 8,
                    displayColors: false,
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'عدد المرات',
                        font: { family: 'Cairo', size: 14, weight: 'bold' },
                        color: 'var(--text-dark)'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                    }
                },
                x: {
                    ticks: {
                        font: { family: 'Cairo', size: 12 }
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    };
    new Chart(document.getElementById('massAttendanceChart'), massAttendanceConfig);

    // بيانات الرسم البياني لتحضير الدروس
    // تم استخدام قيمة افتراضية لعدد الدروس الكلي (بالاعتماد على total_lessons_prepared) لغرض التمثيل البصري.
    const totalLessonsAvailable = Math.max(<?php echo $total_lessons_prepared; ?>, 25); // يفترض حد أدنى لتجنب الأصفار
    const lessonsNotPrepared = totalLessonsAvailable - <?php echo $total_lessons_prepared; ?>;
    
    const lessonsPreparationData = {
        labels: ['دروس محضرة', 'دروس غير محضرة'],
        datasets: [{
            label: 'نسبة تحضير الدروس',
            data: [<?php echo $total_lessons_prepared; ?>, lessonsNotPrepared],
            backgroundColor: [
                'rgba(54, 162, 235, 0.8)', /* أزرق للدروس المحضرة */
                'rgba(255, 99, 132, 0.8)' /* أحمر للدروس غير المحضرة */
            ],
            borderColor: [
                'rgba(54, 162, 235, 1)',
                'rgba(255, 99, 132, 1)'
            ],
            borderWidth: 1,
            hoverOffset: 10 // تأثير رفع عند التحويم
        }]
    };

    // إعدادات الرسم البياني لتحضير الدروس (دائرية)
    const lessonsPreparationConfig = {
        type: 'doughnut',
        data: lessonsPreparationData,
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: { family: 'Cairo', size: 12 },
                        color: 'var(--text-dark)'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleFont: { size: 16, family: 'Cairo' },
                    bodyFont: { size: 14, family: 'Cairo' },
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed !== null) {
                                label += new Intl.NumberFormat('ar').format(context.parsed) + ' مرة';
                            }
                            return label;
                        }
                    }
                }
            }
        },
    };
    new Chart(document.getElementById('lessonsPreparationChart'), lessonsPreparationConfig);
</script>

</body>
</html>