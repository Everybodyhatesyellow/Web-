<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'config_database.php';

$result = $conn->query("
    SELECT a.*, u.fullname as user_fullname, u.email as user_email
    FROM applications a 
    JOIN users u ON a.student_id = u.id 
    ORDER BY a.submitted_at DESC
");

$applications = [];
while ($row = $result->fetch_assoc()) {
    $row['subjects_selected'] = json_decode($row['subjects_selected'], true);
    $row['subject_marks'] = json_decode($row['subject_marks'], true);
    $applications[] = $row;
}

echo json_encode(['success' => true, 'applications' => $applications]);
?>