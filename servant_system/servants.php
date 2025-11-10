<?php
include 'db_connection.php';

$message = '';
$message_class = '';
$edit_servant_id = null;
$edit_servant_data = [];

// Handle POST requests for CRUD operations
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Add or Update Servant
    if (isset($_POST['add_servant']) || isset($_POST['update_servant'])) {
        $name = $_POST['name'];
        $birth_date = $_POST['birth_date'];
        $phone_number = $_POST['phone_number'];
        $notes = $_POST['notes'];
        $father_of_confession = $_POST['father_of_confession'];
        $job_in_service = $_POST['job_in_service']; 
        $department = $_POST['department'];      
        $email = $_POST['email'];
        $address = $_POST['address'];
        $gender = $_POST['gender'];

        if (isset($_POST['add_servant'])) {
            $sql = "INSERT INTO servants (name, birth_date, phone_number, notes, father_of_confession, job_in_service, department, email, address, gender) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssss", $name, $birth_date, $phone_number, $notes, $father_of_confession, $job_in_service, $department, $email, $address, $gender);
            if ($stmt->execute()) {
                $message = "تم إضافة الخادم بنجاح!";
                $message_class = "success";
            } else {
                $message = "خطأ في الإضافة: " . $stmt->error;
                $message_class = "error";
            }
            $stmt->close();
        } elseif (isset($_POST['update_servant'])) {
            $servant_id = $_POST['servant_id'];
            $sql = "UPDATE servants SET name = ?, birth_date = ?, phone_number = ?, notes = ?, father_of_confession = ?, job_in_service = ?, department = ?, email = ?, address = ?, gender = ? WHERE servant_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssssi", $name, $birth_date, $phone_number, $notes, $father_of_confession, $job_in_service, $department, $email, $address, $gender, $servant_id);
            if ($stmt->execute()) {
                $message = "تم تحديث بيانات الخادم بنجاح!";
                $message_class = "success";
            } else {
                $message = "خطأ في التحديث: " . $stmt->error;
                $message_class = "error";
            }
            $stmt->close();
        }
    }
}

// Handle GET requests (Edit and Delete)
if ($_SERVER["REQUEST_METHOD"] == "GET") {
    // Fetch data for editing
    if (isset($_GET['edit_id'])) {
        $edit_servant_id = $_GET['edit_id'];
        $sql = "SELECT * FROM servants WHERE servant_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $edit_servant_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $edit_servant_data = $result->fetch_assoc();
        }
        $stmt->close();
    }
    
    // Delete Servant
    if (isset($_GET['delete_id'])) {
        $servant_id = $_GET['delete_id'];
        if (!empty($servant_id)) {
            $sql = "DELETE FROM servants WHERE servant_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $servant_id);
            if ($stmt->execute()) {
                $message = "تم حذف الخادم بنجاح!";
                $message_class = "success";
            } else {
                $message = "خطأ في الحذف: " . $stmt->error;
                $message_class = "error";
            }
            $stmt->close();
            header("Location: servants.php?message=" . urlencode($message) . "&class=" . urlencode($message_class));
            exit();
        }
    }
}

// Fetch all servants to display in the table, with search filter
$search_query = isset($_GET['search']) ? $_GET['search'] : '';
$servants_sql = "SELECT * FROM servants WHERE name LIKE ? OR gender LIKE ? OR job_in_service LIKE ? OR department LIKE ? OR father_of_confession LIKE ? ORDER BY name ASC";
$stmt = $conn->prepare($servants_sql);
$search_param = "%" . $search_query . "%";
$stmt->bind_param("sssss", $search_param, $search_param, $search_param, $search_param, $search_param);
$stmt->execute();
$servants_result = $stmt->get_result();
$stmt->close();

