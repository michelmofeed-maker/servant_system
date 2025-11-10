<?php
include 'db_connection.php';

$servant_id = isset($_GET['servant_id']) ? intval($_GET['servant_id']) : 0;

if ($servant_id === 0) {
    die("Servant ID is missing.");
}

// جلب بيانات الخادم
$sql_servant = "SELECT * FROM servants WHERE servant_id = ?";
$stmt_servant = $conn->prepare($sql_servant);
$stmt_servant->bind_param("i", $servant_id);
$stmt_servant->execute();
$servant = $stmt_servant->get_result()->fetch_assoc();

if (!$servant) {
    die("Servant not found.");
}

// جلب المهام المكتملة للخادم
$sql_tasks = "SELECT * FROM tasks WHERE servant_id = ? AND status = 'completed' ORDER BY created_at DESC";
$stmt_tasks = $conn->prepare($sql_tasks);
$stmt_tasks->bind_param("i", $servant_id);
$stmt_tasks->execute();
$tasks_result = $stmt_tasks->get_result();

// جلب الدروس المحضرة
$sql_lessons = "SELECT * FROM lesson_preparation WHERE servant_id = ? AND is_prepared = 1 ORDER BY week_start_date DESC";
$stmt_lessons = $conn->prepare($sql_lessons);
$stmt_lessons->bind_param("i", $servant_id);
$stmt_lessons->execute();
$lessons_result = $stmt_lessons->get_result();

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي لـ <?php echo htmlspecialchars($servant['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f0f2f5;
            direction: rtl;
            margin: 0;
            padding: 20px;
            color: #2c3e50;
        }
        .container {
            max-width: 900px;
            margin: auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        h1 {
            color: #4CAF50;
            border-bottom: 2px solid #e0e6ed;
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-size: 2.5rem;
        }
        .info-card {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        .info-card .fas {
            font-size: 2rem;
            color: #2196F3;
            margin-left: 20px;
        }
        .info-card p {
            margin: 0;
            font-size: 1.1rem;
        }
        .section-title {
            font-size: 1.8rem;
            color: #34495e;
            border-bottom: 2px solid #e0e6ed;
            padding-bottom: 10px;
            margin-top: 40px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }
        th, td {
            padding: 15px;
            text-align: center;
            background-color: #fff;
            border: 1px solid #e0e6ed;
            border-radius: 8px;
        }
        thead th {
            background-color: #4CAF50;
            color: white;
            font-weight: bold;
            border-color: #4CAF50;
        }
        tbody tr {
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }
        tbody tr:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #3498db;
            font-weight: bold;
            transition: color 0.3s ease;
        }
        .back-link:hover {
            color: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-right"></i> العودة للرئيسية</a>

        <h1>ملف الخادم: <?php echo htmlspecialchars($servant['name']); ?></h1>
        
        <div class="info-card">
            <i class="fas fa-calendar-alt"></i>
            <p><strong>تاريخ الميلاد:</strong> <?php echo htmlspecialchars($servant['birth_date']); ?></p>
        </div>

        <h2 class="section-title"><i class="fas fa-list-check"></i> المهام المكتملة</h2>
        <?php if ($tasks_result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>عنوان المهمة</th>
                        <th>الوصف</th>
                        <th>تاريخ الإنجاز</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($task = $tasks_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($task['title']); ?></td>
                            <td><?php echo htmlspecialchars($task['description']); ?></td>
                            <td><?php echo htmlspecialchars($task['created_at']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center;">لا توجد مهام مكتملة لهذا الخادم.</p>
        <?php endif; ?>

        <h2 class="section-title"><i class="fas fa-book-open"></i> الدروس المحضرة</h2>
        <?php if ($lessons_result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>تاريخ التحضير</th>
                        <th>ملاحظات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($lesson = $lessons_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($lesson['week_start_date']); ?></td>
                            <td><?php echo htmlspecialchars($lesson['notes']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center;">لا توجد دروس محضرة لهذا الخادم.</p>
        <?php endif; ?>

    </div>
</body>
</html>