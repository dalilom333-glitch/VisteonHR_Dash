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
    $sql_headcount = "SELECT SUM(hc_salaried) AS total_salaried, SUM(hc_indirect) AS total_indirect, SUM(hc_direct) AS total_direct FROM headcount";
    $result_headcount = $conn->query($sql_headcount);

    $total_headcount = 0;
    if ($result_headcount) {
        $row_headcount = $result_headcount->fetch_assoc();
        $total_headcount = (int)$row_headcount['total_salaried'] + (int)$row_headcount['total_indirect'] + (int)$row_headcount['total_direct'];
    } else {
        throw new Exception("SQL Error on headcount: " . $conn->error);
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
    $headcount_rate = 0; 
    if ($total_employees > 0) {
        $headcount_rate = ($total_headcount / $total_employees) * 100;
    } 
    
    $conn->close();
    echo json_encode(['rate' => number_format($headcount_rate, 2) . '%']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>