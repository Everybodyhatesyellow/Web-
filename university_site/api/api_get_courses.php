<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'api_config.php';

$university_id = isset($_GET['university_id']) ? intval($_GET['university_id']) : 0;

$query = "
    SELECT c.id, c.course_code, c.course_name, c.qualification, c.duration_years,
           c.description, uc.requirements, uc.tuition_fee, uc.intake_months
    FROM university_courses uc
    JOIN courses c ON uc.course_id = c.id
    WHERE uc.university_id = ?
    ORDER BY c.course_name
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $university_id);
$stmt->execute();
$result = $stmt->get_result();

$courses = [];
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

echo json_encode(['success' => true, 'courses' => $courses]);
?>