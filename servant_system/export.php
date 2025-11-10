<?php
include 'db_connection.php';

// التحقق من وجود المعرف والنوع
if (!isset($_GET['servant_id']) || !isset($_GET['type'])) {
    die("Invalid request.");
}

$servant_id = $_GET['servant_id'];
$export_type = $_GET['type'];

// جلب اسم الخادم
$servant_query = "SELECT name FROM servants WHERE servant_id = ?";
$stmt = $conn->prepare($servant_query);
$stmt->bind_param("i", $servant_id);
$stmt->execute();
$servant_result = $stmt->get_result();
$servant = $servant_result->fetch_assoc();
$servant_name = $servant ? $servant['name'] : 'الخادم';

// جلب جميع البيانات التفصيلية للخادم
$mass_attendance_query = "SELECT mass_date, is_present FROM mass_attendance WHERE servant_id = ? ORDER BY mass_date DESC";
$service_attendance_query = "SELECT service_date, is_present FROM service_attendance WHERE servant_id = ? ORDER BY service_date DESC";
$tasks_query = "SELECT task_name, due_date, status FROM tasks WHERE servant_id = ? ORDER BY due_date DESC";
$lessons_query = "SELECT lesson_title, preparation_date, status FROM lessons_preparation WHERE servant_id = ? ORDER BY preparation_date DESC";

$data = [];
$queries = [
    'حضور القداس' => $mass_attendance_query,
    'حضور الخدمة' => $service_attendance_query,
    'المهام' => $tasks_query,
    'تحضير الدروس' => $lessons_query
];

foreach ($queries as $label => $sql) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $servant_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data[$label] = $result->fetch_all(MYSQLI_ASSOC);
}

// التصدير
if ($export_type == 'pdf') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . urlencode('تقرير-أداء-' . $servant_name) . '.pdf"');
    
    // محتوى PDF بسيط
    echo "تقرير أداء الخادم: " . $servant_name . "\n\n";
    foreach ($data as $label => $rows) {
        echo "===================\n";
        echo $label . "\n";
        echo "===================\n";
        if (count($rows) > 0) {
            $headers = array_keys($rows[0]);
            echo implode("\t", $headers) . "\n";
            foreach ($rows as $row) {
                echo implode("\t", $row) . "\n";
            }
        } else {
            echo "لا توجد بيانات.\n";
        }
        echo "\n";
    }
} elseif ($export_type == 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . urlencode('تقرير-أداء-' . $servant_name) . '.xls"');
    
    // محتوى Excel (CSV-style)
    $output = fopen("php://output", "w");
    foreach ($data as $label => $rows) {
        if (count($rows) > 0) {
            fputcsv($output, [$label]);
            $headers = array_keys($rows[0]);
            fputcsv($output, $headers);
            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
        } else {
            fputcsv($output, [$label, "لا توجد بيانات."]);
        }
        fputcsv($output, [""]);
    }
    fclose($output);
}
?>