<?php
// delete_schedule.php - Deletes schedule record from DB and file from server

session_start();
require 'db_connect.php';

// Set header for JSON response
header('Content-Type: application/json');

// 1. Authorization Check (Must be Admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Authorization required.']);
    exit();
}

// Get schedule ID from POST data sent by JavaScript
$schedule_id = $_POST['id'] ?? null;

if (empty($schedule_id) || !is_numeric($schedule_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid schedule ID received.']);
    exit();
}

try {
    // 2. Fetch file path (relative path) before deleting the record
    $stmt = $pdo->prepare("SELECT file_path FROM schedules WHERE id = ?");
    $stmt->execute([$schedule_id]);
    $schedule = $stmt->fetch();

    if ($schedule) {
        $file_path_relative = $schedule['file_path'];
        
        // 3. Delete the record from the database FIRST
        // This ensures the record is removed even if the file deletion fails.
        $delete_stmt = $pdo->prepare("DELETE FROM schedules WHERE id = ?");
        $delete_stmt->execute([$schedule_id]);

        // Check if the record was deleted (optional, but good practice)
        if ($delete_stmt->rowCount() === 0) {
             echo json_encode(['success' => false, 'message' => 'Deletion failed: Record was not found.']);
             exit();
        }

        // 4. CONDITIONAL FILE DELETION (THE FIX)
        // Only attempt to delete the file if file_path is NOT NULL and not an empty string
        if (!empty($file_path_relative)) {
            
            // Construct the ABSOLUTE path for file deletion on the server
            $base_dir = __DIR__ . "/"; 
            $file_path_absolute = $base_dir . $file_path_relative;

            // Delete the file from the server
            if (file_exists($file_path_absolute)) {
                if (!unlink($file_path_absolute)) {
                     // Log warning, but continue to report success since DB record is gone
                     error_log("Warning: Could not delete physical file: " . $file_path_absolute);
                }
            }
        }
        
        // 5. Always report success if the database row was successfully removed.
        echo json_encode(['success' => true, 'message' => 'Schedule deleted successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Schedule not found in database.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database operation failed: ' . $e->getMessage()]);
}
?>