<?php
// dashboard.php - The Main Application View

session_start();

require 'db_connect.php';

// Ensure user is logged in. If not, redirect to the login page.
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['role'];
$username = $_SESSION['username'];
$is_admin = ($user_role === 'admin');

// Logic to set the dynamic sidebar title
$sidebar_title = ($is_admin) ? 'VNB Admin' : 'VNB User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Virtual Notice Board</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="style.css"> 
</head>
<body class="app-wrapper">

    <div class="sidebar">
        <h2><i class="fas fa-bell"></i> <?php echo $sidebar_title; ?></h2> 
        <a href="#" class="nav-link active" data-content="home"><i class="fas fa-home"></i> Home (All Notices)</a>
        
        <?php if ($is_admin): ?>
            <a href="#" class="nav-link" data-content="post-notice"><i class="fas fa-plus-circle"></i> Post New Notice</a>
            <a href="#" class="nav-link" data-content="manage-users"><i class="fas fa-users"></i> Manage Users</a>
        <?php endif; ?>
        
        <a href="#" class="nav-link" data-content="settings" style="margin-top: auto;"><i class="fas fa-cog"></i> Settings</a>
    </div>

    <div class="main-content">
        <div class="header-bar">
            <p>Logged in as: <span id="user-role"><?php echo strtoupper($user_role); ?></span> (User: <?php echo htmlspecialchars($username); ?>)</p>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a> 
        </div>

        <div id="dashboard-content-area">

            <div id="home-content" class="content-panel active">
                <div id="notice-view">
                    <h2>Active Notices</h2>
                    <div class="filters">
                        <input type="text" id="search-bar" placeholder="Search by keyword...">
                        <select id="category-filter">
                            <option value="all">All Categories</option>
                            <option value="Exam">Exam</option>
                            <option value="Event">Event</option>
                            <option value="Holiday">Holiday</option>
                            <option value="General">General</option>
                        </select>
                    </div>
                    <div id="notices-list" class="notices-grid">
                        </div>
                </div>
            </div>

            <?php if ($is_admin): ?>
            <div id="post-notice-content" class="content-panel" style="display: none;">
                <h2>Post a New Schedule/Notice (File Upload)</h2>
                
                <form id="schedule-form" action="post_schedule.php" method="POST" enctype="multipart/form-data">
                    
                    <input type="text" id="schedule-title" name="title" placeholder="Title of Schedule/Notice" required>
                    
                    <textarea id="schedule-description" name="description" placeholder="Short Description/Summary (Optional)" rows="3"></textarea>

                    <select id="schedule-category" name="category" required>
                        <option value="" disabled selected>Select Category</option>
                        <option value="Exam">Exam</option>
                        <option value="Event">Event</option>
                        <option value="Holiday">Holiday</option>
                        <option value="General">General</option>
                    </select>
                    
                    <label for="schedule-expiry" style="display: block; margin-top: 15px;">Expiry Date (Optional):</label>
                    <input type="date" id="schedule-expiry" name="expiry_date" style="margin-bottom: 15px;">
                    
                    <label for="schedule-file" style="display: block; margin-top: 15px; font-weight: 600;">Upload Schedule File (PDF/Image):</label>

<!-- Hidden file input -->
<input type="file" id="schedule-file" name="schedule_file" accept=".pdf,.doc,.docx,.jpg,.png" style="display: none;">

<!-- Styled label acts as button -->
<label for="schedule-file" class="upload-btn">Choose File</label>

<button type="submit">Upload & Post Schedule</button>

                </form>
            </div>

            <div id="manage-users-content" class="content-panel" style="display: none;">
                <h2>Manage Users</h2>
                <p>User management features will go here.</p>
            </div>
            <?php endif; ?>

            <div id="settings-content" class="content-panel" style="display: none;">
                <h2>Settings</h2>
                <div class="settings-grid">
                    
                    <?php if ($is_admin): ?>
                    <div class="setting-card admin-feature">
                        <h3><i class="fas fa-database"></i> System Cleanup</h3>
                        <p>Remove all expired notices and clean temporary files.</p>
                        <button id="run-cleanup-btn" style="background: #dc3545;">Run Cleanup</button> 
                    </div>
                    
                    <?php else: ?>
                    <p>No special settings available for this user role.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div id="detail-view" class="panel" style="display: none;">
                <button onclick="hideDetailView()">Back to List</button>
                <div id="detail-content"></div>
            </div>

        </div> 
    </div> 
    <script src="script.js"></script>
</body>
</html>