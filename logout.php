<?php
// Start the session
session_start();

// Set up caching control headers
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.

// Unset all of the session variables
$_SESSION = array();

// If the session cookie is present, destroy it.
// This handles cases where the session ID is stored in a cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session on the server
session_destroy();

// Redirect to the login page
header("Location: login.html");
exit;
?>