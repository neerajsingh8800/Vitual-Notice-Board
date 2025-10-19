<?php
// fetch_logs.php - Fetches contents of the application log file

session_start();

// Ensure db_connect is included (for security context, though not used for reading the log file)
require 'db_connect.php'; 

// Authorization check (Must be Admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied. Admin privileges required to view logs.");
}

$log_file = 'app_logs.txt';
$log_path = __DIR__ . '/' . $log_file;

// Check if the log file exists
if (file_exists($log_path)) {
    // Read the entire file content
    $log_content = file_get_contents($log_path);
    
    // Set header to plain text (not JSON)
    header('Content-Type: text/plain');
    echo $log_content;
} else {
    header('Content-Type: text/plain');
    echo "Log file not found at: " . $log_path;
}
?>