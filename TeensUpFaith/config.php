<?php
ob_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_SOCKET', '/home/runner/mysql-run/mysql.sock');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'teensup_faith');

// Application Settings
define('APP_NAME', 'TeensUp Faith');
define('APP_URL', '');
define('UPLOAD_PATH', 'uploads/');
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024); // 50MB
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024);  // 5MB

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
function getDBConnection() {
    $conn = new mysqli();
    $conn->real_connect(null, DB_USER, DB_PASS, DB_NAME, null, DB_SOCKET);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUserID() {
    return $_SESSION['user_id'] ?? null;
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function formatDate($date) {
    return date("M j, Y g:i A", strtotime($date));
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return "just now";
    if ($diff < 3600) return floor($diff / 60) . " minutes ago";
    if ($diff < 86400) return floor($diff / 3600) . " hours ago";
    if ($diff < 604800) return floor($diff / 86400) . " days ago";
    return formatDate($datetime);
}
?>
