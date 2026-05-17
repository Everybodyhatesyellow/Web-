<?php
require_once 'config_database.php';

header('Content-Type: application/json');

if (!isset($_GET['university_id']) || empty($_GET['university_id'])) {
    echo json_encode(['success' => false, 'courses' => []]);
    exit;
}

$university_id = intval($_GET['university_id']);

$query = "
    SELECT c.id, c.course_code, c.course_name, c.qualification, c.duration_years,
           c.description as course_description,
           uc.requirements, uc.tuition_fee, uc.intake_months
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