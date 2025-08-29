<?php
include 'db_config.php';

$json_data = file_get_contents('php://input');
$data = json_decode($json_data);

$newTotal = $data->totalCount;

// Use a prepared statement to update the value
$stmt = $conn->prepare("UPDATE employee_total SET totalCount = ? WHERE id = 1");
$stmt->bind_param("i", $newTotal);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}

$stmt->close();
$conn->close();
?>