// Check for messages after a redirect
if (isset($_GET['message']) && isset($_GET['class'])) {
    $message = urldecode($_GET['message']);
    $message_class = urldecode($_GET['class']);
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة بيانات الخدام</title>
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
        }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #2c3e50, #1a2a3a);
            color: #fff;
            padding: 20px;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.2);
            transition: width 0.3s ease;
        }

        .logo-text {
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
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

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

        .message {
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: bold;
            font-size: 1.1rem;
            animation: fadeIn 0.5s ease-in-out;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }
        
        .form-group label {
            display: block;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text-light);
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 1rem;
            background-color: #fafbfd;
            font-family: 'Cairo', sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: var(--main-color);
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
            outline: none;
            background-color: #fff;
        }
        
        .form-group select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23333' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: left 1rem center;
            background-size: 1rem;
            padding-left: 2rem;
            cursor: pointer;
        }

        .form-actions {
            text-align: center;
            margin-top: 30px;
            display: flex;
            justify-content: center;
            gap: 20px;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background-color: var(--main-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #45a049;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn-secondary:hover {
            background-color: #0b5ed7;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            transform: translateY(-2px);
        }

        .search-container {
            margin-bottom: 30px;
            position: relative;
        }
        
        .search-container input {
            width: 100%;
            padding: 14px 20px;
            padding-right: 50px;
            border: 1px solid var(--border-color);
            border-radius: 50px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-container input:focus {
            border-color: var(--main-color);
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
            outline: none;
        }

        .search-container .fas.fa-search {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            pointer-events: none;
        }

        .table-container {
            overflow-x: auto;
        }

        .servants-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }

        .servants-table th, .servants-table td {
            padding: 15px;
            text-align: center;
            background-color: var(--card-bg);
            border: none;
            font-weight: normal;
        }
        
        .servants-table thead th {
            background-color: var(--main-color);
            color: white;
            font-weight: bold;
        }
        .servants-table thead tr {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        .servants-table thead th:first-child { border-radius: 0 10px 10px 0; }
        .servants-table thead th:last-child { border-radius: 10px 0 0 10px; }

        .servants-table tbody td {
            font-size: 0.95rem;
            color: var(--text-dark);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .servants-table tbody tr {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        .servants-table tbody tr:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .btn-action {
            padding: 10px 15px;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-profile { background-color: #20c997; }
        .btn-profile:hover { background-color: #17a689; }
        
        .btn-print { background-color: #6c757d; }
        .btn-print:hover { background-color: #5a6268; }

        .btn-edit { background-color: var(--secondary-color); }
        .btn-edit:hover { background-color: #0b5ed7; }

        .btn-delete { background-color: #dc3545; }
        .btn-delete:hover { background-color: #c82333; }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(5px);
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease-out;
        }

        .modal-content {
            background-color: var(--card-bg);
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            box-shadow: var(--shadow);
            position: relative;
            animation: slideIn 0.4s ease-out;
            border: 1px solid var(--border-color);
        }

        .modal-content h3 {
            border-bottom: 2px solid var(--main-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
            font-size: 1.8rem;
            color: var(--text-dark);
            text-align: center;
        }
        
        .profile-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .profile-table td {
            padding: 12px;
            border: 1px solid #ddd;
            vertical-align: top;
            font-size: 1rem;
        }
        
        .profile-table td:first-child {
            background-color: var(--bg-color);
            font-weight: bold;
            color: var(--text-light);
            width: 40%;
            text-align: right;
        }
        
        .profile-table td:last-child {
            color: var(--text-dark);
            text-align: right;
        }

        .close-btn {
            color: var(--text-light);
            font-size: 28px;
            font-weight: bold;
            position: absolute;
            top: 15px;
            left: 25px;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-btn:hover,
        .close-btn:focus {
            color: #dc3545;
        }
        
        .profile-buttons {
            display: flex;
            justify-content: flex-start;
            gap: 15px;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Print-specific styles */
        @media print {
            body { background: none !important; }
            .sidebar, .header, .section-card h2, .form-card, .search-container, .servants-table, .modal-footer, .btn-print, .close-btn, .btn-edit, .btn-delete, .btn-profile, .form-actions {
                display: none !important;
            }
            .modal {
                display: flex !important;
                position: static !important;
                height: auto !important;
                width: 100% !important;
                background-color: #fff !important;
                backdrop-filter: none !important;
                box-shadow: none !important;
                padding: 0;
            }
            .modal-content {
                box-shadow: none !important;
                width: 100% !important;
                max-width: 100% !important;
                border: none !important;
                padding: 0;
            }
            .profile-table td {
                padding: 8px;
            }
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                padding: 20px 0;
            }
            .logo-text, .sidebar ul li a span {
                display: none;
            }
            .sidebar ul li a {
                justify-content: center;
                border-radius: 0;
                padding: 15px 0;
            }
            .sidebar ul li a .fas {
                margin: 0;
            }
            .main-content {
                margin-right: 80px;
            }
        }
        @media (max-width: 768px) {
            .container { flex-direction: column; }
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            }
            .main-content { margin-right: 0; }
            .sidebar ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 5px;
            }
            .sidebar ul li a {
                padding: 10px 15px;
                border-radius: 8px;
            }
            .sidebar ul li a.active {
                border-right: none;
            }
            .servants-table, .servants-table thead, .servants-table tbody, .servants-table th, .servants-table td, .servants-table tr {
                display: block;
                width: 100%;
            }
            .servants-table thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            .servants-table tr {
                margin-bottom: 20px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
                border-radius: 10px;
            }
            .servants-table td {
                border: none !important;
                position: relative;
                padding-right: 50%;
                text-align: right;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            .servants-table td:before {
                content: attr(data-label);
                position: absolute;
                right: 10px;
                font-weight: bold;
                color: var(--text-dark);
            }
            .servants-table tbody td:first-of-type { border-radius: 0 10px 0 0; }
            .servants-table tbody td:last-of-type { border-radius: 0 0 10px 0; }
            .form-row { grid-template-columns: 1fr; }
            .profile-table { font-size: 0.9rem; }
            .profile-table td {
                display: block;
                padding: 10px;
            }
            .profile-table td:first-child {
                text-align: right;
                width: 100%;
                background-color: var(--bg-color);
            }
            .profile-table td:last-child {
                text-align: right;
            }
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
            <li><a href="lessons_attendance.php"><i class="fas fa-chalkboard-teacher"></i> <span>حضور الدروس</span></a></li>
            <li><a href="tasks.php"><i class="fas fa-list-check"></i> <span>المهام</span></a></li>
            <li><a href="#"><i class="fas fa-chart-line"></i> <span>التقارير</span></a></li>
            <li><a href="servants.php" class="active"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>إدارة بيانات الخدام</h1>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_class; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="section-card">
            <h2><?php echo $edit_servant_id ? 'تعديل بيانات الخادم' : 'إضافة خادم جديد'; ?></h2>
            <form action="servants.php" method="POST">
                <?php if ($edit_servant_id): ?>
                    <input type="hidden" name="update_servant" value="1">
                    <input type="hidden" name="servant_id" value="<?php echo htmlspecialchars($edit_servant_id); ?>">
                <?php else: ?>
                    <input type="hidden" name="add_servant" value="1">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="name">الاسم بالكامل:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($edit_servant_data['name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($edit_servant_data['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone_number">رقم الهاتف:</label>
                        <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($edit_servant_data['phone_number'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="gender">النوع:</label>
                        <select id="gender" name="gender">
                            <option value="">-- اختر النوع --</option>
                            <option value="ذكر" <?php echo (isset($edit_servant_data['gender']) && $edit_servant_data['gender'] == 'ذكر') ? 'selected' : ''; ?>>ذكر</option>
                            <option value="أنثى" <?php echo (isset($edit_servant_data['gender']) && $edit_servant_data['gender'] == 'أنثى') ? 'selected' : ''; ?>>أنثى</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="birth_date">تاريخ الميلاد:</label>
                        <input type="date" id="birth_date" name="birth_date" value="<?php echo htmlspecialchars($edit_servant_data['birth_date'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="father_of_confession">أب الاعتراف:</label>
                        <input type="text" id="father_of_confession" name="father_of_confession" value="<?php echo htmlspecialchars($edit_servant_data['father_of_confession'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="job_in_service">مهمته بالخدمة:</label>
                        <input type="text" id="job_in_service" name="job_in_service" value="<?php echo htmlspecialchars($edit_servant_data['job_in_service'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="department">خادم بمرحلة:</label>
                        <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($edit_servant_data['department'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">العنوان:</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($edit_servant_data['address'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="notes">ملاحظات:</label>
                        <textarea id="notes" name="notes"><?php echo htmlspecialchars($edit_servant_data['notes'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-<?php echo $edit_servant_id ? 'save' : 'plus'; ?>"></i> <?php echo $edit_servant_id ? 'حفظ التعديل' : 'إضافة الخادم'; ?></button>
                    <?php if ($edit_servant_id): ?>
                        <a href="servants.php" class="btn btn-secondary"><i class="fas fa-times"></i> إلغاء</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="section-card">
            <h2>قائمة الخدام</h2>
            <div class="search-container">
                <form action="servants.php" method="GET">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="ابحث عن خادم بالاسم أو أب الاعتراف..." value="<?php echo htmlspecialchars($search_query); ?>">
                </form>
            </div>
            
            <div class="table-container">
                <table class="servants-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>النوع</th>
                            <th>تاريخ الميلاد</th>
                            <th>رقم الهاتف</th>
                            <th>أب الاعتراف</th>
                            <th>مهمته</th>
                            <th>العنوان</th>
                            <th>العمليات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($servants_result->num_rows > 0) {
                            $servants_array = [];
                            while($row = $servants_result->fetch_assoc()) {
                                $servants_array[] = $row;
                                echo "<tr>";
                                echo "<td>" . $row['servant_id'] . "</td>";
                                echo "<td data-label='الاسم'>" . htmlspecialchars($row['name']) . "</td>";
                                echo "<td data-label='النوع'>" . ($row['gender'] ? htmlspecialchars($row['gender']) : 'لا يوجد') . "</td>";
                                echo "<td data-label='تاريخ الميلاد'>" . ($row['birth_date'] ? htmlspecialchars($row['birth_date']) : 'لا يوجد') . "</td>";
                                echo "<td data-label='رقم الهاتف'>" . ($row['phone_number'] ? htmlspecialchars($row['phone_number']) : 'لا يوجد') . "</td>";
                                echo "<td data-label='أب الاعتراف'>" . ($row['father_of_confession'] ? htmlspecialchars($row['father_of_confession']) : 'لا يوجد') . "</td>";
                                echo "<td data-label='مهمته'>" . ($row['job_in_service'] ? htmlspecialchars($row['job_in_service']) : 'لا يوجد') . "</td>";
                                echo "<td data-label='العنوان'>" . ($row['address'] ? htmlspecialchars($row['address']) : 'لا يوجد') . "</td>";
                                echo "<td class='action-buttons'>";
                                echo "<button class='btn-action btn-profile' onclick='showProfile(" . htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') . ")'><i class='fas fa-id-card'></i> بروفايل</button>";
                                echo "<a href='servants.php?edit_id=" . $row['servant_id'] . "' class='btn-action btn-edit'><i class='fas fa-edit'></i> تعديل</a>";
                                echo "<a href='servants.php?delete_id=" . $row['servant_id'] . "' class='btn-action btn-delete' onclick='return confirm(\"هل أنت متأكد من حذف هذا الخادم؟\")'><i class='fas fa-trash-alt'></i> حذف</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='9' style='text-align: center;'>لا توجد بيانات خدام متاحة.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="profileModal" class="modal">
    <div class="modal-content">
        <h3 id="profileName"></h3>
        <table class="profile-table">
            <tr>
                <td>النوع:</td>
                <td id="profileGender"></td>
            </tr>
            <tr>
                <td>تاريخ الميلاد:</td>
                <td id="profileBirthDate"></td>
            </tr>
            <tr>
                <td>رقم الهاتف:</td>
                <td id="profilePhone"></td>
            </tr>
            <tr>
                <td>البريد الإلكتروني:</td>
                <td id="profileEmail"></td>
            </tr>
            <tr>
                <td>أب الاعتراف:</td>
                <td id="profileFather"></td>
            </tr>
            <tr>
                <td>مهمته بالخدمة:</td>
                <td id="profileJob"></td>
            </tr>
            <tr>
                <td>خادم بمرحلة:</td>
                <td id="profileDepartment"></td>
            </tr>
            <tr>
                <td>العنوان:</td>
                <td id="profileAddress"></td>
            </tr>
            <tr>
                <td>ملاحظات:</td>
                <td id="profileNotes"></td>
            </tr>
        </table>
        
        <div class="profile-buttons">
             <button class="btn-action btn-print" onclick="printProfile()"><i class="fas fa-print"></i> طباعة</button>
             <button class="btn-action btn-secondary" onclick="closeModal()"><i class="fas fa-times"></i> إغلاق</button>
        </div>
    </div>
</div>

<script>
    function showProfile(servant) {
        document.getElementById('profileName').innerText = "بيانات " + servant.name;
        document.getElementById('profileGender').innerText = servant.gender || 'لا يوجد';
        document.getElementById('profileBirthDate').innerText = servant.birth_date || 'لا يوجد';
        document.getElementById('profilePhone').innerText = servant.phone_number || 'لا يوجد';
        document.getElementById('profileEmail').innerText = servant.email || 'لا يوجد';
        document.getElementById('profileFather').innerText = servant.father_of_confession || 'لا يوجد';
        document.getElementById('profileJob').innerText = servant.job_in_service || 'لا يوجد';
        document.getElementById('profileDepartment').innerText = servant.department || 'لا يوجد';
        document.getElementById('profileAddress').innerText = servant.address || 'لا يوجد';
        document.getElementById('profileNotes').innerText = servant.notes || 'لا يوجد';
        document.getElementById('profileModal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('profileModal').style.display = 'none';
    }
    
    function printProfile() {
        const modalContent = document.getElementById('profileModal').innerHTML;
        const printWindow = window.open('', '', 'height=600,width=800');
        printWindow.document.write('<html><head><title>طباعة بروفايل</title>');
        printWindow.document.write('<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">');
        printWindow.document.write('<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">');
        printWindow.document.write('<style>@media print { body { font-family: \'Cairo\', sans-serif; direction: rtl; } .profile-table { width: 100%; border-collapse: collapse; } .profile-table td { padding: 12px; border: 1px solid #ddd; } .profile-table td:first-child { background-color: #f4f7f9; font-weight: bold; width: 40%; } h3 { text-align: center; color: #333; } .profile-buttons, .close-btn { display: none; } } </style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(modalContent);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
    }

    // Close the modal when clicking outside of it
    window.onclick = function(event) {
        const modal = document.getElementById('profileModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
</script>

</body>
</html>