<?php
require_once '../includes/db_connect.php'; // For session_start and functions
require_once '../includes/functions.php';

if (isLoggedIn()) { // If already logged in, redirect to respective dashboard
    if (isAdmin()) redirect('../admin/dashboard.php');
    if (isDriver()) redirect('../driver/dashboard.php');
    if (isPassenger()) redirect('../passenger/dashboard.php');
}

include '../includes/guest_header.php';
?>

<div class="form-container auth-form">
    <h2>Login to RideShare</h2>
    <form action="process_login.php" method="POST">
        <div class="form-group">
            <label for="email_or_phone">Email or Phone Number:</label>
            <input type="text" id="email_or_phone" name="email_or_phone" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" name="login" class="btn btn-primary">Login</button>
    </form>
    <p>Don't have an account? <a href="register_passenger.php">Register as Passenger</a> | <a href="register_driver.php">Register as Driver</a></p>
    <!-- <p><a href="forgot_password.php">Forgot Password?</a></p> -->
</div>

<?php include '../includes/footer.php'; ?>