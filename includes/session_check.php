<?php
// This file should be included at the top of pages that require login.
if (session_status() == PHP_SESSION_NONE) {
    session_start(); // Ensure session is started
}

require_once __DIR__ . '/functions.php'; // Path relative to this file

if (!isLoggedIn()) {
    $_SESSION['error_message'] = "You need to login to access this page.";
    // Determine the correct path to login.php from any directory
    // Assuming 'public' is at the root of where URLs are served.
    // Adjust if your project structure is served differently.
    $login_url = '/rideshare/public/login.php'; // Adjust this if your base URL is different
    // Or calculate relative path:
    // $current_dir_parts = explode(DIRECTORY_SEPARATOR, __DIR__);
    // $public_dir_index = array_search('rideshare', $current_dir_parts) +1;
    // $base_path_parts = array_slice($current_dir_parts, 0, $public_dir_index);
    // $base_path = implode(DIRECTORY_SEPARATOR, $base_path_parts);
    // $login_url = str_replace($_SERVER['DOCUMENT_ROOT'], '', $base_path) . '/public/login.php';

    redirect($login_url); // Use the redirect function from functions.php
}

// Role-specific checks can be added here or in individual dashboard pages
// Example:
// if (basename($_SERVER['PHP_SELF']) == 'admin_page.php' && !isAdmin()) {
//     $_SESSION['error_message'] = "Access denied.";
//     redirect('/rideshare/public/login.php');
// }
?>