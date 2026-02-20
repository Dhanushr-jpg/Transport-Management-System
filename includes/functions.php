<?php
// Ensure db_connect.php is included before this file if $conn is needed directly,
// or pass $conn to functions that need it.

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hashedPassword) {
    return password_verify($password, $hashedPassword);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isDriver() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'driver';
}

function isPassenger() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'passenger';
}

function redirect($url) {
    // If headers already sent, use JS redirect as a fallback
    if (headers_sent()) {
        echo "<script>window.location.href='" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "';</script>";
    } else {
        header("Location: " . $url);
    }
    exit();
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function display_message() {
    if (isset($_SESSION['success_message'])) {
        echo '<div class="message success">' . $_SESSION['success_message'] . '</div>';
        unset($_SESSION['success_message']);
    }
    if (isset($_SESSION['error_message'])) {
        echo '<div class="message error">' . $_SESSION['error_message'] . '</div>';
        unset($_SESSION['error_message']);
    }
    if (isset($_SESSION['info_message'])) {
        echo '<div class="message info">' . $_SESSION['info_message'] . '</div>';
        unset($_SESSION['info_message']);
    }
}

// Add more helper functions as needed
// e.g., function getUserById($conn, $user_id) { ... }
// e.g., function getDriverDetails($conn, $user_id) { ... }
?>