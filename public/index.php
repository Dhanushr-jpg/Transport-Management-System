<?php
require_once '../includes/db_connect.php'; // For session_start and functions
require_once '../includes/functions.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('../admin/dashboard.php');
    } elseif (isDriver()) {
        redirect('../driver/dashboard.php');
    } elseif (isPassenger()) {
        redirect('../passenger/dashboard.php');
    }
}
// If not logged in, show a generic landing page or redirect to login
// For now, let's use guest_header and show some welcome text
include '../includes/guest_header.php';
?>

<div class="hero-section">
    <h1>Welcome to RideShare!</h1>
    <p>Your convenient and reliable cab booking service.</p>
    <p>
        <a href="login.php" class="btn btn-primary">Login</a> or
        <a href="register_passenger.php" class="btn btn-secondary">Register</a>
    </p>
</div>

<div class="features-section">
    <h2>Why Choose Us?</h2>
    <div class="feature">
        <h3>Easy Booking</h3>
        <p>Book a cab in just a few clicks.</p>
    </div>
    <div class="feature">
        <h3>Reliable Drivers</h3>
        <p>Verified and professional drivers.</p>
    </div>
    <div class="feature">
        <h3>Affordable Rates</h3>
        <p>Competitive pricing for your rides.</p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>