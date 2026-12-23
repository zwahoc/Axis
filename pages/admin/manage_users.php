<?php
require_once __DIR__ . '/../../config/config.php';

// Set page variables
$current_page = 'users';
$page_title = 'User Management';
$page_icon = 'fas fa-users';

// Simulated admin data
$admin = [
    'name' => 'Admin User',
    'role' => 'Administrator'
];

// Include header
include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content" style="padding: 100px 40px 40px 40px; min-height: 100vh;">

    <!-- Page Header with Actions -->
    <div style="display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 30px;">
        <div>
            <h2 style="margin: 0 0 10px 0;
                       font-size: 28px;
                       font-weight: 800;
                       color: #000000;">
                Manage Users
            </h2>
            <p style="margin: 0;
                      color: #757575;
                      font-size: 14px;">
                View and manage all registered users
            </p>
        </div>

        <!-- Add User Button -->
        <button onclick="openCreateModal()" style="background: linear-gradient(135deg, #ff6b00 0%, #ff8534 100%);
                       color: #ffffff;
                       border: none;
                       padding: 14px 28px;
                       font-size: 15px;
                       font-weight: 700;
                       cursor: pointer;
                       transition: all 0.3s ease;
                       border-radius: 8px;
                       box-shadow: 0 4px 12px rgba(255, 107, 0, 0.25);
                       display: flex;
                       align-items: center;
                       gap: 10px;
                       white-space: nowrap;"
            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(255, 107, 0, 0.35)'"
            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(255, 107, 0, 0.25)'">
            <i class="fas fa-user-plus"></i>
            Add User
        </button>
    </div>

    <!-- Filter Bar -->
    <div style="background: #ffffff;
                border: 2px solid #e5e5e5;
                padding: 16px 20px;
                margin-bottom: 20px;
                display: flex;
                align-items: center;
                gap: 12px;
                flex-wrap: nowrap;">

        <!-- Search Input with Icon -->
        <div style="flex: 1; position: relative; min-width: 200px;">
            <i class="fas fa-search"
                style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #9e9e9e; font-size: 14px;"></i>
            <input type="text" id="searchInput" placeholder="Search by username or email..." style="width: 100%;
                          padding: 10px 16px 10px 42px;
                          border: 2px solid #e5e5e5;
                          font-size: 14px;
                          transition: all 0.2s ease;
                          border-radius: 6px;
                          background: #fafafa;
                          box-sizing: border-box;"
                onfocus="this.style.borderColor='#ff6b00'; this.style.background='#ffffff'"
                onblur="this.style.borderColor='#e5e5e5'; this.style.background='#fafafa'">
        </div>

        <!-- Role Filter -->
        <div style="position: relative; flex-shrink: 0;">
            <select id="roleFilter" style="padding: 10px 32px 10px 12px;
                           border: 2px solid #e5e5e5;
                           font-size: 13px;
                           cursor: pointer;
                           background: #ffffff;
                           border-radius: 6px;
                           font-weight: 500;
                           width: 120px;
                           transition: all 0.2s ease;
                           appearance: none;
                           -webkit-appearance: none;
                           -moz-appearance: none;" onfocus="this.style.borderColor='#ff6b00'"
                onblur="this.style.borderColor='#e5e5e5'">
                <option value="">All Roles</option>
                <option value="0">Admin</option>
                <option value="1">Customer</option>
            </select>
            <i class="fas fa-chevron-down"
                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #9e9e9e; font-size: 10px; pointer-events: none;"></i>
        </div>

        <!-- Status Filter -->
        <div style="position: relative; flex-shrink: 0;">
            <select id="statusFilter" style="padding: 10px 32px 10px 12px;
                           border: 2px solid #e5e5e5;
                           font-size: 13px;
                           cursor: pointer;
                           background: #ffffff;
                           border-radius: 6px;
                           font-weight: 500;
                           width: 120px;
                           transition: all 0.2s ease;
                           appearance: none;
                           -webkit-appearance: none;
                           -moz-appearance: none;" onfocus="this.style.borderColor='#ff6b00'"
                onblur="this.style.borderColor='#e5e5e5'">
                <option value="">All Status</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
            <i class="fas fa-chevron-down"
                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #9e9e9e; font-size: 10px; pointer-events: none;"></i>
        </div>

        <!-- Clear Filters Button -->
        <button onclick="clearFilters()" style="background: transparent;
                       color: #757575;
                       border: 2px solid #e5e5e5;
                       padding: 9px 14px;
                       font-size: 13px;
                       font-weight: 500;
                       cursor: pointer;
                       transition: all 0.2s ease;
                       border-radius: 6px;
                       display: flex;
                       align-items: center;
                       gap: 6px;
                       white-space: nowrap;
                       flex-shrink: 0;" onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
            onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#757575'" title="Clear all filters">
            <i class="fas fa-times"></i>
            Clear
        </button>

        <!-- Results count (updated dynamically) -->
        <div id="filterResultsCount" style="font-size: 12px; color: #9e9e9e; white-space: nowrap; flex-shrink: 0;">
        </div>
    </div>

    <!-- Users Table -->
    <div style="background: #ffffff;
                border: 2px solid #e5e5e5;
                overflow-x: auto;">
        <table style="width: 100%;
                     border-collapse: collapse;
                     table-layout: fixed;">
            <colgroup>
                <col style="width: 25%;">
                <col style="width: 25%;">
                <col style="width: 15%;">
                <col style="width: 18%;">
                <col style="width: 17%;">
            </colgroup>
            <thead style="background: #f5f5f5;">
                <tr>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        User
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Email
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Role
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Registered
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Status
                    </th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
                <tr>
                    <td colspan="5" style="padding: 40px; text-align: center; color: #757575;">
                        <i class="fas fa-spinner fa-spin" style="font-size: 24px;"></i>
                        <p style="margin-top: 10px;">Loading users...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="paginationContainer" style="display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: 30px;">
        <div id="paginationInfo" style="font-size: 14px; color: #757575;">
            Loading...
        </div>
        <div id="paginationButtons" style="display: flex; gap: 8px;">
        </div>
    </div>

