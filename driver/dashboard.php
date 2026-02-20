<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isDriver()) {
    $_SESSION['error_message'] = "Access denied. Only drivers can access this page.";
    if (isPassenger()) redirect('../passenger/dashboard.php');
    if (isAdmin()) redirect('../admin/dashboard.php');
    redirect('../public/login.php');
}

$driver_user_id = $_SESSION['user_id'];
$driver_info = null;
$driver_status = 'offline'; // Default

// Fetch driver specific info including status
$stmt = $conn->prepare("SELECT d.status, d.current_latitude, d.current_longitude, u.first_name
                        FROM drivers d
                        JOIN users u ON d.user_id = u.user_id
                        WHERE d.user_id = ? AND d.approval_status = 'approved'");
if ($stmt) {
    $stmt->bind_param("i", $driver_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $driver_info = $result->fetch_assoc();
        $driver_status = $driver_info['status'];
    } else {
        // This case should ideally not happen if login was successful and approval is checked
        $_SESSION['error_message'] = "Driver profile not found or not approved. Contact support.";
        // Log out or redirect to an error page. For now, let's clear session and redirect.
        session_destroy();
        redirect('../public/login.php');
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Database error fetching driver status: " . $conn->error;
    // Allow page to load but status might be incorrect or actions fail
}


include '../includes/header.php';
?>

<div class="driver-dashboard">
    <h2>Driver Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($driver_info['first_name'] ?? 'Driver'); ?>!</p>

    <div class="status-section">
        <h3>Your Current Status: <span id="currentDriverStatus" class="status-<?php echo htmlspecialchars($driver_status); ?>"><?php echo htmlspecialchars(ucfirst($driver_status)); ?></span></h3>
        <form action="../public/process_driver_status.php" method="POST" id="statusForm">
            <input type="hidden" name="driver_id" value="<?php echo $driver_user_id; ?>">
            <input type="hidden" id="driver_lat" name="driver_latitude" value="<?php echo htmlspecialchars($driver_info['current_latitude'] ?? ''); ?>">
            <input type="hidden" id="driver_lng" name="driver_longitude" value="<?php echo htmlspecialchars($driver_info['current_longitude'] ?? ''); ?>">

            <?php if ($driver_status === 'offline'): ?>
                <button type="submit" name="action" value="go_online" class="btn btn-success">Go Online</button>
            <?php elseif ($driver_status === 'online'): ?>
                <button type="submit" name="action" value="go_offline" class="btn btn-warning">Go Offline</button>
            <?php // ... other statuses ... ?>
            <?php endif; ?>
        </form>
    </div>

    <!-- DRIVER MAP DIV REMOVED -->

    <div class="quick-links" style="margin-top: 20px;">
        <a href="ride_requests.php" class="btn btn-primary">View Ride Requests</a>
        <a href="past_rides.php" class="btn btn-info">View Ride History</a>
    </div>
</div>

<!-- In rideshare/driver/dashboard.php, REPLACE the existing script block with this: -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const statusForm = document.getElementById('statusForm');
    if (!statusForm) {
        console.warn("DEBUG: statusForm element not found in the DOM.");
        return;
    }

    // No need to get the specific 'go_online' button.
    // The form will submit with whatever button is clicked.
    // The 'action' value will be sent from the clicked button's 'value' attribute.

    console.log("DEBUG: Driver dashboard script loaded. Form submission will be default browser behavior.");

    // Optional: If you still want to set placeholder/null values for lat/lng in hidden fields
    // (though process_driver_status.php will now handle them if missing)
    // const latInput = document.getElementById('driver_lat');
    // const lngInput = document.getElementById('driver_lng');
    // if (latInput) latInput.value = ''; // or some default like '0.0' if your DB needs it
    // if (lngInput) lngInput.value = ''; // or some default like '0.0'
});
</script>
<!-- SCRIPT TAG FOR driver_map.js REMOVED -->

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>