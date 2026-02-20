<?php
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

if (isLoggedIn()) { // If already logged in, redirect
    redirect('../passenger/dashboard.php');
}

include '../includes/guest_header.php';
?>

<div class="form-container auth-form">
    <h2>Passenger Registration</h2>
    <form action="process_registration.php" method="POST">
        <input type="hidden" name="role" value="passenger">
        <div class="form-group">
            <label for="first_name">First Name:</label>
            <input type="text" id="first_name" name="first_name" required>
        </div>
        <div class="form-group">
            <label for="last_name">Last Name:</label>
            <input type="text" id="last_name" name="last_name" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="phone_number">Phone Number:</label>
            <input type="tel" id="phone_number" name="phone_number" pattern="[0-9]{10,15}" title="Enter a valid phone number (10-15 digits)" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" minlength="6" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        <button type="submit" name="register" class="btn btn-primary">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a></p>
</div>

<?php include '../includes/footer.php'; ?>