<?php
// login.php - Handles authentication and redirects to the new dashboard structure

session_start();
// NOTE: Assuming db_connect.php is correctly set up
require 'db_connect.php'; 

$error_message = '';

// --- HARDCODED ADMIN CREDENTIALS ---
const SUPER_ADMIN_USER = 'admin';
const SUPER_ADMIN_PASS = 'admin123';
// -----------------------------------

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = trim($_POST['username']);
    $password = trim($_POST['password']); 

    if (empty($username) || empty($password)) {
        $error_message = "Please enter both username and password.";
    } else {
        try {
            
            // --- 1. CHECK FOR HARDCODED SUPER ADMIN ---
            if ($username === SUPER_ADMIN_USER && $password === SUPER_ADMIN_PASS) {
                // Set session for the hardcoded admin
                $_SESSION['user_id'] = 0; // Dummy ID for hardcoded user
                $_SESSION['username'] = SUPER_ADMIN_USER;
                $_SESSION['role'] = 'admin'; 
                
                // Redirect all successful logins to the main dashboard
                header("Location: dashboard.php"); 
                exit(); 
            }

            // --- 2. CHECK DATABASE / AUTO-REGISTER (FOR ALL OTHER USERS) ---
            
            // Check if user exists in the database
            // NOTE: Uses plaintext_password column from the previous steps
            $stmt = $pdo->prepare("SELECT id, plaintext_password, role FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user) {
                // --- USER FOUND (STANDARD LOGIN) ---
                
                // Verify PLAINTEXT password
                if ($password === $user['plaintext_password']) {
                    
                    // LOGIN SUCCESSFUL: Update last_login time
                    $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_stmt->execute([$user['id']]);
                    
                    // Save user details to the session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $user['role']; 
                    
                    // Redirect all successful logins to the main dashboard
                    header("Location: dashboard.php"); 
                    exit(); 
                    
                } else {
                    $error_message = "Invalid password."; 
                }
                
            } else {
                // --- USER NOT FOUND (AUTOMATIC REGISTRATION AS 'USER') ---
                
                // Insert NEW user with the entered (plaintext) credentials and default 'user' role
                $insert_stmt = $pdo->prepare("INSERT INTO users (username, plaintext_password, role, last_login) VALUES (?, ?, 'user', NOW())");
                $insert_stmt->execute([$username, $password]);
                
                // Log the new user in immediately
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'user'; 
                
                // Redirect the newly created user to the main dashboard
                header("Location: dashboard.php"); 
                exit();
            }

        } catch (PDOException $e) {
            $error_message = "A system error occurred. Please try again. (Database Error)"; 
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Login - Virtual Notice Board</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="style.css"> 
</head>
<body class="login-page-wrapper">

    <div id="auth-section" class="container">
        <h2 style="text-align: center; margin-bottom: 25px;">User Login</h2>
        
        <?php if ($error_message): ?>
            <p class="error" style="text-align: center;"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
            <p style="text-align: center; margin-top: 20px;"><small>Admin: admin/admin123. New users auto-register.</small></p>
        </form>
    </div>

</body>
</html>