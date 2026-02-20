<?php
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

if (isLoggedIn()) {
    redirect('../driver/dashboard.php');
}

include '../includes/guest_header.php';
?>

<div class="form-container auth-form">
    <h2>Driver Registration</h2>
    <p>Your application will be reviewed by an administrator.</p>
    <form action="process_registration.php" method="POST">
        <input type="hidden" name="role" value="driver">
        <h4>Personal Information</h4>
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

        <h4>Vehicle & License Information</h4>
        <div class="form-group">
            <label for="license_number">Driver's License Number:</label>
            <input type="text" id="license_number" name="license_number" required>
        </div>
        <div class="form-group">
            <label for="vehicle_model">Vehicle Model (e.g., Toyota Camry 2020):</label>
            <input type="text" id="vehicle_model" name="vehicle_model" required>
        </div>
        <div class="form-group">
            <label for="vehicle_plate_number">Vehicle Plate Number:</label>
            <input type="text" id="vehicle_plate_number" name="vehicle_plate_number" required>
        </div>
        <div class="form-group">
            <label for="vehicle_type">Vehicle Type:</label>
            <select id="vehicle_type" name="vehicle_type" required>
                <option value="">-- Select Vehicle Type --</option>
                <option value="Auto">Auto</option>
                <option value="Mini">Mini (Hatchback)</option>
                <option value="SUV">SUV</option>
                <option value="Luxury">Luxury</option>
            </select>
        </div>
        <!-- You might add fields for uploading license/vehicle documents here -->

        <button type="submit" name="register" class="btn btn-primary">Register as Driver</button>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a></p>
</div>

<?php include '../includes/footer.php'; ?>