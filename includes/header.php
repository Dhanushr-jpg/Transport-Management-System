<?php
// This header assumes session_check.php has already been included by the calling page.
// And db_connect.php, functions.php are also available.
$base_url = "/rideshare"; // Adjust if your project is in a different subdirectory
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideShare - <?php echo ucfirst($_SESSION['role'] ?? 'User'); ?> Dashboard</title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/style.css">
    <?php if (isPassenger()): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/passenger.css">
        <!-- REMOVED LEAFLET CSS -->
    <?php elseif (isDriver()): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/driver.css">
        <!-- REMOVED LEAFLET CSS -->
    <?php elseif (isAdmin()): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/admin.css">
    <?php endif; ?>
    <!-- Add page-specific CSS/JS if needed -->
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <a href="<?php echo $base_url; ?>/public/index.php" class="logo">RideShare</a>
                <ul class="nav-links">
                    <?php if (isLoggedIn()): ?>
                        <li><span>Welcome, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'User'); ?>!</span></li>
                        <?php if (isPassenger()): ?>
                            <li><a href="<?php echo $base_url; ?>/passenger/dashboard.php">Book Ride</a></li>
                            <li><a href="<?php echo $base_url; ?>/passenger/past_rides.php">My Rides</a></li>
                            <li><a href="<?php echo $base_url; ?>/passenger/profile.php">Profile</a></li>
                        <?php elseif (isDriver()): ?>
                            <li><a href="<?php echo $base_url; ?>/driver/dashboard.php">Dashboard</a></li>
                            <li><a href="<?php echo $base_url; ?>/driver/ride_requests.php">Ride Requests</a></li>
                            <li><a href="<?php echo $base_url; ?>/driver/past_rides.php">My Rides</a></li>
                            <li><a href="<?php echo $base_url; ?>/driver/profile.php">Profile</a></li>
                        <?php elseif (isAdmin()): ?>
                            <li><a href="<?php echo $base_url; ?>/admin/dashboard.php">Admin Home</a></li>
                            <li><a href="<?php echo $base_url; ?>/admin/manage_users.php">Users</a></li>
                            <li><a href="<?php echo $base_url; ?>/admin/manage_drivers.php">Drivers</a></li>
                            <li><a href="<?php echo $base_url; ?>/admin/manage_rides.php">Rides</a></li>
                        <?php endif; ?>
                        <li><a href="<?php echo $base_url; ?>/public/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo $base_url; ?>/public/login.php">Login</a></li>
                        <li><a href="<?php echo $base_url; ?>/public/register_passenger.php">Register Passenger</a></li>
                        <li><a href="<?php echo $base_url; ?>/public/register_driver.php">Register Driver</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>
    <main class="main-content">
        <div class="container">
            <?php
            display_message();
            ?>
<!-- Content starts here -->