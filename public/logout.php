<?php
require_once '../includes/db_connect.php'; // For session_start
require_once '../includes/functions.php';   // For redirect function

// Unset all session variables
$_SESSION = array();

// Destroy the session
if (session_destroy()) {
    // Optionally, clear session cookie if used
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
}

// Redirect to login page or home page
redirect('login.php');
?>