<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

include '../includes/header.php';

$rides = [];
$filter_status = isset($_GET['status']) ? sanitize_input($_GET['status']) : 'all';

$sql = "SELECT r.ride_id, r.pickup_location_name, r.dropoff_location_name, r.request_time, r.start_time, r.end_time,
               r.ride_status, r.fare,
               CONCAT(u_pass.first_name, ' ', u_pass.last_name) AS passenger_name, u_pass.user_id AS passenger_user_id,
               CONCAT(u_driver.first_name, ' ', u_driver.last_name) AS driver_name, d.driver_id AS driver_table_id
        FROM rides r
        JOIN users u_pass ON r.passenger_id = u_pass.user_id
        LEFT JOIN drivers d ON r.driver_id = d.driver_id
        LEFT JOIN users u_driver ON d.user_id = u_driver.user_id ";

$where_clauses = [];
$params = [];
$types = "";

if ($filter_status !== 'all' && !empty($filter_status) ) {
    // Ensure $filter_status is one of the valid ENUM values for ride_status
    $valid_statuses = ['requested', 'accepted', 'ongoing', 'completed', 'cancelled_passenger', 'cancelled_driver', 'rejected_driver'];
    if(in_array($filter_status, $valid_statuses)){
        $where_clauses[] = "r.ride_status = ?";
        $params[] = $filter_status;
        $types .= "s";
    } else {
        // Handle invalid status filter, maybe default to 'all' or show error
        $filter_status = 'all'; // Reset to 'all' if invalid
        $_SESSION['error_message'] = "Invalid ride status filter.";
    }
}


if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY r.request_time DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
     if(!empty($params)){
        $stmt->bind_param($types, ...$params);
    }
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

<div class="manage-rides-container">
    <h2>Manage All Rides</h2>
    <div class="filters">
        Filter by status:
        <a href="?status=all" class="<?php echo ($filter_status === 'all') ? 'active' : ''; ?>">All</a> |
        <a href="?status=requested" class="<?php echo ($filter_status === 'requested') ? 'active' : ''; ?>">Requested</a> |
        <a href="?status=accepted" class="<?php echo ($filter_status === 'accepted') ? 'active' : ''; ?>">Accepted</a> |
        <a href="?status=completed" class="<?php echo ($filter_status === 'completed') ? 'active' : ''; ?>">Completed</a> |
        <a href="?status=cancelled_passenger" class="<?php echo ($filter_status === 'cancelled_passenger') ? 'active' : ''; ?>">Cancelled (Pax)</a>
        <!-- Add more statuses as needed -->
    </div>

    <?php if (empty($rides)): ?>
        <p>No rides found matching the criteria.</p>
    <?php else: ?>
        <table class="styled-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Passenger</th>
                    <th>Driver</th>
                    <th>Pickup</th>
                    <th>Drop-off</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Fare</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rides as $ride): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ride['ride_id']); ?></td>
                        <td><?php echo htmlspecialchars($ride['passenger_name']); ?> (ID: <?php echo $ride['passenger_user_id']; ?>)</td>
                        <td><?php echo htmlspecialchars($ride['driver_name'] ?? 'N/A'); ?> <?php if($ride['driver_table_id']) echo "(ID: ".htmlspecialchars($ride['driver_table_id']).")"; ?></td>
                        <td><?php echo htmlspecialchars($ride['pickup_location_name']); ?></td>
                        <td><?php echo htmlspecialchars($ride['dropoff_location_name']); ?></td>
                        <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($ride['request_time']))); ?></td>
                        <td class="status-<?php echo htmlspecialchars(str_replace('_', '-', $ride['ride_status'])); ?>"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $ride['ride_status']))); ?></td>
                        <td><?php echo htmlspecialchars($ride['fare'] ? '₹' . number_format($ride['fare'], 2) : 'N/A'); ?></td>
                        <td>
                            <!-- <a href="view_ride_details.php?ride_id=<?php echo $ride['ride_id']; ?>" class="btn btn-small">Details</a> -->
                            <small>Actions TBD</small>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>