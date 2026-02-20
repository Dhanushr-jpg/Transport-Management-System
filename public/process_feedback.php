<?php
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isPassenger()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('login.php');
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_feedback'])) {
    $ride_id = isset($_POST['ride_id']) ? (int)$_POST['ride_id'] : 0;
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $comments = sanitize_input($_POST['comments'] ?? '');
    $passenger_id = $_SESSION['user_id'];

    if (!$ride_id || $rating < 1 || $rating > 5) {
        $_SESSION['error_message'] = "Invalid input. Please provide a valid ride ID and rating.";
        redirect('../passenger/past_rides.php'); // Or back to feedback form with error
    }

    // Verify the ride belongs to the passenger, is completed, and not already rated
    $stmt_check = $conn->prepare("SELECT r.ride_id FROM rides r LEFT JOIN feedback f ON r.ride_id = f.ride_id
                                  WHERE r.ride_id = ? AND r.passenger_id = ? AND r.ride_status = 'completed' AND f.feedback_id IS NULL");
    if (!$stmt_check) {
        $_SESSION['error_message'] = "DB Error (check): " . $conn->error;
        redirect('../passenger/past_rides.php');
    }
    $stmt_check->bind_param("ii", $ride_id, $passenger_id);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows !== 1) {
        $_SESSION['error_message'] = "Cannot submit feedback for this ride. It might not exist, not be yours, not completed, or already rated.";
        $stmt_check->close();
        redirect('../passenger/past_rides.php');
    }
    $stmt_check->close();

    // Insert feedback
    $stmt_insert = $conn->prepare("INSERT INTO feedback (ride_id, rating, comments, feedback_time) VALUES (?, ?, ?, NOW())");
    if (!$stmt_insert) {
        $_SESSION['error_message'] = "DB Error (insert): " . $conn->error;
        redirect('../passenger/past_rides.php');
    }
    $stmt_insert->bind_param("iis", $ride_id, $rating, $comments);

    if ($stmt_insert->execute()) {
        $_SESSION['success_message'] = "Thank you for your feedback!";
    } else {
        $_SESSION['error_message'] = "Failed to submit feedback: " . $stmt_insert->error;
    }
    $stmt_insert->close();
    redirect('../passenger/past_rides.php');

} else {
    redirect('../passenger/dashboard.php');
}
$conn->close();
?>