</div>

<!-- User Modal (Create/Edit) -->
<div id="userModal" style="display: none;
                           position: fixed;
                           top: 0;
                           left: 0;
                           width: 100%;
                           height: 100%;
                           background: rgba(0, 0, 0, 0.5);
                           z-index: 1000;
                           justify-content: center;
                           align-items: center;">
    <div style="background: #ffffff;
                width: 100%;
                max-width: 500px;
                border-radius: 8px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                max-height: 90vh;
                overflow-y: auto;">

        <!-- Modal Header -->
        <div style="padding: 20px 24px;
                    border-bottom: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;">
            <h3 id="modalTitle" style="margin: 0; font-size: 18px; font-weight: 700; color: #000000;">
                Add User
            </h3>
            <button onclick="closeUserModal()" style="background: none;
                           border: none;
                           font-size: 20px;
                           cursor: pointer;
                           color: #757575;
                           padding: 4px 8px;" onmouseover="this.style.color='#000000'"
                onmouseout="this.style.color='#757575'">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div style="padding: 24px;">
            <input type="hidden" id="editUserId" value="">

            <!-- Username -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Username <span style="color: #c62828;">*</span>
                </label>
                <input type="text" id="modalUsername" style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              transition: border-color 0.2s ease;" onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'" placeholder="Enter username">
            </div>

            <!-- Email -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Email <span style="color: #c62828;">*</span>
                </label>
                <input type="email" id="modalEmail" style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              transition: border-color 0.2s ease;" onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'" placeholder="Enter email">
            </div>

            <!-- Password (only for create) -->
            <div id="passwordField" style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Password <span style="color: #c62828;">*</span>
                </label>
                <input type="password" id="modalPassword" style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              transition: border-color 0.2s ease;" onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'"
                    placeholder="Min 8 chars, uppercase, lowercase, number, special">
            </div>

            <!-- Date of Birth -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Date of Birth
                </label>
                <input type="date" id="modalDOB" style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              transition: border-color 0.2s ease;" onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'">
            </div>

            <!-- Role and Status Row -->
            <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                <!-- Role -->
                <div style="flex: 1;">
                    <label
                        style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                        Role
                    </label>
                    <select id="modalRole" style="width: 100%;
                                   padding: 10px 12px;
                                   border: 2px solid #e5e5e5;
                                   border-radius: 6px;
                                   font-size: 14px;
                                   box-sizing: border-box;
                                   cursor: pointer;
                                   background: #ffffff;" onfocus="this.style.borderColor='#ff6b00'"
                        onblur="this.style.borderColor='#e5e5e5'">
                        <option value="1">Customer</option>
                        <option value="0">Admin</option>
                    </select>
                </div>

                <!-- Status -->
                <div style="flex: 1;">
                    <label
                        style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                        Status
                    </label>
                    <select id="modalStatus" style="width: 100%;
                                   padding: 10px 12px;
                                   border: 2px solid #e5e5e5;
                                   border-radius: 6px;
                                   font-size: 14px;
                                   box-sizing: border-box;
                                   cursor: pointer;
                                   background: #ffffff;" onfocus="this.style.borderColor='#ff6b00'"
                        onblur="this.style.borderColor='#e5e5e5'">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>

            <!-- Email Verified -->
            <div style="margin-bottom: 20px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" id="modalEmailVerified" style="width: 16px; height: 16px; cursor: pointer;">
                    <span style="font-size: 13px; font-weight: 500; color: #000000;">Email Verified</span>
                </label>
            </div>

            <!-- Error Message -->
            <div id="modalError" style="display: none;
                                        background: #ffebee;
                                        color: #c62828;
                                        padding: 10px 12px;
                                        border-radius: 6px;
                                        font-size: 13px;
                                        margin-bottom: 16px;">
            </div>
        </div>

        <!-- Modal Footer -->
        <div style="padding: 16px 24px;
                    border-top: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: flex-end;
                    gap: 12px;">
            <button onclick="closeUserModal()" style="background: #ffffff;
                           color: #757575;
                           border: 2px solid #e5e5e5;
                           padding: 10px 20px;
                           font-size: 14px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;" onmouseover="this.style.borderColor='#757575'"
                onmouseout="this.style.borderColor='#e5e5e5'">
                Cancel
            </button>
            <button onclick="saveUser()" id="saveUserBtn" style="background: #ff6b00;
                           color: #ffffff;
                           border: none;
                           padding: 10px 20px;
                           font-size: 14px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;" onmouseover="this.style.background='#e55a00'"
                onmouseout="this.style.background='#ff6b00'">
                Save User
            </button>
        </div>
    </div>
