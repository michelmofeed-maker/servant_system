<?php
// تضمين ملف الاتصال بقاعدة البيانات
include 'db_connection.php';

// **الجزء الأول: معالجة طلبات الإضافة والتعديل والحذف**
$message = '';
$message_type = '';

// معالجة طلب إضافة مهمة جديدة
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_task'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $due_date = $_POST['due_date'];
    $servant_id = $_POST['servant_id'];

    $sql = "INSERT INTO tasks (title, description, due_date, servant_id, status) VALUES (?, ?, ?, ?, 'pending')"; // default status
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $title, $description, $due_date, $servant_id);

    if ($stmt->execute()) {
        $message = "تم إضافة المهمة بنجاح!";
        $message_type = "success";
    } else {
        $message = "حدث خطأ: " . $stmt->error;
        $message_type = "error";
    }
    $stmt->close();
}

// معالجة طلب تعديل حالة مهمة
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $task_id = $_POST['task_id'];
    $new_status = $_POST['status'];

    $sql = "UPDATE tasks SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_status, $task_id);
    if ($stmt->execute()) {
        $message = "تم تحديث حالة المهمة بنجاح!";
        $message_type = "success";
    } else {
        $message = "حدث خطأ أثناء تحديث الحالة: " . $stmt->error;
        $message_type = "error";
    }
    $stmt->close();
}

// معالجة طلب حذف مهمة
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['delete_id'])) {
    $task_id = $_GET['delete_id'];
    $sql = "DELETE FROM tasks WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $task_id);
    if ($stmt->execute()) {
        $message = "تم حذف المهمة بنجاح!";
        $message_type = "success";
    } else {
        $message = "حدث خطأ أثناء حذف المهمة: " . $stmt->error;
        $message_type = "error";
    }
    $stmt->close();
}

// **الجزء الثاني: جلب البيانات لعرضها**
// جلب قائمة الخدام لملء قائمة الاختيار
$servants_result = $conn->query("SELECT servant_id, name FROM servants ORDER BY name ASC");

// جلب جميع المهام من قاعدة البيانات
$tasks_sql = "
    SELECT 
        t.id, t.title, t.description, t.status, t.due_date, t.created_at, s.name AS servant_name
    FROM tasks t
    LEFT JOIN servants s ON t.servant_id = s.servant_id
    ORDER BY FIELD(t.status, 'pending', 'assigned', 'completed'), t.due_date ASC, t.created_at DESC
