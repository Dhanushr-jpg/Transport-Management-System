<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isPassenger()) {
    $_SESSION['error_message'] = "Access denied. Only passengers can book rides.";
    redirect('../public/login.php');
}

include '../includes/header.php';
?>

<div class="passenger-dashboard">
    <h2>Book a New Ride</h2>

    <!-- Step 1: Location Input -->
    <div id="step1_location">
        <p>Enter your pickup and drop-off locations.</p>
        <div class="form-row">
            <div class="form-group_column">
                <label for="pickup_location_name">Pickup Location Address:</label>
                <div style="display: flex; gap: 5px;">
                    <input type="text" id="pickup_location_name" name="pickup_location_name_display" placeholder="Type pickup address" required>
                    <button type="button" id="searchPickupBtn" class="btn btn-small">Search</button>
                </div>
                <div id="pickup_results" class="search-results"></div>
            </div>
            <div class="form-group_column">
                <label for="dropoff_location_name">Drop-off Location Address:</label>
                 <div style="display: flex; gap: 5px;">
                    <input type="text" id="dropoff_location_name" name="dropoff_location_name_display" placeholder="Type drop-off address" required>
                    <button type="button" id="searchDropoffBtn" class="btn btn-small">Search</button>
                </div>
                <div id="dropoff_results" class="search-results"></div>
            </div>
        </div>
        <button type="button" id="confirmLocationsBtn" class="btn btn-info">Confirm Locations & See Options</button>
    </div>

    <!-- Step 2: Ride Details & Vehicle Selection (Initially Hidden) -->
    <div id="step2_ride_details" style="display: none; margin-top: 20px;">
        <h3>Ride Details</h3>
        <p><strong>Pickup:</strong> <span id="confirmed_pickup"></span></p>
        <p><strong>Drop-off:</strong> <span id="confirmed_dropoff"></span></p>
        <p><strong>Estimated Distance:</strong> <span id="estimated_distance">Calculating...</span> km</p>

        <h4>Select Vehicle Type:</h4>
        <div id="vehicle_options" class="vehicle-options-grid">
            <!-- Vehicle options will be populated by JavaScript -->
        </div>

        <h3>Estimated Fare: <span id="estimated_fare">₹0.00</span></h3>
        <small id="fare_calculation_note" style="display:none;">Fare: Base + (Rate * Distance)</small>
    </div>

    <!-- Final Booking Form (Data will be populated by JS) -->
    <form action="../public/process_booking.php" method="POST" id="finalBookingForm" style="display: none; margin-top:20px;">
        <input type="hidden" id="final_pickup_name" name="pickup_location_name">
        <input type="hidden" id="final_pickup_lat" name="pickup_latitude">
        <input type="hidden" id="final_pickup_lng" name="pickup_longitude">
        <input type="hidden" id="final_dropoff_name" name="dropoff_location_name">
        <input type="hidden" id="final_dropoff_lat" name="dropoff_latitude">
        <input type="hidden" id="final_dropoff_lng" name="dropoff_longitude">
        <input type="hidden" id="final_vehicle_type" name="vehicle_type">
        <input type="hidden" id="final_fare" name="fare">
        <input type="hidden" id="final_distance" name="distance">

        <button type="submit" name="book_ride" class="btn btn-primary btn-large">Request Ride Now</button>
    </form>
</div>

<!-- Add CSS for vehicle options grid in style.css or passenger.css -->
<style>
.vehicle-options-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}
.vehicle-option {
    border: 1px solid #ddd;
    padding: 15px;
    text-align: center;
    border-radius: 5px;
    cursor: pointer;
    transition: background-color 0.3s, border-color 0.3s;
}
.vehicle-option:hover {
    background-color: #f0f8ff; /* Light AliceBlue */
    border-color: #3498db;
}
.vehicle-option.selected {
    background-color: #d6eaf8; /* A bit darker blue */
    border-color: #2980b9;
    font-weight: bold;
}
.vehicle-option img { /* If you add images */
    width: 50px; height: auto; margin-bottom: 5px;
}
.vehicle-name { font-size: 1.1em; margin-bottom: 5px; }
.vehicle-rate { font-size: 0.9em; color: #555; }
</style>

<script src="../assets/js/passenger_booking_flow.js"></script> <!-- New JS file -->

<?php include '../includes/footer.php'; ?>