<?php
include 'db_connection.php';

// Default dates
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d', strtotime('-1 month'));
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : date('Y-m-d');

// Fetch preparation data for the specified date range
$preparation_report_sql = "
    SELECT 
        s.name,
        COUNT(lp.servant_id) AS total_weeks,
        SUM(lp.is_prepared) AS prepared_count,
        SUM(CASE WHEN lp.is_prepared = 0 THEN 1 ELSE 0 END) AS not_prepared_count
    FROM servants s
    LEFT JOIN lesson_preparation lp ON s.servant_id = lp.servant_id
    WHERE lp.week_start_date BETWEEN ? AND ?
    GROUP BY s.servant_id
    ORDER BY prepared_count DESC, not_prepared_count ASC
";

$stmt = $conn->prepare($preparation_report_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$report_result = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير تحضير الدروس</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #f4f7f9;
            --main-color: #4CAF50; /* Green */
            --secondary-color: #0d6efd; /* Blue */
            --text-dark: #333;
            --text-light: #666;
            --card-bg: #fff;
            --border-color: #e0e6ed;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            --prepared-color: #4CAF50;
            --not-prepared-color: #f44336;
        }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            display: flex;
            min-height: 100vh;
        }
        .container { display: flex; flex: 1; }
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #2c3e50, #1a2a3a);
            color: #fff;
            padding: 20px;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.2);
        }
        .logo-text {
            font-size: 1.6rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 2px solid rgba(255,255,255,0.1);
            padding-bottom: 15px;
        }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li { margin-bottom: 10px; }
        .sidebar ul li a {
            color: #e0e0e0;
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
            background-color: rgba(255,255,255,0.1);
            color: var(--main-color);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            transform: translateX(-5px);
        }
        .sidebar ul li a .fas { font-size: 1.3rem; margin-left: 15px; width: 25px; text-align: center; }
        .main-content {
            flex: 1;
            padding: 40px;
            margin-right: 280px;
            transition: margin-right 0.3s ease;
        }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .header h1 {
            font-size: 2.2rem;
            color: var(--text-dark);
            position: relative;
            padding-bottom: 10px;
        }
        .header h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 60px;
            height: 3px;
            background-color: var(--main-color);
            border-radius: 5px;
        }
        .section-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 40px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }
        .section-card h2 {
            font-size: 1.8rem;
            color: var(--text-dark);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        .date-filter-form {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            background-color: #f0f4f8;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }
        .date-filter-form label {
            font-weight: bold;
            color: var(--text-dark);
        }
        .date-filter-form input[type="date"] {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-family: 'Cairo', sans-serif;
        }
        .date-filter-form button {
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            background-color: var(--secondary-color);
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .date-filter-form button:hover {
            background-color: #0b5ed7;
        }
        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }
        .report-table th, .report-table td {
            padding: 15px;
            text-align: center;
            border: none;
        }
        .report-table thead th {
            background-color: var(--main-color);
            color: white;
            font-weight: bold;
            border-radius: 8px;
        }
        .report-table tbody tr {
            background-color: var(--card-bg);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .report-table tbody tr:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }
        .report-table .prepared-status {
            font-weight: bold;
        }
        .report-table .prepared {
            color: var(--prepared-color);
        }
        .report-table .not-prepared {
            color: var(--not-prepared-color);
        }
        .report-table .progress-bar {
            background-color: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            width: 150px;
            margin: 0 auto;
        }
        .report-table .progress-bar-fill {
            height: 20px;
            background-color: var(--prepared-color);
            transition: width 0.5s ease;
            text-align: center;
            color: white;
            font-weight: bold;
        }
        .report-table .progress-bar-text {
            line-height: 20px;
            color: black;
            font-size: 0.9em;
        }
        .btn {
            padding: 14px 40px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .btn-primary { background-color: var(--main-color); color: white; }
        .btn-primary:hover { background-color: #45a049; transform: translateY(-2px); }
        .btn-secondary { background-color: #0d6efd; color: white; }
        .btn-secondary:hover { background-color: #0b5ed7; transform: translateY(-2px); }
        .back-button-container {
            text-align: left;
            margin-bottom: 20px;
        }
        @media (max-width: 992px) {
            .sidebar { width: 80px; padding: 20px 0; }
            .sidebar h2, .sidebar ul li a span { display: none; }
            .sidebar ul li a { justify-content: center; border-radius: 0; padding: 15px 0; }
            .sidebar ul li a .fas { margin: 0; }
            .main-content { margin-right: 80px; }
        }
        @media (max-width: 768px) {
            .container { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: relative; box-shadow: none; }
            .main-content { margin-right: 0; }
            .sidebar ul { flex-direction: row; flex-wrap: wrap; justify-content: center; gap: 5px; }
            .sidebar ul li a { padding: 10px 15px; border-radius: 8px; }
            .date-filter-form { flex-direction: column; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="sidebar">
        <div class="logo-text">نظام إدارة الخدام</div>
        <ul>
            <li><a href="index.php"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
            <li><a href="mass_attendance.php"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
            <li><a href="service_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الخدمة</span></a></li>
            <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
            <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
            <li><a href="reports.php" class="active"><i class="fas fa-chart-line"></i> <span>تقارير الأداء</span></a></li>
            <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>تقرير تحضير الدروس</h1>
            <div class="back-button-container">
                <a href="lessons_preparation.php" class="btn btn-secondary"><i class="fas fa-arrow-right"></i> العودة</a>
            </div>
        </div>

        <div class="section-card">
            <h2>تقرير التحضير الإجمالي</h2>
            <form class="date-filter-form" action="lessons_preparation_report.php" method="POST">
                <div class="form-group">
                    <label for="start_date">من تاريخ:</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" required>
                </div>
                <div class="form-group">
                    <label for="end_date">إلى تاريخ:</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" required>
                </div>
                <button type="submit">عرض التقرير</button>
            </form>

            <div class="table-container">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>مسلسل</th>
                            <th>اسم الخادم</th>
                            <th>عدد مرات التحضير</th>
                            <th>عدد مرات عدم التحضير</th>
                            <th>إجمالي الأسابيع</th>
                            <th>نسبة التحضير</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($report_result->num_rows > 0): ?>
                            <?php $counter = 1; while($row = $report_result->fetch_assoc()): 
                                $total_weeks = $row['total_weeks'];
                                $prepared_count = $row['prepared_count'];
                                $not_prepared_count = $row['not_prepared_count'];
                                $preparation_percentage = ($total_weeks > 0) ? round(($prepared_count / $total_weeks) * 100) : 0;
                            ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td class="prepared-status prepared"><?php echo $prepared_count; ?></td>
                                    <td class="prepared-status not-prepared"><?php echo $not_prepared_count; ?></td>
                                    <td><?php echo $total_weeks; ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill" style="width: <?php echo $preparation_percentage; ?>%;">
                                                <span class="progress-bar-text"><?php echo $preparation_percentage; ?>%</span>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">لا توجد بيانات تحضير في الفترة المحددة.</td>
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