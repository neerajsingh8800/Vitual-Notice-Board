<?php
// index.php - Login Form with New Visual Layout

session_start();
// Include the database connection for error checking, if necessary.
// require 'db_connect.php'; 

$error_message = ''; 
// ... (Your POST processing logic and error_message definition would be here) ...

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login - Virtual Notice Board</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="style.css"> 
</head>
<body class="login-page-wrapper">

    <div class="login-split-container">
        
        <div class="login-visual-side">
            <div class="greeting-box">
                <i class="fas fa-bullhorn fa-3x"></i>
                <h1>Secure Member Login</h1>
                <p>Access your centralized hub for schedules, exams, and event notices.</p>
            </div>
            
            <a href="welcome.html" class="back-link">
                <i class="fas fa-arrow-left"></i> Go to Intro Page
            </a>
        </div>

        <div class="login-form-side">
            
            <div id="auth-section" class="container login-form-card">
                <h2><i class="fas fa-lock"></i> Member Login</h2>
                
                <?php if (isset($error_message) && $error_message): ?>
                    <p class="error" style="text-align: center;"><?php echo htmlspecialchars($error_message); ?></p>
                <?php endif; ?>

                <form action="login.php" method="POST"> 
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" placeholder="Username" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-key"></i>
                        <input type="password" name="password" placeholder="Password" required>
                    </div>
                    <button type="submit" class="submit-btn">LOGIN</button>
                    <p style="text-align: center; margin-top: 20px;"><small>New users auto-register on first login.</small></p>
                </form>
            </div>
            
        </div>
    </div>

</body>
</html>