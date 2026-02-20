<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    $_SESSION['error_message'] = "Access denied. Admin area only.";
    if (isPassenger()) redirect('../passenger/dashboard.php');
    if (isDriver()) redirect('../driver/dashboard.php');
    redirect('../public/login.php');
}

include '../includes/header.php';

// Fetch some quick stats for the dashboard
$stats = [
    'total_users' => 0,
    'total_drivers' => 0,
    'pending_drivers' => 0,
    'total_rides' => 0,
    'completed_rides' => 0,
];

$result_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'");
if ($result_users) $stats['total_users'] = $result_users->fetch_assoc()['count'];

$result_drivers = $conn->query("SELECT COUNT(*) as count, SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending FROM drivers");
if ($result_drivers) {
    $row = $result_drivers->fetch_assoc();
    $stats['total_drivers'] = $row['count'];
    $stats['pending_drivers'] = $row['pending'];
}

$result_rides = $conn->query("SELECT COUNT(*) as count, SUM(CASE WHEN ride_status = 'completed' THEN 1 ELSE 0 END) as completed FROM rides");
if ($result_rides) {
    $row = $result_rides->fetch_assoc();
    $stats['total_rides'] = $row['count'];
    $stats['completed_rides'] = $row['completed'];
}

?>

<div class="admin-dashboard">
    <h2>Admin Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Admin'); ?>!</p>

    <div class="dashboard-stats">
        <div class="stat-card">
            <h3>Total Users</h3>
            <p><?php echo $stats['total_users']; ?></p>
            <a href="manage_users.php">Manage Users</a>
        </div>
        <div class="stat-card">
            <h3>Total Drivers</h3>
            <p><?php echo $stats['total_drivers']; ?></p>
            <a href="manage_drivers.php">Manage Drivers</a>
        </div>
        <div class="stat-card <?php echo ($stats['pending_drivers'] > 0) ? 'warning' : ''; ?>">
            <h3>Pending Approvals</h3>
            <p><?php echo $stats['pending_drivers']; ?></p>
            <a href="manage_drivers.php?status=pending">Review Drivers</a>
        </div>
        <div class="stat-card">
            <h3>Total Rides</h3>
            <p><?php echo $stats['total_rides']; ?></p>
            <a href="manage_rides.php">Manage Rides</a>
        </div>
        <div class="stat-card">
            <h3>Completed Rides</h3>
            <p><?php echo $stats['completed_rides']; ?></p>
            <a href="manage_rides.php?status=completed">View Completed</a>
        </div>
    </div>

    <!-- Add more sections for recent activity, charts, etc. if desired -->

</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>