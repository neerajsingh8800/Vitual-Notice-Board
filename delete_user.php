<?php
// delete_user.php - Deletes a user record from the database

session_start();
require 'db_connect.php'; 

header('Content-Type: application/json');

// 1. Authorization Check (Must be Admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin privileges required.']);
    exit();
}

// Get user ID from POST data
$user_id = $_POST['id'] ?? null;

if (empty($user_id) || !is_numeric($user_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID received.']);
    exit();
}

// Prevent admin from deleting themselves (optional but recommended)
if ((int)$user_id === (int)$_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete your own account while logged in.']);
    exit();
}

try {
    // We assume the user_preferences and schedules tables use ON DELETE CASCADE
    // If not, you might need to delete records from other tables first.
    
    // 2. Delete the user from the database
    $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $delete_stmt->execute([$user_id]);

    if ($delete_stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found or already deleted.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database operation failed: ' . $e->getMessage()]);
}
?>