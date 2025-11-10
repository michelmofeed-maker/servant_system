<?php
include 'db_connection.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $service_type = $conn->real_escape_string($_POST['service_type']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $email = $conn->real_escape_string($_POST['email']);
    $address = $conn->real_escape_string($_POST['address']);
    
    // Check if the name and service type are provided
    if (empty($name) || empty($service_type)) {
        $message = '<div class="alert alert-danger">الاسم ونوع الخدمة مطلوبان.</div>';
    } else {
        $sql = "INSERT INTO servants (name, service_type, phone, email, address) VALUES ('$name', '$service_type', '$phone', '$email', '$address')";
        
        if ($conn->query($sql) === TRUE) {
            $message = '<div class="alert alert-success">تم إضافة الخادم بنجاح!</div>';
        } else {
            $message = '<div class="alert alert-danger">خطأ: ' . $sql . '<br>' . $conn->error . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة خادم جديد</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #f0f2f5;
            --main-color: #4CAF50;
            --text-dark: #2c3e50;
            --card-bg: #ffffff;
            --border-color: #e0e6ed;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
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
            transition: width 0.3s ease;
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
            font-size: 2.5rem;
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
            width: 80px;
            height: 4px;
            background-color: var(--main-color);
            border-radius: 5px;
        }
        .form-container {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            max-width: 600px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            box-sizing: border-box;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .submit-btn {
            display: block;
            width: 100%;
            padding: 15px;
            background-color: var(--main-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-family: 'Cairo', sans-serif;
        }
        .submit-btn:hover {
            background-color: #388E3C;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            <li><a href="activities.php"><i class="fas fa-calendar-alt"></i> <span>الأنشطة والفعاليات</span></a></li>
            <li><a href="profile_list.php" class="active"><i class="fas fa-user-friends"></i> <span>ملفات الخدام</span></a></li>
            <li><a href="full_report.php"><i class="fas fa-chart-line"></i> <span>التقرير الشامل</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1><i class="fas fa-user-plus"></i> إضافة خادم جديد</h1>
        
        <?php echo $message; ?>

        <div class="form-container">
            <form action="add_servant.php" method="POST">
                <div class="form-group">
                    <label for="name">اسم الخادم</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="service_type">نوع الخدمة</label>
                    <input type="text" id="service_type" name="service_type" required>
                </div>
                <div class="form-group">
                    <label for="phone">رقم الهاتف</label>
                    <input type="tel" id="phone" name="phone">
                </div>
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email">
                </div>
                <div class="form-group">
                    <label for="address">العنوان</label>
                    <textarea id="address" name="address"></textarea>
                </div>
                <button type="submit" class="submit-btn">
                    <i class="fas fa-save"></i> حفظ الخادم
                </button>
            </form>
        </div>
    </div>
</div>

</body>
</html>