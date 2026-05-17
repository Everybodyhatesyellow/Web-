<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'api_config.php';

$result = $conn->query("SELECT id, name, code, location FROM universities ORDER BY name");

$universities = [];
while ($row = $result->fetch_assoc()) {
    $universities[] = $row;
}

echo json_encode(['success' => true, 'universities' => $universities]);
?>