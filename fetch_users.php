<?php
// fetch_users.php - FINAL FIX: Ensures data is retrieved using correct DB column names

session_start();
require 'db_connect.php'; 

header('Content-Type: application/json');

// Check if logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin access required.']);
    exit();
}

try {
    // CRITICAL: Using the columns as seen in your phpMyAdmin screenshot.
    // If this still fails, the problem is with the database state or connection.
    $sql = "SELECT id, username, role, last_login, created_at FROM users ORDER BY created_at DESC";
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'users' => $users]);

} catch (PDOException $e) {
    // If the database query fails, we must return the actual error code for debugging.
    echo json_encode(['success' => false, 'message' => 'DB Query Failed: ' . $e->getMessage()]);
}
?>