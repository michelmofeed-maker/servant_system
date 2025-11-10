<?php
include 'db_connection.php';

$message = '';
$message_class = '';
$selected_date = isset($_POST['week_start_date']) ? $_POST['week_start_date'] : date('Y-m-d');

// Handle POST request to save preparation status
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_preparation'])) {
    $servants = $_POST['servants'];
    $week_start_date = $_POST['week_start_date'];

    $conn->begin_transaction();
    $all_success = true;

    // Delete existing records for the selected week to avoid duplicates
    $sql_delete = "DELETE FROM lesson_preparation WHERE week_start_date = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("s", $week_start_date);
    $stmt_delete->execute();
    $stmt_delete->close();

    $sql_insert = "INSERT INTO lesson_preparation (servant_id, week_start_date, is_prepared, notes) VALUES (?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);

    foreach ($servants as $servant_id => $data) {
        $is_prepared = $data['is_prepared'];
        $notes = $data['notes'];
        $stmt_insert->bind_param("isis", $servant_id, $week_start_date, $is_prepared, $notes);
        if (!$stmt_insert->execute()) {
            $all_success = false;
        }
    }

    if ($all_success) {
        $conn->commit();
        $message = "تم حفظ حالة التحضير بنجاح!";
        $message_class = "success";
    } else {
        $conn->rollback();
        $message = "حدث خطأ أثناء حفظ حالة التحضير.";
        $message_class = "error";
    }
    $stmt_insert->close();
}

// Fetch all servants
$servants_sql = "SELECT servant_id, name FROM servants ORDER BY name ASC";
$servants_result = $conn->query($servants_sql);

