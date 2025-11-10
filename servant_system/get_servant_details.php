<?php
include 'db_connection.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['servant_id'])) {
    echo json_encode(['error' => 'Servant ID is missing.']);
    exit();
}

$servant_id = $_GET['servant_id'];

// Fetch Servant Details
$stmt_servant = $conn->prepare("SELECT servant_id, name FROM servants WHERE servant_id = ?");
$stmt_servant->bind_param("i", $servant_id);
$stmt_servant->execute();
$result_servant = $stmt_servant->get_result();
$servant_details = $result_servant->fetch_assoc();
$servant_name = $servant_details['name'] ?? 'غير معروف';
$servant_id_val = $servant_details['servant_id'] ?? null;

// Fetch Mass Attendance - تم تغيير اسم العمود هنا
$stmt_mass = $conn->prepare("
    SELECT 
        mad.mass_date AS mass_date,
        ma.is_present AS mass_present
    FROM mass_attendance_dates mad
    LEFT JOIN mass_attendance ma ON mad.id = ma.mass_date_id AND ma.servant_id = ?
    ORDER BY mad.mass_date DESC
");
$stmt_mass->bind_param("i", $servant_id);
$stmt_mass->execute();
$result_mass = $stmt_mass->get_result();
$mass_data = [];
while ($row = $result_mass->fetch_assoc()) {
    $mass_data[] = $row;
}
$mass_present_count = count(array_filter($mass_data, fn($item) => $item['mass_present'] == 1));
$total_mass_sessions = count($mass_data);
$mass_present_percent = ($total_mass_sessions > 0) ? round(($mass_present_count / $total_mass_sessions) * 100) : 0;

// Fetch Service Attendance
$stmt_service = $conn->prepare("
    SELECT 
        sad.session_date AS service_date,
        sa.is_present AS service_present
    FROM service_attendance_dates sad
    LEFT JOIN service_attendance sa ON sad.id = sa.service_date_id AND sa.servant_id = ?
    ORDER BY sad.session_date DESC
");
$stmt_service->bind_param("i", $servant_id);
$stmt_service->execute();
$result_service = $stmt_service->get_result();
$service_data = [];
while ($row = $result_service->fetch_assoc()) {
    $service_data[] = $row;
}
$service_present_count = count(array_filter($service_data, fn($item) => $item['service_present'] == 1));
$total_service_sessions = count($service_data);
$service_present_percent = ($total_service_sessions > 0) ? round(($service_present_count / $total_service_sessions) * 100) : 0;

// Fetch Visitations
$stmt_visitation = $conn->prepare("
    SELECT 
        visitation_date,
        notes
    FROM weekly_visitation 
    WHERE servant_id = ? AND is_visited = 1
    ORDER BY visitation_date DESC
");
$stmt_visitation->bind_param("i", $servant_id);
$stmt_visitation->execute();
$result_visitation = $stmt_visitation->get_result();
$visitation_data = [];
while ($row = $result_visitation->fetch_assoc()) {
    $visitation_data[] = $row;
}
$visitations_completed_count = count($visitation_data);
$total_visitations = $conn->query("SELECT COUNT(*) FROM weekly_visitation")->fetch_row()[0] ?: 1;
$visitations_completed_percent = round(($visitations_completed_count / $total_visitations) * 100);

// Fetch Tasks
$stmt_tasks = $conn->prepare("SELECT COUNT(*) AS tasks_completed_count FROM tasks WHERE servant_id = ? AND status = 'completed'");
$stmt_tasks->bind_param("i", $servant_id);
$stmt_tasks->execute();
$tasks_completed_count = $stmt_tasks->get_result()->fetch_assoc()['tasks_completed_count'];
$total_tasks = $conn->query("SELECT COUNT(*) FROM tasks")->fetch_row()[0] ?: 1;
$tasks_completed_percent = round(($tasks_completed_count / $total_tasks) * 100);

// Fetch Lessons
$stmt_lessons = $conn->prepare("SELECT COUNT(*) AS lessons_prepared_count FROM lessons_preparation WHERE servant_id = ? AND status = 'completed'");
$stmt_lessons->bind_param("i", $servant_id);
$stmt_lessons->execute();
$lessons_prepared_count = $stmt_lessons->get_result()->fetch_assoc()['lessons_prepared_count'];
$total_lessons = $conn->query("SELECT COUNT(*) FROM lessons_preparation")->fetch_row()[0] ?: 1;
$lessons_prepared_percent = round(($lessons_prepared_count / $total_lessons) * 100);

// Build mass attendance HTML table
$mass_table_html = '
    <table class="score-table">
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>';
if (!empty($mass_data)) {
    foreach ($mass_data as $item) {
        $status_text = $item['mass_present'] ? '<i class="fas fa-check-circle"></i> حاضر' : '<i class="fas fa-times-circle"></i> غائب';
        $status_class = $item['mass_present'] ? 'status-present' : 'status-absent';
        $mass_table_html .= '
            <tr>
                <td>' . htmlspecialchars($item['mass_date']) . '</td>
                <td class="' . $status_class . '">' . $status_text . '</td>
            </tr>';
    }
} else {
    $mass_table_html .= '<tr><td colspan="2">لا يوجد سجل حضور قداسات لهذا الخادم.</td></tr>';
}
$mass_table_html .= '</tbody></table>';

// Build service attendance HTML table
$service_table_html = '
    <table class="score-table">
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>';
if (!empty($service_data)) {
    foreach ($service_data as $item) {
        $status_text = $item['service_present'] ? '<i class="fas fa-check-circle"></i> حاضر' : '<i class="fas fa-times-circle"></i> غائب';
        $status_class = $item['service_present'] ? 'status-present' : 'status-absent';
        $service_table_html .= '
            <tr>
                <td>' . htmlspecialchars($item['service_date']) . '</td>
                <td class="' . $status_class . '">' . $status_text . '</td>
            </tr>';
    }
} else {
    $service_table_html .= '<tr><td colspan="2">لا يوجد سجل حضور خدمة لهذا الخادم.</td></tr>';
}
$service_table_html .= '</tbody></table>';

// Build visitation HTML table
$visitation_table_html = '
    <table class="score-table">
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>ملاحظات</th>
            </tr>
        </thead>
        <tbody>';
if (!empty($visitation_data)) {
    foreach ($visitation_data as $item) {
        $visitation_table_html .= '
            <tr>
                <td>' . htmlspecialchars($item['visitation_date']) . '</td>
                <td>' . htmlspecialchars($item['notes']) . '</td>
            </tr>';
    }
} else {
    $visitation_table_html .= '<tr><td colspan="2">لا يوجد سجل افتقاد لهذا الخادم.</td></tr>';
}
$visitation_table_html .= '</tbody></table>';

// Prepare and send final JSON response
$response = [
    'servant_id' => $servant_id_val,
    'servant_name' => $servant_name,
    'mass_present_count' => $mass_present_count,
    'mass_present_percent' => $mass_present_percent,
    'service_present_count' => $service_present_count,
    'service_present_percent' => $service_present_percent,
    'tasks_completed_count' => $tasks_completed_count,
    'tasks_completed_percent' => $tasks_completed_percent,
    'lessons_prepared_count' => $lessons_prepared_count,
    'lessons_prepared_percent' => $lessons_prepared_percent,
    'visitations_completed_count' => $visitations_completed_count,
    'visitations_completed_percent' => $visitations_completed_percent,
    'mass_table_html' => $mass_table_html,
    'service_table_html' => $service_table_html,
    'visitation_table_html' => $visitation_table_html,
];

echo json_encode($response);

$conn->close();
?>