"; // ترتيب المهام حسب الحالة ثم تاريخ الاستحقاق
$tasks_result = $conn->query($tasks_sql);
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المهام الاحترافية</title>
    <style>
        /*==================================
        تصميم مثالي واحترافي للمهام
        ==================================*/
        :root {
            --bg-color: #f0f4f9; /* خلفية ناعمة */
            --main-color: #4a5568; /* لون نص أساسي غامق */
            --accent-color: #4f46e5; /* لون مميز: بنفسجي */
            --light-gray: #e2e8f0; /* لون الحدود */
            --card-bg: #ffffff; /* خلفية البطاقات */
            --shadow-light: 0 4px 12px rgba(0, 0, 0, 0.08); /* ظل خفيف */
            --shadow-medium: 0 8px 24px rgba(0, 0, 0, 0.12); /* ظل متوسط */
            --pending-color: #f59e0b; /* لون قيد الانتظار */
            --completed-color: #10b981; /* لون مكتملة */
            --urgent-color: #ef4444; /* لون متأخرة */
        }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
            display: flex;
            justify-content: center; /* توسيط المحتوى */
            align-items: flex-start; /* المحتوى يبدأ من الأعلى */
            min-height: 100vh;
            color: var(--main-color);
        }

        .dashboard-container {
            width: 100%;
            max-width: 1200px; /* تحديد أقصى عرض للصفحة */
            padding: 20px;
            display: flex;
            gap: 30px;
        }

        .sidebar {
            width: 250px;
            background-color: var(--card-bg);
            border-radius: 25px; /* زوايا منحوتة */
            box-shadow: var(--shadow-medium);
            padding: 30px 20px;
            position: sticky;
            top: 20px;
            height: fit-content;
        }

        .sidebar h2 {
            font-size: 1.6rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 30px;
            color: var(--accent-color);
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar ul li a {
            color: var(--main-color);
            text-decoration: none;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background-color: var(--light-gray);
            color: var(--accent-color);
            transform: translateX(5px);
        }

        .sidebar ul li a .fas {
            font-size: 1.3rem;
            margin-right: 15px;
            width: 25px;
            text-align: center;
        }

        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .main-content h1 {
            font-size: 2.5rem;
            color: var(--accent-color);
            margin: 0 0 20px 0;
            font-weight: 700;
            text-align: right;
        }

        .alert {
            padding: 18px;
            margin-bottom: 20px;
            border-radius: 15px;
            font-weight: bold;
            text-align: center;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-light);
        }

        .alert .fas {
            margin-right: 10px;
            font-size: 1.3rem;
        }

        .alert.success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .alert.error {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .add-task-form, .tasks-section {
            background-color: var(--card-bg);
            padding: 30px;
            border-radius: 25px;
            box-shadow: var(--shadow-medium);
        }

        .add-task-form h2, .tasks-section h2 {
            font-size: 2rem;
            color: var(--main-color);
            border-bottom: 2px solid var(--light-gray);
            padding-bottom: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            font-weight: 700;
        }

        .add-task-form h2 .fas, .tasks-section h2 .fas {
            margin-right: 15px;
            color: var(--accent-color);
            font-size: 1.8rem;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
            color: var(--main-color);
            font-size: 1rem;
        }

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--light-gray);
            border-radius: 10px;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: var(--bg-color); /* خلفية الحقول */
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
            outline: none;
        }

        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: bold;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-light);
        }

        .btn-primary {
            background-color: var(--accent-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #4338ca;
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
        }

        .tasks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .task-card {
            background-color: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            box-shadow: var(--shadow-light);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .task-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-medium);
        }

        .task-card h3 {
            font-size: 1.5rem;
            color: var(--main-color);
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
        }

        .task-card h3 .fas {
            margin-right: 10px;
            font-size: 1.2rem;
            color: var(--accent-color);
        }

        .task-card p {
            color: var(--main-color);
            font-size: 1rem;
            margin-bottom: 15px;
        }

        .task-card .task-meta {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed var(--light-gray);
        }

        .task-card .task-meta span {
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            color: var(--main-color);
        }

        .task-card .task-meta span .fas {
            margin-right: 8px;
            color: var(--accent-color);
        }

        .task-card .action-buttons {
            margin-top: 20px;
            border-top: 1px solid var(--light-gray);
            padding-top: 15px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 10px 15px;
            font-size: 0.9rem;
            border-radius: 10px;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-delete {
            background-color: var(--urgent-color);
        }

        .btn-delete:hover {
            background-color: #b91c1c;
            transform: translateY(-2px);
        }

        /* Status Styling for Task Cards */
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.08);
        }

        .status-badge.pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-badge.completed {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-badge.assigned {
            background-color: #bfdbfe;
            color: #1e40af;
        }

        .status-select {
            padding: 10px;
            border-radius: 10px;
            border: 1px solid var(--light-gray);
            background-color: var(--bg-color);
            font-family: 'Cairo', sans-serif;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .status-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            outline: none;
        }

        /* حالة التأخير */
        .overdue-due-date {
            color: var(--urgent-color);
            font-weight: bold;
        }

        /* تصميم Responsive */
        @media (max-width: 992px) {
            .dashboard-container {
                flex-direction: column;
                padding: 10px;
            }

            .sidebar {
                position: relative;
                width: 100%;
                top: 0;
                border-radius: 15px;
                box-shadow: none;
            }

            .sidebar ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
            }

            .sidebar ul li a span {
                display: none;
            }

            .sidebar ul li a {
                padding: 10px;
                justify-content: center;
            }

            .sidebar ul li a .fas {
                margin: 0;
            }

            .main-content {
                margin-right: 0;
                padding: 0;
            }
        }

        @media (max-width: 768px) {
            .tasks-grid {
                grid-template-columns: 1fr;
            }
            .main-content h1 {
                font-size: 2rem;
            }
            .add-task-form, .tasks-section {
                padding: 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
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
            <li><a href="lessons_preparation_report.php"><i class="fas fa-chart-line"></i> <span>تقارير الأداء</span></a></li>
            <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1><i class="fas fa-thumbtack"></i> إدارة المهام وتتبعها</h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>">
                <i class="fas <?php echo ($message_type == 'success') ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="add-task-form">
            <h2><i class="fas fa-plus-circle"></i> إضافة مهمة جديدة</h2>
            <form action="tasks.php" method="POST">
                <input type="hidden" name="add_task" value="1">
                <div class="form-group">
                    <label for="title">عنوان المهمة</label>
                    <input type="text" id="title" name="title" required placeholder="مثال: تحضير درس الأحد القادم">
                </div>
                <div class="form-group">
                    <label for="description">وصف المهمة (اختياري)</label>
                    <textarea id="description" name="description" rows="4" placeholder="تفاصيل إضافية عن المهمة..."></textarea>
                </div>
                <div class="form-group">
                    <label for="due_date">تاريخ الانتهاء</label>
                    <input type="date" id="due_date" name="due_date" required>
                </div>
                <div class="form-group">
                    <label for="servant_id">المسؤول عن المهمة</label>
                    <select id="servant_id" name="servant_id" required>
                        <option value="">اختر خادم...</option>
                        <?php
                        if ($servants_result->num_rows > 0) {
                            while($row = $servants_result->fetch_assoc()) {
                                echo "<option value='" . $row['servant_id'] . "'>" . htmlspecialchars($row['name']) . "</option>";
                            }
                        } else {
                            echo "<option value=''>لا يوجد خدام متاحون</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> إسناد المهمة</button>
                </div>
            </form>
        </div>

        <div class="tasks-section">
            <h2><i class="fas fa-tasks"></i> جميع المهام</h2>
            <?php if ($tasks_result->num_rows > 0): ?>
                <div class="tasks-grid">
                    <?php while($row = $tasks_result->fetch_assoc()): 
                        $status_class = '';
                        $status_icon = '';
                        $status_text = '';
                        $due_date_obj = new DateTime($row['due_date']);
                        $today_obj = new DateTime();
                        $is_overdue = $due_date_obj < $today_obj && $row['status'] != 'completed';

                        switch ($row['status']) {
                            case 'pending':
                                $status_class = 'pending';
                                $status_icon = 'fa-hourglass-half';
                                $status_text = 'قيد الانتظار';
                                break;
                            case 'assigned':
                                $status_class = 'assigned';
                                $status_icon = 'fa-user-check';
                                $status_text = 'مُسندة';
                                break;
                            case 'completed':
                                $status_class = 'completed';
                                $status_icon = 'fa-check-circle';
                                $status_text = 'مكتملة';
                                break;
                        }
                    ?>
                    <div class="task-card">
                        <div>
                            <h3>
                                <i class="fas fa-clipboard-list" style="color: var(--accent-color);"></i>
                                <?php echo htmlspecialchars($row['title']); ?>
                            </h3>
                            <?php if (!empty($row['description'])): ?>
                                <p><?php echo htmlspecialchars($row['description']); ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="task-meta">
                            <span>
                                <i class="fas fa-user"></i>
                                المسؤول: <?php echo htmlspecialchars($row['servant_name'] ?: 'غير محدد'); ?>
                            </span>
                            <span>
                                <i class="fas fa-calendar-alt" style="<?php echo $is_overdue ? 'color: var(--urgent-color);' : ''; ?>"></i>
                                تاريخ الانتهاء: <span class="due-date-text" style="<?php echo $is_overdue ? 'color: var(--urgent-color); font-weight: bold;' : ''; ?>"><?php echo htmlspecialchars($row['due_date']); ?></span>
                                <?php if ($is_overdue): ?>
                                    <span class="status-badge" style="background-color: var(--urgent-color); color: white; margin-right: 10px;"><i class="fas fa-exclamation-triangle" style="color:white;"></i> متأخرة</span>
                                <?php endif; ?>
                            </span>
                            
                            <span>
                                <i class="fas fa-clock"></i>
                                تاريخ الإسناد: <?php echo htmlspecialchars(date('Y-m-d', strtotime($row['created_at']))); ?>
                            </span>
                        </div>

                        <div class="action-buttons">
                            <form action="tasks.php" method="POST" style="display: inline-block;">
                                <input type="hidden" name="update_status" value="1">
                                <input type="hidden" name="task_id" value="<?php echo $row['id']; ?>">
                                <select name="status" onchange="this.form.submit()" class="status-select">
                                    <option value="pending" <?php echo ($row['status'] == 'pending') ? 'selected' : ''; ?>>قيد الانتظار</option>
                                    <option value="assigned" <?php echo ($row['status'] == 'assigned') ? 'selected' : ''; ?>>مُسندة</option>
                                    <option value="completed" <?php echo ($row['status'] == 'completed') ? 'selected' : ''; ?>>مكتملة</option>
                                </select>
                            </form>
                            <a href="?delete_id=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذه المهمة؟')"><i class="fas fa-trash-alt"></i> حذف</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; font-size: 1.2rem; color: var(--main-color);">
                    <i class="fas fa-info-circle"></i> لا توجد مهام حاليًا. ابدأ بإضافة مهمة جديدة!
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>