<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideShare</title>
    <link rel="stylesheet" href="/rideshare/assets/css/style.css">
    <!-- Add page-specific CSS if needed -->
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <a href="/rideshare/public/index.php" class="logo">RideShare</a>
                <ul class="nav-links">
                    <li><a href="/rideshare/public/login.php">Login</a></li>
                    <li><a href="/rideshare/public/register_passenger.php">Register Passenger</a></li>
                    <li><a href="/rideshare/public/register_driver.php">Register Driver</a></li>
                </ul>
            </div>
        </nav>
    </header>
    <main class="main-content">
        <div class="container">
            <?php
            // This assumes functions.php is included by the page using this header
            // If not, uncomment: // require_once __DIR__ . '/functions.php';
            display_message(); // Display success/error messages
            ?>
<!-- Content starts here -->