<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isPassenger()) { // or !isLoggedIn() if it's a generic page for all roles
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}
include '../includes/header.php';
?>
<div class="form-container auth-form">
    <h2>Change Password</h2>
    <form action="../public/process_password_change.php" method="POST">
        <div class="form-group">
            <label for="current_password">Current Password:</label>
            <input type="password" id="current_password" name="current_password" required>
        </div>
        <div class="form-group">
            <label for="new_password">New Password:</label>
            <input type="password" id="new_password" name="new_password" minlength="6" required>
        </div>
        <div class="form-group">
            <label for="confirm_new_password">Confirm New Password:</label>
            <input type="password" id="confirm_new_password" name="confirm_new_password" required>
        </div>
        <button type="submit" name="change_password_submit" class="btn btn-primary">Change Password</button>
    </form>
    <p><a href="profile.php">Back to Profile</a></p>
</div>
<?php include '../includes/footer.php'; ?>