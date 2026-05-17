<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'api_config.php';

// Fetch Universities
$uni_result = $conn->query("SELECT name FROM universities ORDER BY name");
$universities = [];
while ($row = $uni_result->fetch_assoc()) {
    $universities[] = $row['name'];
}

// Fetch Courses with University Names
$course_result = $conn->query("
    SELECT u.name as university, c.course_name as name, c.course_code as code, uc.tuition_fee as fee
    FROM university_courses uc
    JOIN universities u ON uc.university_id = u.id
    JOIN courses c ON uc.course_id = c.id
");
$courses = [];
while ($row = $course_result->fetch_assoc()) {
    $courses[] = $row;
}

echo json_encode([
    'success' => true,
    'universities' => $universities,
    'courses' => $courses
]);
?>