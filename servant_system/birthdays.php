<?php
include 'db_connection.php';

// Fetch all servants with their birthdays
$servants_sql = "
    SELECT 
        servant_id,
        name,
        birth_date
    FROM servants
    ORDER BY name ASC
";
$servants_result = $conn->query($servants_sql);

// Array to hold servant data with calculated birthday info
$servant_data = [];
$upcoming_birthdays = [];
$today = date('m-d');
$current_year = date('Y');

if ($servants_result->num_rows > 0) {
    while ($row = $servants_result->fetch_assoc()) {
        $servant_id = $row['servant_id'];
        $birth_date = $row['birth_date'];

        // Get month and day from birth date
        $birth_month_day = date('m-d', strtotime($birth_date));

        // Calculate the next birthday date
        $next_birthday_year = $current_year;
        if ($birth_month_day < $today) {
            $next_birthday_year++;
        }
        $next_birthday_date = date($next_birthday_year . '-' . $birth_month_day);
        
        $now = new DateTime();
        $next_birthday_datetime = new DateTime($next_birthday_date);
        
        $days_until_birthday = $now->diff($next_birthday_datetime)->days;
        $day_of_week = date('l', strtotime($next_birthday_date));
        
        // Convert English day name to Arabic
        $arabic_days = [
            'Saturday' => 'السبت',
            'Sunday' => 'الأحد',
            'Monday' => 'الإثنين',
            'Tuesday' => 'الثلاثاء',
            'Wednesday' => 'الأربعاء',
            'Thursday' => 'الخميس',
            'Friday' => 'الجمعة'
        ];
        $arabic_day_of_week = $arabic_days[$day_of_week];

        // Add servant data to the main array
        $servant_data[] = [
            'id' => $servant_id,
            'name' => $row['name'],
            'birth_date' => $birth_date,
            'next_birthday' => $next_birthday_date,
            'days_until_birthday' => $days_until_birthday,
            'day_of_week' => $arabic_day_of_week,
            'is_upcoming' => ($days_until_birthday <= 30) // Check if within the next 30 days
        ];
    }
}
$conn->close();

// Sort the data to show upcoming birthdays first and then by name
usort($servant_data, function($a, $b) {
    if ($a['is_upcoming'] && !$b['is_upcoming']) {
        return -1;
    }
    if (!$a['is_upcoming'] && $b['is_upcoming']) {
        return 1;
    }
    return $a['days_until_birthday'] <=> $b['days_until_birthday'];
});

