<?php
include 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nb_interns = $_POST['nb_interns'];
    $intern_type = $_POST['intern_type'];
    
    // Get today's date in 'YYYY-MM-DD' format
    $today_date = date("Y-m-d"); 

    // Add a new column to the INSERT statement
    $sql = "INSERT INTO internships (intern_type, nb_interns, internship_date) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    // Add a new type 's' for the date and the variable
    $stmt->bind_param("sis", $intern_type, $nb_interns, $today_date); 

    if ($stmt->execute()) {
        header("Location: inputs.php");
    } else {
        echo "Error: " . $stmt->error;
    }
    
    $stmt->close();
}

$conn->close();
?>