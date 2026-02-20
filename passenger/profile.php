<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isPassenger()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

$user_id = $_SESSION['user_id'];
$user_info = null;

$stmt = $conn->prepare("SELECT first_name, last_name, email, phone_number, registration_date FROM users WHERE user_id = ?");
if($stmt){
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows === 1){
        $user_info = $result->fetch_assoc();
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error fetching profile: " . $conn->error;
}

include '../includes/header.php';
?>

<div class="profile-container">
    <h2>My Profile</h2>
    <?php if ($user_info): ?>
        <table class="profile-table">
            <tr>
                <th>First Name:</th>
                <td><?php echo htmlspecialchars($user_info['first_name']); ?></td>
            </tr>
            <tr>
                <th>Last Name:</th>
                <td><?php echo htmlspecialchars($user_info['last_name']); ?></td>
            </tr>
            <tr>
                <th>Email:</th>
                <td><?php echo htmlspecialchars($user_info['email']); ?></td>
            </tr>
            <tr>
                <th>Phone Number:</th>
                <td><?php echo htmlspecialchars($user_info['phone_number']); ?></td>
            </tr>
            <tr>
                <th>Member Since:</th>
                <td><?php echo htmlspecialchars(date('F j, Y', strtotime($user_info['registration_date']))); ?></td>
            </tr>
        </table>
        <p style="margin-top: 20px;">
            <a href="change_password.php" class="btn btn-secondary">Change Password</a>
            <!-- Add link to edit profile details if you implement that feature -->
            <!-- <a href="edit_profile.php" class="btn btn-secondary">Edit Profile</a> -->
        </p>
    <?php else: ?>
        <p>Could not load your profile information.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>