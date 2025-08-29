<?php
include 'db_config.php';

$sql = "SELECT totalCount FROM employee_total WHERE id = 1";
$result = $conn->query($sql);

$totalCount = 0;
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $totalCount = $row['totalCount'];
}

header('Content-Type: application/json');
echo json_encode(['success' => true, 'totalCount' => $totalCount]);

$conn->close();
?>