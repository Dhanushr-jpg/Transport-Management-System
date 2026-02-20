<?php
// Turn on error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Your MySQL username (default for XAMPP)
define('DB_PASSWORD', '');     // Your MySQL password (default for XAMPP)
define('DB_NAME', 'rideshare_db');

// Attempt to connect to MySQL database
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if($conn === false){
    die("ERROR: Could not connect. " . mysqli_connect_error());
}

// Start session on every page that needs it, if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>