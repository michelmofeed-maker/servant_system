<?php
// activities.php (النسخة النهائية للاحترافية والتقارير)

// 1. تضمين ملف الاتصال بقاعدة البيانات
include 'db_connection.php'; // **يجب أن يكون ملف db_connection.php موجودًا**

$message = '';

// 2. إعداد شروط الفلترة الافتراضية
$filter_servant_id = $_GET['filter_servant_id'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// 3. معالجة طلبات POST لإضافة نشاط جديد
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_activity'])) {
    $activity_date = $_POST['activity_date'];
    $description = $_POST['description'];
    $servant_id = $_POST['servant_id'];
    
    if (empty($activity_date) || empty($description) || empty($servant_id)) {
        $message = "الرجاء ملء جميع حقول النشاط.";
    } else {
        // استخدام Prepared Statement للربط الآمن بقاعدة البيانات
        $sql = "INSERT INTO activities (activity_date, description, servant_id) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        // "ssi" تعني: string, string, integer
        $stmt->bind_param("ssi", $activity_date, $description, $servant_id);
        
        if ($stmt->execute()) {
            $message = "تم تسجيل النشاط بنجاح!";
            // منع تكرار الإرسال
            header("Location: activities.php");
            exit;
        } else {
            $message = "خطأ في تسجيل النشاط: " . $stmt->error;
        }
        $stmt->close();
    }
}

// 4. معالجة طلبات GET لحذف نشاط
if (isset($_GET['delete_id']) && is_numeric($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    $sql = "DELETE FROM activities WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $delete_id); // "i" تعني integer
    
    if ($stmt->execute()) {
        $message = "تم حذف النشاط بنجاح!";
        header("Location: activities.php");
        exit;
    } else {
        $message = "خطأ في حذف النشاط: " . $stmt->error;
    }
    $stmt->close();
}

// 5. بناء استعلام جلب الأنشطة والتقارير بناءً على الفلترة
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($start_date)) {
    // نستخدم a.activity_date كما هو موجود في جدولك
    $where_clauses[] = "a.activity_date >= ?";
    $params[] = $start_date;
    $types .= "s";
}
if (!empty($end_date)) {
    $where_clauses[] = "a.activity_date <= ?";
    $params[] = $end_date;
    $types .= "s";
}
if (!empty($filter_servant_id)) {
    $where_clauses[] = "a.servant_id = ?";
    $params[] = $filter_servant_id;
    $types .= "i";
}

$where_sql = "WHERE " . implode(" AND ", $where_clauses);

// استعلام جلب تفاصيل الأنشطة المُفلترة
$activities_sql = "
    SELECT 
        a.id, 
        a.activity_date, 
        a.description, 
        s.name AS servant_name 
    FROM activities a
    JOIN servants s ON a.servant_id = s.servant_id
    {$where_sql}
    ORDER BY a.activity_date DESC, a.id DESC";

$stmt = $conn->prepare($activities_sql);

if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$activities_result = $stmt->get_result();
$filtered_activities_count = $activities_result->num_rows; 

// استعلام الملخص (إجمالي الأنشطة في الفترة المُختارة)
// **تم تصحيح الاستعلام لاستخدام الاسم المستعار a.id لضمان العمل مع JOIN**
$summary_sql = "SELECT COUNT(a.id) AS total_count FROM activities a {$where_sql}";
$summary_stmt = $conn->prepare($summary_sql);
if (!empty($types)) {
    $summary_stmt->bind_param($types, ...$params);
}
$summary_stmt->execute();
$summary_data = $summary_stmt->get_result()->fetch_assoc();
$total_activities_in_period = $summary_data['total_count'];

// استعلام الخادم الأكثر نشاطاً في الفترة
$top_servants_sql = "
    SELECT 
        s.name AS servant_name, 
        COUNT(a.id) AS activity_count
    FROM activities a
    JOIN servants s ON a.servant_id = s.servant_id
    {$where_sql}
    GROUP BY s.name
    ORDER BY activity_count DESC
    LIMIT 1"; 

$top_servants_stmt = $conn->prepare($top_servants_sql);
if (!empty($types)) {
    $top_servants_stmt->bind_param($types, ...$params);
}
$top_servants_stmt->execute();
$top_servants_result = $top_servants_stmt->get_result();
$top_servant_data = $top_servants_result->fetch_assoc();


