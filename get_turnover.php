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
    $sql_turnover = "SELECT SUM(tr_salaried) AS total_salaried, SUM(tr_indirect) AS total_indirect, SUM(tr_direct) AS total_direct FROM turnoverrate";
    $result_turnover = $conn->query($sql_turnover);

    $total_turnover = 0;
    if ($result_turnover) {
        $row_turnover = $result_turnover->fetch_assoc();
        $total_turnover = (int)$row_turnover['total_salaried'] + (int)$row_turnover['total_indirect'] + (int)$row_turnover['total_direct'];
    } else {
        throw new Exception("SQL Error on turnoverrate: " . $conn->error);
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
    $turnover_rate = 0;
    if ($total_employees > 0) {
        $turnover_rate = ($total_turnover / $total_employees) * 100;
    }

    $conn->close();
    echo json_encode(['rate' => number_format($turnover_rate, 2) . '%']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>