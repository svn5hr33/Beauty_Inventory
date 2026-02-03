<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Log the logout activity if user is logged in
if (is_logged_in()) {
    log_activity($conn, $_SESSION['user_id'], 'User Logout', 'users', $_SESSION['user_id'], 'User logged out');
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header("Location: login.php");
exit();
?>
