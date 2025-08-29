<?php
// This line includes your database configuration file
include 'db_config.php';

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the current date in "Y-m-d" format
    $date = date("Y-m-d");

    // Get the value from the form field named 'action1'
    $actions = $_POST['action1'];

    // SQL query to insert data into the 'training' table
    $sql = "INSERT INTO training (c_date, actions) VALUES (?, ?)";

    // Prepare the SQL statement for execution
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("ss", $date, $actions);

        if ($stmt->execute()) {
            // Success message, redirects back to inputs.php
            header("Location: inputs.php");
            exit(); // Ensure no other code is executed
        } else {
            // Error message if execution fails
            echo "Error: " . $stmt->error;
        }

        // Close the statement
        $stmt->close();
    } else {
        // Error message if statement preparation fails
        echo "Error preparing statement: " . $conn->error;
    }
}

// Close the database connection
$conn->close();
?>