// 6. جلب أسماء الخدام لاستخدامها في قوائم الاختيار (لنموذج الإضافة والفلترة)
$servants_sql = "SELECT servant_id, name FROM servants ORDER BY name ASC";
$servants_result = $conn->query($servants_sql);
$servants_result_filter = $conn->query($servants_sql); 

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل الأنشطة والتقارير</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* (كود CSS مدمج لضمان التنسيق الاحترافي) */
        :root {
            --bg-color: #F4F6F9; --card-bg: #FFFFFF; --text-dark: #2C3E50; --text-light: #5A6A7C;
            --main-color: #5D5BFF; --success-color: #2ECC71; --error-color: #FF6B6B; --warning-color: #F39C12;
            --shadow-light: 0 4px 20px rgba(0, 0, 0, 0.05); --border-color: #E0E6ED;
        }
        body { font-family: 'Cairo', sans-serif; background-color: var(--bg-color); direction: rtl; display: flex; margin: 0; }
        .sidebar { width: 280px; background: var(--card-bg); position: fixed; height: 100%; box-shadow: 2px 0 10px rgba(0,0,0,0.05); }
        .sidebar h2 { color: var(--main-color); text-align: center; padding: 20px 0; margin: 0; border-bottom: 1px solid var(--border-color); }
        .sidebar ul { list-style: none; padding: 20px 0; margin: 0; }
        .sidebar ul li a { color: var(--text-light); text-decoration: none; display: flex; align-items: center; padding: 15px 20px; border-radius: 0 50px 50px 0; transition: all 0.3s ease; }
        .sidebar ul li a .fas { margin-left: 15px; width: 25px; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: var(--bg-color); color: var(--main-color); }
        .main-content { flex: 1; padding: 40px; margin-right: 280px; }
        .section-card { background-color: var(--card-bg); padding: 30px; border-radius: 15px; box-shadow: var(--shadow-light); margin-bottom: 40px; }
        h1 { color: var(--main-color); margin-bottom: 30px; border-bottom: 3px solid var(--bg-color); padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: var(--text-dark); }
        input[type="date"], textarea, select { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; box-sizing: border-box; }
        textarea { resize: vertical; min-height: 100px; }
        .submit-btn { background-color: var(--success-color); color: white; padding: 12px 30px; border: none; border-radius: 50px; cursor: pointer; font-size: 1.1em; font-weight: bold; margin-top: 15px; }
        .activities-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .activities-table th, .activities-table td { padding: 15px; border-bottom: 1px solid var(--border-color); text-align: right; }
        .activities-table th { background-color: var(--bg-color); color: var(--text-dark); font-weight: bold; }
        .delete-btn { color: var(--error-color); text-decoration: none; font-size: 1.2em; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .summary-item { padding: 20px; border-radius: 12px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .total-card { background-color: #E3F2FD; border-right: 5px solid var(--main-color); }
        .top-servant-card { background-color: #FFFDE7; border-right: 5px solid var(--warning-color); }
        .top-servant-card p { font-size: 1.5rem; color: var(--warning-color); }
        .filter-form { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end; margin-bottom: 20px; background-color: var(--bg-color); padding: 20px; border-radius: 10px; }
        .filter-form .filter-group { flex: 1; min-width: 180px; margin-bottom: 0; }
        .filter-form button { padding: 12px 25px; background-color: var(--main-color); color: white; border-radius: 8px; border: none; cursor: pointer; }
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; }
        .message.success { background-color: #D4EDDA; color: #155724; border: 1px solid #C3E6CB; }
        .message.error { background-color: #F8D7DA; color: #721C24; border: 1px solid #F5C6CB; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>نظام إدارة الخدام</h2>
    <ul>
        <li><a href="index.php"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
        <li><a href="mass_attendance.php"><i class="fas fa-church"></i> <span>حضور القداس</span></a></li>
        <li><a href="service_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الخدمة</span></a></li>
        <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
        <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-line"></i> <span>تقارير الأداء</span></a></li>
        <li><a href="activities.php" class="active"><i class="fas fa-running"></i> <span>الأنشطة والفعاليات</span></a></li>
        <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
    </ul>
</div>

<div class="main-content">
    <h1><i class="fas fa-running"></i> سجل الأنشطة والتقارير</h1>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, 'بنجاح') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="section-card">
        <h2>إضافة نشاط جديد</h2>
        <form action="activities.php" method="POST">
            <input type="hidden" name="add_activity" value="1">
            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 250px;">
                    <label for="activity_date">تاريخ النشاط:</label>
                    <input type="date" id="activity_date" name="activity_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group" style="flex: 1; min-width: 250px;">
                    <label for="servant_id">الخادم المسؤول:</label>
                    <select id="servant_id" name="servant_id" required>
                        <option value="">-- اختر الخادم --</option>
                        <?php 
                        // إعادة تعيين المؤشر لاستخدامه مرة أخرى في نموذج الإضافة
                        if ($servants_result->num_rows > 0) {
                            $servants_result->data_seek(0);
                            while($servant = $servants_result->fetch_assoc()) {
                                echo "<option value='{$servant['servant_id']}'>" . htmlspecialchars($servant['name']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="description">وصف النشاط/الفعالية:</label>
                <textarea id="description" name="description" required placeholder="مثال: زيارة عائلات جديدة، أو تنظيم حفلة للأطفال..."></textarea>
            </div>
            
            <button type="submit" class="submit-btn"><i class="fas fa-plus-circle"></i> تسجيل النشاط</button>
        </form>
    </div>

    <div class="section-card">
        <h2>📊 تقارير وأداء الأنشطة</h2>
        
        <form method="GET" action="activities.php" class="filter-form">
            <div class="filter-group">
                <label for="start_date">من تاريخ:</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" required>
            </div>
            <div class="filter-group">
                <label for="end_date">إلى تاريخ:</label>
                <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" required>
            </div>
            <div class="filter-group">
                <label for="filter_servant_id">فلترة حسب الخادم:</label>
                <select id="filter_servant_id" name="filter_servant_id">
                    <option value="">-- كل الخدام --</option>
                    <?php 
                    // استخدام النتيجة المخصصة للفلترة
                    if ($servants_result_filter->num_rows > 0) {
                        while($servant = $servants_result_filter->fetch_assoc()) {
                            $selected = ($filter_servant_id == $servant['servant_id']) ? 'selected' : '';
                            echo "<option value='{$servant['servant_id']}' {$selected}>" . htmlspecialchars($servant['name']) . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            <button type="submit"><i class="fas fa-filter"></i> تطبيق الفلترة</button>
        </form>

        <h3>ملخص الفترة (من <?php echo htmlspecialchars($start_date); ?> إلى <?php echo htmlspecialchars($end_date); ?>)</h3>
        <div class="summary-grid">
            
            <div class="summary-item total-card">
                <h4>إجمالي الأنشطة المُسجلة</h4>
                <p style="color: var(--main-color);"><?php echo $total_activities_in_period; ?></p>
            </div>
            
            <?php 
            $top_servant_name = "لا يوجد";
            $top_servant_count = 0;
            if (!empty($top_servant_data)) {
                $top_servant_name = $top_servant_data['servant_name'];
                $top_servant_count = $top_servant_data['activity_count'];
            }
            ?>
            <div class="summary-item top-servant-card">
                <h4>الخادم الأكثر نشاطاً</h4>
                <p><?php echo htmlspecialchars($top_servant_name); ?></p>
                <small>(بـ <?php echo $top_servant_count; ?> أنشطة)</small>
            </div>
        </div>
        
        <hr style="border-color: var(--bg-color);">

        <h3>تفاصيل الأنشطة (<?php echo $filtered_activities_count; ?> سجل)</h3>
        <div style="overflow-x: auto;">
            <table class="activities-table">
                <thead>
                    <tr>
                        <th style="width: 15%;">التاريخ</th>
                        <th style="width: 50%;">وصف النشاط</th>
                        <th style="width: 25%;">الخادم المسؤول</th>
                        <th style="width: 10%;">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($activities_result->num_rows > 0) {
                        while($row = $activities_result->fetch_assoc()) {
                            echo "<tr>
                                <td>" . htmlspecialchars($row['activity_date']) . "</td>
                                <td>" . htmlspecialchars(mb_substr($row['description'], 0, 100) . (mb_strlen($row['description']) > 100 ? '...' : '')) . "</td>
                                <td>" . htmlspecialchars($row['servant_name']) . "</td>
                                <td>
                                    <a href='activities.php?delete_id={$row['id']}' 
                                       onclick=\"return confirm('هل أنت متأكد من حذف هذا النشاط؟');\" 
                                       class='delete-btn' title='حذف النشاط'>
                                        <i class='fas fa-trash-alt'></i>
                                    </a>
                                </td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align: center;'>لا توجد أنشطة مسجلة في هذه الفترة/بهذه الفلترة.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>