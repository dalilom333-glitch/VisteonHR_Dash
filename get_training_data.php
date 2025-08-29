<?php
include 'db_config.php';
header('Content-Type: application/json');

$sql = "SELECT id, actions, c_date FROM training ORDER BY c_date DESC";
$result = $conn->query($sql);

$training_data = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $training_data[] = $row;
    }
}

echo json_encode($training_data);

$conn->close();
?>