<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

include '../includes/header.php';

$users = [];
$filter_role = isset($_GET['role']) ? sanitize_input($_GET['role']) : 'all';

$sql = "SELECT user_id, first_name, last_name, email, phone_number, role, registration_date
        FROM users ";

$where_clauses = ["role != 'admin'"]; // Exclude admins from this list by default
$params = [];
$types = "";

if ($filter_role !== 'all' && in_array($filter_role, ['passenger', 'driver'])) {
    $where_clauses[] = "role = ?";
    $params[] = $filter_role;
    $types .= "s";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY registration_date DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if(!empty($params)){
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error fetching users: " . $conn->error;
}
?>

<div class="manage-users-container">
    <h2>Manage Users (Passengers & Drivers Accounts)</h2>
     <div class="filters">
        Filter by role:
        <a href="?role=all" class="<?php echo ($filter_role === 'all') ? 'active' : ''; ?>">All Non-Admins</a> |
        <a href="?role=passenger" class="<?php echo ($filter_role === 'passenger') ? 'active' : ''; ?>">Passengers</a> |
        <a href="?role=driver" class="<?php echo ($filter_role === 'driver') ? 'active' : ''; ?>">Drivers</a>
    </div>

    <?php if (empty($users)): ?>
        <p>No users found matching the criteria.</p>
    <?php else: ?>
        <table class="styled-table">
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                        <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($user['registration_date']))); ?></td>
                        <td>
                            <!-- <a href="edit_user.php?user_id=<?php echo $user['user_id']; ?>" class="btn btn-small">Edit</a> -->
                            <!-- <a href="delete_user.php?user_id=<?php echo $user['user_id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Are you sure? This is irreversible.');">Delete</a> -->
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