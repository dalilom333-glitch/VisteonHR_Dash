<?php
include 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date = date("Y-m-d");
    $hourly = $_POST['hourly'];
    $salaried = $_POST['salaried'];

    // Corrected SQL query with no space before the parenthesis
    $sql = "INSERT INTO absenteismrate (c_date, hourly, a_salaried) VALUES (?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    // Check if the prepare() call was successful
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    $stmt->bind_param("sii", $date, $hourly, $salaried);

    if ($stmt->execute()) {
       header("Location: inputs.php");

    } else {
        echo "Error: " . $stmt->error;
    }
    
    $stmt->close();
}

$conn->close();
?>