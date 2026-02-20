<?php
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email_or_phone = sanitize_input($_POST['email_or_phone']);
    $password = $_POST['password']; // Don't sanitize password before verification

    if (empty($email_or_phone) || empty($password)) {
        $_SESSION['error_message'] = "Email/Phone and password are required.";
        redirect('login.php');
    }

    $stmt = $conn->prepare("SELECT user_id, first_name, password, role FROM users WHERE email = ? OR phone_number = ?");
    if (!$stmt) {
        $_SESSION['error_message'] = "Database error (prepare failed): " . $conn->error;
        redirect('login.php');
    }
    $stmt->bind_param("ss", $email_or_phone, $email_or_phone);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($user_id, $first_name, $hashed_password_db, $role_db);
        $stmt->fetch();

        if (verifyPassword($password, $hashed_password_db)) {
            $_SESSION['user_id'] = $user_id;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['email'] = (strpos($email_or_phone, '@') !== false) ? $email_or_phone : null; // Store email if it was used for login
            $_SESSION['role'] = $role_db;

            if ($role_db == 'admin') {
                redirect('../admin/dashboard.php');
            } elseif ($role_db == 'driver') {
                $stmt_driver_check = $conn->prepare("SELECT approval_status FROM drivers WHERE user_id = ?");
                if (!$stmt_driver_check) {
                     $_SESSION['error_message'] = "Database error (driver check failed): " . $conn->error;
                     session_destroy(); // Clear potentially partially set session
                     redirect('login.php');
                }
                $stmt_driver_check->bind_param("i", $user_id);
                $stmt_driver_check->execute();
                $stmt_driver_check->bind_result($approval_status);
                $stmt_driver_check->fetch();
                $stmt_driver_check->close();

                if ($approval_status == 'approved') {
                    redirect('../driver/dashboard.php');
                } elseif ($approval_status == 'pending') {
                    $_SESSION['info_message'] = "Your driver account is pending approval. Please check back later.";
                    session_destroy();
                    redirect('login.php');
                } elseif ($approval_status == 'rejected') {
                     $_SESSION['error_message'] = "Your driver account application was rejected. Please contact support.";
                     session_destroy();
                     redirect('login.php');
                } else {
                    $_SESSION['error_message'] = "Driver status unknown. Please contact support.";
                    session_destroy();
                    redirect('login.php');
                }
            } elseif ($role_db == 'passenger') {
                redirect('../passenger/dashboard.php');
            }
        } else {
            $_SESSION['error_message'] = "Invalid email/phone or password.";
            redirect('login.php');
        }
    } else {
        $_SESSION['error_message'] = "Invalid email/phone or password."; // Keep generic for security
        redirect('login.php');
    }
    $stmt->close();
} else {
    redirect('index.php');
}
$conn->close();
?>