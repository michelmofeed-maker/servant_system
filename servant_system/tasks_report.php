<?php
// تضمين ملف الاتصال بقاعدة البيانات
include 'db_connection.php';

// ---------------------- الإحصائيات العامة ----------------------

// إجمالي عدد المهام
$total_tasks_count = $conn->query("SELECT COUNT(*) FROM tasks")->fetch_row()[0];

// إجمالي عدد المهام المكتملة
$completed_tasks_count = $conn->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetch_row()[0];

// إجمالي عدد المهام المعلقة
$pending_tasks_count = $conn->query("SELECT COUNT(*) FROM tasks WHERE status = 'pending'")->fetch_row()[0];

// إجمالي عدد المهام المتأخرة (نفترض أن 'due_date' هو العمود)
$overdue_tasks_count = $conn->query("SELECT COUNT(*) FROM tasks WHERE status = 'pending' AND due_date < CURDATE()")->fetch_row()[0];

// ---------------------- جدول المهام التفصيلي ----------------------

$sql_tasks_report = "
    SELECT 
        t.id AS task_id,
        t.title AS task_title,
        t.description AS task_description,
        t.due_date,
        t.status,
        s.name AS servant_name,
        s.servant_id
    FROM tasks t
    LEFT JOIN servants s ON t.servant_id = s.servant_id
    ORDER BY t.due_date ASC, t.status DESC
