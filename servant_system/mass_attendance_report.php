<?php
include 'db_connection.php'; // تأكد أن هذا الملف موجود
error_reporting(E_ALL); // عرض الأخطاء للتطوير

// Get and sanitize input
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

// التحقق من وجود الاتصال قبل المتابعة
if (!isset($conn) || $conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

// 1. --- إعداد استعلام البيانات التفصيلية وحساب الإجمالي العام ---
$sql_details = "
    SELECT 
        s.name, 
        ma.is_present, 
        ma.notes,
        ma.mass_date
    FROM mass_attendance ma
    JOIN servants s ON ma.servant_id = s.servant_id
";

// 2. --- إعداد استعلام لحساب المركز الأول (Servant Ranking) ---
$sql_ranking = "
    SELECT 
        s.name,
        COUNT(ma.servant_id) as total_attendance,
        SUM(CASE WHEN ma.is_present = 1 THEN 1 ELSE 0 END) as present_count
    FROM mass_attendance ma
    JOIN servants s ON ma.servant_id = s.servant_id
";

// تجميع الباراميترات
$query_params = [];
$param_types = '';

$where_clauses = [];
if ($start_date) {
    $where_clauses[] = "ma.mass_date >= ?";
    $query_params[] = $start_date;
    $param_types .= 's';
}
if ($end_date) {
    $where_clauses[] = "ma.mass_date <= ?";
    $query_params[] = $end_date;
    $param_types .= 's';
}

$where_condition = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

$sql_details .= $where_condition . " ORDER BY ma.mass_date DESC, s.name ASC";
$sql_ranking .= $where_condition . " GROUP BY s.name ORDER BY present_count DESC, total_attendance DESC LIMIT 1";

// 3. --- تنفيذ الاستعلامات ---

// تنفيذ استعلام التفاصيل
$stmt_details = $conn->prepare($sql_details);
if (!empty($query_params)) {
    $bind_params = array_merge([$param_types], $query_params);
    $refs = [];
    foreach($bind_params as $key => $value) {
        $refs[$key] = &$bind_params[$key];
    }
    call_user_func_array([$stmt_details, 'bind_param'], $refs);
}
$stmt_details->execute();
$details_result = $stmt_details->get_result();

// تنفيذ استعلام المركز الأول
$stmt_ranking = $conn->prepare($sql_ranking);
if (!empty($query_params)) {
    $bind_params_ranking = array_merge([$param_types], $query_params);
    $refs_ranking = [];
    foreach($bind_params_ranking as $key => $value) {
        $refs_ranking[$key] = &$bind_params_ranking[$key];
    }
    call_user_func_array([$stmt_ranking, 'bind_param'], $refs_ranking);
}
$stmt_ranking->execute();
$ranking_result = $stmt_ranking->get_result();
$top_servant = $ranking_result->fetch_assoc();

// 4. --- حساب الملخص والإحصائيات ---
$present_count = 0;
$absent_count = 0;
$details_data = $details_result->fetch_all(MYSQLI_ASSOC);
$total_records = count($details_data);

foreach ($details_data as $row) {
    if ($row['is_present']) {
        $present_count++;
    } else {
        $absent_count++;
    }
}

$total_masses = $total_records > 0 ? $total_records : 1;
$present_percentage = round(($present_count / $total_masses) * 100, 1);
$absent_percentage = round(($absent_count / $total_masses) * 100, 1);

// إغلاق العبارات
$stmt_details->close();
$stmt_ranking->close();
$conn->close();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير حضور القداس</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        /* -------------------------------------------
        🎨 Professional Global Styling
        ------------------------------------------- */
        :root {
            --primary-color: #2c3e50;   /* Dark Blue - Headers, primary text */
            --secondary-color: #3498db; /* Blue - Accents, buttons */
            --accent-color: #2ecc71;    /* Green - Success, highlights */
            --danger-color: #e74c3c;    /* Red - Danger, warnings */
            --background-color: #ecf0f1; /* Light Grey - Main background */
            --card-background: #ffffff; /* White - Card backgrounds */
            --text-light: #7f8c8d;      /* Light Grey text */
            --border-color: #dfe6e9;    /* Light border for subtle separation */
        }

        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--background-color);
            color: var(--primary-color);
            line-height: 1.6;
            margin: 0;
            padding: 0;
            text-align: right;
            direction: rtl; /* Ensure RTL for the whole body */
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
            gap: 0; /* Remove gap if sidebar is fixed width */
        }
        .main-content {
            flex-grow: 1;
            padding: 30px;
            background-color: var(--background-color);
            transition: all 0.3s ease-in-out;
        }

        /* 💻 --- شريط التنقل الجانبي Sidebar Enhancement --- 💻 */
        .sidebar {
            width: 250px; /* Slimmer sidebar */
            background-color: var(--primary-color);
            color: white;
            box-shadow: 8px 0 20px rgba(0, 0, 0, 0.2);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s ease-in-out;
            z-index: 1000;
        }
        .sidebar-header {
            padding: 25px 20px;
            background-color: #2c3e50; /* Slightly darker than primary */
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-header h2 {
            font-size: 1.4em;
            color: var(--accent-color);
            margin: 0;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .sidebar-header h2 i {
            color: var(--secondary-color);
            font-size: 1.6em;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar li a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #ecf0f1;
            text-decoration: none;
            font-size: 1em;
            font-weight: 600;
            border-right: 4px solid transparent;
            transition: all 0.3s ease;
        }
        .sidebar li a:hover,
        .sidebar li a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--accent-color);
            border-right: 4px solid var(--accent-color);
        }
        .sidebar li a i {
            margin-left: 15px; /* Adjust for RTL */
            font-size: 1.2em;
            width: 20px;
            text-align: center;
        }

        /* -------------------------------------------
        تقرير الحضور والبطاقات (Report Container & Cards)
        ------------------------------------------- */
        .report-container {
            max-width: 1300px;
            margin: 20px auto; /* More margin to lift it from edges */
            background-color: var(--card-background);
            padding: 40px;
            border-radius: 12px; /* Softer rounded corners */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
        }
        h2.form-title {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 30px;
            font-weight: 900;
            font-size: 2.2em;
            position: relative;
            padding-bottom: 15px;
        }
        h2.form-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: var(--secondary-color);
            border-radius: 2px;
        }

        /* Summary & Ranking Section */
        .summary-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr) 1.2fr; /* 3 cards + ranking card */
            gap: 25px;
            margin-bottom: 40px;
            align-items: stretch;
        }
        .summary-card {
            background-color: var(--card-background);
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
        }
        .summary-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
            border-color: var(--secondary-color);
        }
        .summary-card .icon-wrapper {
            font-size: 2.5em;
            margin-bottom: 15px;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(0,0,0,0.05);
            color: var(--primary-color);
            transition: all 0.3s ease;
        }
        .summary-card:hover .icon-wrapper {
            transform: rotate(5deg) scale(1.1);
            color: white;
        }

        .total-card .icon-wrapper { background-color: rgba(52, 152, 219, 0.1); color: var(--secondary-color); }
        .total-card:hover .icon-wrapper { background-color: var(--secondary-color); }
        .present-card .icon-wrapper { background-color: rgba(46, 204, 113, 0.1); color: var(--accent-color); }
        .present-card:hover .icon-wrapper { background-color: var(--accent-color); }
        .absent-card .icon-wrapper { background-color: rgba(231, 76, 60, 0.1); color: var(--danger-color); }
        .absent-card:hover .icon-wrapper { background-color: var(--danger-color); }

        .summary-card h3 {
            font-size: 1.1em;
            color: var(--primary-color);
            margin-bottom: 10px;
            font-weight: 700;
        }
        .summary-card p.value {
            font-size: 2.8em; /* Slightly smaller for better fit */
            font-weight: 900;
            color: var(--primary-color);
            margin: 0;
            line-height: 1;
        }
        .percentage {
            font-size: 1em; /* Smaller percentage text */
            margin-top: 8px;
            font-weight: 600;
            color: var(--text-light);
        }
        .present-card .percentage { color: var(--accent-color); }
        .absent-card .percentage { color: var(--danger-color); }
        .total-card .percentage { color: var(--secondary-color); }

        /* Ranking Card (المركز الأول) - Enhanced */
        .ranking-card {
            background-image: linear-gradient(135deg, var(--secondary-color) 0%, #1a7bb5 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(52, 152, 219, 0.3);
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--secondary-color);
        }
        .ranking-card::before {
            content: '';
            position: absolute;
            top: -20%;
            left: -20%;
            width: 140%;
            height: 140%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(20deg);
            animation: lightPulse 5s infinite ease-in-out;
            opacity: 0.5;
        }
        @keyframes lightPulse {
            0% { transform: scale(0.8) rotate(20deg); opacity: 0.4; }
            50% { transform: scale(1.1) rotate(25deg); opacity: 0.7; }
            100% { transform: scale(0.8) rotate(20deg); opacity: 0.4; }
        }

        .ranking-card h3 {
            font-size: 1.3em;
            margin-bottom: 10px;
            font-weight: 700;
            color: #ecf0f1;
            z-index: 1;
        }
        .ranking-card .rank-icon {
            font-size: 3.5em; /* Slightly smaller medal */
            color: #ffda44; /* Golden */
            margin-bottom: 15px;
            animation: bounceIn 0.8s ease-out forwards;
            z-index: 1;
        }
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.1); opacity: 1; }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); }
        }
        .ranking-card .servant-name {
            font-size: 2.2em; /* Adjusted size */
            font-weight: 900;
            margin-bottom: 10px;
            color: white;
            text-shadow: 2px 2px 6px rgba(0, 0, 0, 0.4);
            z-index: 1;
        }
        .ranking-card .rank-details {
            font-size: 1.1em;
            font-weight: 600;
            color: #ecf0f1;
            z-index: 1;
        }
        
        /* Filter Form Styling - Integrated Look */
        .filter-form-container {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px;
            background-color: var(--card-background); /* Use card background for integration */
            border-radius: 10px;
            border: 1px solid var(--border-color);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        .filter-form-container label {
            font-size: 0.95em;
            font-weight: 600;
            color: var(--primary-color);
            margin-left: 5px; /* Adjust for RTL */
        }
        .filter-form-container input[type="date"] {
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 0.9em;
            width: 180px;
            color: var(--primary-color);
            background-color: var(--background-color);
            transition: all 0.3s ease;
            text-align: right;
            direction: rtl;
        }
        .filter-form-container input[type="date"]:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
            outline: none;
        }
        .filter-form-container .submit-button {
            background-color: var(--secondary-color);
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
            font-weight: bold;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(52, 152, 219, 0.2);
            display: flex;
            align-items: center;
            gap: 8px; /* Space between icon and text */
        }
        .filter-form-container .submit-button:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(52, 152, 219, 0.3);
        }
        .filter-form-container .submit-button i {
            font-size: 1.1em;
        }
        .filter-form-container .print-button {
            background-color: #7f8c8d; /* Grey for print button */
            box-shadow: 0 4px 10px rgba(127, 140, 141, 0.2);
        }
        .filter-form-container .print-button:hover {
            background-color: #6c7a89;
            box-shadow: 0 6px 15px rgba(127, 140, 141, 0.3);
        }

        /* 📋 Table Styling - Advanced Professionalism */
        .report-table-wrapper {
            background-color: var(--card-background);
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            overflow: hidden; /* Ensures rounded corners */
            border: 1px solid var(--border-color);
        }
        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.9em;
        }
        .report-table thead tr {
            background-color: var(--primary-color);
            color: white;
        }
        .report-table th {
            padding: 15px 10px;
            text-align: center;
            vertical-align: middle;
            font-weight: 700;
            font-size: 0.95em;
        }
        .report-table td {
            padding: 12px 10px;
            text-align: center;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s ease;
        }
        .report-table tbody tr:nth-child(even) { background-color: #fcfdfe; }
        .report-table tbody tr:hover {
            background-color: #e8f6f3; /* Light green hover for active row */
        }
        
        .status-present { color: var(--accent-color); font-weight: 700; }
        .status-present::before { content: "\f00c"; font-family: 'Font Awesome 6 Free'; font-weight: 900; margin-left: 8px; }
        .status-absent { color: var(--danger-color); font-weight: 700; }
        .status-absent::before { content: "\f057"; font-family: 'Font Awesome 6 Free'; font-weight: 900; margin-left: 8px; }

        .total-row {
            background-color: #e0f2f7 !important; /* Lighter blue for total row */
            font-weight: bold;
            font-size: 1em;
            color: var(--primary-color);
            border-top: 2px solid var(--secondary-color);
        }
        .total-row td {
             font-weight: 700;
             padding: 15px 10px;
        }
        .total-row .total-label {
             text-align: right;
             font-weight: 900;
             font-size: 1.05em;
             color: var(--primary-color);
        }

        .no-data-message {
            font-size: 1.5em;
            color: var(--text-light);
            padding: 30px;
            background-color: #fcfcfc;
            border-radius: 8px;
            border: 1px dashed var(--border-color);
            margin: 20px 0;
        }
        .no-data-message i {
            margin-left: 10px;
            color: var(--secondary-color);
        }

        /* Responsive Adjustments */
        @media (max-width: 1200px) {
            .summary-row {
                grid-template-columns: repeat(2, 1fr); /* 2 columns on medium screens */
            }
            .ranking-card {
                grid-column: span 2; /* Ranking card takes full width on medium screens */
            }
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 70px; /* Collapsed sidebar */
            }
            .sidebar-header h2 span {
                display: none; /* Hide text in header */
            }
            .sidebar li a {
                justify-content: center; /* Center icons */
                padding: 15px 0;
            }
            .sidebar li a span {
                display: none; /* Hide link text */
            }
            .sidebar li a i {
                margin: 0;
            }
            .sidebar li a:hover,
            .sidebar li a.active {
                border-right: none; /* Remove right border */
                border-bottom: 4px solid var(--accent-color); /* Add bottom border */
            }
            .main-content {
                padding: 20px;
            }
            .report-container {
                padding: 25px;
                margin: 10px auto;
            }
            .filter-form-container {
                flex-wrap: wrap; /* Wrap filter items */
                gap: 10px;
            }
            .filter-form-container input[type="date"] {
                width: 150px;
            }
            .filter-form-container .submit-button {
                padding: 8px 15px;
                font-size: 0.9em;
            }
            .summary-row {
                grid-template-columns: 1fr; /* Single column on small screens */
            }
            .ranking-card {
                grid-column: span 1; /* Ranking card takes full width */
            }
        }

        @media print {
            body { background-color: #fff; color: #000; direction: rtl; }
            .sidebar, .filter-form-container, .no-print {
                display: none !important;
            }
            .main-content { padding: 15px; }
            .report-container { box-shadow: none; padding: 0; margin: 0; border-radius: 0; border: none; }
            h2.form-title { border-bottom: 1px solid #000; font-size: 2em; margin-bottom: 20px; color: #000; text-align: right; }
            h2.form-title::after { display: none; } /* Hide underline for print */
            
            .summary-row { 
                grid-template-columns: 1fr; 
                margin-bottom: 15px; 
                border-bottom: 1px solid #ccc;
                padding-bottom: 15px;
            }
            .summary-card {
                width: 98%; 
                margin-bottom: 10px;
                box-shadow: none;
                border: 1px solid #ccc !important;
                background-color: #fff !important;
                border-left: none !important;
                flex-direction: row; /* Horizontal layout for print */
                justify-content: flex-start;
                gap: 15px;
                padding: 10px;
            }
            .summary-card .icon-wrapper {
                font-size: 1.8em;
                width: 50px;
                height: 50px;
                background-color: #eee !important;
                color: var(--primary-color) !important;
            }
            .summary-card h3 { font-size: 1em; margin: 0; }
            .summary-card p.value { font-size: 1.5em; color: #333; }
            .summary-card .percentage { font-size: 0.9em; color: #666; }
            .ranking-card { display: none; } /* Hide ranking card for print */

            .report-table-wrapper { box-shadow: none; border: 1px solid #000; }
            .report-table { border-collapse: collapse; border-spacing: 0; font-size: 0.85em; }
            .report-table th, .report-table td {
                border: 1px solid #555;
                padding: 8px; 
                background-color: #fff !important;
                color: #000;
            }
            .report-table thead tr { background-color: #ddd !important; color: #000 !important; }
            .status-present::before { content: " (ح)"; margin-left: 0; }
            .status-absent::before { content: " (غ)"; margin-left: 0; }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar no-print">
        <div class="sidebar-header">
            <h2><i class="fas fa-cross"></i> <span>نظام إدارة الخدام</span></h2>
        </div>
        <ul>
            <li><a href="index.php"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
            <li><a href="mass_attendance.php" class="active"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
            <li><a href="lessons_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الدروس</span></a></li>
            <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
            <li><a href="reports.php"><i class="fas fa-chart-line"></i> <span>التقارير</span></a></li>
            <li><a href="servants_data.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="report-container">
            <h2 class="form-title">تقرير حضور القداس</h2>

            <div class="filter-form-container no-print">
                <form action="mass_attendance_report.php" method="GET" style="display: flex; align-items: center; gap: 15px;">
                    <label for="start_date"><i class="fas fa-calendar-alt"></i> من تاريخ:</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date ?? ''); ?>">
                    <label for="end_date"><i class="fas fa-calendar-alt"></i> إلى تاريخ:</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date ?? ''); ?>">
                    <button type="submit" class="submit-button"><i class="fas fa-search"></i> عرض التقرير</button>
                    <button type="button" onclick="window.print()" class="submit-button print-button"><i class="fas fa-print"></i> طباعة</button>
                </form>
            </div>
            
            <?php if ($start_date || $end_date): ?>
                <p class="report-title-dates" style="text-align: center; margin-bottom: 25px; font-weight: 600; color: var(--text-light);">
                    عرض التقرير 
                    <?php 
                        if ($start_date) {
                            echo "من **" . htmlspecialchars($start_date) . "** ";
                        }
                        if ($end_date) {
                            echo "إلى **" . htmlspecialchars($end_date) . "**";
                        }
                    ?>
                </p>
            <?php endif; ?>

            <div class="summary-row">
                <div class="summary-card total-card">
                    <div class="icon-wrapper"><i class="fas fa-calculator"></i></div>
                    <h3>إجمالي السجلات</h3>
                    <p class="value"><?php echo $total_records; ?></p>
                    <span class="percentage">عدد حركات الحضور في الفترة</span>
                </div>
                <div class="summary-card present-card">
                    <div class="icon-wrapper"><i class="fas fa-check-circle"></i></div>
                    <h3>مجموع الحضور</h3>
                    <p class="value"><?php echo $present_count; ?></p>
                    <span class="percentage">(<?php echo $present_percentage; ?>%) نسبة الحضور</span>
                </div>
                <div class="summary-card absent-card">
                    <div class="icon-wrapper"><i class="fas fa-times-circle"></i></div>
                    <h3>مجموع الغياب</h3>
                    <p class="value"><?php echo $absent_count; ?></p>
                    <span class="percentage">(<?php echo $absent_percentage; ?>%) نسبة الغياب</span>
                </div>

                <?php if ($top_servant && $top_servant['present_count'] > 0): ?>
                <div class="ranking-card">
                    <h3>نجم الحضور ✨</h3>
                    <i class="fas fa-medal rank-icon"></i>
                    <p class="servant-name"><?php echo htmlspecialchars($top_servant['name']); ?></p>
                    <p class="rank-details">بإجمالي: **<?php echo $top_servant['present_count']; ?>** مرات حضور.</p>
                </div>
                <?php else: ?>
                <div class="ranking-card" style="background-image: linear-gradient(135deg, #7f8c8d 0%, #95a5a6 100%);">
                    <h3>نجم الحضور ✨</h3>
                    <i class="fas fa-star rank-icon" style="color: #ecf0f1;"></i>
                    <p class="servant-name">لا بيانات كافية</p>
                    <p class="rank-details">لتحديد المركز الأول في هذه الفترة.</p>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">مسلسل</th>
                            <th style="width: 20%;">اسم الخادم/الخادمة</th>
                            <th style="width: 15%;">تاريخ القداس</th>
                            <th style="width: 15%;">حالة الحضور</th>
                            <th style="width: 45%;">الملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($total_records > 0) {
                            $serial_number = 1;
                            foreach($details_data as $row) {
                                $status_text = $row['is_present'] ? 'حاضر' : 'غائب';
                                $status_class = $row['is_present'] ? 'status-present' : 'status-absent';
                                echo "<tr>
                                            <td>" . $serial_number++ . "</td>
                                            <td style='font-weight: 600; text-align: right;'>" . htmlspecialchars($row['name']) . "</td>
                                            <td>" . htmlspecialchars($row['mass_date']) . "</td>
                                            <td class='$status_class'>" . $status_text . "</td>
                                            <td style='text-align: right; font-size: 0.95em; color: #555;'>" . htmlspecialchars($row['notes']) . "</td>
                                        </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5'><div class='no-data-message'><i class='fas fa-exclamation-triangle'></i> لا توجد سجلات حضور لعرضها.</div></td></tr>";
                        }
                        ?>
                        <?php if ($total_records > 0): ?>
                        <tr class="total-row">
                            <td class="total-label" colspan="3">الإجمالي العام في هذه الفترة (<?php echo $total_records; ?> سجل)</td>
                            <td>حاضر: <span class="status-present" style="color: var(--accent-color);"><?php echo $present_count; ?></span></td>
                            <td>غائب: <span class="status-absent" style="color: var(--danger-color);"><?php echo $absent_count; ?></span></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>