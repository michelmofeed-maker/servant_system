<?php
// تضمين ملف الاتصال بقاعدة البيانات
include 'db_connection.php';
// حساب إجمالي عدد مرات حضور القداسات والخدمة المتاحة
$total_mass_sessions = $conn->query("SELECT COUNT(*) FROM mass_attendance_dates")->fetch_row()[0] ?: 1;
$total_service_sessions = $conn->query("SELECT COUNT(*) FROM service_attendance_dates")->fetch_row()[0] ?: 1;
$total_tasks = $conn->query("SELECT COUNT(*) FROM tasks")->fetch_row()[0] ?: 1;
$total_lessons = $conn->query("SELECT COUNT(*) FROM lesson_preparation")->fetch_row()[0] ?: 1;

// استعلام شامل لجمع بيانات الأداء لجميع الخدام مع حساب نقاط الأداء
$sql_report = "
    SELECT 
        s.servant_id,
        s.name AS servant_name,
        s.phone_number,
        COUNT(DISTINCT ma.id) AS mass_attendance_count,
        COUNT(DISTINCT sa.id) AS service_attendance_count,
        COUNT(DISTINCT t.id) AS tasks_completed_count,
        COUNT(DISTINCT lp.id) AS lessons_prepared_count,
        (
            (COUNT(DISTINCT ma.id) / ?) * 0.4 +
            (COUNT(DISTINCT sa.id) / ?) * 0.4 +
            (COUNT(DISTINCT t.id) / ?) * 0.1 +
            (COUNT(DISTINCT lp.id) / ?) * 0.1
        ) AS performance_score
    FROM servants s
    LEFT JOIN mass_attendance ma ON s.servant_id = ma.servant_id AND ma.is_present = 1
    LEFT JOIN service_attendance sa ON s.servant_id = sa.servant_id AND sa.is_present = 1
    LEFT JOIN tasks t ON s.servant_id = t.servant_id AND t.status = 'completed'
    LEFT JOIN lesson_preparation lp ON s.servant_id = lp.servant_id AND lp.is_prepared = 1
    GROUP BY s.servant_id
    ORDER BY performance_score DESC
";
$stmt_report = $conn->prepare($sql_report);
$stmt_report->bind_param("iiii", $total_mass_sessions, $total_service_sessions, $total_tasks, $total_lessons);
$stmt_report->execute();
$result_report = $stmt_report->get_result();

$ranking_data = [];
while ($row = $result_report->fetch_assoc()) {
    $ranking_data[] = $row;
}
$top_3_ranking = array_slice($ranking_data, 0, 3);
$other_servants = array_slice($ranking_data, 3);

// حساب إجمالي الحضور لكل القداسات والخدمات
$total_mass_attendees = $conn->query("SELECT COUNT(*) FROM mass_attendance WHERE is_present = 1")->fetch_row()[0];
$total_service_attendees = $conn->query("SELECT COUNT(*) FROM service_attendance WHERE is_present = 1")->fetch_row()[0];
$total_completed_tasks = $conn->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetch_row()[0];
$total_prepared_lessons = $conn->query("SELECT COUNT(*) FROM lesson_preparation WHERE is_prepared = 1")->fetch_row()[0];

