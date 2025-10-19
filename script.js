// script.js - FINAL COMPLETE VERSION: All Features and Logic

// --- Global Variables and DOM References ---
const noticesList = document.getElementById('notices-list');
const scheduleForm = document.getElementById('schedule-form'); 
const categoryFilter = document.getElementById('category-filter');
const searchBar = document.getElementById('search-bar');
const userRoleSpan = document.getElementById('user-role');

const detailView = document.getElementById('detail-view');
const detailContent = document.getElementById('detail-content');

// References for content switching
const navLinks = document.querySelectorAll('.sidebar .nav-link');
const contentPanels = document.querySelectorAll('.content-panel');

// --- Helper Functions ---

function getCurrentRole() {
    // Falls back to checking the header text set by PHP
    if (userRoleSpan && userRoleSpan.textContent.trim().toUpperCase().includes('ADMIN')) {
        return 'admin';
    }
    return 'user';
}

// --- Schedule Posting (Admin Only) - AJAX FUNCTIONALITY ---

if (scheduleForm) {
    scheduleForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        if (getCurrentRole() !== 'admin') {
            alert("Authorization error: Must be logged in as Admin to post schedules.");
            return;
        }

        const formData = new FormData(scheduleForm);

        try {
            const response = await fetch('post_schedule.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json(); 

            if (result.success) {
                
                scheduleForm.reset(); 
                
                // Switch back to the Home view and refresh the list
                showContent('home'); 
                renderNotices(); 
                
                alert('Schedule Uploaded and Posted Successfully!');

            } else {
                alert('Posting Failed: ' + result.message);
                console.error("Server Error:", result.message);
            }
            
        } catch (error) {
            console.error('Network or system error during upload:', error);
            alert('An unexpected error occurred during file upload.');
        }
    });
}

// --- Schedule Rendering (AJAX/PHP) ---

// --- Schedule Rendering (AJAX/PHP) ---

async function renderNotices() {
    noticesList.innerHTML = '';
    
    // Get filter values
    const category = categoryFilter ? categoryFilter.value : 'all';
    const search = searchBar ? searchBar.value.toLowerCase() : '';
    const role = getCurrentRole();

    // Fetch schedules from PHP/DB
    const params = new URLSearchParams({ category: category, search: search });

    try {
        const response = await fetch(`fetch_schedules.php?${params.toString()}`);
        const data = await response.json();

        if (!data.success) {
            noticesList.innerHTML = `<p style="text-align: center; color: red;">Error fetching schedules: ${data.message}</p>`;
            return;
        }

        const notices = data.schedules;
        
        if (notices.length === 0) {
            noticesList.innerHTML = '<p style="text-align: center;">No active schedules or notices found.</p>';
            return;
        }

        // --- Render each notice card ---
        notices.forEach(notice => {
            const card = document.createElement('div');
            card.className = `notice-card ${notice.category}`;
            
            // 1. Define Download Link HTML (Conditional Logic)
            const downloadLinkHtml = (notice.file_path) ? 
                `<a href="${notice.file_path}" target="_blank" class="download-link" style="color: #007bff; font-weight: 600;">View/Download File <i class="fas fa-download"></i></a>` :
                ''; // Set to empty string if no file path exists
            
            // 2. Define Delete Button
            const deleteButtonHtml = (role === 'admin') ? 
                `<button class="delete-btn" onclick="event.stopPropagation(); deleteSchedule(${notice.id});">X</button>` : 
                '';
            
            // 3. Define Description
            const descriptionHtml = notice.description ? `<p>${notice.description}</p>` : '';

            // 4. Construct Final Card HTML
            card.innerHTML = `
                ${deleteButtonHtml} 
                <h3>${notice.title}</h3>
                ${descriptionHtml}
                <small>Category: <strong>${notice.category}</strong></small>
                <small>Posted: ${new Date(notice.post_date).toLocaleDateString()}</small>
                ${notice.expiry_date ? `<small style="color: red;">Expires: ${new Date(notice.expiry_date).toLocaleDateString()}</small>` : ''}
                
                ${downloadLinkHtml ? '<hr style="border-top: 1px solid #eee;">' : ''}
                <p>${downloadLinkHtml}</p>
            `;
            noticesList.appendChild(card);
        });

    } catch (error) {
        console.error('Fetch error:', error);
        noticesList.innerHTML = '<p style="text-align: center; color: red;">Failed to load data due to a server error.</p>';
    }
}
// --- Admin Delete Function (AJAX/PHP) ---

