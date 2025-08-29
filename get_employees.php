<?php
session_start();
if (!isset($_SESSION['badge_number']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hr_dashboard";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$sql = "SELECT total_employees FROM employees_data LIMIT 1";
$result = $conn->query($sql);
$response = ['total_employees' => 0];

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $response['total_employees'] = $row['total_employees'];
}

echo json_encode($response);

$conn->close();
?>