// حساب متوسط الحضور للجميع
$total_servants = count($ranking_data) ?: 1;
$average_mass_attendance = ($total_mass_sessions > 0) ? round(($total_mass_attendees / ($total_mass_sessions * $total_servants)) * 100) : 0;
$average_service_attendance = ($total_service_sessions > 0) ? round(($total_service_attendees / ($total_service_sessions * $total_servants)) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقرير الشامل لأداء الخدام</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-color: #f5f7fa;
            --main-color: #4CAF50;
            --main-color-dark: #388E3C;
            --mass-color: #00bcd4;
            --service-color: #ff9800;
            --tasks-color: #673ab7;
            --lessons-color: #e91e63;
            --text-dark: #2d3436;
            --text-light: #636e72;
            --card-bg: #ffffff;
            --border-color: #dfe6e9;
            --shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            --gold-color: #FFD700;
            --silver-color: #C0C0C0;
            --bronze-color: #CD7F32;
        }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            display: flex;
            min-height: 100vh;
            color: var(--text-dark);
        }
        .dashboard-container {
            display: flex;
            flex: 1;
        }
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #34495e, #2c3e50);
            color: #ecf0f1;
            padding: 20px;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.2);
            border-left: 1px solid #2c3e50;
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
            color: #ecf0f1;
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
            background-color: rgba(255,255,255,0.15);
            color: var(--main-color);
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
            transition: margin-right 0.3s ease;
        }
        .main-content h1 {
            font-size: 2.8rem;
            color: var(--text-dark);
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 40px;
            font-weight: 700;
        }
        .main-content h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 90px;
            height: 5px;
            background-color: var(--main-color);
            border-radius: 5px;
        }
        .section-header {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 25px;
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        .section-header .fas {
            margin-left: 10px;
            color: var(--main-color);
        }
        
        .kpi-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        .kpi-card {
            background-color: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            transition: transform 0.3s ease;
        }
        .kpi-card:hover {
            transform: translateY(-8px);
        }
        .kpi-icon {
            font-size: 2.5rem;
            color: var(--main-color);
            margin-left: 20px;
            background-color: rgba(76, 175, 80, 0.1);
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
        }
        .kpi-content h3 {
            margin: 0;
            font-size: 1.1rem;
            color: var(--text-light);
        }
        .kpi-content p {
            margin: 5px 0 0;
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .ranking-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
            text-align: center;
        }
        .rank-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: transform 0.3s ease;
        }
        .rank-card.rank-1 { background: linear-gradient(135deg, #ffd700, #ffec8b); }
        .rank-card.rank-2 { background: linear-gradient(135deg, #c0c0c0, #e0e0e0); }
        .rank-card.rank-3 { background: linear-gradient(135deg, #CD7F32, #e6b283); }
        .rank-card.rank-1 .rank-icon { color: var(--gold-color); }
        .rank-card.rank-2 .rank-icon { color: var(--silver-color); }
        .rank-card.rank-3 .rank-icon { color: var(--bronze-color); }
        .rank-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            filter: drop-shadow(0 2px 2px rgba(0,0,0,0.2));
        }
        .rank-card h4 { font-size: 1.5rem; margin-bottom: 5px; color: var(--text-dark); }
        .rank-card p { font-size: 1rem; color: #555; margin: 0; }
        .rank-card .score { font-size: 1.8rem; font-weight: bold; margin-top: 10px; color: var(--text-dark); }
        
        .servant-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }
        .servant-card {
            background-color: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .servant-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }
        .servant-card-header {
            text-align: center;
            margin-bottom: 25px;
        }
        .servant-card-header h3 {
            font-size: 2rem;
            color: var(--text-dark);
            margin: 0;
            line-height: 1.2;
        }
        .servant-card-header p {
            color: var(--text-light);
            margin: 5px 0 0;
            font-size: 1rem;
        }
        .servant-card-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 15px;
            border-radius: 15px;
            background-color: var(--bg-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: background-color 0.3s ease;
        }
        .stat-item .icon {
            font-size: 2rem;
            margin-bottom: 10px;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: var(--card-bg);
            transition: transform 0.3s ease;
        }
        .stat-item:hover .icon {
            transform: scale(1.1);
        }
        .stat-item h4 { font-size: 1rem; margin: 0; color: var(--text-dark); }
        .stat-item p { font-size: 1.4rem; font-weight: 700; margin: 5px 0 0; }
        .stat-item.mass .icon { background-color: var(--mass-color); }
        .stat-item.service .icon { background-color: var(--service-color); }
        .stat-item.tasks .icon { background-color: var(--tasks-color); }
        .stat-item.lessons .icon { background-color: var(--lessons-color); }
        
        .badge {
            position: absolute;
            top: 20px;
            left: 20px;
            font-size: 2.5rem;
            filter: drop-shadow(0 2px 2px rgba(0,0,0,0.2));
            animation: badge-pop 0.5s ease-out;
        }
        @keyframes badge-pop {
            0% { transform: scale(0); opacity: 0; }
            80% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(1); }
        }
        .badge.gold { color: var(--gold-color); }
        .badge.silver { color: var(--silver-color); }
        .badge.bronze { color: var(--bronze-color); }

        .progress-bar-container {
            width: 100%;
            height: 10px;
            background-color: #e0e0e0;
            border-radius: 5px;
            margin-top: 10px;
            overflow: hidden;
        }
        .progress-bar {
            height: 100%;
            border-radius: 5px;
            transition: width 0.5s ease-in-out;
        }
        .mass-progress .progress-bar { background-color: var(--mass-color); }
        .service-progress .progress-bar { background-color: var(--service-color); }

        .servant-card-footer {
            margin-top: 30px;
            text-align: center;
        }
        .details-btn {
            background-color: var(--main-color);
            color: white;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: none;
            cursor: pointer;
            width: 100%;
            font-family: 'Cairo', sans-serif;
            font-size: 1.1rem;
        }
        .details-btn:hover {
            background-color: var(--main-color-dark);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }
        .details-btn .fas { margin-left: 10px; }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .modal.show {
            display: flex;
            opacity: 1;
        }
        .modal-content {
            background-color: var(--card-bg);
            padding: 40px;
            border-radius: 20px;
            width: 90%;
            max-width: 800px;
            position: relative;
            box-shadow: var(--shadow);
            animation: modal-fadein 0.3s ease forwards;
            overflow-y: auto;
            max-height: 90vh;
        }
        @keyframes modal-fadein {
            from { transform: scale(0.9); }
            to { transform: scale(1); }
        }
        .modal-close {
            position: absolute;
            top: 20px;
            left: 20px;
            color: #aaa;
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        .modal-close:hover { color: #555; }
        .modal-content h2 {
            font-size: 2rem;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
            margin-bottom: 25px;
            text-align: center;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .print-btn {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .print-btn:hover { background-color: #2980b9; }

        .modal-stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 25px;
            font-weight: bold;
            font-size: 1.1rem;
        }
        .modal-stats span {
            padding: 8px 15px;
            border-radius: 8px;
        }
        .modal-stats .present { background-color: var(--main-color); color: white; }
        .modal-stats .absent { background-color: #e74c3c; color: white; }
        .modal-stats .score { background-color: #8e44ad; color: white; }

        .modal-sub-header {
            font-size: 1.5rem;
            margin-top: 30px;
            margin-bottom: 15px;
            color: var(--main-color-dark);
        }

        .modal table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
            margin-top: 20px;
        }
        .modal th, .modal td {
            text-align: center;
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        .modal th {
            background-color: #f1f1f1;
            font-weight: bold;
        }
        .status-present, .status-absent {
            font-size: 1.5rem;
        }
        .status-present .fas { color: var(--main-color); }
        .status-absent .fas { color: #e74c3c; }

        .tab-container { margin-bottom: 20px; }
        .tab-button {
            background-color: #eee;
            border: none;
            padding: 12px 25px;
            cursor: pointer;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            border-radius: 8px 8px 0 0;
            transition: background-color 0.3s ease;
        }
        .tab-button.active {
            background-color: var(--main-color);
            color: white;
            font-weight: bold;
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .score-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .score-table th, .score-table td {
            border: 1px solid #ccc;
            padding: 12px;
            text-align: center;
        }
        .score-table th {
            background-color: #f8f8f8;
        }

        @media print {
            body * { visibility: hidden; }
            .modal, .modal * { visibility: visible; }
            .modal {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                height: auto;
                background-color: white;
            }
            .modal-content {
                box-shadow: none;
                border: none;
                padding: 20px;
                max-width: 100%;
                animation: none;
                overflow: visible;
                max-height: none;
            }
            .modal-close, .print-btn, .tab-container {
                display: none !important;
            }
            .main-content, .sidebar {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <h2>نظام إدارة الخدام</h2>
        <ul>
            <li><a href="index.php"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
            <li><a href="mass_attendance.php"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
            <li><a href="service_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الخدمة</span></a></li>
            <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
            <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
            <li><a href="full_report.php" class="active"><i class="fas fa-chart-line"></i> <span>التقرير الشامل</span></a></li>
            <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1><i class="fas fa-chart-pie"></i> التقرير الشامل لأداء الخدام</h1>
        
        <h2 class="section-header"><i class="fas fa-tachometer-alt"></i> مؤشرات الأداء الرئيسية</h2>
        <div class="kpi-container">
            <div class="kpi-card">
                <div class="kpi-icon"><i class="fas fa-percentage"></i></div>
                <div class="kpi-content">
                    <h3>متوسط حضور القداس</h3>
                    <p><?php echo $average_mass_attendance; ?>%</p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i class="fas fa-percentage"></i></div>
                <div class="kpi-content">
                    <h3>متوسط حضور الخدمة</h3>
                    <p><?php echo $average_service_attendance; ?>%</p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i class="fas fa-list-check"></i></div>
                <div class="kpi-content">
                    <h3>مهام مكتملة</h3>
                    <p><?php echo $total_completed_tasks; ?></p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i class="fas fa-book-open"></i></div>
                <div class="kpi-content">
                    <h3>دروس محضرة</h3>
                    <p><?php echo $total_prepared_lessons; ?></p>
                </div>
            </div>
        </div>
        
        <?php if (!empty($top_3_ranking)): ?>
        <h2 class="section-header"><i class="fas fa-medal"></i> المراكز الثلاثة الأولى</h2>
        <div class="ranking-container">
            <?php foreach ($top_3_ranking as $index => $servant): ?>
                <div class="rank-card rank-<?php echo $index + 1; ?>">
                    <div class="rank-icon">
                        <?php if ($index == 0): ?>
                            <i class="fas fa-trophy"></i>
                        <?php elseif ($index == 1): ?>
                            <i class="fas fa-award"></i>
                        <?php else: ?>
                            <i class="fas fa-ribbon"></i>
                        <?php endif; ?>
                    </div>
                    <h4><?php echo htmlspecialchars($servant['servant_name']); ?></h4>
                    <p>المركز <?php echo $index + 1; ?></p>
                    <span class="score"><?php echo number_format($servant['performance_score'] * 100, 2); ?>%</span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($ranking_data)): ?>
            <h2 class="section-header"><i class="fas fa-users-cog"></i> جميع الخدام</h2>
            <div class="servant-grid">
                <?php foreach ($ranking_data as $index => $servant):
                    $mass_percentage = ($total_mass_sessions > 0) ? round(($servant['mass_attendance_count'] / $total_mass_sessions) * 100) : 0;
                    $service_percentage = ($total_service_sessions > 0) ? round(($servant['service_attendance_count'] / $total_service_sessions) * 100) : 0;
                    $badge_class = '';
                    if ($index == 0) $badge_class = 'gold';
                    else if ($index == 1) $badge_class = 'silver';
                    else if ($index == 2) $badge_class = 'bronze';
                ?>
                <div class="servant-card">
                    <?php if ($badge_class): ?>
                        <i class="fas fa-award badge <?php echo $badge_class; ?>"></i>
                    <?php endif; ?>
                    <div class="servant-card-header">
                        <h3><?php echo htmlspecialchars($servant['servant_name']); ?></h3>
                        <p><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($servant['phone_number']); ?></p>
                    </div>
                    
                    <div class="servant-card-body">
                        <div class="stat-item mass-progress">
                            <div class="icon"><i class="fas fa-church"></i></div>
                            <h4>حضور قداس</h4>
                            <p><?php echo $servant['mass_attendance_count']; ?></p>
                            <div class="progress-bar-container">
                                <div class="progress-bar" style="width: <?php echo $mass_percentage; ?>%;"></div>
                            </div>
                        </div>
                        <div class="stat-item service-progress">
                            <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                            <h4>حضور خدمة</h4>
                            <p><?php echo $servant['service_attendance_count']; ?></p>
                            <div class="progress-bar-container">
                                <div class="progress-bar" style="width: <?php echo $service_percentage; ?>%;"></div>
                            </div>
                        </div>
                        <div class="stat-item tasks">
                            <div class="icon"><i class="fas fa-list-check"></i></div>
                            <h4>مهام مكتملة</h4>
                            <p><?php echo $servant['tasks_completed_count']; ?></p>
                        </div>
                        <div class="stat-item lessons">
                            <div class="icon"><i class="fas fa-book-open"></i></div>
                            <h4>دروس محضرة</h4>
                            <p><?php echo $servant['lessons_prepared_count']; ?></p>
                        </div>
                    </div>

                    <div class="servant-card-footer">
                        <button class="details-btn" data-servant-id="<?php echo $servant['servant_id']; ?>">
                            <i class="fas fa-info-circle"></i> عرض التفاصيل
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; font-size: 1.2rem; color: var(--text-light);">
                <i class="fas fa-info-circle"></i> لا توجد بيانات أداء متاحة لعرضها.
            </p>
        <?php endif; ?>
    </div>
</div>

<div id="detailsModal" class="modal">
    <div class="modal-content">
        <span class="modal-close">&times;</span>
        <div class="modal-header">
            <h2 id="modalServantName"></h2>
            <button class="print-btn" onclick="window.print()">
                <i class="fas fa-print"></i> طباعة التقرير
            </button>
        </div>

        <div id="performanceScoreBreakdown" class="modal-sub-header"></div>
        <div id="scoreTableContainer"></div>
        
        <div class="tab-container">
            <button class="tab-button active" onclick="openTab(event, 'mass')">حضور القداس</button>
            <button class="tab-button" onclick="openTab(event, 'service')">حضور الخدمة</button>
        </div>

        <div id="mass" class="tab-content active">
            <canvas id="massAttendanceChart"></canvas>
            <h3 class="modal-sub-header"><i class="fas fa-calendar-check"></i> سجل حضور القداسات</h3>
            <div id="massTableContainer"></div>
        </div>

        <div id="service" class="tab-content">
            <canvas id="serviceAttendanceChart"></canvas>
            <h3 class="modal-sub-header"><i class="fas fa-calendar-check"></i> سجل حضور الخدمات</h3>
            <div id="serviceTableContainer"></div>
        </div>
    </div>
</div>

<script>
    let massChart = null;
    let serviceChart = null;

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('detailsModal');
        const closeBtn = document.querySelector('.modal-close');
        const detailsBtns = document.querySelectorAll('.details-btn');

        detailsBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const servantId = btn.dataset.servantId;
                fetchServantDetails(servantId);
                modal.classList.add('show');
            });
        });

        closeBtn.addEventListener('click', () => {
            modal.classList.remove('show');
        });

        window.addEventListener('click', (event) => {
            if (event.target === modal) {
                modal.classList.remove('show');
            }
        });
    });

    function fetchServantDetails(servantId) {
        document.getElementById('massTableContainer').innerHTML = '<p style="text-align:center;">جاري تحميل البيانات...</p>';
        document.getElementById('serviceTableContainer').innerHTML = '<p style="text-align:center;">جاري تحميل البيانات...</p>';
        
        // Destroy old charts to prevent duplicates
        if (massChart) massChart.destroy();
        if (serviceChart) serviceChart.destroy();

        fetch(`get_servant_details.php?servant_id=${servantId}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    console.error('Error from server:', data.error);
                    document.getElementById('modalServantName').textContent = 'خطأ';
                    document.getElementById('scoreTableContainer').innerHTML = '<p style="text-align:center; color: red;">حدث خطأ: ' + data.error + '</p>';
                    document.getElementById('performanceScoreBreakdown').textContent = '';
                    document.getElementById('massTableContainer').innerHTML = '<p style="text-align:center; color: red;">لا يمكن تحميل البيانات.</p>';
                    document.getElementById('serviceTableContainer').innerHTML = '<p style="text-align:center; color: red;">لا يمكن تحميل البيانات.</p>';
                    return;
                }

                document.getElementById('modalServantName').textContent = data.servant_name;
                
                // Performance Score Breakdown
                document.getElementById('performanceScoreBreakdown').textContent = 'النتيجة النهائية: ' + data.performance_score_percentage + '%';
                let scoreTableHTML = '<table class="score-table"><thead><tr><th>العنصر</th><th>عدد مرات الحضور</th><th>عدد مرات الغياب</th><th>النسبة المئوية</th></tr></thead><tbody>' +
                                     '<tr><td>حضور القداس</td><td>' + data.mass_present_count + '</td><td>' + data.mass_absent_count + '</td><td>' + data.mass_present_percent + '%</td></tr>' +
                                     '<tr><td>حضور الخدمة</td><td>' + data.service_present_count + '</td><td>' + data.service_absent_count + '</td><td>' + data.service_present_percent + '%</td></tr>' +
                                     '<tr><td>المهام المكتملة</td><td>' + data.tasks_completed_count + '</td><td>' + (data.total_tasks - data.tasks_completed_count) + '</td><td>' + data.tasks_completed_percent + '%</td></tr>' +
                                     '<tr><td>الدروس المحضرة</td><td>' + data.lessons_prepared_count + '</td><td>' + (data.total_lessons - data.lessons_prepared_count) + '</td><td>' + data.lessons_prepared_percent + '%</td></tr>' +
                                     '</tbody></table>';
                document.getElementById('scoreTableContainer').innerHTML = scoreTableHTML;

                // Mass Attendance Tab
                document.getElementById('massTableContainer').innerHTML = data.mass_table_html;
                renderChart('massAttendanceChart', data.mass_present_count, data.mass_absent_count, 'حضور القداس');

                // Service Attendance Tab
                document.getElementById('serviceTableContainer').innerHTML = data.service_table_html;
                renderChart('serviceAttendanceChart', data.service_present_count, data.service_absent_count, 'حضور الخدمة');
            })
            .catch(error => {
                console.error('Error fetching data:', error);
                document.getElementById('modalServantName').textContent = 'خطأ في الاتصال';
                document.getElementById('scoreTableContainer').innerHTML = '<p style="text-align:center; color: red;">حدث خطأ في تحميل البيانات.</p>';
                document.getElementById('performanceScoreBreakdown').textContent = '';
                document.getElementById('massTableContainer').innerHTML = '<p style="text-align:center; color: red;">حدث خطأ في تحميل البيانات.</p>';
                document.getElementById('serviceTableContainer').innerHTML = '<p style="text-align:center; color: red;">حدث خطأ في تحميل البيانات.</p>';
            });
    }

    function renderChart(canvasId, presentCount, absentCount, labelText) {
        const ctx = document.getElementById(canvasId).getContext('2d');
        const data = {
            labels: ['حاضر', 'غائب'],
            datasets: [{
                data: [presentCount, absentCount],
                backgroundColor: ['#4CAF50', '#E74C3C'],
                hoverOffset: 4
            }]
        };
        const config = {
            type: 'doughnut',
            data: data,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Cairo',
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: labelText,
                        font: {
                            family: 'Cairo',
                            size: 18,
                            weight: 'bold'
                        }
                    }
                }
            }
        };

        if (canvasId === 'massAttendanceChart') {
            massChart = new Chart(ctx, config);
        } else if (canvasId === 'serviceAttendanceChart') {
            serviceChart = new Chart(ctx, config);
        }
    }

    function openTab(evt, tabName) {
        var i, tabContent, tabButtons;
        tabContent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabContent.length; i++) {
            tabContent[i].style.display = "none";
        }
        tabButtons = document.getElementsByClassName("tab-button");
        for (i = 0; i < tabButtons.length; i++) {
            tabButtons[i].className = tabButtons[i].className.replace(" active", "");
        }
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.className += " active";
    }
</script>

</body>
</html>