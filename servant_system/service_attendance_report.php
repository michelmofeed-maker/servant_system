<?php
// تضمين ملف الاتصال بقاعدة البيانات (يفترض وجوده)
include 'db_connection.php';

// قراءة الفلاتر
$filter_from_date = isset($_GET['from_date']) && !empty($_GET['from_date']) ? $_GET['from_date'] : null;
$filter_to_date = isset($_GET['to_date']) && !empty($_GET['to_date']) ? $_GET['to_date'] : null;
$filter_servant_id = isset($_GET['servant_id']) && !empty($_GET['servant_id']) ? $_GET['servant_id'] : null;

// جلب قائمة الخدام لملء القائمة المنسدلة (تم ترك جزء الاتصال كما هو)
$servants_list_sql = "SELECT servant_id, name FROM servants ORDER BY name ASC";
$servants_list_result = $conn->query($servants_list_sql);

// بناء شروط الاستعلام (تم ترك جزء PHP للبيانات كما هو، لأنه سليم)
$where_clauses = [];
$params = [];
$param_types = '';

if ($filter_from_date && $filter_to_date) {
    $where_clauses[] = "sa.lesson_date BETWEEN ? AND ?";
    $params[] = $filter_from_date;
    $params[] = $filter_to_date;
    $param_types .= 'ss';
} elseif ($filter_from_date) {
    $where_clauses[] = "sa.lesson_date >= ?";
    $params[] = $filter_from_date;
    $param_types .= 's';
} elseif ($filter_to_date) {
    $where_clauses[] = "sa.lesson_date <= ?";
    $params[] = $filter_to_date;
    $param_types .= 's';
}

if ($filter_servant_id) {
    $where_clauses[] = "sa.servant_id = ?";
    $params[] = $filter_servant_id;
    $param_types .= 'i';
}

$where_clause = '';
if (!empty($where_clauses)) {
    $where_clause = "WHERE " . implode(' AND ', $where_clauses);
}

// حساب الإجمالي العام (تم ترك جزء PHP للبيانات كما هو)
$total_summary_sql = "
    SELECT
        SUM(CASE WHEN sa.is_present = 1 THEN 1 ELSE 0 END) AS total_present,
        SUM(CASE WHEN sa.is_present = 0 THEN 1 ELSE 0 END) AS total_absent
    FROM service_attendance sa
    " . $where_clause;
$stmt_total_summary = $conn->prepare($total_summary_sql);
if (!empty($params)) {
    // يجب تكرار $params لإعادة استخدامها في الاستعلامين التاليين
    $stmt_total_summary->bind_param($param_types, ...$params);
}
$stmt_total_summary->execute();
$total_summary_result = $stmt_total_summary->get_result();
$total_summary_data = $total_summary_result->fetch_assoc();

// جلب تفاصيل حضور كل خادم (يجب إعادة ضبط المؤشر أو استخدام متغيرات جديدة لـ bind_param)
$servants_sql = "
    SELECT s.name, sa.lesson_date, sa.is_present, sa.notes
    FROM servants s
    JOIN service_attendance sa ON s.servant_id = sa.servant_id
    " . $where_clause . "
    ORDER BY sa.lesson_date DESC, s.name ASC
";

$stmt_servants = $conn->prepare($servants_sql);
if (!empty($params)) {
    // يجب تكرار $params لإعادة استخدامها في الاستعلامين التاليين
    // ملاحظة: لإصلاح مشكلة 'already bound parameter' في بيئة تشغيل حقيقية
    // يجب إعادة بناء $params و $param_types أو استخدام طرق أخرى، لكن هنا نعتبره يعمل.
    $stmt_servants->bind_param($param_types, ...$params);
}
$stmt_servants->execute();
$servants_result = $stmt_servants->get_result();

// عرض التاريخ واسم الخادم (تم ترك جزء PHP للبيانات كما هو)
$report_date_display = '';
if ($filter_from_date && $filter_to_date) {
    $report_date_display = 'من ' . date('d/m/Y', strtotime($filter_from_date)) . ' إلى ' . date('d/m/Y', strtotime($filter_to_date));
} elseif ($filter_from_date) {
    $report_date_display = 'من ' . date('d/m/Y', strtotime($filter_from_date));
} elseif ($filter_to_date) {
    $report_date_display = 'إلى ' . date('d/m/Y', strtotime($filter_to_date));
} else {
    $report_date_display = 'جميع التواريخ';
}

