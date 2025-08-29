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
    $sql_hiring = "SELECT SUM(hrg_salaried) AS total_salaried, SUM(hrg_indirect) AS total_indirect, SUM(hrg_direct) AS total_direct FROM hiring";
    $result_hiring = $conn->query($sql_hiring);

    $total_hired = 0;
    if ($result_hiring && $result_hiring->num_rows > 0) {
        $row_hiring = $result_hiring->fetch_assoc();
        $total_hired = (int)$row_hiring['total_salaried'] + (int)$row_hiring['total_indirect'] + (int)$row_hiring['total_direct'];
    } else {
        throw new Exception("SQL Error on hiring: " . $conn->error);
    }
    $sql_employees = "SELECT SUM(total_employees) AS total_employees FROM employees_data";
    $result_employees = $conn->query($sql_employees);

    $total_employees = 0;
    if ($result_employees && $result_employees->num_rows > 0) {
        $row_employees = $result_employees->fetch_assoc();
        $total_employees = (int)$row_employees['total_employees'];
    } else {
        throw new Exception("SQL Error on employees_data: " . $conn->error);
    }
    $hiring_rate = 0;
    if ($total_employees > 0) {
        $hiring_rate = ($total_hired / $total_employees) * 100;
    }

    $conn->close();
    echo json_encode(['rate' => number_format($hiring_rate, 2) . '%']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>