async function deleteSchedule(id) {
    const role = getCurrentRole();
    
    if (role !== 'admin' || !confirm('Are you sure you want to delete this schedule? This action is permanent and removes the file from the server.')) {
        return;
    }

    try {
        const response = await fetch('delete_schedule.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}`
        });
        const result = await response.json();

        if (result.success) {
            alert('Schedule deleted.');
            renderNotices(); // Refresh the list
        } else {
            alert('Error deleting schedule: ' + result.message); 
        }
    } catch (error) {
        console.error('Network error during deletion:', error);
        alert('An unexpected error occurred during deletion.');
    }
}

// --- User Management Functions (Admin Only) ---

// Final function for deleting a user (called by the table button)
async function deleteUser(userId) {
    if (!confirm('WARNING: Are you sure you want to permanently delete this user?')) {
        return;
    }

    try {
        const response = await fetch('delete_user.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${userId}`
        });
        const result = await response.json();

        if (result.success) {
            alert(result.message);
            renderUsers(); // Refresh the user table instantly
        } else {
            alert('Deletion failed: ' + result.message);
        }
    } catch (error) {
        alert('Network error during user deletion.');
        console.error('Deletion error:', error);
    }
}


// Final function for rendering the user table
async function renderUsers() {
    const manageUsersPanel = document.getElementById('manage-users-content');
    if (!manageUsersPanel) return;

    if (getCurrentRole() !== 'admin') {
        manageUsersPanel.innerHTML = '<p style="color: red;">ERROR: You must be an administrator to view this page.</p>';
        return;
    }
    
    manageUsersPanel.innerHTML = '<h2>Loading Users...</h2>';

    try {
        const response = await fetch('fetch_users.php');
        const data = await response.json();

        if (!data.success) {
            manageUsersPanel.innerHTML = `<p style="color: red;">Error: ${data.message}</p>`;
            return;
        }

        // Get the logged-in admin's username from the header for the self-delete check
        const headerText = userRoleSpan.textContent;
        const currentAdminUsername = headerText.substring(headerText.lastIndexOf(':') + 1).trim();
        
        let tableHtml = `
            <h2>Manage Users</h2>
            <p>Total Registered Users: ${data.users.length}</p>
            <table style="width:100%; border-collapse: collapse; margin-top: 15px; border: 1px solid #ddd;">
                <thead>
                    <tr style="background-color: #f2f2f2;">
                        <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Username</th>
                        <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Role</th>
                        <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Last Login</th>
                        <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Created At</th>
                        <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Actions</th>
                    </tr>
                </thead>
                <tbody>`;

        data.users.forEach(user => {
            // Check if the user is the currently logged-in admin (prevents self-deletion)
            const canDelete = user.username !== currentAdminUsername; 
            
            // Format dates
            const lastLogin = user.last_login ? new Date(user.last_login).toLocaleString() : 'Never';
            const createdAt = user.created_at ? new Date(user.created_at).toLocaleDateString() : 'N/A';
            
            // Define the action button
            const actionButton = canDelete
                ? `<button onclick="deleteUser(${user.id})" style="background-color: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 4px;">Delete</button>`
                : `<button disabled style="background-color: #ccc; color: #666; padding: 5px 10px; border: none; border-radius: 4px;">Delete Self</button>`;

            tableHtml += `
                <tr>
                    <td style="padding: 10px; border: 1px solid #ddd;">${user.username}</td>
                    <td style="padding: 10px; border: 1px solid #ddd;">${user.role.toUpperCase()}</td>
                    <td style="padding: 10px; border: 1px solid #ddd;">${lastLogin}</td>
                    <td style="padding: 10px; border: 1px solid #ddd;">${createdAt}</td>
                    <td style="padding: 10px; border: 1px solid #ddd;">
                        ${actionButton}
                    </td>
                </tr>`;
        });

        tableHtml += `</tbody></table>`;
        manageUsersPanel.innerHTML = tableHtml;

    } catch (error) {
        manageUsersPanel.innerHTML = '<p style="color: red;">Failed to load user data due to network error.</p>';
        console.error('User fetch error:', error);
    }
}


