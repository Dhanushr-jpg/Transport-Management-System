<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isPassenger()) {
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

$ride_id = isset($_GET['ride_id']) ? (int)$_GET['ride_id'] : 0;
$passenger_id = $_SESSION['user_id'];
$ride_info = null;

if (!$ride_id) {
    $_SESSION['error_message'] = "Invalid ride ID.";
    redirect('past_rides.php');
}

// Fetch ride details to ensure it belongs to the passenger and is completed and not yet rated
$stmt = $conn->prepare("SELECT r.* FROM rides r LEFT JOIN feedback f ON r.ride_id = f.ride_id
                        WHERE r.ride_id = ? AND r.passenger_id = ? AND r.ride_status = 'completed' AND f.feedback_id IS NULL");
if ($stmt) {
    $stmt->bind_param("ii", $ride_id, $passenger_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $ride_info = $result->fetch_assoc();
    } else {
        $_SESSION['error_message'] = "Ride not found, already rated, or not eligible for feedback.";
        redirect('past_rides.php');
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Database error: " . $conn->error;
    redirect('past_rides.php');
}


include '../includes/header.php';
?>

<div class="feedback-form-container">
    <h2>Provide Feedback for Ride #<?php echo htmlspecialchars($ride_id); ?></h2>
    <p><strong>From:</strong> <?php echo htmlspecialchars($ride_info['pickup_location_name']); ?></p>
    <p><strong>To:</strong> <?php echo htmlspecialchars($ride_info['dropoff_location_name']); ?></p>

    <form action="../public/process_feedback.php" method="POST" class="modern-form">
        <input type="hidden" name="ride_id" value="<?php echo htmlspecialchars($ride_id); ?>">
        <div class="form-group">
            <label for="rating">Rating (1-5):</label>
            <select name="rating" id="rating" required>
                <option value="">-- Select Rating --</option>
                <option value="5">5 - Excellent</option>
                <option value="4">4 - Good</option>
                <option value="3">3 - Average</option>
                <option value="2">2 - Fair</option>
                <option value="1">1 - Poor</option>
            </select>
        </div>
        <div class="form-group">
            <label for="comments">Comments (Optional):</label>
            <textarea name="comments" id="comments" rows="4"></textarea>
        </div>
        <button type="submit" name="submit_feedback" class="btn btn-primary">Submit Feedback</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
<?php $conn->close(); ?>