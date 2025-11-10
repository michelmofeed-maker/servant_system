<?php
// ملف: servant_profile.php - الواجهة الأمامية (النسخة النهائية)
// هذا الملف يقوم بعرض البيانات المجمعة من AJAX

// 1. تضمين اتصال قاعدة البيانات
include 'db_connection.php'; 

// 2. استقبال معرف الخادم والتحقق منه بأمان
$servant_id = filter_var($_GET['servant_id'] ?? null, FILTER_VALIDATE_INT);

if (!$servant_id) {
    // يمكن هنا التوجيه إلى صفحة خطأ أو قائمة الخدام
    die("Servant ID is not specified or invalid.");
}

// 3. جلب اسم الخادم باستخدام الاستعلامات المُجهزة (الأمان أولاً)
$sql_name = "SELECT name FROM servants WHERE servant_id = ?";
$stmt = $conn->prepare($sql_name);

$servant_name = 'غير معروف';

if ($stmt) {
    $stmt->bind_param("i", $servant_id);
    if ($stmt->execute()) {
        $result_name = $stmt->get_result();
        $row = $result_name->fetch_assoc();
        // تأمين مخرج البيانات
        $servant_name = htmlspecialchars($row['name'] ?? 'غير معروف');
    }
    $stmt->close();
}
// الاتصال $conn يظل مفتوحاً ليتم إغلاقه لاحقاً
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ملف الخادم: <?php echo $servant_name; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script> 
    
    <style>
        /* التنظيم الأساسي والتخطيط */
        :root {
            --sidebar-width: 250px;
            --main-color: #3498db; /* أزرق سماوي */
            --dark-color: #2c3e50; /* كحلي */
            --light-bg: #ecf0f1; /* رمادي فاتح */
            --success-color: #2ecc71; /* أخضر */
            --danger-color: #e74c3c; /* أحمر */
            --warning-color: #f39c12; /* برتقالي */
            --mid-performance-color: #f39c12; /* برتقالي */
        }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--light-bg);
            direction: rtl;
            margin: 0;
            padding: 0;
            display: flex; 
            min-height: 100vh;
        }

        /* الشريط الجانبي - Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--dark-color);
            color: #fff;
            padding: 20px 0;
            position: fixed; 
            top: 0;
            right: 0;
            height: 100%;
            box-shadow: 2px 0 5px rgba(0,0,0,0.2);
            overflow-y: auto; 
            z-index: 1000;
        }
        .sidebar-header {
            text-align: center;
            padding: 0 20px 20px;
            border-bottom: 1px solid #34495e;
            margin-bottom: 20px;
        }
        .sidebar-header h2 {
            margin: 0;
            font-size: 1.4rem;
            color: var(--main-color);
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu a {
            display: block;
            padding: 15px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: background-color 0.3s, color 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: #34495e;
            color: #fff;
            border-left: 3px solid var(--main-color);
        }
        .sidebar-menu i {
            margin-left: 10px;
            width: 20px; 
        }

        /* المحتوى الرئيسي - Main Content */
        .main-content {
            margin-right: var(--sidebar-width); 
            flex-grow: 1;
            padding: 20px;
        }
        .container {
            max-width: 100%;
            margin: 20px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 6px 30px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: right;
            color: var(--dark-color);
            border-bottom: 2px solid var(--main-color);
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-size: 2rem;
        }

        /* تصفية البيانات (الفلترة) */
        .filter-container {
            display: flex;
            justify-content: flex-start; 
            align-items: center;
            margin-bottom: 30px;
            gap: 20px;
            padding: 15px;
            background-color: var(--light-bg);
            border-radius: 8px;
        }
        .filter-container label {
            font-weight: bold;
            color: var(--dark-color);
            font-size: 1.1rem;
        }
        .filter-container input[type="date"] {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: border-color 0.3s;
        }
        .filter-container input[type="date"]:focus {
            border-color: var(--main-color);
            outline: none;
        }

        /* ** تنسيقات KPIs ** (مع أنيميشن مبهر) */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .kpi-summary-container {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 40px;
            flex-wrap: wrap; 
        }

        .kpi-card {
            flex: 1;
            min-width: 180px; /* تم تصغيرها قليلاً لاستيعاب 5 بطاقات */
            background-color: var(--dark-color);
            color: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
            text-align: right;
            transition: transform 0.3s, box-shadow 0.3s;
            /* إضافة أنيميشن احترافي */
            animation: slideInUp 0.6s ease-out both; 
        }

        /* تأخير ظهور البطاقات لتأثير متتابع */
        .kpi-card:nth-child(1) { animation-delay: 0.1s; }
        .kpi-card:nth-child(2) { animation-delay: 0.2s; }
        .kpi-card:nth-child(3) { animation-delay: 0.3s; }
        .kpi-card:nth-child(4) { animation-delay: 0.4s; }
        .kpi-card:nth-child(5) { animation-delay: 0.5s; } /* لبطاقة الافتقاد الجديدة */

        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0,0,0,0.2);
        }

        .kpi-card i {
            font-size: 2.5rem;
            float: left;
            color: var(--main-color);
            margin-top: 5px;
        }

        .kpi-card h3 {
            margin-top: 0;
            font-size: 1.2rem;
            font-weight: 400;
            color: #bdc3c7;
        }

        .kpi-value {
            font-size: 2.8rem;
            font-weight: 700;
            margin: 5px 0;
        }

        .kpi-rate {
            display: block;
            font-size: 1rem;
        }

        /* لتنسيق الألوان بناءً على الأداء */
        .kpi-rate.low-performance {
            color: var(--danger-color);
        }
        .kpi-rate.mid-performance {
            color: var(--mid-performance-color);
        }
        .kpi-rate.high-performance {
            color: var(--success-color);
        }
        /* نهاية تنسيقات KPIs */

        /* بطاقات الأقسام والرسوم البيانية */
        .section-card {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }
        .section-card h2 {
            color: var(--main-color);
            display: flex;
            align-items: center;
            font-size: 1.6rem;
            margin-bottom: 20px;
        }
        .section-card h2 i {
            margin-left: 10px;
            color: var(--dark-color);
        }
        
        /* حاوية الرسم البياني */
        .chart-container {
            padding: 20px;
            background: #fdfdfd;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px; /* فاصل بين الرسم البياني والجدول التفصيلي */
            max-width: 600px; /* تحديد عرض معقول للرسوم الدائرية */
            margin-right: auto; /* توسيط الرسم البياني ضمن القسم */
            margin-left: auto;
        }


        /* الجداول والشارات */
        .data-table {
            width: 100%;
            border-collapse: separate; 
            border-spacing: 0;
            margin-top: 15px;
            border-radius: 8px;
            overflow: hidden; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .data-table th, .data-table td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }
        .data-table th {
            background-color: var(--main-color);
            color: white;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: bold;
            color: white;
            min-width: 80px;
            display: inline-block;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status-present, .status-completed, .status-prepared, .status-visited { background-color: var(--success-color); }
        .status-absent, .status-not-prepared, .status-not-visited { background-color: var(--danger-color); }
        .status-pending { background-color: var(--warning-color); }


        /* الاستجابة (Media Queries) */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px; 
            }
            .sidebar-header h2, .sidebar-menu span {
                display: none; 
            }
            .sidebar-menu a {
                text-align: center;
                padding: 15px 0;
            }
            .sidebar-menu i {
                margin: 0;
            }
            .main-content {
                margin-right: 80px;
            }
            .kpi-summary-container {
                justify-content: center;
            }
            .kpi-card {
                flex: 1 1 45%; 
            }
        }
        @media (max-width: 600px) {
            .kpi-card {
                flex: 1 1 100%; 
            }
            .filter-container {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-user-shield"></i> ملف الخادم</h2>
    </div>
    <ul class="sidebar-menu">
        <li><a href="#kpi-summary" class="active"><i class="fas fa-tachometer-alt fa-fw"></i> <span>الملخص العام</span></a></li>
        <li><a href="#mass-attendance-section"><i class="fas fa-church fa-fw"></i> <span>حضور القداس</span></a></li>
        <li><a href="#service-attendance-section"><i class="fas fa-chalkboard-teacher fa-fw"></i> <span>حضور الخدمة</span></a></li>
        <li><a href="#tasks-section"><i class="fas fa-list-check fa-fw"></i> <span>المهام الموكلة</span></a></li>
        <li><a href="#lessons-section"><i class="fas fa-book-open fa-fw"></i> <span>تحضير الدروس</span></a></li>
        <li><a href="#visitation-section"><i class="fas fa-handshake fa-fw"></i> <span>سجل الافتقاد</span></a></li>
    </ul>
</aside>

<div class="main-content">
    <div class="container">
        <h1>ملف الخادم: <?php echo $servant_name; ?></h1>

        <div class="filter-container">
            <label for="start_date">من تاريخ:</label>
            <input type="date" id="start_date">
            <label for="end_date">إلى تاريخ:</label>
            <input type="date" id="end_date">
        </div>
        
        <div class="kpi-summary-container" id="kpi-summary">
            <div class="kpi-card" id="kpi-mass">
                <i class="fas fa-church"></i>
                <h3>حضور القداس</h3>
                <p class="kpi-value">--</p>
                <span class="kpi-rate">--</span>
            </div>
            <div class="kpi-card" id="kpi-service">
                <i class="fas fa-chalkboard-teacher"></i>
                <h3>حضور الخدمة</h3>
                <p class="kpi-value">--</p>
                <span class="kpi-rate">--</span>
            </div>
            <div class="kpi-card" id="kpi-tasks">
                <i class="fas fa-list-check"></i>
                <h3>المهام المكتملة</h3>
                <p class="kpi-value">--</p>
                <span class="kpi-rate">--</span>
            </div>
            <div class="kpi-card" id="kpi-lessons">
                <i class="fas fa-book-open"></i>
                <h3>تحضير الدروس</h3>
                <p class="kpi-value">--</p>
                <span class="kpi-rate">--</span>
            </div>
            <div class="kpi-card" id="kpi-visitation">
                <i class="fas fa-handshake"></i>
                <h3>الافتقاد المنجز</h3>
                <p class="kpi-value">--</p>
                <span class="kpi-rate">--</span>
            </div>
        </div>
        
        <div class="section-card" id="mass-attendance-section">
            <h2><i class="fas fa-church"></i> حضور القداس</h2>
            <div class="chart-container">
                <canvas id="mass-attendance-chart"></canvas>
            </div>
            <div id="mass-attendance-data">
                <p style="text-align: center; color: var(--main-color); padding: 20px;"><i class="fas fa-spinner fa-spin"></i> جارٍ تحميل البيانات...</p>
            </div>
        </div>

        <div class="section-card" id="service-attendance-section">
            <h2><i class="fas fa-chalkboard-teacher"></i> حضور الخدمة</h2>
            <div class="chart-container">
                <canvas id="service-attendance-chart"></canvas>
            </div>
            <div id="service-attendance-data">
                <p style="text-align: center; color: var(--main-color); padding: 20px;"><i class="fas fa-spinner fa-spin"></i> جارٍ تحميل البيانات...</p>
            </div>
        </div>

        <div class="section-card" id="tasks-section">
            <h2><i class="fas fa-list-check"></i> المهام الموكلة</h2>
            <div class="chart-container">
                <canvas id="tasks-chart"></canvas>
            </div>
            <div id="tasks-data">
                <p style="text-align: center; color: var(--main-color); padding: 20px;"><i class="fas fa-spinner fa-spin"></i> جارٍ تحميل البيانات...</p>
            </div>
        </div>

        <div class="section-card" id="lessons-section">
            <h2><i class="fas fa-book-open"></i> تحضير الدروس</h2>
            <div class="chart-container">
                <canvas id="lessons-chart"></canvas>
            </div>
            <div id="lessons-data">
                <p style="text-align: center; color: var(--main-color); padding: 20px;"><i class="fas fa-spinner fa-spin"></i> جارٍ تحميل البيانات...</p>
            </div>
        </div>

        <div class="section-card" id="visitation-section">
            <h2><i class="fas fa-handshake"></i> سجل الافتقاد</h2>
            <div class="chart-container">
                <canvas id="visitation-chart"></canvas>
            </div>
            <div id="visitation-data">
                <p style="text-align: center; color: var(--main-color); padding: 20px;"><i class="fas fa-spinner fa-spin"></i> جارٍ تحميل البيانات...</p>
            </div>
        </div>

    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

<script>
    const servantId = <?php echo json_encode($servant_id); ?>;

    // متغيّرات لتخزين كائنات Chart لمنع تكرار الرسم
    let massChart, serviceChart, tasksChart, lessonsChart, visitationChart;

    /**
     * دالة مساعدة لإنشاء رسم بياني دائري للحضور/الإنجاز
     */
    function createDoughnutChart(chartId, label, presentCount, totalCount, highColor, lowColor) {
        // تدمير الرسم البياني القديم إذا وُجد لتجنب تراكم الرسوم
        if (window[chartId]) window[chartId].destroy();

        const absentCount = totalCount - presentCount;
        const ctx = document.getElementById(chartId).getContext('2d');
        const percentage = totalCount > 0 ? Math.round((presentCount / totalCount) * 100) : 0;
        
        window[chartId] = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [label, 'غير مُنجز'],
                datasets: [{
                    data: [presentCount, absentCount],
                    backgroundColor: [highColor, lowColor],
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                aspectRatio: 2, 
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { family: 'Cairo' }
                        }
                    },
                    title: {
                        display: true,
                        text: `إجمالي: ${totalCount} | نسبة: ${percentage}%`,
                        font: { size: 16, family: 'Cairo' },
                        color: getComputedStyle(document.documentElement).getPropertyValue('--dark-color').trim()
                    },
                    tooltip: {
                        rtl: true,
                        titleFont: { family: 'Cairo' },
                        bodyFont: { family: 'Cairo' },
                    }
                }
            }
        });
        return window[chartId];
    }

    /**
     * حساب مؤشرات الأداء الرئيسية (KPIs)
     */
    function calculateKpi(dataArray, presentKey) {
        const total = dataArray.length;
        if (total === 0) return { count: 0, total: 0, rate: '—', rateClass: '' };
        
        const presentCount = dataArray.filter(item => {
            if (presentKey === 'is_present' || presentKey === 'is_prepared' || presentKey === 'is_visited') {
                return item[presentKey] == 1;
            }
            if (presentKey === 'status') {
                return item[presentKey] === 'completed';
            }
            return false;
        }).length;

        const percentage = Math.round((presentCount / total) * 100);
        
        // منطق تطبيق الألوان
        let rateClass = 'high-performance'; // > 80%
        if (percentage < 50) {
            rateClass = 'low-performance';
        } else if (percentage < 80) {
            rateClass = 'mid-performance';
        }
        
        return { 
            count: presentCount, 
            total: total, 
            rate: `${percentage}%`, 
            rateClass: rateClass 
        };
    }

    /**
     * الوظيفة المسؤولة عن جلب وعرض البيانات المحدثة
     */
    function fetchData(startDate, endDate) {

        // 1. عرض حالة التحميل (Loading State)
        const loadingHtml = '<p style="text-align: center; color: var(--main-color); padding: 20px;"><i class="fas fa-spinner fa-spin"></i> جارٍ تحميل البيانات...</p>';
        $('.section-card div[id$="-data"]').html(loadingHtml);
        
        $('.kpi-summary-container .kpi-value').text('...');
        $('.kpi-summary-container .kpi-rate').text('جاري الحساب...').removeClass('low-performance mid-performance high-performance');


        $.ajax({
            url: 'fetch_profile_data.php', 
            type: 'GET',
            dataType: 'json', 
            data: {
                servant_id: servantId,
                start_date: startDate,
                end_date: endDate
            },
            success: function(response) {
                const data = response;

                // 2. التحقق من وجود خطأ في الخادم
                if (data.error) {
                    const errorHtml = '<p style="text-align: center; color: var(--danger-color); padding: 20px;">مشكلة في جلب البيانات: ' + data.error + '</p>';
                    $('.section-card div[id$="-data"]').html(errorHtml);
                    console.error("Server Error:", data.error);
                    
                    $('.kpi-summary-container .kpi-value').text('!');
                    $('.kpi-summary-container .kpi-rate').text('خطأ').addClass('low-performance');
                    return;
                }

                // 3. حساب وتعبئة مؤشرات الأداء (KPIs)
                const massKpi = calculateKpi(data.mass_attendance || [], 'is_present');
                const serviceKpi = calculateKpi(data.service_attendance || [], 'is_present');
                const tasksKpi = calculateKpi(data.tasks || [], 'status'); 
                const lessonsKpi = calculateKpi(data.lessons || [], 'is_prepared');
                const visitationKpi = calculateKpi(data.visitations || [], 'is_visited');

                const successColor = getComputedStyle(document.documentElement).getPropertyValue('--success-color').trim();
                const dangerColor = getComputedStyle(document.documentElement).getPropertyValue('--danger-color').trim();
                
                // تحديث بطاقات KPIs
                $('#kpi-mass .kpi-value').text(massKpi.count);
                $('#kpi-mass .kpi-rate').text(massKpi.rate + ` من أصل ${massKpi.total} قداس`).removeClass('low-performance mid-performance high-performance').addClass(massKpi.rateClass);

                $('#kpi-service .kpi-value').text(serviceKpi.count);
                $('#kpi-service .kpi-rate').text(serviceKpi.rate + ` من أصل ${serviceKpi.total} خدمة`).removeClass('low-performance mid-performance high-performance').addClass(serviceKpi.rateClass);

                $('#kpi-tasks .kpi-value').text(tasksKpi.count);
                $('#kpi-tasks .kpi-rate').text(tasksKpi.rate + ` من أصل ${tasksKpi.total} مهمة`).removeClass('low-performance mid-performance high-performance').addClass(tasksKpi.rateClass);

                $('#kpi-lessons .kpi-value').text(lessonsKpi.count);
                $('#kpi-lessons .kpi-rate').text(lessonsKpi.rate + ` من أصل ${lessonsKpi.total} درس`).removeClass('low-performance mid-performance high-performance').addClass(lessonsKpi.rateClass);
                
                $('#kpi-visitation .kpi-value').text(visitationKpi.count);
                $('#kpi-visitation .kpi-rate').text(visitationKpi.rate + ` من أصل ${visitationKpi.total} زيارة`).removeClass('low-performance mid-performance high-performance').addClass(visitationKpi.rateClass);


                // 4. بناء الرسوم البيانية (الخرافي!)
                createDoughnutChart('mass-attendance-chart', 'حاضر', massKpi.count, massKpi.total, successColor, dangerColor);
                createDoughnutChart('service-attendance-chart', 'حاضر', serviceKpi.count, serviceKpi.total, successColor, dangerColor);
                createDoughnutChart('tasks-chart', 'مكتملة', tasksKpi.count, tasksKpi.total, successColor, dangerColor);
                createDoughnutChart('lessons-chart', 'محضر', lessonsKpi.count, lessonsKpi.total, successColor, dangerColor);
                createDoughnutChart('visitation-chart', 'تم الافتقاد', visitationKpi.count, visitationKpi.total, successColor, dangerColor);


                // 5. وظيفة مساعدة لبناء الجداول
                function buildTable(dataArray, headers, rowBuilder) {
                    if (!dataArray || dataArray.length === 0) {
                        let emptyTable = '<table class="data-table"><thead><tr>';
                        headers.forEach(h => emptyTable += `<th>${h}</th>`);
                        emptyTable += `</tr></thead><tbody><tr><td colspan="${headers.length}" style="color: #95a5a6; padding: 20px;">لا توجد بيانات متاحة في هذه الفترة.</td></tr></tbody></table>`;
                        return emptyTable;
                    }
                    
                    let table = '<table class="data-table"><thead><tr>';
                    headers.forEach(h => table += `<th>${h}</th>`);
                    table += '</tr></thead><tbody>';
                    
                    dataArray.forEach(item => {
                        table += rowBuilder(item);
                    });
                    
                    table += '</tbody></table>';
                    return table;
                }

                // 6. بناء الجداول التفصيلية

                // 6.1. حضور القداس
                $('#mass-attendance-data').html(buildTable(
                    data.mass_attendance, 
                    ['التاريخ', 'الحالة'],
                    (item) => {
                        const statusClass = item.is_present == 1 ? 'status-present' : 'status-absent';
                        const statusText = item.is_present == 1 ? 'حاضر' : 'غائب';
                        return `<tr><td>${item.mass_date}</td><td><span class="status-badge ${statusClass}">${statusText}</span></td></tr>`;
                    }
                ));

                // 6.2. حضور الخدمة
                $('#service-attendance-data').html(buildTable(
                    data.service_attendance, 
                    ['التاريخ', 'الحالة'],
                    (item) => {
                        const statusClass = item.is_present == 1 ? 'status-present' : 'status-absent';
                        const statusText = item.is_present == 1 ? 'حاضر' : 'غائب';
                        return `<tr><td>${item.service_date}</td><td><span class="status-badge ${statusClass}">${statusText}</span></td></tr>`;
                    }
                ));

                // 6.3. المهام الموكلة
                $('#tasks-data').html(buildTable(
                    data.tasks, 
                    ['المهمة', 'تاريخ الاستحقاق', 'الحالة'],
                    (item) => {
                        let statusClass, statusText;
                        if (item.status === 'completed') {
                            statusClass = 'status-completed';
                            statusText = 'مكتملة';
                        } else {
                            statusClass = 'status-pending'; 
                            statusText = 'قيد الانتظار';
                        }
                        return `<tr><td>${item.task_name}</td><td>${item.due_date}</td><td><span class="status-badge ${statusClass}">${statusText}</span></td></tr>`;
                    }
                ));

                // 6.4. تحضير الدروس
                $('#lessons-data').html(buildTable(
                    data.lessons, 
                    ['الدرس', 'تاريخ التحضير', 'الحالة'],
                    (item) => {
                        const statusClass = item.is_prepared == 1 ? 'status-prepared' : 'status-not-prepared';
                        const statusText = item.is_prepared == 1 ? 'محضر' : 'غير محضر';
                        return `<tr><td>${item.lesson_title}</td><td>${item.preparation_date}</td><td><span class="status-badge ${statusClass}">${statusText}</span></td></tr>`;
                    }
                ));

                // 6.5. سجل الافتقاد
                $('#visitation-data').html(buildTable(
                    data.visitations, 
                    ['التاريخ', 'الحالة', 'ملاحظات'],
                    (item) => {
                        const statusClass = item.is_visited == 1 ? 'status-visited' : 'status-not-visited';
                        const statusText = item.is_visited == 1 ? 'تم الافتقاد' : 'لم يتم';
                        const notes = item.notes ? item.notes.replace(/</g, "&lt;").replace(/>/g, "&gt;") : '—';
                        return `<tr><td>${item.visitation_date}</td><td><span class="status-badge ${statusClass}">${statusText}</span></td><td>${notes}</td></tr>`;
                    }
                ));

            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", status, error, xhr.responseText);
                $('.section-card div[id$="-data"]').html('<p style="text-align: center; color: var(--danger-color); padding: 20px;"><i class="fas fa-exclamation-triangle"></i> فشل في جلب البيانات. يُرجى التحقق من اتصال الخادم و Console.</p>');
                
                $('.kpi-summary-container .kpi-value').text('!');
                $('.kpi-summary-container .kpi-rate').text('خطأ في الخادم').addClass('low-performance');
            }
        });
    }

    // التنقل بين الأقسام (Scrolling)
    $('.sidebar-menu a').on('click', function(e) {
        e.preventDefault();
        
        $('.sidebar-menu a').removeClass('active');
        $(this).addClass('active');

        const targetId = $(this).attr('href');
        $('html, body').animate({
            scrollTop: $(targetId).offset().top - 20 
        }, 500);
    });


    // الإعدادات الأولية وتشغيل وظيفة الجلب
    const endDateField = $('#end_date');
    const startDateField = $('#start_date');
    
    // تعيين التاريخ الافتراضي (آخر 30 يومًا)
    const today = new Date();
    const defaultStartDate = new Date(today);
    defaultStartDate.setDate(today.getDate() - 30); 

    const todayString = today.toISOString().slice(0, 10);
    const defaultStartString = defaultStartDate.toISOString().slice(0, 10);

    endDateField.val(todayString);
    startDateField.val(defaultStartString);

    // 1. جلب البيانات الأولية عند تحميل الصفحة
    fetchData(defaultStartString, todayString);

    // 2. مستمعو الأحداث لمرشحات التاريخ (التحديث عند التغيير)
    $('#start_date, #end_date').on('change', function() {
        const startDate = startDateField.val();
        const endDate = endDateField.val();
        // التحقق البسيط لمنع جلب البيانات إذا كانت التواريخ غير منطقية
        if (new Date(startDate) > new Date(endDate)) {
             alert("تاريخ البداية يجب أن يكون قبل تاريخ النهاية.");
             return;
        }
        fetchData(startDate, endDate);
    });

</script>

</body>
</html>