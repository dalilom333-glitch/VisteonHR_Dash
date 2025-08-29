<?php
include 'db_config.php';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date = date("Y-m-d");
    $salaried = $_POST['salhd'];
    $indirect = $_POST['idchd'];
    $direct = $_POST['dchd'];

    $sql = "INSERT INTO headcount (c_date,hc_salaried,hc_indirect,hc_direct) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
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