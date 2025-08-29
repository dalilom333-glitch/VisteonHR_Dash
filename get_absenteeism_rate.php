<?php
session_start();
if (!isset($_SESSION['badge_number']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}
header('Content-Type: application/json');
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hr_dashboard";
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception('Connection failed: ' . $conn->connect_error);
    }
    $sql_absent = "SELECT SUM(hourly) AS total_hourly, SUM(a_salaried) AS total_salaried FROM absenteismrate";
    $result_absent = $conn->query($sql_absent);
    $total_absent = 0;
    if ($result_absent) {
        $row_absent = $result_absent->fetch_assoc();
        $total_absent = (int)$row_absent['total_hourly'] + (int)$row_absent['total_salaried'];
    } else {
        throw new Exception("SQL Error on absenteismrate: " . $conn->error);
    }
    $sql_employees = "SELECT SUM(total_employees) AS total_employees FROM employees_data";
    $result_employees = $conn->query($sql_employees);
    $total_employees = 0;
    if ($result_employees) {
        $row_employees = $result_employees->fetch_assoc();
        $total_employees = (int)$row_employees['total_employees'];
    } else {
        throw new Exception("SQL Error on employees_data: " . $conn->error);
    }
    $absenteeism_rate = 0;
    if ($total_employees > 0) {
        $absenteeism_rate = ($total_absent / $total_employees) * 100;
    }
    $conn->close();
    echo json_encode(['rate' => number_format($absenteeism_rate, 2) . '%']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>