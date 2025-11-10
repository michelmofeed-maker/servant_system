<?php
// ملف db_connection.php مفترض الوجود والعمل
include 'db_connection.php';

// --- PHP Logic Refinement ---
$report_type = $_GET['report'] ?? null;
$servant_id = $_GET['servant_id'] ?? null;
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-3 months')); // Default 3 months
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Default to today

$report_title = 'التقارير';
$sql = '';
$params = [];
$param_types = '';
$report_data = []; // Array to hold fetched report data
$column_headers = []; // Array for dynamic table headers
$table_classes = ''; // Class for table coloring

// Helper function to fetch single aggregate value
function fetch_aggregate($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_array();
    $stmt->close();
    return $row[0] ?? 0;
}

// 1. Fetch Summary Data (for dashboard view)
$total_servants = fetch_aggregate($conn, "SELECT COUNT(*) FROM servants", null, []);
$total_tasks = fetch_aggregate($conn, "SELECT COUNT(*) FROM tasks", null, []);
$completed_tasks = fetch_aggregate($conn, "SELECT COUNT(*) FROM tasks WHERE status = 'completed'", null, []);
$last_mass_date = fetch_aggregate($conn, "SELECT MAX(mass_date) FROM mass_attendance", null, []);

// 2. Fetch Detailed Report Data
if ($report_type) {
    $table_classes = 'detailed-report-table';
    switch ($report_type) {
        case 'mass_attendance':
            $report_title = "تقرير حضور القداسات 🕯️";
            $table_classes .= ' mass-table';
            $column_headers = ['الخادم', 'تاريخ القداس', 'عرض البروفايل'];
            $sql = "SELECT s.name AS servant_name, s.servant_id, ma.mass_date AS date_column FROM mass_attendance ma JOIN servants s ON ma.servant_id = s.servant_id WHERE ma.mass_date BETWEEN ? AND ? ORDER BY ma.mass_date DESC";
            $param_types = 'ss';
            $params = [$start_date, $end_date];
            break;

        case 'service_attendance':
            $report_title = "تقرير حضور اجتماعات الخدمة 📚";
            $table_classes .= ' service-table';
            $column_headers = ['الخادم', 'تاريخ الخدمة', 'عرض البروفايل'];
            $sql = "SELECT s.name AS servant_name, s.servant_id, sa.lesson_date AS date_column FROM service_attendance sa JOIN servants s ON sa.servant_id = s.servant_id WHERE sa.lesson_date BETWEEN ? AND ? ORDER BY sa.lesson_date DESC";
            $param_types = 'ss';
            $params = [$start_date, $end_date];
            break;

        case 'tasks_completed':
            $report_title = "تقرير المهام المكتملة بنجاح ✅";
            $table_classes .= ' task-table';
            $column_headers = ['الخادم', 'اسم المهمة', 'تاريخ الاستحقاق', 'عرض البروفايل'];
            $sql = "SELECT s.name AS servant_name, s.servant_id, t.task_name, t.due_date AS date_column FROM tasks t JOIN servants s ON t.servant_id = s.servant_id WHERE t.status = 'completed' AND t.due_date BETWEEN ? AND ? ORDER BY t.due_date DESC";
            $param_types = 'ss';
            $params = [$start_date, $end_date];
            break;
            
        case 'lessons_prepared':
            $report_title = "تقرير الدروس المحضرة 📝";
            $table_classes .= ' lesson-table';
            $column_headers = ['الخادم', 'عنوان الدرس', 'تاريخ التحضير', 'عرض البروفايل'];
            $sql = "SELECT s.name AS servant_name, s.servant_id, lp.lesson_title, lp.preparation_date AS date_column FROM lessons_preparation lp JOIN servants s ON lp.servant_id = s.servant_id WHERE lp.status = 'completed' AND lp.preparation_date BETWEEN ? AND ? ORDER BY lp.preparation_date DESC";
            $param_types = 'ss';
            $params = [$start_date, $end_date];
            break;

        default:
            $report_title = "صفحة التقارير العامة 📊";
            break;
    }
    
    // Execute dynamic SQL query
    if ($sql) {
        $stmt = $conn->prepare($sql);
        if ($param_types) {
            $stmt->bind_param($param_types, ...$params);
        }
        $stmt->execute();
        $report_result = $stmt->get_result();
        while($row = $report_result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير المتقدمة - <?php echo htmlspecialchars($report_title); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #34495e; /* Dark Blue-Gray - مهني */
            --accent-color: #2ecc71; /* Green - للنجاح */
            --warning-color: #e67e22; /* Orange - للمهام */
            --info-color: #3498db; /* Blue - للحضور */
            --purple-color: #9b59b6; /* Purple - للدروس */
            --bg-color: #ecf0f1; /* خلفية فاتحة ناعمة */
            --card-bg: #ffffff;
            --text-dark: #2c3e50;
            --text-light: #7f8c8d;
            --border-color: #dce1e6;
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            color: var(--text-dark);
            padding: 20px;
        }
        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 30px;
            background-color: var(--card-bg);
            border-radius: 20px;
            box-shadow: var(--shadow-light);
        }
        h1 {
            font-size: 3rem;
            color: var(--primary-color);
            border-right: 6px solid var(--accent-color);
            padding-right: 15px;
            margin-bottom: 40px;
            font-weight: 900;
            text-align: right;
        }
        
        /* --- Dashboard Cards --- */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        .stat-card {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            border-right: 5px solid var(--accent-color);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        .stat-card .value {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--primary-color);
        }
        .stat-card .label {
            font-size: 1rem;
            color: var(--text-light);
        }
        .stat-card .icon {
            font-size: 3rem;
            opacity: 0.2;
        }
        
        .stat-card.tasks-card { border-right-color: var(--warning-color); }
        .stat-card.mass-card { border-right-color: var(--info-color); }
        .stat-card.servant-card { border-right-color: var(--purple-color); }
        
        /* --- Report Buttons --- */
        .report-buttons {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 40px;
            border-bottom: 2px dashed var(--border-color);
            padding-bottom: 20px;
        }
        .report-buttons .btn {
            padding: 14px 30px;
            border-radius: 30px;
            text-decoration: none;
            color: white;
            font-weight: 700;
            font-size: 1.05rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }
        .btn-green { background-color: var(--accent-color); }
        .btn-green:hover { background-color: #27ae60; }
        .btn-blue { background-color: var(--info-color); }
        .btn-blue:hover { background-color: #2980b9; }
        .btn-red { background-color: var(--warning-color); }
        .btn-red:hover { background-color: #d35400; }
        .btn-purple { background-color: var(--purple-color); }
        .btn-purple:hover { background-color: #8e44ad; }
        
        /* --- Filter Form --- */
        .filter-form {
            background-color: #f8f9fb;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .filter-form label {
            font-weight: 700;
            color: var(--text-dark);
        }
        .filter-form input[type="date"] {
            padding: 10px;
            border-radius: 8px;
            border: 2px solid var(--border-color);
            transition: border-color 0.3s;
        }
        .filter-form input[type="date"]:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        .filter-form button {
            padding: 10px 25px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            transition: background-color 0.3s ease;
        }
        .filter-form button:hover {
            background-color: #2c3e50;
        }
        
        /* --- Data Table (Professional) --- */
        .report-heading {
            font-size: 2rem;
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--accent-color);
            display: inline-block;
            width: 100%;
        }
        .data-table {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 15px; /* Spacing between rows */
        }
        thead th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 700;
            padding: 18px;
            text-align: center;
            letter-spacing: 0.5px;
            position: sticky;
            top: 0;
        }
        thead th:first-child { border-radius: 0 15px 15px 0; }
        thead th:last-child { border-radius: 15px 0 0 15px; }
        
        tbody tr {
            background-color: var(--card-bg);
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
        }
        tbody tr:hover {
            transform: scale(1.005);
            background-color: #f5f7f9;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }
        td {
            padding: 15px;
            text-align: center;
            border: none; /* Removed individual borders */
            color: var(--text-dark);
        }
        
        .mass-table thead th { background-color: var(--info-color); }
        .service-table thead th { background-color: #2c3e50; }
        .task-table thead th { background-color: var(--warning-color); }
        .lesson-table thead th { background-color: var(--purple-color); }
        
        .profile-btn {
            background-color: var(--accent-color);
            color: white;
            padding: 10px 18px;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.3s ease;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .profile-btn:hover {
            background-color: #27ae60;
        }
        
        /* --- Initial State --- */
        .initial-message {
            text-align: center;
            padding: 50px;
            border: 2px dashed var(--border-color);
            border-radius: 15px;
            color: var(--text-light);
            font-size: 1.5rem;
            margin-top: 50px;
            animation: fadeIn 1s ease-out;
        }
        .initial-message i {
            font-size: 4rem;
            color: var(--primary-color);
            display: block;
            margin-bottom: 20px;
        }
        
        /* --- Animations --- */
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* --- Media Queries (Responsiveness) --- */
        @media (max-width: 768px) {
            h1 { font-size: 2rem; margin-bottom: 30px; text-align: center; }
            .dashboard-stats { grid-template-columns: 1fr; }
            .filter-form { flex-direction: column; }
            .filter-form label, .filter-form input, .filter-form button { width: 100%; box-sizing: border-box; }
            
            /* Make tables responsive */
            .detailed-report-table thead { display: none; }
            .detailed-report-table tr { 
                display: block; 
                margin-bottom: 20px;
                border: 1px solid var(--border-color);
                border-radius: 15px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            }
            .detailed-report-table td {
                display: block;
                text-align: right;
                padding: 12px 15px;
                border-bottom: 1px dashed var(--border-color);
                position: relative;
            }
            .detailed-report-table td:before {
                content: attr(data-label) ":";
                font-weight: bold;
                color: var(--primary-color);
                margin-left: 10px;
            }
            .detailed-report-table td:last-child { border-bottom: none; text-align: center; }
        }
        
        /* Print Styles */
        @media print {
            body { background-color: #fff; }
            .container { box-shadow: none; border: none; }
            .report-buttons, .filter-form, .profile-btn { display: none; }
            h1 { border-right: none; text-align: center; }
            .stat-card { border: 1px solid #ccc !important; page-break-inside: avoid; }
            .detailed-report-table thead th { background-color: #eee !important; color: #000; }
        }
    </style>
</head>
<body>

<div class="container">
    <h1>تقارير الأداء المتقدمة 📈</h1>
    
    <div class="dashboard-stats">
        <div class="stat-card servant-card">
            <div>
                <div class="value"><?php echo number_format($total_servants); ?></div>
                <div class="label">إجمالي الخدام</div>
            </div>
            <i class="fas fa-users icon" style="color: var(--purple-color);"></i>
        </div>
        <div class="stat-card tasks-card">
            <div>
                <div class="value"><?php echo number_format($completed_tasks); ?></div>
                <div class="label">مهام مكتملة (كلي)</div>
            </div>
            <i class="fas fa-check-circle icon" style="color: var(--warning-color);"></i>
        </div>
        <div class="stat-card mass-card">
            <div>
                <div class="value"><?php echo $last_mass_date ? date('Y-m-d', strtotime($last_mass_date)) : 'N/A'; ?></div>
                <div class="label">تاريخ آخر قداس مُسجل</div>
            </div>
            <i class="fas fa-cross icon" style="color: var(--info-color);"></i>
        </div>
        <div class="stat-card">
            <div>
                <div class="value"><?php echo number_format($total_tasks - $completed_tasks); ?></div>
                <div class="label">مهام قيد الانتظار</div>
            </div>
            <i class="fas fa-clock icon" style="color: var(--text-light);"></i>
        </div>
    </div>
    
    <div class="report-buttons">
        <a href="reports.php?report=mass_attendance" class="btn btn-blue"><i class="fas fa-church"></i> حضور القداسات</a>
        <a href="reports.php?report=service_attendance" class="btn btn-green"><i class="fas fa-chalkboard-teacher"></i> حضور الخدمة</a>
        <a href="reports.php?report=tasks_completed" class="btn btn-red"><i class="fas fa-list-check"></i> المهام المكتملة</a>
        <a href="reports.php?report=lessons_prepared" class="btn btn-purple"><i class="fas fa-file-alt"></i> الدروس المحضرة</a>
    </div>

    <?php if ($report_type): ?>
    <div class="report-heading"><?php echo htmlspecialchars($report_title); ?></div>
    <form action="reports.php" method="GET" class="filter-form">
        <input type="hidden" name="report" value="<?php echo htmlspecialchars($report_type); ?>">
        <label for="start_date">تصفية من تاريخ:</label>
        <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
        <label for="end_date">إلى تاريخ:</label>
        <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
        <button type="submit"><i class="fas fa-filter"></i> تصفية</button>
    </form>
    <?php endif; ?>

    <div class="data-table">
        <?php if ($report_type && !empty($report_data)): ?>
            <table class="<?php echo $table_classes; ?>">
                <thead>
                    <tr>
                        <?php foreach($column_headers as $header): ?>
                            <th><?php echo htmlspecialchars($header); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($report_data as $row): ?>
                    <tr>
                        <td data-label="الخادم"><?php echo htmlspecialchars($row['servant_name']); ?></td>
                        
                        <?php if ($report_type == 'mass_attendance'): ?>
                            <td data-label="تاريخ القداس"><?php echo htmlspecialchars($row['date_column']); ?></td>
                        <?php elseif ($report_type == 'service_attendance'): ?>
                            <td data-label="تاريخ الخدمة"><?php echo htmlspecialchars($row['date_column']); ?></td>
                        <?php elseif ($report_type == 'tasks_completed'): ?>
                            <td data-label="اسم المهمة"><?php echo htmlspecialchars($row['task_name']); ?></td>
                            <td data-label="تاريخ الاستحقاق"><?php echo htmlspecialchars($row['date_column']); ?></td>
                        <?php elseif ($report_type == 'lessons_prepared'): ?>
                            <td data-label="عنوان الدرس"><?php echo htmlspecialchars($row['lesson_title']); ?></td>
                            <td data-label="تاريخ التحضير"><?php echo htmlspecialchars($row['date_column']); ?></td>
                        <?php endif; ?>
                        
                        <td data-label="الإجراءات">
                            <a href='profile.php?servant_id=<?php echo htmlspecialchars($row["servant_id"]); ?>&start_date=<?php echo htmlspecialchars($start_date); ?>&end_date=<?php echo htmlspecialchars($end_date); ?>' class='profile-btn'><i class="fas fa-eye"></i> عرض البروفايل</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($report_type): ?>
            <p style="text-align: center; color: var(--warning-color); font-size: 1.1rem; padding: 20px;">
                <i class="fas fa-exclamation-triangle"></i> عذراً، لا توجد بيانات لهذا التقرير في الفترة المحددة: **<?php echo htmlspecialchars($start_date); ?>** إلى **<?php echo htmlspecialchars($end_date); ?>**.
            </p>
        <?php else: ?>
            <div class="initial-message">
                <i class="fas fa-chart-bar"></i>
                <p>مرحباً بك في لوحة **تقارير الأداء المتقدمة**.</p>
                <p>اختر نوع التقرير الذي تريد عرضه من الأزرار أعلاه لعرض البيانات وتصفيتها.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>