?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>أعياد الميلاد</title>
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
            --birthday-card-bg: #ffeded; /* Light red for birthday highlight */
            --birthday-border: #ff6347; /* Tomato */
            --birthday-shadow: 0 8px 25px rgba(255, 99, 71, 0.2);
        }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: rtl;
            margin: 0;
            line-height: 1.6;
        }
        .container { display: flex; min-height: 100vh; }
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
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        .header h1 {
            font-size: 2.8rem;
            color: var(--text-dark);
            position: relative;
            display: inline-block;
            padding-bottom: 10px;
        }
        .header h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 100%;
            height: 4px;
            background-color: var(--main-color);
            border-radius: 5px;
        }
        .birthday-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }
        .birthday-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .birthday-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .birthday-card.upcoming {
            background-color: var(--birthday-card-bg);
            border: 2px solid var(--birthday-border);
            box-shadow: var(--birthday-shadow);
            animation: pulse 1.5s infinite;
        }
        .birthday-card .icon {
            font-size: 3.5rem;
            color: var(--main-color);
            margin-bottom: 15px;
        }
        .birthday-card.upcoming .icon {
            color: var(--birthday-border);
            animation: bounce 0.8s infinite;
        }
        .birthday-card h3 {
            font-size: 1.8rem;
            margin: 0 0 10px;
            color: var(--text-dark);
        }
        .birthday-card p {
            font-size: 1.1rem;
            margin: 0;
            color: var(--text-light);
        }
        .countdown {
            margin-top: 15px;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--secondary-color);
            padding: 10px;
            background-color: #eaf5ff;
            border-radius: 8px;
        }
        .birthday-card.upcoming .countdown {
            color: var(--birthday-border);
            background-color: #ffebf0;
        }

        /* Dropdown styling */
        .birthday-dropdown-container {
            text-align: center;
            margin-bottom: 30px;
        }
        .birthday-dropdown-container label {
            font-size: 1.2rem;
            color: var(--text-dark);
            font-weight: bold;
            margin-left: 10px;
        }
        .birthday-dropdown {
            width: 100%;
            max-width: 500px;
            padding: 12px 20px;
            font-size: 1.1rem;
            border-radius: 8px;
            border: 2px solid var(--border-color);
            background-color: var(--card-bg);
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: url('data:image/svg+xml;charset=UTF-8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%23666" width="24" height="24"><path d="M7 10l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: left 15px center;
            cursor: pointer;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .birthday-dropdown:hover {
            border-color: var(--main-color);
        }
        .birthday-dropdown:focus {
            outline: none;
            border-color: var(--main-color);
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.2);
        }
        .birthday-dropdown option {
            padding: 10px;
        }

        /* Animations */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        /* Responsive design */
        @media (max-width: 992px) {
            .sidebar { width: 80px; padding: 20px 0; }
            .sidebar .logo-text, .sidebar ul li a span { display: none; }
            .sidebar ul li a { justify-content: center; padding: 15px 0; }
            .sidebar ul li a .fas { margin: 0; }
            .main-content { margin-right: 80px; }
        }
        @media (max-width: 768px) {
            .container { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: relative; box-shadow: none; }
            .main-content { margin-right: 0; padding: 20px; }
            .sidebar ul { display: flex; flex-wrap: wrap; justify-content: center; gap: 5px; }
            .sidebar ul li a { padding: 10px 15px; border-radius: 8px; }
            .birthday-dropdown { max-width: 100%; }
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
            <li><a href="lessons_preparation.php"><i class="fas fa-book-open"></i> <span>تحضير الدروس</span></a></li>
            <li><a href="lessons_preparation_report.php"><i class="fas fa-chart-line"></i> <span>تقارير الدروس</span></a></li>
            <li><a href="birthdays.php" class="active"><i class="fas fa-birthday-cake"></i> <span>أعياد الميلاد</span></a></li>
            <li><a href="servants.php"><i class="fas fa-user-friends"></i> <span>بيانات الخدام</span></a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>🎉 أعياد ميلاد الخدام 🎉</h1>
        </div>
        
        <div class="birthday-dropdown-container">
            <label for="birthday-list">أعياد الميلاد القادمة:</label>
            <select id="birthday-list" class="birthday-dropdown">
                <?php if (!empty($servant_data)): ?>
                    <option value="" disabled selected>اختر خادمًا لعرض تفاصيل عيد ميلاده...</option>
                    <?php foreach ($servant_data as $servant): ?>
                        <option value="<?php echo htmlspecialchars($servant['id']); ?>">
                            <?php 
                                echo htmlspecialchars($servant['name']) . 
                                     " - متبقي " . htmlspecialchars($servant['days_until_birthday']) . " يوم" .
                                     " (يوافق يوم " . htmlspecialchars($servant['day_of_week']) . ")";
                            ?>
                        </option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="">لا توجد بيانات خدام متاحة.</option>
                <?php endif; ?>
            </select>
        </div>

        <div class="birthday-grid">
            <?php if (!empty($servant_data)): ?>
                <?php foreach ($servant_data as $servant): ?>
                    <div class="birthday-card <?php echo $servant['is_upcoming'] ? 'upcoming' : ''; ?>">
                        <i class="fas fa-birthday-cake icon"></i>
                        <h3><?php echo htmlspecialchars($servant['name']); ?></h3>
                        <p>تاريخ الميلاد: <?php echo htmlspecialchars($servant['birth_date']); ?></p>
                        <?php if ($servant['is_upcoming']): ?>
                            <p class="countdown">
                                <?php
                                if ($servant['days_until_birthday'] == 0) {
                                    echo "اليوم هو عيد ميلاده! 🎉 عيد ميلاد سعيد!";
                                } else {
                                    echo "متبقي " . htmlspecialchars($servant['days_until_birthday']) . " يوم";
                                }
                                ?>
                            </p>
                            <p class="day-of-week-info">يوافق يوم: <strong><?php echo htmlspecialchars($servant['day_of_week']); ?></strong></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>لا توجد بيانات خدام متاحة لعرض أعياد الميلاد.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>