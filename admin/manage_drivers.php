<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

include '../includes/header.php';

$drivers = [];
$filter_status = isset($_GET['status']) ? sanitize_input($_GET['status']) : 'all';

$sql = "SELECT d.driver_id, d.user_id, u.first_name, u.last_name, u.email, u.phone_number,
               d.license_number, d.vehicle_model, d.vehicle_plate_number, d.status AS online_status, d.approval_status, u.registration_date
        FROM drivers d
        JOIN users u ON d.user_id = u.user_id ";

$where_clauses = [];
$params = [];
$types = "";

if ($filter_status !== 'all' && in_array($filter_status, ['pending', 'approved', 'rejected'])) {
    $where_clauses[] = "d.approval_status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY u.registration_date DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $drivers[] = $row;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error fetching drivers: " . $conn->error;
}
?>

<div class="manage-drivers-container">
    <h2>Manage Drivers</h2>
    <div class="filters">
        Filter by approval status:
        <a href="?status=all" class="<?php echo ($filter_status === 'all') ? 'active' : ''; ?>">All</a> |
        <a href="?status=pending" class="<?php echo ($filter_status === 'pending') ? 'active' : ''; ?>">Pending</a> |
        <a href="?status=approved" class="<?php echo ($filter_status === 'approved') ? 'active' : ''; ?>">Approved</a> |
        <a href="?status=rejected" class="<?php echo ($filter_status === 'rejected') ? 'active' : ''; ?>">Rejected</a>
    </div>

    <?php if (empty($drivers)): ?>
        <p>No drivers found matching the criteria.</p>
    <?php else: ?>
        <table class="styled-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email/Phone</th>
                    <th>License</th>
                    <th>Vehicle</th>
                    <th>Plate #</th>
                    <th>Online Status</th>
                    <th>Approval Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($drivers as $driver): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($driver['driver_id']); ?></td>
                        <td><?php echo htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($driver['email']); ?><br><?php echo htmlspecialchars($driver['phone_number']); ?></td>
                        <td><?php echo htmlspecialchars($driver['license_number']); ?></td>
                        <td><?php echo htmlspecialchars($driver['vehicle_model']); ?></td>
                        <td><?php echo htmlspecialchars($driver['vehicle_plate_number']); ?></td>
                        <td><?php echo htmlspecialchars($driver['vehicle_type'] ?? 'N/A'); ?></td>
                        <td class="status-<?php echo htmlspecialchars($driver['online_status']); ?>"><?php echo htmlspecialchars(ucfirst($driver['online_status'])); ?></td>
                        <td class="status-<?php echo htmlspecialchars($driver['approval_status']); ?>"><?php echo htmlspecialchars(ucfirst($driver['approval_status'])); ?></td>
                        <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($driver['registration_date']))); ?></td>
                        <td>
                            <?php if ($driver['approval_status'] === 'pending'): ?>
                                <form action="approve_driver.php" method="POST" style="display:inline-block;">
                                    <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-small btn-success">Approve</button>
                                </form>
                                <form action="approve_driver.php" method="POST" style="display:inline-block;">
                                    <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">
                                    <button type="submit" name="action" value="reject" class="btn btn-small btn-danger">Reject</button>
                                </form>
                            <?php elseif ($driver['approval_status'] === 'approved'): ?>
                                <form action="approve_driver.php" method="POST" style="display:inline-block;">
                                    <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">
                                    <button type="submit" name="action" value="reject" class="btn btn-small btn-warning">Revoke (Reject)</button>
                                </form>
                            <?php elseif ($driver['approval_status'] === 'rejected'): ?>
                                 <form action="approve_driver.php" method="POST" style="display:inline-block;">
                                    <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-small btn-success">Re-Approve</button>
                                </form>
                            <?php endif; ?>
                             <!-- Add links to view details, rides, etc. -->
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>