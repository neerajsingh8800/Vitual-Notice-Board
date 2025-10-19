<?php
// fetch_schedules.php - FINALIZED: Retrieves schedules, ensuring all notices (with or without file) are fetched.

session_start();
require 'db_connect.php';

header('Content-Type: application/json');

// Authorization check (Must be logged in)
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

// Get filter values from JavaScript request (GET)
$category_filter = $_GET['category'] ?? 'all';
$search_term_input = $_GET['search'] ?? ''; 

$current_date = date('Y-m-d'); 

try {
    // 1. Build the base SQL query (Includes 'description' and uses backticks for stability)
    $sql = "SELECT `id`, `title`, `description`, `category`, `file_path`, `post_date`, `expiry_date` 
            FROM `schedules` 
            WHERE 
                (`expiry_date` IS NULL OR `expiry_date` >= :current_date)";
    
    // 2. Add search filter only if a search term is provided
    $is_searching = !empty($search_term_input);
    if ($is_searching) {
        // The query searches both title and description, regardless of whether file_path is NULL.
        $sql .= " AND (`title` LIKE :search_term OR `description` LIKE :search_term)";
    }
    
    // 3. Add category filter
    if ($category_filter !== 'all') {
        $sql .= " AND `category` = :category_filter";
    }

    $sql .= " ORDER BY `post_date` DESC";
            
    $stmt = $pdo->prepare($sql);
    
    // 4. Bind parameters conditionally
    $stmt->bindParam(':current_date', $current_date);
    
    // BIND FIX: Only bind search_term if the placeholder was added to the SQL query
    if ($is_searching) {
        // Prepare the search term with wildcards for LIKE operator
        $search_param = '%' . $search_term_input . '%'; 
        $stmt->bindParam(':search_term', $search_param);
    }

    // Bind category filter (only if needed)
    if ($category_filter !== 'all') {
        $stmt->bindParam(':category_filter', $category_filter);
    }

    $stmt->execute();
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 5. Return success data
    echo json_encode(['success' => true, 'schedules' => $schedules, 'role' => $_SESSION['role']]);

} catch (PDOException $e) {
    // The developer-facing error message for troubleshooting
    echo json_encode(['success' => false, 'message' => 'SQL Error: ' . $e->getMessage()]);
}
?>