// Fetch existing preparation data for the selected week
$preparation_data = [];
$preparation_sql = "SELECT servant_id, is_prepared, notes FROM lesson_preparation WHERE week_start_date = ?";
$stmt_preparation = $conn->prepare($preparation_sql);
$stmt_preparation->bind_param("s", $selected_date);
$stmt_preparation->execute();
$preparation_result = $stmt_preparation->get_result();
while ($row = $preparation_result->fetch_assoc()) {
    $preparation_data[$row['servant_id']] = [
        'is_prepared' => $row['is_prepared'],
        'notes' => $row['notes']
    ];
}
$stmt_preparation->close();

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحضير الدروس</title>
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
            --success-color: #155724;
            --success-bg: #d4edda;
            --error-color: #721c24;
            --error-bg: #f8d7da;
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
        .message {
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: bold;
            font-size: 1.1rem;
            animation: fadeIn 0.5s ease-in-out;
        }
        .success { background-color: var(--success-bg); color: var(--success-color); border: 1px solid var(--success-color); }
        .error { background-color: var(--error-bg); color: var(--error-color); border: 1px solid var(--error-color); }
        .preparation-form { display: flex; flex-direction: column; gap: 20px; }
        .form-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }
        .date-selector, .filter-group, .search-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .date-selector label, .filter-group label, .search-group label { font-weight: bold; color: var(--text-dark); }
        .form-controls input, .form-controls select {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            font-family: 'Cairo', sans-serif;
            width: 150px;
        }
        .form-controls input[type="search"] {
            width: 200px;
        }
        .preparation-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
        .preparation-table th, .preparation-table td {
            padding: 15px;
            text-align: center;
            border: none;
        }
        .preparation-table thead th {
            background-color: var(--main-color);
            color: white;
            font-weight: bold;
            border-radius: 8px;
        }
        .preparation-table tbody tr {
            background-color: var(--card-bg);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .preparation-table tbody tr:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }
        .radio-group {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        .radio-group label {
            cursor: pointer;
            font-weight: bold;
            color: var(--text-dark);
        }
        .radio-group input[type="radio"] {
            transform: scale(1.2);
            cursor: pointer;
        }
        .preparation-table input[type="text"] {
            width: 90%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-family: 'Cairo', sans-serif;
        }
        .form-actions { text-align: center; margin-top: 30px; }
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
        .report-button-container { text-align: left; }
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
            .header { flex-direction: column; align-items: flex-start; }
            .form-controls { flex-direction: column; align-items: stretch; }
            .form-controls input, .form-controls select { width: 100%; }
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
            <li><a href="lessons_preparation.php" class="active"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
            <li><a href="lessons_preparation_report.php"><i class="fas fa-chart-line"></i> <span>تقارير الدروس</span></a></li>
            <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>تسجيل تحضير الدروس</h1>
            <div class="report-button-container">
                <a href="lessons_preparation_report.php" class="btn btn-secondary"><i class="fas fa-chart-bar"></i> تقرير تحضير الدروس</a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_class; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="section-card">
            <h2>تسجيل حالة التحضير</h2>
            <form id="preparation-form" class="preparation-form" action="lessons_preparation.php" method="POST">
                <input type="hidden" name="save_preparation" value="1">
                <div class="form-controls">
                    <div class="date-selector">
                        <label for="week_start_date">تاريخ الأسبوع:</label>
                        <input type="date" id="week_start_date" name="week_start_date" value="<?php echo htmlspecialchars($selected_date); ?>" required onchange="this.form.submit()">
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_status">فلتر الحالة:</label>
                        <select id="filter_status" onchange="filterTable()">
                            <option value="all">الكل</option>
                            <option value="prepared">تم التحضير</option>
                            <option value="not-prepared">لم يتم التحضير</option>
                        </select>
                    </div>

                    <div class="search-group">
                        <label for="search_name">بحث بالاسم:</label>
                        <input type="search" id="search_name" onkeyup="searchTable()" placeholder="اكتب اسم الخادم...">
                    </div>
                </div>
                
                <div class="table-container">
                    <table class="preparation-table">
                        <thead>
                            <tr>
                                <th>مسلسل</th>
                                <th>اسم الخادم</th>
                                <th>تم التحضير</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody id="preparation-table-body">
                            <?php if ($servants_result->num_rows > 0): ?>
                                <?php $counter = 1; while($row = $servants_result->fetch_assoc()): 
                                    $servant_id = $row['servant_id'];
                                    $is_prepared = isset($preparation_data[$servant_id]['is_prepared']) ? $preparation_data[$servant_id]['is_prepared'] : 0;
                                    $notes = isset($preparation_data[$servant_id]['notes']) ? $preparation_data[$servant_id]['notes'] : '';
                                ?>
                                    <tr data-prepared-status="<?php echo $is_prepared; ?>">
                                        <td><?php echo $counter++; ?></td>
                                        <td class="servant-name"><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td>
                                            <div class="radio-group">
                                                <input type="radio" id="prepared_yes_<?php echo $servant_id; ?>" name="servants[<?php echo $servant_id; ?>][is_prepared]" value="1" <?php echo ($is_prepared == 1) ? 'checked' : ''; ?>>
                                                <label for="prepared_yes_<?php echo $servant_id; ?>">نعم</label>

                                                <input type="radio" id="prepared_no_<?php echo $servant_id; ?>" name="servants[<?php echo $servant_id; ?>][is_prepared]" value="0" <?php echo ($is_prepared == 0) ? 'checked' : ''; ?>>
                                                <label for="prepared_no_<?php echo $servant_id; ?>">لا</label>
                                            </div>
                                        </td>
                                        <td><input type="text" name="servants[<?php echo $servant_id; ?>][notes]" value="<?php echo htmlspecialchars($notes); ?>"></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4">لا توجد بيانات خدام متاحة لتسجيل التحضير.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> حفظ حالة التحضير</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function filterTable() {
        var status = document.getElementById('filter_status').value;
        var rows = document.getElementById('preparation-table-body').getElementsByTagName('tr');

        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var preparedStatus = row.getAttribute('data-prepared-status');

            if (status === 'all') {
                row.style.display = '';
            } else if (status === 'prepared' && preparedStatus === '1') {
                row.style.display = '';
            } else if (status === 'not-prepared' && preparedStatus === '0') {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    }

    function searchTable() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("search_name");
        filter = input.value.toUpperCase();
        table = document.getElementById("preparation-table-body");
        tr = table.getElementsByTagName("tr");

        for (i = 0; i < tr.length; i++) {
            td = tr[i].getElementsByClassName("servant-name")[0];
            if (td) {
                txtValue = td.textContent || td.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    }

    // Call filterTable on page load to apply the initial filter (if any)
    window.onload = function() {
        filterTable();
    };
</script>

</body>
</html>