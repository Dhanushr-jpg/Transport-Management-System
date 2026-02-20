<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isDriver()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

$user_id = $_SESSION['user_id'];
$user_info = null;
$driver_info = null;

// Fetch user details
$stmt_user = $conn->prepare("SELECT first_name, last_name, email, phone_number, registration_date FROM users WHERE user_id = ?");
if($stmt_user){
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    if($result_user->num_rows === 1){
        $user_info = $result_user->fetch_assoc();
    }
    $stmt_user->close();
} else {
    $_SESSION['error_message'] = "Error fetching user profile: " . $conn->error;
}

// Fetch driver specific details
$stmt_driver = $conn->prepare("SELECT license_number, vehicle_model, vehicle_plate_number, status, approval_status FROM drivers WHERE user_id = ?");
if($stmt_driver){
    $stmt_driver->bind_param("i", $user_id);
    $stmt_driver->execute();
    $result_driver = $stmt_driver->get_result();
    if($result_driver->num_rows === 1){
        $driver_info = $result_driver->fetch_assoc();
    }
    $stmt_driver->close();
} else {
    $_SESSION['error_message'] = "Error fetching driver details: " . $conn->error;
}


include '../includes/header.php';
?>

<div class="profile-container">
    <h2>My Driver Profile</h2>
    <?php if ($user_info && $driver_info): ?>
        <h3>Personal Information</h3>
        <table class="profile-table">
            <tr><th>First Name:</th><td><?php echo htmlspecialchars($user_info['first_name']); ?></td></tr>
            <tr><th>Last Name:</th><td><?php echo htmlspecialchars($user_info['last_name']); ?></td></tr>
            <tr><th>Email:</th><td><?php echo htmlspecialchars($user_info['email']); ?></td></tr>
            <tr><th>Phone Number:</th><td><?php echo htmlspecialchars($user_info['phone_number']); ?></td></tr>
            <tr><th>Member Since:</th><td><?php echo htmlspecialchars(date('F j, Y', strtotime($user_info['registration_date']))); ?></td></tr>
        </table>

        <h3>Driver Information</h3>
        <table class="profile-table">
            <tr><th>License Number:</th><td><?php echo htmlspecialchars($driver_info['license_number']); ?></td></tr>
            <tr><th>Vehicle Model:</th><td><?php echo htmlspecialchars($driver_info['vehicle_model']); ?></td></tr>
            <tr><th>Vehicle Plate:</th><td><?php echo htmlspecialchars($driver_info['vehicle_plate_number']); ?></td></tr>
            <tr><th>Vehicle Type:</th><td><?php echo htmlspecialchars($driver_info['vehicle_type'] ?? 'N/A'); ?></td></tr>
            <tr><th>Current Status:</th><td class="status-<?php echo htmlspecialchars($driver_info['status']); ?>"><?php echo htmlspecialchars(ucfirst($driver_info['status'])); ?></td></tr>
            <tr><th>Approval Status:</th><td class="status-<?php echo htmlspecialchars($driver_info['approval_status']); ?>"><?php echo htmlspecialchars(ucfirst($driver_info['approval_status'])); ?></td></tr>
        </table>

        <p style="margin-top: 20px;">
            <a href="change_password.php" class="btn btn-secondary">Change Password</a>
            <!-- <a href="edit_driver_profile.php" class="btn btn-secondary">Edit Profile Details</a> -->
        </p>
    <?php else: ?>
        <p>Could not load your complete profile information.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>
```
---
**28. `rideshare/assets/js/driver_map.js`** (Basic map for driver dashboard)
```javascript
document.addEventListener('DOMContentLoaded', function() {
    const mapElement = document.getElementById('driverMap');
    const latInput = document.getElementById('driver_lat'); // From driver dashboard form
    const lngInput = document.getElementById('driver_lng'); // From driver dashboard form

    if (!mapElement) {
        console.info("Driver map element not found on this page.");
        return;
    }

    let driverLat = parseFloat(latInput ? latInput.value : null);
    let driverLng = parseFloat(lngInput ? lngInput.value : null);
    let initialZoom = 10;
    let mapInitialized = false;

    // Default to a generic location if driver's location isn't set yet
    if (isNaN(driverLat) || isNaN(driverLng)) {
        driverLat = 28.6139; // Delhi example
        driverLng = 77.2090;
    } else {
        initialZoom = 14; // Zoom in if location is known
    }

    const map = L.map('driverMap').setView([driverLat, driverLng], initialZoom);
    mapInitialized = true;

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    let driverMarker = null;

    function updateDriverMarker(lat, lng) {
        if (!mapInitialized) return;
        if (driverMarker) {
            driverMarker.setLatLng([lat, lng]);
        } else {
            // You can use a custom car icon here
            // var carIcon = L.icon({ iconUrl: '../assets/images/car_icon.png', iconSize: [38, 38]});
            // driverMarker = L.marker([lat, lng], {icon: carIcon}).addTo(map);
            driverMarker = L.marker([lat, lng]).addTo(map);
        }
        driverMarker.bindPopup("Your Current Location").openPopup();
        map.setView([lat, lng], map.getZoom() < 14 ? 14 : map.getZoom()); // Zoom if needed
    }

    if (!isNaN(driverLat) && !isNaN(driverLng) && (latInput.value && lngInput.value) ) { // only if valid values were present initially
        updateDriverMarker(driverLat, driverLng);
    }

    // If driver clicks "Go Online", their location is fetched by the form's JS.
    // This map could also listen for location updates if you implement periodic updates.
    // For now, it just shows the location known at page load or when "Go Online" is processed.

    // Example: If driver status changes (e.g. via AJAX in a more advanced app), update map
    // This requires more complex event handling or polling.
    // For now, this map is static after initial load unless a "Go Online" provides new coords.

    // If you have an element displaying status, you could observe it for changes.
    const currentDriverStatusElement = document.getElementById('currentDriverStatus');
    if (currentDriverStatusElement) {
        // Could use MutationObserver to detect text changes if status is updated via JS.
        // For simplicity, this map primarily shows initial state or updates on manual action.
    }
});