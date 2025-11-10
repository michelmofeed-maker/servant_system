<?php
// ملف: profile_list.php
// -------------------------------------------------------------------------
// تأكد من وجود ملف 'db_connection.php' وأن الاتصال بـ mysqli آمن

include 'db_connection.php';

// 1. معالجة طلب الحذف (DELETE Request)
// يستخدم الاستعلامات المعدة لضمان الأمان ضد حقن SQL
if (isset($_GET['delete_id']) && is_numeric($_GET['delete_id'])) {
    $servant_id_to_delete = $_GET['delete_id'];
    
    $stmt_delete = $conn->prepare("DELETE FROM servants WHERE servant_id = ?");
    $stmt_delete->bind_param("i", $servant_id_to_delete);
    
    if ($stmt_delete->execute()) {
        // إعادة التوجيه لمنع إعادة الإرسال عند التحديث
        header("Location: profile_list.php?delete_success=1");
        exit();
    } else {
        $delete_error = "حدث خطأ أثناء حذف الخادم: " . $conn->error;
    }
    $stmt_delete->close();
}

// 2. إعداد الاستعلام للبحث والعرض (SELECT Query with Prepared Statements)
$search_term = $_GET['search'] ?? '';
$search_query_sql = "";
$param_type = "";
$param_value = [];

if (!empty($search_term)) {
    // إعداد شرط البحث الآمن
    $search_query_sql = "WHERE name LIKE ?";
    $param_type = "s";
    $like_term = "%" . $search_term . "%";
    $param_value[] = $like_term;
}

$sql = "SELECT servant_id, name, service_type FROM servants $search_query_sql ORDER BY name ASC";

$stmt = $conn->prepare($sql);

if (!empty($param_type)) {
    // ربط المعاملات
    $stmt->bind_param($param_type, ...$param_value);
}