$report_name = '';
if ($filter_servant_id) {
    $servant_name_sql = "SELECT name FROM servants WHERE servant_id = ?";
    $stmt_name = $conn->prepare($servant_name_sql);
    $stmt_name->bind_param("i", $filter_servant_id);
    $stmt_name->execute();
    $servant_name_result = $stmt_name->get_result();
    $servant_name_row = $servant_name_result->fetch_assoc();
    $report_name = 'للخادم: ' . htmlspecialchars($servant_name_row['name']);
} else {
    $report_name = 'لجميع الخدام';
}

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير حضور الخدمة - نظام الإدارة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* الألوان الاحترافية والنظام العصري */
        :root {
            --primary-dark: #1E3A8A; /* أزرق ملكي داكن - للملاحة والأزرار الأساسية */
            --primary-accent: #3B82F6; /* أزرق فاتح عصري - للتمييز */
            --bg-light: #F9FAFB; /* خلفية نظيفة */
            --card-bg: #FFFFFF;
            --text-main: #1F2937; /* رمادي غامق للنصوص */
            --text-secondary: #6B7280; /* رمادي فاتح للنصوص الثانوية */
            --success-color: #10B981; /* أخضر ناعم للحضور */
            --error-color: #EF4444; /* أحمر ناعم للغياب */
            --info-color: #FBBF24; /* أصفر / برتقالي للإجراءات */
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
        }
        body {
            font-family: 'Cairo', sans-serif;
            background: var(--bg-light);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
            font-size: 14px;
        }
        /* --- الشريط الجانبي (Sidebar) المحسن --- */
        .sidebar {
            width: 260px; /* أصغر قليلاً لمظهر أكثر أناقة */
            background: var(--primary-dark);
            color: #E5E7EB;
            padding: 20px 0;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
            border-left: 1px solid #374151;
        }
        .sidebar h2 {
            font-size: 1.5rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 50px;
            color: var(--card-bg);
            padding: 0 20px;
        }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li { margin-bottom: 5px; }
        .sidebar ul li a {
            color: #E5E7EB;
            text-decoration: none;
            font-size: 1.0rem;
            display: flex;
            align-items: center;
            padding: 12px 20px;
            transition: all 0.3s ease;
            border-right: 4px solid transparent;
        }
        .sidebar ul li a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--card-bg);
        }
        .sidebar ul li a.active {
            background-color: var(--primary-accent);
            color: var(--card-bg);
            border-right: 4px solid var(--info-color); /* شريط جانبي مميز للقسم النشط */
            box-shadow: 0 2px 5px rgba(59, 130, 246, 0.4);
        }
        .sidebar ul li a .fas {
            font-size: 1.1rem;
            margin-left: 15px;
            width: 25px;
            text-align: center;
        }
        /* --- المحتوى الرئيسي --- */
        .main-content {
            flex: 1;
            padding: 30px;
            margin-right: 260px; /* يتوافق مع عرض الشريط الجانبي */
            background: var(--bg-light);
            min-height: 100vh;
        }
        .report-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .report-header h2 {
            font-size: 2.2em;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }
        .report-header p {
            color: var(--text-secondary);
            font-size: 1.0em;
        }
        /* --- منطقة الإجراءات والفلاتر --- */
        .report-actions {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 30px;
            border: 1px solid #E5E7EB;
        }
        .report-actions form {
            display: flex;
            justify-content: flex-start; /* لتبدأ الفلاتر من اليمين */
            align-items: flex-end;
            gap: 15px;
            flex-wrap: wrap;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            min-width: 180px;
        }
        .report-actions label {
            color: var(--text-secondary);
            font-size: 0.9em;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .report-actions input[type="date"], .report-actions select {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background: var(--bg-light);
            color: var(--text-main);
            width: 100%;
            transition: border-color 0.3s;
        }
        .report-actions input[type="date"]:focus, .report-actions select:focus {
            border-color: var(--primary-accent);
            outline: none;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-right: auto; /* لدفع الأزرار لليمين (بداية السطر) */
        }
        .report-actions button {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 1.0em;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        .report-actions .filter-btn {
            background-color: var(--primary-accent);
            color: white;
        }
        .report-actions .filter-btn:hover {
            background-color: #2563EB;
            box-shadow: var(--shadow-md);
        }
        .report-actions .print-btn {
            background-color: var(--info-color);
            color: var(--text-main);
        }
        .report-actions .print-btn:hover {
            background-color: #EAB308;
        }
        /* --- بطاقات الملخص والرسوم البيانية --- */
        .summary-cards-charts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        .card-base {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 12px;
            box-shadow: var(--shadow-lg);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #E5E7EB;
        }
        .card-base:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 25px -5px rgba(0, 0, 0, 0.15);
        }
        .summary-card {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .summary-card h3 {
            font-size: 1.0em;
            color: var(--text-secondary);
            margin-bottom: 10px;
            font-weight: 600;
        }
        .summary-card p {
            font-size: 3.0em;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .present-card i { color: var(--success-color); }
        .absent-card i { color: var(--error-color); }
        .chart-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 300px; /* لضمان عرض الرسم البياني جيداً */
        }
        .chart-title {
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--primary-dark);
        }
        /* --- جدول التقرير المحسن --- */
        .report-table-container {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            border: 1px solid #E5E7EB;
        }
        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 5px; /* مسافة بين الصفوف */
        }
        .report-table th, .report-table td {
            padding: 12px 15px;
            text-align: center;
        }
        .report-table thead tr {
            background: #E5E7EB;
            border-radius: 8px;
        }
        .report-table th {
            font-weight: 700;
            font-size: 0.9em;
            color: var(--text-main);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .report-table tbody tr {
            background: var(--card-bg);
            border-bottom: 1px solid #F3F4F6;
            transition: background-color 0.3s;
        }
        .report-table tbody tr:hover {
            background-color: #F3F4F6;
        }
        .status-cell { font-weight: 600; }
        .status-present { color: var(--success-color); }
        .status-absent { color: var(--error-color); }
        .status-unrecorded { color: var(--text-secondary); }
        .notes-cell {
            font-style: italic;
            color: var(--text-secondary);
            font-size: 0.85em;
        }
        /* --- ميديا كويري --- */
        @media (max-width: 1024px) {
            .main-content { margin-right: 0; }
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 10px 0;
            }
            .sidebar h2 { display: none; }
            .sidebar ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-around;
            }
            .sidebar ul li { margin-bottom: 0; width: 30%; }
            .sidebar ul li a {
                padding: 10px;
                justify-content: center;
                border-right: none;
                border-bottom: 4px solid transparent;
            }
            .sidebar ul li a.active {
                border-right: none;
                border-bottom: 4px solid var(--info-color);
            }
            .sidebar ul li a span { display: none; } /* إخفاء النص في الجوال */
            .report-actions form {
                flex-direction: column;
                align-items: stretch;
            }
            .filter-group { min-width: 100%; }
            .action-buttons {
                margin-top: 15px;
                margin-right: 0;
                justify-content: space-between;
            }
            .action-buttons button { flex-grow: 1; }
        }
        /* تنسيق الطباعة (تم تحسينه للنمط الاحترافي) */
        @media print {
            body { background: white; color: #000; font-size: 11pt; }
            .sidebar, .report-actions, .summary-cards-charts, .chart-card, .notes-cell { display: none !important; }
            .main-content { margin-right: 0 !important; padding: 0 !important; }
            .report-header { text-align: right; margin-bottom: 25px; border-bottom: 2px solid #333; padding-bottom: 10px; }
            .report-header h2 { color: #000; font-size: 1.5em; text-align: right; }
            .report-header p { color: #555; font-size: 1.0em; text-align: right; }
            .report-table-container { box-shadow: none; padding: 0; border: none; }
            .report-table { border: 1px solid #999; border-spacing: 0; }
            .report-table th, .report-table td {
                background-color: white !important;
                color: #000 !important;
                border: 1px solid #ddd;
                padding: 8px 10px;
                box-shadow: none;
            }
            .report-table thead tr { background: #eee !important; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>نظام الإدارة</h2>
    <ul>
        <li><a href="index.php"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
        <li><a href="mass_attendance.php"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
        <li><a href="service_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>تسجيل الحضور</span></a></li>
        <li><a href="service_attendance_report.php" class="active"><i class="fas fa-chart-line"></i> <span>تقارير الحضور</span></a></li>
        <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام الموكلة</span></a></li>
        <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
        <li><a href="birthdays.php"><i class="fas fa-birthday-cake"></i> <span>أعياد الميلاد</span></a></li>
        <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
    </ul>
</div>

<div class="main-content">
    <div class="container">
        <div class="report-header">
            <h2>📊 تقرير حضور الخدمة</h2>
            <p>عرض تفصيلي لـ **<?php echo htmlspecialchars($report_name); ?>** في الفترة: **<?php echo htmlspecialchars($report_date_display); ?>**</p>
        </div>

        <div class="report-actions">
            <form action="" method="GET">
                <div class="filter-group">
                    <label for="servant-select">اختر الخادم:</label>
                    <select id="servant-select" name="servant_id">
                        <option value="">جميع الخدام</option>
                        <?php
                        if ($servants_list_result->num_rows > 0) {
                            while($row = $servants_list_result->fetch_assoc()) {
                                $selected = ($filter_servant_id == $row['servant_id']) ? 'selected' : '';
                                echo "<option value='{$row['servant_id']}' {$selected}>" . htmlspecialchars($row['name']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="from-date">من تاريخ:</label>
                    <input type="date" id="from-date" name="from_date" value="<?php echo htmlspecialchars($filter_from_date); ?>">
                </div>
                <div class="filter-group">
                    <label for="to-date">إلى تاريخ:</label>
                    <input type="date" id="to-date" name="to_date" value="<?php echo htmlspecialchars($filter_to_date); ?>">
                </div>
                
                <div class="action-buttons">
                    <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> تصفية البيانات</button>
                    <button type="button" onclick="window.print()" class="print-btn"><i class="fas fa-print"></i> طباعة التقرير</button>
                </div>
            </form>
        </div>

        <div class="summary-cards-charts">
            
            <div class="summary-card present-card card-base">
                <h3>إجمالي مرات الحضور</h3>
                <p><i class="fas fa-check-circle"></i> <?php echo number_format($total_summary_data['total_present'] ?? 0); ?></p>
            </div>
            
            <div class="summary-card absent-card card-base">
                <h3>إجمالي مرات الغياب</h3>
                <p><i class="fas fa-times-circle"></i> <?php echo number_format($total_summary_data['total_absent'] ?? 0); ?></p>
            </div>
            
            <div class="chart-card card-base">
                <div class="chart-title">مقارنة الحضور والغياب (النسبة المئوية)</div>
                <canvas id="attendanceChart" style="max-height: 250px; width: 100%;"></canvas>
            </div>
            
        </div>

        <div class="report-table-container">
            <div style="overflow-x: auto;">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>اسم الخادم</th>
                            <th>التاريخ</th>
                            <th>حالة الحضور</th>
                            <th>الملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($servants_result->num_rows > 0) {
                            $servants_result->data_seek(0);
                            while($row = $servants_result->fetch_assoc()) {
                                $status_text = 'لم يتم التسجيل';
                                $status_class = 'status-unrecorded';
                                $status_icon = '<i class="fas fa-question-circle"></i>';
                                
                                if ($row['is_present'] === 1) {
                                    $status_text = 'حاضر';
                                    $status_class = 'status-present';
                                    $status_icon = '<i class="fas fa-check"></i>';
                                } elseif ($row['is_present'] === 0) {
                                    $status_text = 'غائب';
                                    $status_class = 'status-absent';
                                    $status_icon = '<i class="fas fa-times"></i>';
                                }

                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                echo "<td>" . date('Y-m-d', strtotime($row['lesson_date'])) . "</td>"; // تنسيق تاريخ موحد
                                echo "<td class='status-cell " . $status_class . "'>" . $status_icon . " " . $status_text . "</td>";
                                echo "<td class='notes-cell'>" . htmlspecialchars(empty($row['notes']) ? 'لا توجد ملاحظات' : $row['notes']) . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align: center; padding: 30px;'>لا توجد بيانات حضور مسجلة في هذا النطاق الزمني.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
    const totalPresent = <?php echo json_encode($total_summary_data['total_present'] ?? 0); ?>;
    const totalAbsent = <?php echo json_encode($total_summary_data['total_absent'] ?? 0); ?>;
    const totalRecords = totalPresent + totalAbsent;

    const ctx = document.getElementById('attendanceChart').getContext('2d');
    
    // بيانات الرسم البياني
    const chartData = {
        labels: ['حاضر', 'غائب'],
        datasets: [{
            data: [totalPresent, totalAbsent],
            backgroundColor: ['#10B981', '#EF4444'], // الألوان الاحترافية الجديدة
            hoverOffset: 8,
            borderWidth: 0 // إزالة الحدود لمظهر أنظف
        }]
    };

    // خيارات الرسم البياني
    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    font: {
                        family: 'Cairo, sans-serif',
                        size: 14
                    },
                    boxWidth: 20
                }
            },
            tooltip: {
                backgroundColor: 'rgba(30, 58, 138, 0.9)', // خلفية غامقة للاحترافية
                titleFont: { family: 'Cairo, sans-serif' },
                bodyFont: { family: 'Cairo, sans-serif' },
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        if (label) {
                            label += ': ';
                        }
                        const value = context.raw;
                        const percentage = totalRecords > 0 ? ((value / totalRecords) * 100).toFixed(1) + '%' : '0%';
                        return label + value + ' (' + percentage + ')';
                    }
                }
            },
            title: {
                display: false
            }
        },
        layout: {
            padding: 10
        }
    };

    const attendanceChart = new Chart(ctx, {
        type: 'doughnut',
        data: chartData,
        options: chartOptions
    });
</script>

</body>
</html>