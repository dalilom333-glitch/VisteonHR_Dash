<?php
// save_employees.php
session_start();
if (!isset($_SESSION['badge_number']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}

$total_employees = isset($_POST['total_employees']) ? intval($_POST['total_employees']) : 0;

$servername = "localhost";
$username = "root"; // your database username
$password = ""; // your database password
$dbname = "hr_dashboard"; // your database name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if the table is empty and insert the first record
$sql_check = "SELECT COUNT(*) AS count FROM employees_data";
$result_check = $conn->query($sql_check);
$row = $result_check->fetch_assoc();

if ($row['count'] == 0) {
    $sql = "INSERT INTO employees_data (total_employees) VALUES (?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $total_employees);
} else {
    // If a record exists, update it. We'll only keep one row for the total count.
    $sql = "UPDATE employees_data SET total_employees = ? WHERE id = 1"; // Assuming id=1 is the row to update
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $total_employees);
}

if ($stmt->execute()) {
    header("Location: inputs.php");

} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>