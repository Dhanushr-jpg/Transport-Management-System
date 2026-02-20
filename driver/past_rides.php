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
$driver_id_db = null;

// Get the driver_id from drivers table using user_id
$stmt_get_did = $conn->prepare("SELECT driver_id FROM drivers WHERE user_id = ?");
if($stmt_get_did){
    $stmt_get_did->bind_param("i", $driver_user_id);
    $stmt_get_did->execute();
    $res_did = $stmt_get_did->get_result();
    if($res_did->num_rows > 0){
        $driver_id_row = $res_did->fetch_assoc();
        $driver_id_db = $driver_id_row['driver_id'];
    }
    $stmt_get_did->close();
}

$rides = [];
if ($driver_id_db) {
    $sql = "SELECT r.ride_id, r.pickup_location_name, r.dropoff_location_name, r.request_time, r.start_time, r.end_time, r.ride_status, r.fare,
                   CONCAT(u_pass.first_name, ' ', u_pass.last_name) AS passenger_name,
                   f.rating, f.comments AS feedback_comments
            FROM rides r
            JOIN users u_pass ON r.passenger_id = u_pass.user_id
            LEFT JOIN feedback f ON r.ride_id = f.ride_id
            WHERE r.driver_id = ?
            ORDER BY r.request_time DESC";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $driver_id_db);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $rides[] = $row;
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Error fetching rides: " . $conn->error;
    }
} else {
     $_SESSION['error_message'] = "Driver profile not found.";
}
?>

<div class="past-rides-container">
    <h2>My Ride History</h2>
    <?php if (empty($rides)): ?>
        <p>You have no past rides assigned to you.</p>
    <?php else: ?>
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Ride ID</th>
                    <th>Passenger</th>
                    <th>Pickup</th>
                    <th>Drop-off</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Status</th>
                    <th>Fare</th>
                    <th>Feedback</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rides as $ride): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ride['ride_id']); ?></td>
                        <td><?php echo htmlspecialchars($ride['passenger_name']); ?></td>
                        <td><?php echo htmlspecialchars($ride['pickup_location_name']); ?></td>
                        <td><?php echo htmlspecialchars($ride['dropoff_location_name']); ?></td>
                        <td><?php echo htmlspecialchars($ride['start_time'] ? date('Y-m-d H:i', strtotime($ride['start_time'])) : 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($ride['end_time'] ? date('Y-m-d H:i', strtotime($ride['end_time'])) : 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ',$ride['ride_status']))); ?></td>
                        <td><?php echo htmlspecialchars($ride['fare'] ? '₹' . number_format($ride['fare'], 2) : 'N/A'); ?></td>
                        <td>
                            <?php if ($ride['rating']): ?>
                                <?php echo htmlspecialchars($ride['rating']); ?>/5 Stars<br>
                                <small><?php echo htmlspecialchars($ride['feedback_comments']); ?></small>
                            <?php else: ?>
                                No feedback yet
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($ride['ride_status'] === 'accepted'): // Assumes 'accepted' is the 'ongoing' state for this simple model ?>
                                <form action="../public/process_ride_action.php" method="POST">
                                    <input type="hidden" name="ride_id" value="<?php echo $ride['ride_id']; ?>">
                                    <button type="submit" name="action" value="complete_ride" class="btn btn-small btn-success">Mark Complete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>