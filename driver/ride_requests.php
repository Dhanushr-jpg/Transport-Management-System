<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isDriver()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

include '../includes/header.php';

$driver_user_id = $_SESSION['user_id'];
$driver_data = null; // To store driver's current lat/lng and status

// Get driver's current status and location
$stmt_driver = $conn->prepare("SELECT status, current_latitude, current_longitude, driver_id FROM drivers WHERE user_id = ? AND approval_status = 'approved'");
if($stmt_driver){
    $stmt_driver->bind_param("i", $driver_user_id);
    $stmt_driver->execute();
    $result_driver = $stmt_driver->get_result();
    if($result_driver->num_rows > 0){
        $driver_data = $result_driver->fetch_assoc();
    }
    $stmt_driver->close();
}

if (!$driver_data || $driver_data['status'] !== 'online') {
    $_SESSION['info_message'] = "You must be 'online' to see ride requests.";
    // Allow page to load, but show message or no requests.
    // Or redirect: redirect('../driver/dashboard.php');
}

$ride_requests = [];
if ($driver_data && $driver_data['status'] === 'online') {
    // Fetch 'requested' rides.
    // For simplicity, show all. For realism, filter by proximity to driver_data['current_latitude'], driver_data['current_longitude']
    // Proximity query is complex (Haversine formula).
    $sql = "SELECT r.ride_id, r.pickup_location_name, r.dropoff_location_name, r.pickup_latitude, r.pickup_longitude, r.request_time,
                   u.first_name AS passenger_first_name, u.last_name AS passenger_last_name
            FROM rides r
            JOIN users u ON r.passenger_id = u.user_id
            WHERE r.ride_status = 'requested'
            ORDER BY r.request_time ASC"; // Oldest requests first

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            // Optionally calculate distance here if driver_data lat/lng are available
            // $row['distance_km'] = calculate_distance($driver_data['current_latitude'], $driver_data['current_longitude'], $row['pickup_latitude'], $row['pickup_longitude']);
            $ride_requests[] = $row;
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Error fetching ride requests: " . $conn->error;
    }
}

// Function to calculate distance (Haversine formula) - (Optional, for advanced filtering)
function calculate_distance($lat1, $lon1, $lat2, $lon2, $unit = 'K') {
    if (($lat1 == $lat2) && ($lon1 == $lon2)) {
      return 0;
    } else {
      $theta = $lon1 - $lon2;
      $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) +  cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
      $dist = acos($dist);
      $dist = rad2deg($dist);
      $miles = $dist * 60 * 1.1515;
      $unit = strtoupper($unit);

      if ($unit == "K") {
        return ($miles * 1.609344);
      } else if ($unit == "N") {
        return ($miles * 0.8684);
      } else {
        return $miles;
      }
    }
}

?>

<div class="ride-requests-container">
    <h2>Available Ride Requests</h2>

    <?php if (!$driver_data || $driver_data['status'] !== 'online'): ?>
        <p class="message info">You are currently <?php echo htmlspecialchars($driver_data['status'] ?? 'offline'); ?>. Please go online from your dashboard to see ride requests.</p>
    <?php elseif (empty($ride_requests)): ?>
        <p>No ride requests available at the moment. Please check back soon.</p>
    <?php else: ?>
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Passenger</th>
                    <th>Pickup Address</th>
                    <th>Drop-off Address</th>
                    <th>Requested At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ride_requests as $request): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($request['passenger_first_name'] . ' ' . $request['passenger_last_name']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($request['pickup_location_name']); ?>
                            <!-- Removed Lat/Lng display:
                            <br>
                            <small>(Lat: <?php //echo htmlspecialchars(round($request['pickup_latitude'],4)); ?>, Lng: <?php //echo htmlspecialchars(round($request['pickup_longitude'],4)); ?>)</small>
                            -->
                        </td>
                        <td><?php echo htmlspecialchars($request['dropoff_location_name']); ?></td>
                        <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($request['request_time']))); ?></td>
                        <td>
                            <form action="../public/process_ride_action.php" method="POST" style="display:inline;">
                                <input type="hidden" name="ride_id" value="<?php echo $request['ride_id']; ?>">
                                <input type="hidden" name="driver_id" value="<?php echo $driver_data['driver_id']; ?>">
                                <button type="submit" name="action" value="accept_ride" class="btn btn-small btn-success">Accept</button>
                            </form>
                            <form action="../public/process_ride_action.php" method="POST" style="display:inline;">
                                <input type="hidden" name="ride_id" value="<?php echo $request['ride_id']; ?>">
                                <button type="submit" name="action" value="reject_ride" class="btn btn-small btn-danger">Reject</button>
                                <!-- Reject action might need more thought on what it does to the ride_status -->
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>