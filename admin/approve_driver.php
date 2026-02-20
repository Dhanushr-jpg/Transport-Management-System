<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['driver_id']) && isset($_POST['action'])) {
    $driver_id = (int)$_POST['driver_id'];
    $action = $_POST['action']; // 'approve' or 'reject'

    $new_approval_status = null;
    if ($action === 'approve') {
        $new_approval_status = 'approved';
    } elseif ($action === 'reject') {
        $new_approval_status = 'rejected';
    } else {
        $_SESSION['error_message'] = "Invalid action.";
        redirect('manage_drivers.php');
    }

    if ($driver_id > 0 && $new_approval_status) {
        $stmt = $conn->prepare("UPDATE drivers SET approval_status = ? WHERE driver_id = ?");
        if (!$stmt) {
            $_SESSION['error_message'] = "DB Error (prepare): " . $conn->error;
            redirect('manage_drivers.php');
        }
        $stmt->bind_param("si", $new_approval_status, $driver_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['success_message'] = "Driver status updated to " . ucfirst($new_approval_status) . ".";
                 // Optionally send an email notification to the driver here
            } else {
                 $_SESSION['info_message'] = "No change in driver status (already " . ucfirst($new_approval_status) . " or driver not found).";
            }
        } else {
            $_SESSION['error_message'] = "Failed to update driver status: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Invalid driver ID or action.";
    }
} else {
    $_SESSION['error_message'] = "Invalid request.";
}
redirect('manage_drivers.php'); // Redirect back to the management page
$conn->close();
?>