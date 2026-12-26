<?php
/**
 * Smart Farming Information System (SFIS) User Logout
 */
require_once 'config.php';

// Unset all session variables
$_SESSION = [];

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start a fresh session just to send the flash message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
set_flash_message('You have been logged out successfully.', 'info');

redirect('login.php');
?>
