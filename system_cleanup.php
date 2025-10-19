<?php
// systemcleanup.php - Debugging Version

session_start();
require 'db_connect.php'; 

header('Content-Type: application/json');

// Debug logging function
function log_cleanup($msg) {
    $logfile = __DIR__ . "/cleanup_log.txt";
    file_put_contents($logfile, "[" . date("Y-m-d H:i:s") . "] " . $msg . "\n", FILE_APPEND);
}

// Check if logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin privileges required.']);
    exit();
}

try {
    // 1. SELECT all files
    $select_stmt = $pdo->prepare("SELECT file_path FROM schedules");
    $select_stmt->execute();
    $files_to_delete = $select_stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Delete all records
    $delete_stmt = $pdo->prepare("DELETE FROM schedules");
    $delete_stmt->execute();
    $rows_deleted = $delete_stmt->rowCount();

    // 3. Delete physical files
    $project_root = dirname(__FILE__) . "/";  
    $files_deleted_count = 0;

    foreach ($files_to_delete as $file_path_relative) {
    if (empty($file_path_relative)) {
        log_cleanup("Skipped empty file path.");
        continue;
    }

    $file_path_absolute = $project_root . $file_path_relative;
    log_cleanup("Trying to delete: " . $file_path_absolute);

    if (is_file($file_path_absolute) && file_exists($file_path_absolute)) {
        if (unlink($file_path_absolute)) {
            $files_deleted_count++;
            log_cleanup("Deleted file: " . $file_path_absolute);
        } else {
            log_cleanup("Failed to delete file: " . $file_path_absolute);
        }
    } else {
        log_cleanup("Not a file or does not exist: " . $file_path_absolute);
    }
}

    echo json_encode([
        'success' => true, 
        'message' => "Cleanup complete! Deleted $rows_deleted notices and $files_deleted_count files."
    ]);

} catch (PDOException $e) {
    log_cleanup("PDO ERROR: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    log_cleanup("GENERAL ERROR: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'General error: ' . $e->getMessage()]);
}
?>
