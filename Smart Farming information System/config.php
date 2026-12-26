<?php
/**
 * Smart Farming Information System (SFIS) Configuration
 * Sets up PDO Connection and utility helpers.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials (Default XAMPP configuration)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sfis_db');

try {
    // Create PDO database connection
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    // Elegant fallback if database doesn't exist yet or connection fails
    // This allows farmers/developers to see a clean instructions page instead of a raw stack trace.
    $_SESSION['db_connection_error'] = $e->getMessage();
}

// Check if database connection failed
function check_db_connection() {
    global $pdo;
    if (!isset($pdo)) {
        return false;
    }
    return true;
}

// Helper to redirect users
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Helper to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Ensure user is logged in, else redirect to login page
function require_login() {
    if (!is_logged_in()) {
        set_flash_message('Please log in to access the system.', 'warning');
        redirect('login.php');
    }
}

// Set a flash notification message (stored in session, displayed once)
function set_flash_message($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type; // e.g. success, danger, warning, info
}

// Get and clear flash notification message
function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $msg = [
            'message' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return $msg;
    }
    return null;
}

// Sanitize HTML output to prevent XSS
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Helper to format currency
function format_currency($amount) {
    return '₦' . number_format((float)$amount, 2);
}

// Helper to format date
function format_date($date_str) {
    if (empty($date_str)) return 'N/A';
    return date('M d, Y', strtotime($date_str));
}
?>