</div>

<script>
    // Current state
    let currentPage = 1;
    let currentSearch = '';
    let currentRole = '';
    let currentStatus = '';
    let isEditMode = false;

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function () {
        // Load users initially
        loadUsers();

        // Setup dynamic filtering
        setupDynamicFilters();
    });

    // Setup dynamic filtering
    function setupDynamicFilters() {
        // Search input with debounce for performance
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function () {
                console.log('Search triggered:', document.getElementById('searchInput').value);
                applyFilters();
            }, 500); // 500ms debounce
        });

        // Role and Status filters trigger immediately
        document.getElementById('roleFilter').addEventListener('change', function () {
            console.log('Role filter changed:', this.value);
            applyFilters();
        });

        document.getElementById('statusFilter').addEventListener('change', function () {
            console.log('Status filter changed:', this.value);
            applyFilters();
        });
    }

    // Load users via AJAX
    function loadUsers(page = 1) {
        currentPage = page;

        // Build URL with filters (default 10 per page)
        let url = '/Axis/api/admin/users?page=' + page + '&limit=10';
        if (currentSearch) url += '&search=' + encodeURIComponent(currentSearch);
        if (currentRole) url += '&role=' + currentRole;
        if (currentStatus) url += '&status=' + currentStatus;

        console.log('Loading users with URL:', url);
        console.log('Current filters - Search:', currentSearch, 'Role:', currentRole, 'Status:', currentStatus);

        // Show loading
        showLoading();

        // Fetch data
        fetch(url)
            .then(response => {
                console.log('API Response Status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('API Response Data:', data);
                // Add 400ms delay so user can see loading state
                setTimeout(() => {
                    if (data.success) {
                        renderUsers(data.data.users);
                        renderPagination(data.data.pagination);
                    } else {
                        showError(data.message || 'Failed to load users');
                    }
                }, 400);
            })
            .catch(error => {
                console.error('Error loading users:', error);
                showError('An error occurred while loading users');
            });
    }

    // Render users table
    function renderUsers(users) {
        const tbody = document.getElementById('usersTableBody');

        if (users.length === 0) {
            tbody.innerHTML = `
            <tr>
                <td colspan="5" style="padding: 40px; text-align: center; color: #757575;">
                    <i class="fas fa-users" style="font-size: 24px;"></i>
                    <p style="margin-top: 10px;">No users found</p>
                </td>
            </tr>
        `;
            return;
        }

        tbody.innerHTML = users.map(user => {
            // Profile picture or default avatar
            let avatar;
            if (user.ProfilePicture) {
                // ProfilePicture is already base64 encoded from backend
                avatar = `<img src="data:image/jpeg;base64,${user.ProfilePicture}" 
                    style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #e5e5e5;"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div style="display: none; width: 40px; height: 40px; border-radius: 50%; background: #f5f5f5; align-items: center; justify-content: center; border: 2px solid #e5e5e5;">
                    <i class="fas fa-user" style="color: #757575; font-size: 18px;"></i>
                </div>`;
            } else {
                avatar = `<div style="width: 40px; height: 40px; border-radius: 50%; background: #f5f5f5; display: flex; align-items: center; justify-content: center; border: 2px solid #e5e5e5;">
                    <i class="fas fa-user" style="color: #757575; font-size: 18px;"></i>
                </div>`;
            }

            // Google badge
            const googleBadge = user.GoogleID
                ? `<div style="font-size: 11px; color: #4285f4; margin-top: 2px;">
                    <i class="fab fa-google"></i> Google Account
                </div>`
                : '';

            // Role badge
            const roleBg = user.Role == 0 ? 'background: #ff6b00; color: #ffffff;' : 'background: #f5f5f5; color: #757575;';
            const roleText = user.Role == 0 ? 'Admin' : 'Customer';

            // Status badge
            const statusBg = user.Status == 1 ? 'background: #e8f5e9; color: #2e7d32;' : 'background: #ffebee; color: #c62828;';
            const statusText = user.Status == 1 ? 'Active' : 'Inactive';

            // Format date
            const date = new Date(user.CreatedAt);
            const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

            return `
            <tr style="border-bottom: 1px solid #e5e5e5; transition: background 0.2s ease; cursor: pointer;"
                onclick="viewUser(${user.UserID})"
                onmouseover="this.style.background='#fafafa'"
                onmouseout="this.style.background='#ffffff'">
                <td style="padding: 15px 20px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        ${avatar}
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-weight: 700; color: #000000; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                ${escapeHtml(user.Username)}
                            </div>
                            ${googleBadge}
                        </div>
                    </div>
                </td>
                <td style="padding: 15px 20px; color: #555; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    ${escapeHtml(user.Email)}
                </td>
                <td style="padding: 15px 20px;">
                    <span style="display: inline-block; padding: 5px 12px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px; ${roleBg}">
                        ${roleText}
                    </span>
                </td>
                <td style="padding: 15px 20px; color: #757575; font-size: 13px; white-space: nowrap;">
                    ${formattedDate}
                </td>
                <td style="padding: 15px 20px;">
                    <span style="display: inline-block; padding: 5px 12px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px; ${statusBg}">
                        ${statusText}
                    </span>
                </td>
            </tr>
        `;
        }).join('');
    }

    // Open create user modal
    function openCreateModal() {
        isEditMode = false;
        document.getElementById('modalTitle').textContent = 'Add User';
        document.getElementById('saveUserBtn').textContent = 'Create User';
        document.getElementById('editUserId').value = '';

        // Show password field for create
        document.getElementById('passwordField').style.display = 'block';

        // Clear form
        document.getElementById('modalUsername').value = '';
        document.getElementById('modalEmail').value = '';
        document.getElementById('modalPassword').value = '';
        document.getElementById('modalDOB').value = '';
        document.getElementById('modalRole').value = '1';
        document.getElementById('modalStatus').value = '1';
        document.getElementById('modalEmailVerified').checked = false;

        // Hide error
        document.getElementById('modalError').style.display = 'none';

        // Show modal
        document.getElementById('userModal').style.display = 'flex';
    }

    // Close user modal
    function closeUserModal() {
        document.getElementById('userModal').style.display = 'none';
    }

    // View user details
    function viewUser(userId) {
        openViewUserModal(userId);
    }

    // Edit user - fetch user data and open modal
    function editUser(userId) {
        isEditMode = true;
        document.getElementById('modalTitle').textContent = 'Edit User';
        document.getElementById('saveUserBtn').textContent = 'Update User';
        document.getElementById('editUserId').value = userId;

        // Hide password field for edit
        document.getElementById('passwordField').style.display = 'none';

        // Hide error
        document.getElementById('modalError').style.display = 'none';

        // Fetch user data
        fetch('/Axis/api/admin/users/' + userId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const user = data.data;
                    document.getElementById('modalUsername').value = user.Username || '';
                    document.getElementById('modalEmail').value = user.Email || '';
                    document.getElementById('modalDOB').value = user.DOB || '';
                    document.getElementById('modalRole').value = user.Role;
                    document.getElementById('modalStatus').value = user.Status;
                    document.getElementById('modalEmailVerified').checked = user.EmailVerified == 1;

                    // Show modal
                    document.getElementById('userModal').style.display = 'flex';
                } else {
                    alert(data.message || 'Failed to fetch user data');
                }
            })
            .catch(error => {
                console.error('Error fetching user:', error);
                alert('An error occurred while fetching user data');
            });
    }

    // Save user (create or update)
    function saveUser() {
        const errorDiv = document.getElementById('modalError');
        errorDiv.style.display = 'none';

        // Get form values
        const username = document.getElementById('modalUsername').value.trim();
        const email = document.getElementById('modalEmail').value.trim();
        const password = document.getElementById('modalPassword').value;
        const dob = document.getElementById('modalDOB').value;
        const role = parseInt(document.getElementById('modalRole').value);
        const status = parseInt(document.getElementById('modalStatus').value);
        const emailVerified = document.getElementById('modalEmailVerified').checked ? 1 : 0;

        // Basic validation
        if (!username) {
            errorDiv.textContent = 'Username is required';
            errorDiv.style.display = 'block';
            return;
        }

        if (!email) {
            errorDiv.textContent = 'Email is required';
            errorDiv.style.display = 'block';
            return;
        }

        if (!isEditMode && !password) {
            errorDiv.textContent = 'Password is required';
            errorDiv.style.display = 'block';
            return;
        }

        // Build request data
        const data = {
            Username: username,
            Email: email,
            DOB: dob || null,
            Role: role,
            Status: status,
            EmailVerified: emailVerified
        };

        // Add password only for create
        if (!isEditMode) {
            data.Password = password;
        }

        // Determine URL and method
        let url, method;
        if (isEditMode) {
            const userId = document.getElementById('editUserId').value;
            url = '/Axis/api/admin/users/' + userId;
            method = 'PUT';
        } else {
            url = '/Axis/api/admin/users';
            method = 'POST';
        }

        // Disable save button
        const saveBtn = document.getElementById('saveUserBtn');
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        // Send request
        fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        })
            .then(response => response.json())
            .then(result => {
                saveBtn.disabled = false;
                saveBtn.textContent = isEditMode ? 'Update User' : 'Create User';

                if (result.success) {
                    closeUserModal();
                    loadUsers(currentPage);
                    // Use confirm modal for success message (info style, no cancel button)
                    showConfirmModal(
                        isEditMode ? 'User Updated' : 'User Created',
                        result.message || (isEditMode ? 'User updated successfully' : 'User created successfully'),
                        {
                            confirmText: 'OK',
                            cancelText: null,  // Hide cancel button
                            isDanger: false
                        }
                    );
                } else {
                    errorDiv.textContent = result.message || 'Failed to save user';
                    errorDiv.style.display = 'block';
                }
            })
            .catch(error => {
                saveBtn.disabled = false;
                saveBtn.textContent = isEditMode ? 'Update User' : 'Create User';
                console.error('Error saving user:', error);
                errorDiv.textContent = 'An error occurred while saving user';
                errorDiv.style.display = 'block';
            });
    }

    // Delete user
    function deleteUser(userId) {
        if (confirm('Are you sure you want to delete this user?')) {
            fetch('/Axis/api/admin/users/' + userId, {
                method: 'DELETE'
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('User deleted successfully');
                        loadUsers(currentPage);
                    } else {
                        alert(data.message || 'Failed to delete user');
                    }
                })
                .catch(error => {
                    console.error('Error deleting user:', error);
                    alert('An error occurred while deleting user');
                });
        }
    }

    // Close modal on Escape key
    document.addEventListener('keyup', function (e) {
        if (e.key === 'Escape') {
            closeUserModal();
        }
    });

    // Close modal when clicking outside
    document.getElementById('userModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeUserModal();
        }
    });

    // Render pagination
    function renderPagination(pagination) {
        const info = document.getElementById('paginationInfo');
        const buttons = document.getElementById('paginationButtons');
        const resultsCount = document.getElementById('filterResultsCount');

        // Update info
        const start = (pagination.current_page - 1) * pagination.per_page + 1;
        const end = Math.min(pagination.current_page * pagination.per_page, pagination.total);
        info.textContent = `Showing ${start} to ${end} of ${pagination.total} users`;

        // Update filter results count
        if (resultsCount) {
            if (currentSearch || currentRole || currentStatus) {
                resultsCount.textContent = `${pagination.total} result${pagination.total !== 1 ? 's' : ''} found`;
            } else {
                resultsCount.textContent = '';
            }
        }

        // Build pagination buttons
        let html = '';

        // Previous button
        if (pagination.has_prev) {
            html += `
            <button onclick="loadUsers(${pagination.current_page - 1})"
                    style="background: #ffffff; border: 2px solid #e5e5e5; color: #000000; padding: 10px 18px; font-weight: 700; cursor: pointer; font-size: 14px; transition: all 0.2s ease;"
                    onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                    onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'">
                <i class="fas fa-chevron-left"></i> Previous
            </button>
        `;
        }

        // Page numbers
        const start_page = Math.max(1, pagination.current_page - 2);
        const end_page = Math.min(pagination.total_pages, pagination.current_page + 2);

        for (let i = start_page; i <= end_page; i++) {
            const isActive = i === pagination.current_page;
            const bg = isActive ? '#ff6b00' : '#ffffff';
            const border = isActive ? '#ff6b00' : '#e5e5e5';
            const color = isActive ? '#ffffff' : '#000000';
            const hover = isActive ? '' : `onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'" onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'"`;

            html += `
            <button onclick="loadUsers(${i})"
                    style="background: ${bg}; border: 2px solid ${border}; color: ${color}; padding: 10px 16px; font-weight: 700; cursor: pointer; font-size: 14px; min-width: 45px; text-align: center; transition: all 0.2s ease;"
                    ${hover}>
                ${i}
            </button>
        `;
        }

        // Next button
        if (pagination.has_next) {
            html += `
            <button onclick="loadUsers(${pagination.current_page + 1})"
                    style="background: #ffffff; border: 2px solid #e5e5e5; color: #000000; padding: 10px 18px; font-weight: 700; cursor: pointer; font-size: 14px; transition: all 0.2s ease;"
                    onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                    onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'">
                Next <i class="fas fa-chevron-right"></i>
            </button>
        `;
        }

        buttons.innerHTML = html;
    }

    // Show loading state
    function showLoading() {
        const tbody = document.getElementById('usersTableBody');
        tbody.innerHTML = `
        <tr>
            <td colspan="5" style="padding: 40px; text-align: center; color: #757575;">
                <i class="fas fa-spinner fa-spin" style="font-size: 24px;"></i>
                <p style="margin-top: 10px;">Loading users...</p>
            </td>
        </tr>
    `;
    }

    // Show error
    function showError(message) {
        const tbody = document.getElementById('usersTableBody');
        tbody.innerHTML = `
        <tr>
            <td colspan="5" style="padding: 40px; text-align: center; color: #f44336;">
                <i class="fas fa-exclamation-triangle" style="font-size: 24px;"></i>
                <p style="margin-top: 10px;">${escapeHtml(message)}</p>
            </td>
        </tr>
    `;
    }

    // Apply filters dynamically
    function applyFilters() {
        currentSearch = document.getElementById('searchInput').value.trim();
        currentRole = document.getElementById('roleFilter').value;
        currentStatus = document.getElementById('statusFilter').value;

        console.log('Applying filters - Search:', currentSearch, 'Role:', currentRole, 'Status:', currentStatus);

        loadUsers(1); // Reset to page 1
    }

    // Clear filters
    function clearFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('roleFilter').value = '';
        document.getElementById('statusFilter').value = '';

        currentSearch = '';
        currentRole = '';
        currentStatus = '';

        console.log('Filters cleared');

        loadUsers(1);
    }

    // Escape HTML to prevent XSS
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
</script>

<?php include __DIR__ . '/modals/view_user_modal.php'; ?>

<script src="/Axis/assets/js/confirm-modal.js"></script>
</body>

</html>