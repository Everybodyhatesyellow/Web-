<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'api_config.php';

$isAdmin = isset($_GET['admin']) && $_GET['admin'] === 'true';
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

if ($isAdmin) {
    // Admin sees ALL applications
    $query = "SELECT * FROM applications ORDER BY id DESC";
} else {
    // Student sees only their own
    $query = "SELECT * FROM applications WHERE student_id = $student_id ORDER BY id DESC";
}

$result = $conn->query($query);

$applications = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $applications[] = [
            'id' => $row['id'],
            'fullname' => $row['fullname'],
            'university' => $row['selected_university'],
            'course' => $row['course_interest'],
            'course_code' => isset($row['course_code']) ? $row['course_code'] : 'N/A',
            'fee' => isset($row['tuition_fee']) ? $row['tuition_fee'] : 'N/A',
            'subjects_and_marks' => $row['marks'],
            'phone' => $row['phone'],
            'email' => $row['email'],
            'status' => $row['status'],
            'submitted_at' => isset($row['submitted_at']) ? $row['submitted_at'] : '',
            'remarks' => isset($row['admin_remarks']) ? $row['admin_remarks'] : '',
            'results_pdf' => isset($row['results_pdf']) ? $row['results_pdf'] : '',
            'id_pdf' => isset($row['id_pdf']) ? $row['id_pdf'] : ''
        ];
    }
}

echo json_encode(['success' => true, 'applications' => $applications]);
?>