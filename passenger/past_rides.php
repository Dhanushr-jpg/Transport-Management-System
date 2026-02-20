<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isPassenger()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

include '../includes/header.php';

$passenger_id = $_SESSION['user_id'];
$rides = [];

// Fetch past rides for the passenger
// Join with users (for driver name) and drivers table if needed
$sql = "SELECT r.ride_id, r.pickup_location_name, r.dropoff_location_name, r.request_time, r.start_time, r.end_time, r.ride_status, r.fare,
               CONCAT(u_driver.first_name, ' ', u_driver.last_name) AS driver_name,
               f.rating, f.comments
        FROM rides r
        LEFT JOIN drivers d ON r.driver_id = d.driver_id
        LEFT JOIN users u_driver ON d.user_id = u_driver.user_id
        LEFT JOIN feedback f ON r.ride_id = f.ride_id
        WHERE r.passenger_id = ?
        ORDER BY r.request_time DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $passenger_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rides[] = $row;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error fetching rides: " . $conn->error;
}
?>

<div class="past-rides-container">
    <h2>My Past Rides</h2>
    <?php if (empty($rides)): ?>
        <p>You have no past rides.</p>
    <?php else: ?>
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Ride ID</th>
                    <th>Pickup</th>
                    <th>Drop-off</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Driver</th>
                    <th>Fare</th>
                    <th>Rating</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rides as $ride): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ride['ride_id']); ?></td>
                        <td><?php echo htmlspecialchars($ride['pickup_location_name']); ?></td>
                        <td><?php echo htmlspecialchars($ride['dropoff_location_name']); ?></td>
                        <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($ride['request_time']))); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $ride['ride_status']))); ?></td>
                        <td><?php echo htmlspecialchars($ride['driver_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($ride['fare'] ? '₹' . number_format($ride['fare'], 2) : 'N/A'); ?></td>
                        <td>
                            <?php if ($ride['rating']): ?>
                                <?php echo htmlspecialchars($ride['rating']); ?>/5
                            <?php elseif (in_array($ride['ride_status'], ['completed'])): ?>
                                Not Rated
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (in_array($ride['ride_status'], ['completed']) && !$ride['rating']): ?>
                                <a href="feedback.php?ride_id=<?php echo $ride['ride_id']; ?>" class="btn btn-small">Give Feedback</a>
                            <?php elseif ($ride['ride_status'] === 'requested' /* or other cancellable statuses */): ?>
                                <!-- <a href="../public/process_ride_action.php?action=cancel_passenger&ride_id=<?php echo $ride['ride_id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Are you sure you want to cancel this ride?');">Cancel</a> -->
                            <?php endif; ?>
                             <!-- Add view details link if needed -->
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>