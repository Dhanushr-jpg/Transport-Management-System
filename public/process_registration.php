<?php
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    // Sanitize common inputs
    $first_name = sanitize_input($_POST['first_name']);
    $last_name = sanitize_input($_POST['last_name']);
    $email = sanitize_input($_POST['email']);
    $phone_number = sanitize_input($_POST['phone_number']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = sanitize_input($_POST['role']);

    $redirect_page = ($role === 'passenger') ? 'register_passenger.php' : 'register_driver.php';

    // --- Validation ---
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone_number) || empty($password) || empty($confirm_password)) {
        $_SESSION['error_message'] = "All personal information fields are required.";
        redirect($redirect_page);
    }
    // (Add back other personal info validations: strlen, password match, email format, phone format)
    if (strlen($password) < 6) {
         $_SESSION['error_message'] = "Password must be at least 6 characters long.";
         redirect($redirect_page);
    }
    if ($password !== $confirm_password) {
        $_SESSION['error_message'] = "Passwords do not match.";
        redirect($redirect_page);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Invalid email format.";
        redirect($redirect_page);
    }
    if (!preg_match("/^[0-9]{10,15}$/", $phone_number)) {
        $_SESSION['error_message'] = "Invalid phone number format (10-15 digits).";
        redirect($redirect_page);
    }


    // Check if email or phone already exists
    $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? OR phone_number = ?");
    if (!$stmt_check) { die("Prepare failed (check): " . $conn->error); }
    $stmt_check->bind_param("ss", $email, $phone_number);
    $stmt_check->execute();
    $stmt_check->store_result();
    if ($stmt_check->num_rows > 0) {
        $_SESSION['error_message'] = "Email or phone number is already registered.";
        $stmt_check->close();
        redirect($redirect_page);
    }
    $stmt_check->close();

    $hashed_password = hashPassword($password);
    $conn->begin_transaction();

    try {
        $stmt_user = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, phone_number, role) VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmt_user) { throw new Exception("Prepare failed (user insert): " . $conn->error); }
        $stmt_user->bind_param("ssssss", $first_name, $last_name, $email, $hashed_password, $phone_number, $role);

        if ($stmt_user->execute()) {
            $user_id = $stmt_user->insert_id;
            $stmt_user->close();

            if ($role === 'driver') {
                $license_number = sanitize_input($_POST['license_number']);
                $vehicle_model = sanitize_input($_POST['vehicle_model']);
                $vehicle_plate_number = sanitize_input($_POST['vehicle_plate_number']);
                $vehicle_type = sanitize_input($_POST['vehicle_type']);

                if (empty($license_number) || empty($vehicle_model) || empty($vehicle_plate_number) || empty($vehicle_type)) {
                     throw new Exception("All driver-specific fields, including vehicle type, are required.");
                }
                $allowed_vehicle_types = ['Auto', 'Mini', 'SUV', 'Luxury']; // Ensure these match your <select> options
                if (!in_array($vehicle_type, $allowed_vehicle_types)) {
                    throw new Exception("Invalid vehicle type selected: " . htmlspecialchars($vehicle_type));
                }

                // Set approval status
                $approval_status_val = 'pending'; // Define the value for approval_status

                // SQL: List all 6 columns we are inserting.
                // VALUES: Use 6 placeholders '?'
                $stmt_driver = $conn->prepare("INSERT INTO drivers (user_id, license_number, vehicle_model, vehicle_plate_number, vehicle_type, approval_status) VALUES (?, ?, ?, ?, ?, ?)");
                if (!$stmt_driver) { throw new Exception("Prepare failed (driver insert): " . $conn->error); }

                // BIND_PARAM: 6 types and 6 variables
                // i - user_id
                // s - license_number
                // s - vehicle_model
                // s - vehicle_plate_number
                // s - vehicle_type
                // s - approval_status_val
                $stmt_driver->bind_param("isssss",
                    $user_id,
                    $license_number,
                    $vehicle_model,
                    $vehicle_plate_number,
                    $vehicle_type,
                    $approval_status_val // Bind the variable for approval_status
                );

                if (!$stmt_driver->execute()) {
                    // Provide more specific error from MySQL if possible
                    throw new Exception("Error registering driver details: (" . $stmt_driver->errno . ") " . $stmt_driver->error);
                }
                $stmt_driver->close();
                $_SESSION['success_message'] = "Driver registration application submitted! Please wait for admin approval.";
            } else { // Passenger
                $_SESSION['success_message'] = "Passenger registration successful! You can now login.";
            }

            $conn->commit();
            redirect('login.php');

        } else {
            throw new Exception("Error registering user: " . $stmt_user->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        // Display the specific error message from the exception
        $_SESSION['error_message'] = "Registration failed: " . $e->getMessage();
        // Log the detailed error to PHP error log for server-side debugging
        error_log("Rideshare Registration Error: " . $e->getMessage() . " - POST data: " . json_encode($_POST));
        redirect($redirect_page);
    }
} else {
    redirect('index.php');
}
$conn->close(); // Should be reached only if not redirected
?>