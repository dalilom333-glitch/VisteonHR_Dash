<?php
include 'db_config.php';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date = date("Y-m-d");
    $salaried = $_POST['tr_sal'];
    $indirect = $_POST['tr_ind'];
    $direct = $_POST['tr_dir'];
    $sql = "INSERT INTO turnoverrate (c_date, tr_salaried, tr_indirect, tr_direct) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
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