";
$result_tasks = $conn->query($sql_tasks_report);
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير المهام - نظام إدارة الخدام</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ---------------------- المتغيرات الأساسية (كما في لوحة التحكم) ---------------------- */
        :root {
            --primary-color: #00897b; /* الأخضر الزمردي */
            --primary-color-light: #4db6ac;
            --secondary-color: #1e3d59; /* الأزرق الداكن */
            --accent-color: #ffc300; /* الذهبي */
            --bg-color: #f4f7f6; /* خلفية فاتحة */
            --card-bg: #ffffff;
            --text-dark: #2c3e50;
            --text-light: #ecf0f1;
            --shadow-elevation-1: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-elevation-2: 0 10px 30px rgba(0, 0, 0, 0.15);
            
            /* ألوان خاصة بحالة المهام */
            --status-completed: #27ae60; /* أخضر */
            --status-pending: #f39c12; /* برتقالي */
            --status-overdue: #e74c3c; /* أحمر */
        }

        /* ---------------------- التخطيط العام ---------------------- */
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
        
        /* ---------------------- الشريط الجانبي (Sidebar) - نسخة مبسطة ---------------------- */
        .sidebar {
            width: 280px;
            background: var(--secondary-color);
            color: var(--text-light);
            padding: 20px 0;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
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
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li a {
            color: var(--text-light);
            text-decoration: none;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            padding: 18px 30px;
            margin: 5px 15px;
            border-radius: 10px;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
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
            width: 150px;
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
            border-top: 5px solid var(--primary-color);
        }
        .card:hover {
            transform: translateY(-8px) scale(1.01);
            box-shadow: var(--shadow-elevation-2);
        }
        .card h3 { font-size: 1.1rem; font-weight: 600; margin-bottom: 5px; color: var(--secondary-color); }
        .card p { font-size: 2.2rem; font-weight: 800; margin: 0; color: var(--text-dark); }
        .card .icon { font-size: 3.5rem; margin-bottom: 15px; }

        /* ألوان البطاقات المخصصة */
        .card.completed { border-top-color: var(--status-completed); }
        .card.completed .icon { color: var(--status-completed); }
        .card.pending { border-top-color: var(--status-pending); }
        .card.pending .icon { color: var(--status-pending); }
        .card.overdue { border-top-color: var(--status-overdue); }
        .card.overdue .icon { color: var(--status-overdue); }
        .card.total { border-top-color: var(--secondary-color); }
        .card.total .icon { color: var(--secondary-color); }

        /* ---------------------- أقسام البيانات والرسوم ---------------------- */
        .report-section, .chart-container {
            background-color: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow-elevation-1);
            margin-top: 40px;
        }
        .report-section h2, .chart-container h2 {
            font-size: 2rem;
            color: var(--secondary-color);
            border-bottom: 3px solid var(--bg-color);
            padding-bottom: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            font-weight: 700;
        }
        .report-section h2 .fas, .chart-container h2 .fas {
            margin-left: 10px;
            color: var(--primary-color);
        }
        .report-grid {
            display: grid;
            grid-template-columns: 2fr 1fr; /* جدول عريض والرسوم أصغر */
            gap: 30px;
        }
        .chart-box {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* ---------------------- تنسيق الجداول (المهام) ---------------------- */
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 12px;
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
            border-radius: 8px;
        }
        tbody tr {
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border-radius: 10px;
        }
        tbody tr:nth-child(even) { background-color: #f9f9f9; }
        tbody tr:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            background-color: #e8f8f7;
        }
        
        /* شارات حالة المهمة (Status Badges) */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
            min-width: 100px;
            text-align: center;
        }
        .status-completed { background-color: var(--status-completed); color: white; }
        .status-pending { background-color: var(--status-pending); color: white; }
        .status-overdue { 
            background-color: var(--status-overdue); 
            color: white; 
            animation: pulse-red 1.5s infinite; /* تأثير ديناميكي */
        }

        @keyframes pulse-red {
            0% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(231, 76, 60, 0); }
            100% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0); }
        }

        /* أزرار الإجراءات */
        .action-btns .btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.85rem;
            margin: 0 5px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            font-weight: 600;
        }
        .action-btns .btn-complete {
            background-color: var(--status-completed);
            color: white;
        }
        .action-btns .btn-complete:hover {
            background-color: #2ecc71;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(39, 174, 96, 0.4);
        }
        .action-btns .btn-view {
            background-color: var(--primary-color);
            color: white;
        }
        .action-btns .btn-view:hover {
            background-color: var(--primary-color-light);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 137, 123, 0.4);
        }
        /* ---------------------- الاستجابة (Media Queries) ---------------------- */
        @media (max-width: 992px) {
            .sidebar { width: 90px; }
            .sidebar h2, .sidebar ul li a span { display: none; }
            .main-content { margin-right: 90px; padding: 20px; }
            .report-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .dashboard-container { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-right: 0; }
            .summary-cards { grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); }
            .action-btns { display: flex; flex-direction: column; gap: 5px; }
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
            <li><a href="tasks.php" class="active"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
            <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
            <li><a href="activities.php"><i class="fas fa-calendar-alt"></i> <span>الأنشطة والفعاليات</span></a></li>
            <li><a href="profile_list.php"><i class="fas fa-user-friends"></i> <span>ملفات الخدام</span></a></li>
            <li><a href="full_report.php"><i class="fas fa-chart-line"></i> <span>التقرير الشامل</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1>تقرير شامل للمهام 📊</h1>

        <div class="summary-cards">
            <div class="card total">
                <i class="fas fa-list-ul icon"></i>
                <h3>إجمالي المهام</h3>
                <p><?php echo $total_tasks_count; ?></p>
            </div>
            <div class="card completed">
                <i class="fas fa-check-double icon"></i>
                <h3>مهام مكتملة</h3>
                <p><?php echo $completed_tasks_count; ?></p>
            </div>
            <div class="card pending">
                <i class="fas fa-hourglass-half icon"></i>
                <h3>مهام معلقة</h3>
                <p><?php echo $pending_tasks_count; ?></p>
            </div>
            <div class="card overdue">
                <i class="fas fa-exclamation-triangle icon"></i>
                <h3>مهام متأخرة</h3>
                <p><?php echo $overdue_tasks_count; ?></p>
            </div>
        </div>
        
        <div class="report-grid">
            <div class="report-section" style="grid-column: 1 / -1;">
                <h2><i class="fas fa-tasks"></i> جدول المهام التفصيلي</h2>
                <table>
                    <thead>
                        <tr>
                            <th>الخادم</th>
                            <th>المهمة</th>
                            <th>تاريخ الاستحقاق</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_tasks->num_rows > 0) {
                            while($row = $result_tasks->fetch_assoc()) {
                                $status_class = '';
                                $status_label = '';
                                $due_date_obj = new DateTime($row['due_date']);
                                $today_obj = new DateTime();
                                $is_overdue = ($row['status'] == 'pending' && $due_date_obj < $today_obj);
                                
                                if ($row['status'] == 'completed') {
                                    $status_class = 'status-completed';
                                    $status_label = 'مكتملة';
                                } elseif ($is_overdue) {
                                    $status_class = 'status-overdue';
                                    $status_label = 'متأخرة!';
                                } else {
                                    $status_class = 'status-pending';
                                    $status_label = 'معلقة';
                                }
                                
                                echo "<tr>
                                    <td><a href='servant_profile.php?servant_id=" . htmlspecialchars($row["servant_id"]) . "'>" . htmlspecialchars($row["servant_name"]) . "</a></td>
                                    <td>" . htmlspecialchars($row["task_title"]) . "</td>
                                    <td>" . htmlspecialchars($row["due_date"]) . "</td>
                                    <td><span class='status-badge $status_class'>" . $status_label . "</span></td>
                                    <td class='action-btns'>
                                        <a href='task_details.php?task_id=" . htmlspecialchars($row["task_id"]) . "' class='btn btn-view'><i class='fas fa-eye'></i> عرض</a>";
                                if ($row['status'] != 'completed') {
                                    echo " <a href='mark_complete.php?task_id=" . htmlspecialchars($row["task_id"]) . "' class='btn btn-complete'><i class='fas fa-check'></i> إكمال</a>";
                                }
                                echo "</td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5'>لا توجد مهام مسجلة حالياً.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="chart-container">
            <h2><i class="fas fa-chart-pie"></i> توزيع حالة المهام</h2>
            <div class="chart-box" style="width: 400px; height: 400px;">
                <canvas id="tasksStatusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
    // بيانات الرسم البياني لتوزيع حالة المهام
    const completed = <?php echo $completed_tasks_count; ?>;
    const pending = <?php echo $pending_tasks_count - $overdue_tasks_count; ?>;
    const overdue = <?php echo $overdue_tasks_count; ?>;
    const total = completed + pending + overdue;

    const tasksStatusData = {
        labels: ['مهام مكتملة', 'مهام معلقة', 'مهام متأخرة'],
        datasets: [{
            data: [completed, pending, overdue],
            backgroundColor: [
                'var(--status-completed)', 
                'var(--status-pending)', 
                'var(--status-overdue)'
            ],
            hoverBackgroundColor: [
                '#2ecc71',
                '#f1c40f',
                '#c0392b'
            ],
            borderWidth: 1,
            hoverOffset: 15
        }]
    };

    // إعدادات الرسم البياني (Doughnut)
    const tasksStatusConfig = {
        type: 'doughnut',
        data: tasksStatusData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: { family: 'Cairo', size: 14 }
                    }
                },
                title: {
                    display: true,
                    text: 'الإجمالي: ' + total,
                    font: { size: 18, family: 'Cairo', weight: 'bold' },
                    padding: { top: 10, bottom: 20 }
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
                                const percentage = (context.parsed / total * 100).toFixed(1) + '%';
                                label += new Intl.NumberFormat('ar').format(context.parsed) + ' (' + percentage + ')';
                            }
                            return label;
                        }
                    }
                }
            }
        },
    };
    new Chart(document.getElementById('tasksStatusChart'), tasksStatusConfig);
</script>

</body>
</html>