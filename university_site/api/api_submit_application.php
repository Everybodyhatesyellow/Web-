<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'api_config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    die(json_encode(['success' => false, 'message' => 'No data received']));
}

$student_id = isset($data['student_id']) ? intval($data['student_id']) : 0;
$fullname = $conn->real_escape_string($data['fullname']);
$nrc = $conn->real_escape_string($data['nrc']);
$dob = $conn->real_escape_string($data['dob']);
$gender = $conn->real_escape_string($data['gender']);
$nationality = $conn->real_escape_string($data['nationality']);
$phone = $conn->real_escape_string($data['phone']);
$email = $conn->real_escape_string($data['email']);
$address = $conn->real_escape_string($data['address']);
$marks = $conn->real_escape_string($data['subjects_and_marks']);
$results_pdf = $conn->real_escape_string($data['results_pdf']);
$id_pdf = $conn->real_escape_string($data['id_pdf']);
$university = $conn->real_escape_string($data['university']);
$course = $conn->real_escape_string($data['course']);
$course_code = $conn->real_escape_string($data['course_code']);
$fee = $conn->real_escape_string($data['tuition_fee']);
$mode_study = $conn->real_escape_string($data['mode_study']);

$query = "INSERT INTO applications
    (student_id, fullname, nrc_passport, dob, gender, nationality, phone, email, address,
     marks, results_pdf, id_pdf, selected_university, course_interest, course_code, tuition_fee,
     mode_of_study, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

$stmt = $conn->prepare($query);
$stmt->bind_param("issssssssssssssss",
    $student_id, $fullname, $nrc, $dob, $gender, $nationality, $phone, $email, $address,
    $marks, $results_pdf, $id_pdf, $university, $course, $course_code, $fee, $mode_study
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Application submitted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Submission failed: ' . $conn->error]);
}
?>