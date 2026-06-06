<?php
// includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if user session is not set
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Ensure the user has one of the allowed roles
function check_roles($allowed_roles) {
    check_login();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        // Redirect to dashboard with error
        $_SESSION['error'] = "You do not have permission to access that section.";
        header("Location: index.php");
        exit;
    }
}

// Check if a single role is allowed
function check_role($role) {
    check_roles([$role]);
}

// Check if logged in (for login page redirect)
function redirect_if_logged_in() {
    if (isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit;
    }
}
?>