$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// رسائل التنبيه للعرض للمستخدم
$alert_message = '';
if (isset($_GET['delete_success'])) {
    $alert_message = '<div class="alert success-alert"><i class="fas fa-check-circle"></i> تم حذف الخادم بنجاح!</div>';
}
if (isset($delete_error)) {
    $alert_message = '<div class="alert error-alert"><i class="fas fa-times-circle"></i> ' . $delete_error . '</div>';
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قائمة الخدام - نظام الإدارة المتقدم</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* تم دمج الأنماط الاحترافية هنا */
        :root {
            --bg-color: #f5f7fa;
            --main-color: #3498db; /* أزرق مؤسسي */
            --main-color-dark: #2980b9;
            --secondary-color: #2ecc71;
            --text-dark: #2c3e50;
            --text-light: #7f8c8d;
            --card-bg: #ffffff;
            --border-color: #e0e6ed;
            --shadow: 0 10px 30px rgba(44, 62, 80, 0.05); 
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
            overflow-x: hidden;
        }
        .dashboard-container {
            display: flex;
            width: 100%;
        }
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #34495e, #2c3e50);
            color: #ecf0f1;
            padding: 20px 0;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0,0,0,0.3);
            transition: width 0.3s ease;
            z-index: 1000;
        }
        .sidebar h2 {
            font-size: 1.8rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 50px;
            padding: 0 20px;
        }
        .sidebar ul {
            list-style: none;
            padding: 0 10px;
            margin: 0;
        }
        .sidebar ul li a {
            color: #ecf0f1;
            text-decoration: none;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background-color: var(--main-color);
            color: white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
            transform: scale(1.02);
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
            width: 100px;
            height: 5px;
            background-color: var(--secondary-color);
            border-radius: 5px;
        }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        .search-container {
            flex: 1;
            display: flex;
            align-items: center;
            max-width: 500px;
        }
        .search-container input {
            width: 100%;
            padding: 15px 25px;
            border: 1px solid var(--border-color);
            border-radius: 30px 0 0 30px;
            font-family: 'Cairo', sans-serif;
            font-size: 1.05rem;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
            border-left: none;
        }
        .search-container button {
            background-color: var(--main-color);
            color: white;
            border: none;
            border-radius: 0 30px 30px 0;
            padding: 15px 25px;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.3s ease;
        }
        .search-container button:hover {
            background-color: var(--main-color-dark);
        }
        .action-buttons {
            display: flex;
            gap: 15px;
        }
        .action-btn {
            padding: 15px 25px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .action-btn i {
            margin-left: 10px;
        }
        .add-btn {
            background-color: var(--secondary-color);
            color: white;
        }
        .add-btn:hover {
            background-color: #27ad60;
            transform: translateY(-2px);
        }
        .print-btn {
            background-color: #95a5a6;
            color: white;
        }
        .print-btn:hover {
            background-color: #7f8c8d;
            transform: translateY(-2px);
        }
        .servants-table {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
            text-align: right;
        }
        thead th:first-child { border-radius: 8px 0 0 8px; }
        thead th:last-child { border-radius: 0 8px 8px 0; }
        th, td {
            padding: 15px 20px;
            border: none;
            vertical-align: middle;
            font-size: 1rem;
        }
        thead th {
            background-color: var(--main-color);
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        tbody tr {
            background-color: #ffffff;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        tbody tr:hover {
            background-color: #f0f8ff;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(52, 152, 219, 0.2);
        }
        .action-cell {
            white-space: nowrap;
            text-align: center;
        }
        .action-cell a, .action-cell button {
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 0 5px;
            border: none;
            cursor: pointer;
            font-family: 'Cairo', sans-serif;
            font-size: 0.95rem;
        }
        .profile-link {
            background-color: var(--main-color);
            color: white;
        }
        .profile-link:hover {
            background-color: var(--main-color-dark);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }
        .delete-btn {
            background-color: #e74c3c;
            color: white;
        }
        .delete-btn:hover {
            background-color: #c0392b;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }
        /* تنبيهات النظام */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .alert i {
            margin-left: 10px;
            font-size: 1.2rem;
        }
        .success-alert {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error-alert {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Media Queries - الاستجابة */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                padding: 20px 0;
            }
            .sidebar h2, .sidebar ul li a span {
                display: none;
            }
            .sidebar ul li a {
                justify-content: center;
                padding: 15px 0;
            }
            .sidebar ul li a .fas {
                margin: 0;
            }
            .main-content {
                margin-right: 80px;
                padding: 20px;
            }
            .top-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .search-container {
                max-width: 100%;
                order: 1;
            }
            .action-buttons {
                order: 2;
                margin-bottom: 20px;
            }
        }
        
        @media (max-width: 600px) {
            .action-buttons {
                flex-direction: column;
                gap: 10px;
            }
            .action-btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Print Styles - طباعة احترافية */
        @media print {
            body { background-color: #fff; }
            .sidebar, .top-bar, .action-buttons, .action-cell {
                display: none;
            }
            .main-content {
                margin-right: 0;
                padding: 0;
                width: 100%;
            }
            .servants-table {
                box-shadow: none;
                padding: 0;
            }
            h1 { 
                text-align: center !important; 
                padding-bottom: 20px;
                margin-bottom: 20px;
                font-size: 24pt;
            }
            h1::after { display: none; }
            table {
                border-collapse: collapse;
                border-spacing: 0;
            }
            th, td {
                border: 1px solid #000;
                padding: 12px;
                font-size: 11pt;
            }
            thead th {
                background-color: #ccc !important;
                -webkit-print-color-adjust: exact;
                color: #000;
            }
            tbody tr {
                box-shadow: none;
                background-color: #fff;
            }
        }
    </style>
    
    <script>
        // دالة تأكيد الحذف الآمن
        function confirmDelete(servantId, servantName) {
            if (confirm("هل أنت متأكد من حذف الخادم " + servantName + "؟ لا يمكن التراجع عن هذا الإجراء.")) {
                // إعادة التوجيه إلى نفس الصفحة مع معامل الحذف
                window.location.href = 'profile_list.php?delete_id=' + servantId;
            }
        }
    </script>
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
            <li><a href="activities.php"><i class="fas fa-calendar-alt"></i> <span>الأنشطة والفعاليات</span></a></li>
            <li><a href="profile_list.php" class="active"><i class="fas fa-user-friends"></i> <span>ملفات الخدام</span></a></li>
            <li><a href="full_report.php"><i class="fas fa-chart-line"></i> <span>التقرير الشامل</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1><i class="fas fa-users"></i> إدارة ملفات الخدام</h1>

        <?php echo $alert_message; // عرض رسائل التنبيه/النجاح ?>

        <div class="top-bar">
            <form action="" method="get" class="search-container">
                <input type="text" name="search" placeholder="ابحث عن خادم بالاسم..." value="<?php echo htmlspecialchars($search_term); ?>">
                <button type="submit"><i class="fas fa-search"></i> بحث</button>
            </form>
            <div class="action-buttons">
                <a href="add_servant.php" class="action-btn add-btn">
                    <i class="fas fa-plus-circle"></i> إضافة خادم جديد
                </a>
                <button class="action-btn print-btn" onclick="window.print()">
                    <i class="fas fa-print"></i> طباعة القائمة
                </button>
            </div>
        </div>

        <div class="servants-table">
            <table>
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>نوع الخدمة</th>
                        <th class="action-cell">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            // استخدام htmlspecialchars لمنع XSS
                            $servant_name = htmlspecialchars($row['name']);
                            $servant_id = htmlspecialchars($row['servant_id']);
                            
                            echo "<tr>";
                            echo "<td>" . $servant_name . "</td>";
                            echo "<td>" . htmlspecialchars($row['service_type']) . "</td>";
                            echo "<td class='action-cell'>
                                <a href='servant_profile.php?servant_id=" . $servant_id . "' class='profile-link'>
                                    <i class='fas fa-eye'></i> عرض الملف
                                </a>
                                <button type='button' class='delete-btn' onclick=\"confirmDelete(" . $servant_id . ", '" . addslashes($servant_name) . "')\">
                                    <i class='fas fa-trash-alt'></i> حذف
                                </button>
                            </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3' style='text-align: center; color: var(--text-light); padding: 30px;'>لا يوجد خدام مسجلين يطابقون معايير البحث.</td></tr>";
                    }
                    // إغلاق الاتصال
                    $conn->close();
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>