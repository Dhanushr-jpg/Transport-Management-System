<?php
// AT THE VERY TOP - Ensure error reporting is on for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initial Debug Output
echo "DEBUG: process_driver_status.php - Script reached at " . date('Y-m-d H:i:s') . "<br>";
echo "DEBUG: Request Method: " . $_SERVER["REQUEST_METHOD"] . "<br>";
echo "DEBUG: POST Data: <pre>"; print_r($_POST); echo "</pre>";

require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

echo "DEBUG: Includes loaded. Session ID: " . session_id() . "<br>";

if (!isDriver()) {
    $_SESSION['error_message'] = "Access denied. You are not logged in as a driver.";
    echo "DEBUG ERROR: User is not a driver. Redirecting to login.<br>";
    redirect('../public/login.php');
    exit();
}
echo "DEBUG: Driver check passed. User ID from session: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $driver_user_id = $_SESSION['user_id'];
    $action = $_POST['action'];

    echo "DEBUG: Inside main POST condition. Action: '{$action}', Driver User ID: {$driver_user_id}<br>";

    $new_status = null;
    // Latitude and Longitude might not be sent, or might be empty.
    // We will only use them if they are valid and action is 'go_online'.
    // If they are empty or invalid, we won't update location columns.
    $latitude_str = isset($_POST['driver_latitude']) ? trim($_POST['driver_latitude']) : '';
    $longitude_str = isset($_POST['driver_longitude']) ? trim($_POST['driver_longitude']) : '';

    $latitude = ($latitude_str !== '') ? filter_var($latitude_str, FILTER_VALIDATE_FLOAT) : null;
    $longitude = ($longitude_str !== '') ? filter_var($longitude_str, FILTER_VALIDATE_FLOAT) : null;

    echo "DEBUG: Raw Lat from POST: '{$latitude_str}', Raw Lng from POST: '{$longitude_str}'<br>";
    echo "DEBUG: Parsed Latitude: " . var_export($latitude, true) . ", Parsed Longitude: " . var_export($longitude, true) . "<br>";

    $update_location_columns = false; // Flag to decide if we update lat/lng columns

    if ($action === 'go_online') {
        $new_status = 'online';
        // Check if valid coordinates were somehow provided (e.g., if JS still tried to set them)
        // and if they are actual valid float numbers after parsing.
        if ($latitude !== null && $longitude !== null && $latitude !== false && $longitude !== false) {
            $update_location_columns = true;
            echo "DEBUG: Action 'go_online'. Valid coordinates provided. Will update location.<br>";
        } else {
            echo "DEBUG: Action 'go_online'. No valid coordinates provided (or JS geolocation was removed/failed). Location columns will not be updated.<br>";
            // Set latitude and longitude to NULL to explicitly clear them or ensure they are NULL if inserting.
            // This assumes your DB columns current_latitude and current_longitude are NULLABLE.
            $latitude = null;
            $longitude = null;
        }
    } elseif ($action === 'go_offline') {
        $new_status = 'offline';
        echo "DEBUG: Action is 'go_offline'. New status: 'offline'. Location columns will not be updated.<br>";
    } else {
        $_SESSION['error_message'] = "Invalid action specified: " . htmlspecialchars($action);
        echo "DEBUG ERROR: Invalid action '{$action}'. Redirecting.<br>";
        redirect('../driver/dashboard.php');
        exit();
    }

    if ($new_status) {
        $sql_query = "";
        echo "DEBUG: Preparing to update database with new status: '{$new_status}'.<br>";

        if ($update_location_columns) { // Only if 'go_online' AND valid coords were found
            $sql_query = "UPDATE drivers SET status = ?, current_latitude = ?, current_longitude = ? WHERE user_id = ? AND approval_status = 'approved'";
            $stmt = $conn->prepare($sql_query);
            if (!$stmt) { /* ... error handling ... */ exit(); }
            echo "DEBUG: Binding params for status & location update (sddi): '{$new_status}', " . var_export($latitude,true) . ", " . var_export($longitude,true) . ", {$driver_user_id}<br>";
            $stmt->bind_param("sddi", $new_status, $latitude, $longitude, $driver_user_id);
        } else { // For 'go_offline', or 'go_online' without valid coords
            // If 'go_online' and no valid coords, you might choose to update lat/lng to NULL explicitly.
            // This requires current_latitude and current_longitude to be NULLABLE.
            if ($action === 'go_online') {
                 $sql_query = "UPDATE drivers SET status = ?, current_latitude = NULL, current_longitude = NULL WHERE user_id = ? AND approval_status = 'approved'";
                 echo "DEBUG: 'go_online' without valid coords. Setting lat/lng to NULL in DB.<br>";
            } else { // for go_offline, just update status
                 $sql_query = "UPDATE drivers SET status = ? WHERE user_id = ? AND approval_status = 'approved'";
            }

            $stmt = $conn->prepare($sql_query);
            if (!$stmt) {
                $_SESSION['error_message'] = "DB Error (prepare for status update): " . $conn->error;
                echo "DEBUG ERROR: DB Prepare failed: " . $conn->error . ". SQL: " . $sql_query . ". Redirecting.<br>";
                redirect('../driver/dashboard.php');
                exit();
            }
            echo "DEBUG: Binding params for status update (si): '{$new_status}', {$driver_user_id}<br>";
            $stmt->bind_param("si", $new_status, $driver_user_id);
        }
        echo "DEBUG: SQL to be executed: " . $sql_query . "<br>";

        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            echo "DEBUG: DB Execute successful. Affected rows: " . $affected_rows . "<br>";
            if ($affected_rows > 0) {
                $_SESSION['success_message'] = "Status successfully updated to " . ucfirst($new_status) . ".";
            } else {
                $_SESSION['info_message'] = "Status may already be " . ucfirst($new_status) . ", or your driver account (User ID: {$driver_user_id}) was not found, not approved, or no actual change was needed.";
            }
        } else {
            $_SESSION['error_message'] = "Failed to update status in database: (" . $stmt->errno . ") " . $stmt->error;
            echo "DEBUG ERROR: DB Execute failed: (" . $stmt->errno . ") " . $stmt->error . ". Redirecting.<br>";
        }
        $stmt->close();
    }

    echo "DEBUG: Reaching end of script. Redirecting to driver dashboard.<br>";
    redirect('../driver/dashboard.php');
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request to driver status page.";
    echo "DEBUG ERROR: Request was not POST or 'action' parameter was missing. Redirecting to driver dashboard.<br>";
    redirect('../driver/dashboard.php');
    exit();
}
?>