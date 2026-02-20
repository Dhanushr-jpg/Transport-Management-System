<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'passenger') {
    $_SESSION['error_message'] = "Access denied. Please log in as a passenger.";
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passenger_id = $_SESSION['user_id'];

    $pickup_name = htmlspecialchars(trim($_POST['pickup_location_name'] ?? '')); // Sanitize output
    $pickup_lat = filter_var($_POST['pickup_latitude'] ?? '', FILTER_VALIDATE_FLOAT); // Validate float
    $pickup_lng = filter_var($_POST['pickup_longitude'] ?? '', FILTER_VALIDATE_FLOAT);

    $dropoff_name = htmlspecialchars(trim($_POST['dropoff_location_name'] ?? '')); // Sanitize output
    $dropoff_lat = filter_var($_POST['dropoff_latitude'] ?? '', FILTER_VALIDATE_FLOAT);
    $dropoff_lng = filter_var($_POST['dropoff_longitude'] ?? '', FILTER_VALIDATE_FLOAT);

    // Simple validation
    if (!$pickup_name || !$dropoff_name || !$pickup_lat || !$pickup_lng || !$dropoff_lat || !$dropoff_lng) {
        $_SESSION['error_message'] = "All ride details are required.";
        header("Location: ../passenger/dashboard.php");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO rides (
        passenger_id, pickup_location_name, pickup_latitude, pickup_longitude,
        dropoff_location_name, dropoff_latitude, dropoff_longitude, ride_status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'requested')");

    if ($stmt === false) {
        die("Prepare failed: " . htmlspecialchars($conn->error));
    }

    $stmt->bind_param("isddsdd",
        $passenger_id,
        $pickup_name,
        $pickup_lat,
        $pickup_lng,
        $dropoff_name,
        $dropoff_lat,
        $dropoff_lng
    );

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Ride successfully booked!";
    } else {
        $_SESSION['error_message'] = "Failed to book ride: " . $stmt->error;
    }

    $stmt->close();
    header("Location: ../passenger/dashboard.php");
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: ../passenger/dashboard.php");
    exit();
}
?>
