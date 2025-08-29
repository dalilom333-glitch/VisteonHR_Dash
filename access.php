<?php
// hash for the passwords
//$plain_password = "123456";
//$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
//echo $hashed_password;
session_start(); 


$servername = "localhost";
$db_username = "root";
$db_password = "";
$db_name = "hr_dashboard";
$badge_n = trim($_POST['bdgn'] ?? '');
$password = $_POST['password'] ?? '';
if (empty($badge_n) || empty($password)) {
    echo "Please enter both badge number and password.";
    exit;
}
$conn = new mysqli($servername, $db_username, $db_password, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT password, role FROM users WHERE badge_number = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("s", $badge_n);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $hashed_password = $user['password'];
        $user_role = $user['role'];
        if (password_verify($password, $hashed_password)) {
            $_SESSION['loggedin'] = true;
            $_SESSION['badge_number'] = $badge_n;
            $_SESSION['role'] = $user_role;
            if ($user_role === 'admin') {
                header("Location: choice.php");
            } else {
                header("Location: res.php");
            }
            exit;
        } else {
            echo "Invalid badge number or password. Please try again.";
        }
    } else {
        echo "Invalid badge number or password. Please try again.";
    }
    $stmt->close();
} else {
    echo "Error preparing statement: " . $conn->error;
}
$conn->close();
exit;
?>
