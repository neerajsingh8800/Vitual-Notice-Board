// script.js - Final Update for Persistence

// --- Global Variables and DOM References ---
// We need to keep a copy of the notices currently in localStorage/view
let noticesCache = []; 

const noticesList = document.getElementById('notices-list');
const noticeForm = document.getElementById('notice-form');
const categoryFilter = document.getElementById('category-filter');
const searchBar = document.getElementById('search-bar');
const userRoleSpan = document.getElementById('user-role');

const detailView = document.getElementById('detail-view');
const detailContent = document.getElementById('detail-content');
const noticeListView = document.getElementById('notice-view'); // The list container

// --- Helper Functions (Role/Data Retrieval) ---

/**
 * Determines the current user's role based on the page context (PHP session or static page).
 */
function getCurrentRole() {
    // 1. Check session storage (for index.php users)
    const storedUser = sessionStorage.getItem('currentUser');
    if (storedUser) {
        return JSON.parse(storedUser).role;
    }
    // 2. Fallback check for the static admin_dashboard.html page itself
    if (window.location.pathname.includes('admin_dashboard.html')) {
        return 'admin';
    }
    return 'user';
}

/**
 * Retrieves notices from localStorage, filters out expired notices, and updates the cache.
 */
function getNoticesFromStorage() {
    let notices = JSON.parse(localStorage.getItem('notices') || '[]');
    const currentDate = new Date().toISOString().split('T')[0]; // YYYY-MM-DD

    // Filter out expired notices (Auto-Expiry)
    const activeNotices = notices.filter(notice => {
        if (!notice.expiryDate) return true;
        return notice.expiryDate >= currentDate;
    });

    // Update localStorage to remove expired ones permanently
    if (activeNotices.length !== notices.length) {
        localStorage.setItem('notices', JSON.stringify(activeNotices));
    }
    
    // Update the cache for quick lookups
    noticesCache = activeNotices;
    return activeNotices;
}

// --- Notice Posting (Admin Only) ---

if (noticeForm) {
    noticeForm.addEventListener('submit', function(e) {
        e.preventDefault();

        if (getCurrentRole() !== 'admin') return;

        const title = document.getElementById('notice-title').value;
        const description = document.getElementById('notice-description').value;
        const category = document.getElementById('notice-category').value;
        const expiryDate = document.getElementById('notice-expiry').value || null;

        let notices = getNoticesFromStorage();

        const newNotice = {
            id: Date.now(), // Unique ID
            title: title,
            description: description,
            category: category,
            postDate: new Date().toISOString(),
            expiryDate: expiryDate
        };

        notices.push(newNotice);
        localStorage.setItem('notices', JSON.stringify(notices)); // Save back to localStorage
        noticeForm.reset();
        
        // *** CRITICAL FIX: Ensure the render runs immediately after save ***
        renderNotices(); 
        
        alert('Notice Posted Locally (Frontend Only)!');
    });
}

// --- Notice Rendering (List View) ---

function renderNotices() {
    let filteredNotices = getNoticesFromStorage();
    const filterCategory = categoryFilter ? categoryFilter.value : 'all';
    const searchTerm = searchBar ? searchBar.value.toLowerCase() : '';
    const role = getCurrentRole();

    // Apply Filters and Search
    if (filterCategory !== 'all') {
        filteredNotices = filteredNotices.filter(notice => notice.category === filterCategory);
    }
    if (searchTerm) {
        filteredNotices = filteredNotices.filter(notice =>
            notice.title.toLowerCase().includes(searchTerm) ||
            notice.description.toLowerCase().includes(searchTerm)
        );
    }

    // Sort by Date (Latest first)
    filteredNotices.sort((a, b) => new Date(b.postDate) - new Date(a.postDate));

    noticesList.innerHTML = '';

    if (filteredNotices.length === 0) {
        noticesList.innerHTML = '<p style="text-align: center;">No active notices found.</p>';
        return;
    }

    filteredNotices.forEach(notice => {
        const card = document.createElement('div');
        card.className = `notice-card ${notice.category}`;
        
        // Add onclick to show detail view upon card click
        card.setAttribute('onclick', `showDetailView(${notice.id})`);

        // Admin Delete Button HTML
        const deleteButtonHtml = (role === 'admin') ? 
            `<button class="delete-btn" onclick="event.stopPropagation(); deleteNotice(${notice.id});">X</button>` : 
            '';

        // Display summary details for the card view
        card.innerHTML = `
            ${deleteButtonHtml} 
            <h3>${notice.title}</h3>
            <p>${notice.description.substring(0, 80)}...</p>
            <small>Category: <strong>${notice.category}</strong></small>
            <small>Posted: ${new Date(notice.postDate).toLocaleDateString()}</small>
        `;
        noticesList.appendChild(card);
    });
}

// --- Detail View (Tab/Modal Functionality) ---

function showDetailView(id) {
    const notice = noticesCache.find(n => n.id === id);
    if (!notice) return;

    const role = getCurrentRole();
    
    // Format dates
    const postDate = new Date(notice.postDate).toLocaleDateString();
    const expiryText = notice.expiryDate ? new Date(notice.expiryDate).toLocaleDateString() : 'N/A';

    let contentHTML = `
        <h3>${notice.title}</h3>
        <p><strong>Category:</strong> ${notice.category}</p>
        <p><strong>Posted:</strong> ${postDate}</p>
        <p><strong>Expires:</strong> ${expiryText}</p>
        <hr>
        <p>${notice.description}</p>
    `;

    // Add Admin actions only if admin is logged in
    if (role === 'admin') {
        contentHTML += `
            <div class="detail-actions" style="margin-top: 20px;">
                <button class="delete-btn" onclick="deleteNotice(${notice.id}); hideDetailView();">Delete Notice</button>
            </div>
        `;
    }

    detailContent.innerHTML = contentHTML;
    
    // Toggle visibility: Hide list, show detail view
    noticeListView.style.display = 'none';
    detailView.style.display = 'block';
}

function hideDetailView() {
    noticeListView.style.display = 'block';
    detailView.style.display = 'none';
    renderNotices(); 
}

// --- Admin Delete Function (Frontend Only) ---

function deleteNotice(id) {
    if (getCurrentRole() !== 'admin' || !confirm('Are you sure you want to delete this notice?')) {
        return;
    }

    let notices = getNoticesFromStorage();
    // Filter out the notice with the matching ID
    notices = notices.filter(notice => notice.id !== id); 
    
    localStorage.setItem('notices', JSON.stringify(notices));
    renderNotices(); 
    alert('Notice deleted.');
}

// --- Initialization ---

// Attach event listeners for filtering/searching
if (categoryFilter) categoryFilter.addEventListener('change', renderNotices);
if (searchBar) searchBar.addEventListener('input', renderNotices);

// --- *** GUARANTEED LOAD FIX *** ---
// The initial render must run immediately after the script loads
// to ensure notices stored in localStorage are displayed.
renderNotices();