<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php'; // Ensures user is logged in
require_once '../includes/functions.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password_submit'])) {
    $user_id = $_SESSION['user_id'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    $redirect_page = ''; // Determine redirect based on role
    if (isAdmin()) $redirect_page = '../admin/profile.php'; // Assuming admins have a profile page too
    elseif (isDriver()) $redirect_page = '../driver/profile.php';
    elseif (isPassenger()) $redirect_page = '../passenger/profile.php';
    else redirect('../public/login.php'); // Fallback


    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        $_SESSION['error_message'] = "All password fields are required.";
        redirect($redirect_page); // Redirect back to the change password form page
    }

    if (strlen($new_password) < 6) {
        $_SESSION['error_message'] = "New password must be at least 6 characters long.";
        redirect($redirect_page);
    }

    if ($new_password !== $confirm_new_password) {
        $_SESSION['error_message'] = "New passwords do not match.";
        redirect($redirect_page);
    }

    // Fetch current hashed password from DB
    $stmt_fetch = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    if (!$stmt_fetch) {
        $_SESSION['error_message'] = "Database error (fetch): " . $conn->error;
        redirect($redirect_page);
    }
    $stmt_fetch->bind_param("i", $user_id);
    $stmt_fetch->execute();
    $stmt_fetch->bind_result($hashed_password_db);
    $stmt_fetch->fetch();
    $stmt_fetch->close();

    if (!$hashed_password_db) {
        $_SESSION['error_message'] = "Could not retrieve your current password. User not found?";
        redirect($redirect_page);
    }

    if (verifyPassword($current_password, $hashed_password_db)) {
        // Current password is correct, hash and update new password
        $new_hashed_password = hashPassword($new_password);

        $stmt_update = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        if (!$stmt_update) {
            $_SESSION['error_message'] = "Database error (update): " . $conn->error;
            redirect($redirect_page);
        }
        $stmt_update->bind_param("si", $new_hashed_password, $user_id);

        if ($stmt_update->execute()) {
            $_SESSION['success_message'] = "Password changed successfully.";
             // Optionally, log them out so they have to log back in with new password
            // session_destroy(); redirect('../public/login.php');
        } else {
            $_SESSION['error_message'] = "Failed to update password: " . $stmt_update->error;
        }
        $stmt_update->close();
    } else {
        $_SESSION['error_message'] = "Incorrect current password.";
    }
    redirect($redirect_page); // Redirect back to profile or change password page

} else {
    // If accessed directly without POST, redirect appropriately
    if (isLoggedIn()) {
        if (isAdmin()) redirect('../admin/dashboard.php');
        elseif (isDriver()) redirect('../driver/dashboard.php');
        elseif (isPassenger()) redirect('../passenger/dashboard.php');
    }
    redirect('../public/login.php');
}
$conn->close();
?>