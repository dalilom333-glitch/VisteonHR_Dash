<?php
include 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date = date("Y-m-d");
    $salaried = $_POST['hrg_sal'];
    $indirect = $_POST['hrg_ind'];
    $direct = $_POST['hrg_dir'];
    $sql = "INSERT INTO hiring (c_date, hrg_salaried, hrg_indirect, hrg_direct) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    // It's good practice to check if prepare() was successful
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    $stmt->bind_param("siii", $date, $salaried, $indirect, $direct);

    if ($stmt->execute()) {
       header("Location: inputs.php");

    } else {
        echo "Error: " . $stmt->error;
    }
    
    $stmt->close();
}

$conn->close();
?>