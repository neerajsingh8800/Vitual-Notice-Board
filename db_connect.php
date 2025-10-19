<?php
// config.php - Central database connection file

$host     = "sql306.infinityfree.com"; // replace with your actual InfinityFree MySQL hostname
$dbname   = "if0_40102795_noticedb";     // replace with your database name
$username = "if0_40102795";            // replace with your InfinityFree username
$password = "Nick1095";     // replace with your InfinityFree DB password

try {
    // PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Enable PDO error mode (Exceptions for debugging)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // If connection fails, stop execution and show error
    die("Database connection failed: " . $e->getMessage());
}
?>
