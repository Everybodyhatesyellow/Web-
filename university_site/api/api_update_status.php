<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'api_config.php';

$data = json_decode(file_get_contents('php://input'), true);

$app_id = $data['app_id'];
$status = $data['status'];
$remarks = $conn->real_escape_string($data['remarks']);

if ($status == 'approved') {
    $year = date('Y');
    $random_num = rand(100000, 999999);
    $student_number = $year . $random_num;
    
    $update = $conn->prepare("UPDATE applications SET status = ?, admin_remarks = ?, student_number = ? WHERE id = ?");
    $update->bind_param("sssi", $status, $remarks, $student_number, $app_id);
} else {
    $update = $conn->prepare("UPDATE applications SET status = ?, admin_remarks = ? WHERE id = ?");
    $update->bind_param("ssi", $status, $remarks, $app_id);
}

if ($update->execute()) {
    echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Update failed']);
}
?>