// --- Detail View Functions (Simplified) ---
function showDetailView(id) {
    alert("Use the 'View/Download File' link on the card to open the schedule.");
}

function hideDetailView() {
    const homePanel = document.getElementById('home-content');
    if (homePanel) homePanel.style.display = 'block';
    renderNotices(); 
}

// --- Navigation and Content Switching ---

function showContent(contentId) {
    contentPanels.forEach(panel => {
        panel.style.display = 'none';
    });

    const targetPanel = document.getElementById(contentId + '-content'); 
    
    if (targetPanel) {
        targetPanel.style.display = 'block';
    } else {
        console.warn(`Content panel '${contentId}-content' not found.`);
    }

    navLinks.forEach(link => {
        link.classList.remove('active');
    });

    const activeLink = document.querySelector(`.nav-link[data-content="${contentId}"]`);
    if (activeLink) {
        activeLink.classList.add('active');
    }
}

// --- Initialization ---

document.addEventListener('DOMContentLoaded', () => {
    // Attach event listeners for filtering/searching
    if (categoryFilter) categoryFilter.addEventListener('change', renderNotices);
    if (searchBar) searchBar.addEventListener('input', renderNotices);

    // --- Sidebar Navigation Listener ---
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const contentId = link.getAttribute('data-content');
            showContent(contentId);
            
            // Logic for functionality based on content switch
            if (contentId === 'home') {
                // Home: Reset filters and render notices
                if (searchBar) searchBar.value = '';
                if (categoryFilter) categoryFilter.value = 'all';
                renderNotices(); 
            } else if (contentId === 'manage-users') { 
                // Manage Users: Render user table
                renderUsers(); 
            }
            // System Logs functionality is now removed and no action is needed for it here.
        });
    });

    // --- External Settings Buttons ---
    
    // 1. System Cleanup Button Listener (FINAL RELIABLE ATTACHMENT)
    const cleanupButton = document.getElementById('run-cleanup-btn'); // Targets the ID from dashboard.php
    if (cleanupButton) {
        cleanupButton.addEventListener('click', (e) => {
            e.preventDefault();
            runSystemCleanup(); // Calls the AJAX function
        });
    }

    // 2. Go to Management Button Listener
    const manageLink = document.querySelector('.setting-card a[onclick*="showContent(\'manage-users\')"]');
    if (manageLink) {
        manageLink.addEventListener('click', (e) => {
            e.preventDefault();
            showContent('manage-users');
            renderUsers(); // Call user render function immediately after switching view
        });
    }


    // --- Initial Load ---
    // Set filters to default values first
    if (searchBar) searchBar.value = '';
    if (categoryFilter) categoryFilter.value = 'all';
    
    // Show 'home' content and render notices
    showContent('home'); 
    renderNotices();
});

// --- System Cleanup AJAX Function ---
async function runSystemCleanup() {
    if (getCurrentRole() !== 'admin') {
        alert("Authorization error: Only admins can run cleanup.");
        return;
    }

    if (!confirm("Are you sure you want to delete all expired and active notices? This cannot be undone!")) {
        return;
    }

    try {
        const response = await fetch('system_cleanup.php', {
            method: 'POST'
        });
        const result = await response.json();

        if (result.success) {
            alert(result.message);
            renderNotices(); // refresh notices after cleanup
        } else {
            alert("Cleanup failed: " + result.message);
        }
    } catch (error) {
        console.error("Cleanup error:", error);
        alert("An unexpected error occurred during system cleanup.");
    }
}
