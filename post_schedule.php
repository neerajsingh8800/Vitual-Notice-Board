<?php
// post_schedule.php - FINAL VERSION: Returns JSON for clean AJAX handling

session_start();
require 'db_connect.php'; 

header('Content-Type: application/json'); // Set header for JSON response

// 1. Authorization Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Access Denied.']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- Retrieve and Sanitize Form Data ---
    $title = trim($_POST['title']);
    $description = trim($_POST['description']); 
    $category = $_POST['category'];
    $expiry_date = empty($_POST['expiry_date']) ? NULL : $_POST['expiry_date'];
    
    $target_file_relative = NULL;
    $target_file_absolute = NULL;
    $file_uploaded = false;

    // --- 2. Conditional File Upload Handling ---
    if (isset($_FILES["schedule_file"]) && $_FILES["schedule_file"]["error"] === UPLOAD_ERR_OK) {
        
        $file = $_FILES["schedule_file"];
        
        // Define Absolute Path for File Storage (Required for move_uploaded_file)
        $base_dir = __DIR__ . "/";
        $upload_dir = $base_dir . "uploads/"; 
        
        // Create a secure, unique filename
        $filename = basename($file["name"]);
        $file_extension = pathinfo($filename, PATHINFO_EXTENSION);
        $unique_filename = time() . "_" . uniqid() . "." . $file_extension;
        
        $target_file_absolute = $upload_dir . $unique_filename; 
        $target_file_relative = "uploads/" . $unique_filename; // Path saved to DB

        // Move the uploaded file
        if (!move_uploaded_file($file["tmp_name"], $target_file_absolute)) {
            // Error handling needs to return JSON, not die()
            echo json_encode(['success' => false, 'message' => 'Server failed to move file. Check folder permissions.']);
            exit();
        }
        $file_uploaded = true;
    }

    // 3. Database Insertion
    try {
        $sql = "INSERT INTO schedules (title, description, category, file_path, expiry_date) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        
        // Execute with the file path (NULL if not uploaded)
        $stmt->execute([
            $title, 
            $description, 
            $category, 
            $target_file_relative,
            $expiry_date
        ]); 

        // CRITICAL FIX: Return JSON success instead of PHP redirect
        echo json_encode(['success' => true, 'message' => 'Notice posted successfully.']);
        exit(); 
        
    } catch (PDOException $e) {
        // Clean up file on DB failure
        if ($file_uploaded && file_exists($target_file_absolute)) {
            unlink($target_file_absolute);
        }
        echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
        exit();
    }
}

// If access is direct (not POST), return error
echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
?>