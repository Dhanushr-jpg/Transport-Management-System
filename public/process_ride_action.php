<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';
require_once '../includes/functions.php';

if (!isDriver() && !isPassenger()) { // Passengers might use this for cancellation later
    $_SESSION['error_message'] = "Access denied.";
    redirect('../public/login.php');
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && isset($_POST['ride_id'])) {
    $ride_id = (int)$_POST['ride_id'];
    $action = $_POST['action'];
    $current_user_id = $_SESSION['user_id'];
    $driver_id_from_db = null; // from drivers table if action is by driver

    // Driver specific actions
    if (isDriver()) {
        $stmt_get_driver = $conn->prepare("SELECT driver_id FROM drivers WHERE user_id = ? AND approval_status = 'approved'");
        if($stmt_get_driver) {
            $stmt_get_driver->bind_param("i", $current_user_id);
            $stmt_get_driver->execute();
            $result_driver = $stmt_get_driver->get_result();
            if($result_driver->num_rows > 0){
                $driver_row = $result_driver->fetch_assoc();
                $driver_id_from_db = $driver_row['driver_id'];
            }
            $stmt_get_driver->close();
        }
        if(!$driver_id_from_db){
            $_SESSION['error_message'] = "Driver profile not found or not approved.";
            redirect('../driver/dashboard.php');
        }


        if ($action === 'accept_ride') {
            // Check if ride is still 'requested' and driver is 'online'
            $conn->begin_transaction();
            try {
                // Lock the ride row to prevent race conditions if multiple drivers try to accept
                $stmt_check_ride = $conn->prepare("SELECT ride_status FROM rides WHERE ride_id = ? AND ride_status = 'requested' FOR UPDATE");
                if (!$stmt_check_ride) throw new Exception("DB Error (check ride): " . $conn->error);
                $stmt_check_ride->bind_param("i", $ride_id);
                $stmt_check_ride->execute();
                $result_ride = $stmt_check_ride->get_result();

                if ($result_ride->num_rows == 1) {
                    $stmt_accept = $conn->prepare("UPDATE rides SET driver_id = ?, ride_status = 'accepted', start_time = NOW() WHERE ride_id = ? AND ride_status = 'requested'");
                    if (!$stmt_accept) throw new Exception("DB Error (accept ride): " . $conn->error);
                    $stmt_accept->bind_param("ii", $driver_id_from_db, $ride_id);

                    $stmt_update_driver = $conn->prepare("UPDATE drivers SET status = 'on_ride' WHERE driver_id = ? AND status = 'online'");
                     if (!$stmt_update_driver) throw new Exception("DB Error (update driver): " . $conn->error);
                    $stmt_update_driver->bind_param("i", $driver_id_from_db);

                    if ($stmt_accept->execute() && $stmt_update_driver->execute()) {
                        if ($stmt_accept->affected_rows > 0 && $stmt_update_driver->affected_rows > 0) {
                            $conn->commit();
                            $_SESSION['success_message'] = "Ride #$ride_id accepted successfully!";
                        } else {
                             throw new Exception("Could not accept ride or update driver status (already accepted or driver not online?).");
                        }
                    } else {
                        throw new Exception("Failed to execute ride acceptance or driver status update.");
                    }
                    $stmt_accept->close();
                    $stmt_update_driver->close();
                } else {
                    throw new Exception("Ride no longer available or already accepted.");
                }
                $stmt_check_ride->close();
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = "Error accepting ride: " . $e->getMessage();
            }
            redirect('../driver/ride_requests.php');

        } elseif ($action === 'reject_ride') {
            // For simplicity, we don't store who rejected. Could add a `rejected_by_drivers` table or field.
            // Here, 'rejected_driver' status means "a driver rejected it, so it goes back to pool or is marked".
            // A better system might re-assign or notify other drivers.
            // For now, let's just assume rejection means it's no longer specifically for this driver.
            // If we want to mark that THIS driver rejected it, we need more logic.
            // For now, this action does not change ride status in DB, driver just ignores it.
            // If you want a formal 'rejected_by_this_driver' list, that's more complex.
            $_SESSION['info_message'] = "Ride #$ride_id ignored.";
            redirect('../driver/ride_requests.php');

        } elseif ($action === 'complete_ride') {
            // Driver marks their current accepted ride as complete
            // Calculate fare here based on duration/distance if implemented
            $fare = 50.00; // Placeholder fare

            $conn->begin_transaction();
            try {
                $stmt_complete = $conn->prepare("UPDATE rides SET ride_status = 'completed', end_time = NOW(), fare = ? WHERE ride_id = ? AND driver_id = ? AND ride_status = 'ongoing'"); // or 'accepted' if no 'ongoing' step
                // Assuming ride becomes 'ongoing' after acceptance. If it stays 'accepted' until completion, use that.
                // For this simple version, let's assume 'accepted' is the active state for driver.
                // So, change 'accepted' to 'completed'.
                $stmt_complete_alt = $conn->prepare("UPDATE rides SET ride_status = 'completed', end_time = NOW(), fare = ? WHERE ride_id = ? AND driver_id = ? AND ride_status = 'accepted'");


                if (!$stmt_complete_alt) throw new Exception("DB Error (complete ride): " . $conn->error);
                $stmt_complete_alt->bind_param("dii", $fare, $ride_id, $driver_id_from_db);

                $stmt_update_driver = $conn->prepare("UPDATE drivers SET status = 'online' WHERE driver_id = ? AND status = 'on_ride'");
                if (!$stmt_update_driver) throw new Exception("DB Error (update driver status): " . $conn->error);
                $stmt_update_driver->bind_param("i", $driver_id_from_db);

                if ($stmt_complete_alt->execute() && $stmt_update_driver->execute()) {
                     if ($stmt_complete_alt->affected_rows > 0 && $stmt_update_driver->affected_rows > 0) {
                        $conn->commit();
                        $_SESSION['success_message'] = "Ride #$ride_id marked as completed. Fare: ₹" . number_format($fare, 2);
                     } else {
                        throw new Exception("Could not complete ride or update status. Ride not in 'accepted' state or not assigned to you?");
                     }
                } else {
                    throw new Exception("Failed to execute ride completion or driver status update.");
                }
                $stmt_complete_alt->close();
                $stmt_update_driver->close();

            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = "Error completing ride: " . $e->getMessage();
            }
            redirect('../driver/dashboard.php'); // Or past_rides.php

        } else {
            $_SESSION['error_message'] = "Invalid action for driver.";
            redirect('../driver/dashboard.php');
        }
    }
    // Passenger actions (e.g., cancellation) - to be expanded if needed
    elseif (isPassenger()) {
        if ($action === 'cancel_passenger') {
            $stmt = $conn->prepare("UPDATE rides SET ride_status = 'cancelled_passenger'
                                    WHERE ride_id = ? AND passenger_id = ? AND ride_status IN ('requested', 'accepted')");
            if(!$stmt) {
                $_SESSION['error_message'] = "DB Error (cancel): " . $conn->error;
                redirect('../passenger/past_rides.php');
            }
            $stmt->bind_param("ii", $ride_id, $current_user_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success_message'] = "Ride #$ride_id cancelled successfully.";
                    // If ride was 'accepted', also set the driver back to 'online'
                    // This requires finding the driver_id of the cancelled ride.
                    $stmt_get_driver_for_cancelled_ride = $conn->prepare("SELECT driver_id FROM rides WHERE ride_id = ?");
                    if($stmt_get_driver_for_cancelled_ride){
                        $stmt_get_driver_for_cancelled_ride->bind_param("i", $ride_id);
                        $stmt_get_driver_for_cancelled_ride->execute();
                        $res_driver_cancelled = $stmt_get_driver_for_cancelled_ride->get_result();
                        if($res_driver_cancelled->num_rows > 0){
                            $cancelled_driver_info = $res_driver_cancelled->fetch_assoc();
                            if($cancelled_driver_info['driver_id']){
                                $stmt_free_driver = $conn->prepare("UPDATE drivers SET status = 'online' WHERE driver_id = ? AND status = 'on_ride'");
                                if($stmt_free_driver){
                                    $stmt_free_driver->bind_param("i", $cancelled_driver_info['driver_id']);
                                    $stmt_free_driver->execute();
                                    $stmt_free_driver->close();
                                }
                            }
                        }
                        $stmt_get_driver_for_cancelled_ride->close();
                    }
                } else {
                    $_SESSION['error_message'] = "Could not cancel ride #$ride_id (already started, completed, or not yours?).";
                }
            } else {
                $_SESSION['error_message'] = "Failed to cancel ride: " . $stmt->error;
            }
            $stmt->close();
            redirect('../passenger/past_rides.php');
        } else {
            $_SESSION['error_message'] = "Invalid action for passenger.";
            redirect('../passenger/dashboard.php');
        }
    }

} else {
    // Redirect if accessed improperly
    if (isDriver()) redirect('../driver/dashboard.php');
    elseif (isPassenger()) redirect('../passenger/dashboard.php');
    else redirect('../public/login.php');
}
$conn->close();
?>