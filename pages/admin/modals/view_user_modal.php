<!-- Toast Notification Container -->
<div id="toastContainer" style="position: fixed;
                                top: 20px;
                                right: 20px;
                                z-index: 9999;
                                display: flex;
                                flex-direction: column;
                                gap: 10px;">
</div>

<!-- View/Edit User Modal -->
<div id="viewUserModal" style="display: none;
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
                max-width: 480px;
                border-radius: 12px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                max-height: 90vh;
                overflow-y: auto;">

        <!-- Modal Header -->
        <div style="padding: 20px 24px;
                    border-bottom: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;">
            <h3 id="modalHeaderTitle" style="margin: 0; font-size: 18px; font-weight: 700; color: #000000;">
                User Details
            </h3>
            <button onclick="closeViewUserModal()" style="background: none;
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
            <!-- Profile Section -->
            <div style="text-align: center; margin-bottom: 24px;">
                <!-- Profile Picture -->
                <div id="viewUserAvatar" style="width: 100px;
                                                height: 100px;
                                                border-radius: 50%;
                                                margin: 0 auto 16px;
                                                overflow: hidden;
                                                border: 3px solid #e5e5e5;">
                </div>

                <!-- Username (View Mode) -->
                <h4 id="viewUserUsername" style="margin: 0 0 4px; font-size: 20px; font-weight: 700; color: #000000;">
                </h4>
                <!-- Username (Edit Mode) -->
                <input type="text" id="editUserUsername" style="display: none; width: 100%; padding: 8px 12px; font-size: 16px; font-weight: 600;
                              text-align: center; border: 2px solid #e5e5e5; border-radius: 6px; margin-bottom: 4px;
                              box-sizing: border-box;" onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'">

                <!-- Email (View Mode) -->
                <p id="viewUserEmail" style="margin: 0 0 12px; font-size: 14px; color: #757575;">
                </p>

                <!-- Email & Role Row (Edit Mode) -->
                <div id="editEmailRoleRow"
                    style="display: none; gap: 10px; align-items: center; margin-bottom: 12px; justify-content: center;">
                    <input type="email" id="editUserEmail" style="flex: 1; padding: 8px 12px; font-size: 14px;
                                  text-align: center; border: 2px solid #e5e5e5; border-radius: 6px;
                                  box-sizing: border-box;" placeholder="Email"
                        onfocus="this.style.borderColor='#ff6b00'" onblur="this.style.borderColor='#e5e5e5'">

                    <select id="editUserRole"
                        style="width: 120px; padding: 8px 12px; border: 2px solid #e5e5e5; border-radius: 6px; font-size: 13px; cursor: pointer;">
                        <option value="1">Customer</option>
                        <option value="0">Admin</option>
                    </select>
                </div>

                <!-- Status & Role Badges (View Mode) -->
                <div id="viewBadges" style="display: flex; justify-content: center; gap: 8px;">
                    <span id="viewUserRoleBadge"
                        style="padding: 5px 12px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px;">
                    </span>
                    <!-- Status Dropdown (View Mode) -->
                    <select id="viewUserStatusDropdown" onchange="updateUserStatusFromDropdown(this)"
                        style="padding: 4px 8px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px; border: none; cursor: pointer; outline: none;">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <!-- Role & Status Selects (Edit Mode) - REMOVED as moved above -->
                <div id="editBadges" style="display: none;"></div>
            </div>

            <!-- User Info Grid -->
            <div style="background: #fafafa; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                <!-- User ID (always read-only) -->
                <div
                    style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e5e5e5;">
                    <span style="font-size: 13px; font-weight: 600; color: #757575;">User ID</span>
                    <span id="viewUserID" style="font-size: 13px; font-weight: 500; color: #000000;"></span>
                </div>

                <!-- Date of Birth -->
                <div
                    style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #e5e5e5;">
                    <span style="font-size: 13px; font-weight: 600; color: #757575;">Date of Birth</span>
                    <span id="viewUserDOB" style="font-size: 13px; font-weight: 500; color: #000000;"></span>
                    <input type="date" id="editUserDOB"
                        style="display: none; padding: 6px 10px; border: 2px solid #e5e5e5; border-radius: 4px; font-size: 13px;">
                </div>

                <!-- Email Verified -->
                <div
                    style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #e5e5e5;">
                    <span style="font-size: 13px; font-weight: 600; color: #757575;">Email Verified</span>
                    <span id="viewUserEmailVerified" style="font-size: 13px; font-weight: 500;"></span>
                    <label id="editUserEmailVerifiedLabel" style="display: none; cursor: pointer;">
                        <input type="checkbox" id="editUserEmailVerified"
                            style="width: 16px; height: 16px; cursor: pointer;">
                    </label>
                </div>

                <!-- Google Account (always read-only) -->
                <div
                    style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e5e5e5;">
                    <span style="font-size: 13px; font-weight: 600; color: #757575;">Google Account</span>
                    <span id="viewUserGoogle" style="font-size: 13px; font-weight: 500;"></span>
                </div>

                <!-- Created At (always read-only) -->
                <div
                    style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e5e5e5;">
                    <span style="font-size: 13px; font-weight: 600; color: #757575;">Registered</span>
                    <span id="viewUserCreatedAt" style="font-size: 13px; font-weight: 500; color: #000000;"></span>
                </div>

                <!-- Last Login (always read-only) -->
                <div style="display: flex; justify-content: space-between; padding: 10px 0;">
                    <span style="font-size: 13px; font-weight: 600; color: #757575;">Last Login</span>
                    <span id="viewUserLastLogin" style="font-size: 13px; font-weight: 500; color: #000000;"></span>
                </div>
            </div>

            <!-- Error Message (Edit Mode) -->
            <div id="editUserError" style="display: none;
                                           background: #ffebee;
                                           color: #c62828;
                                           padding: 10px 12px;
                                           border-radius: 6px;
                                           font-size: 13px;
                                           margin-bottom: 16px;">
            </div>
        </div>

        <!-- Modal Footer - View Mode -->
        <div id="viewModeFooter" style="padding: 16px 24px;
                    border-top: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: space-between;
                    gap: 12px;">

            <!-- Permanent Delete Button (Only visible when Inactive) -->
            <button id="permanentDeleteUserBtn" onclick="permanentDeleteUserFromView()" style="background: #ffebee;
                           color: #c62828;
                           border: none;
                           padding: 10px 16px;
                           font-size: 14px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;
                           display: none;
                           align-items: center;
                           gap: 6px;" onmouseover="this.style.background='#ffcdd2'"
                onmouseout="this.style.background='#ffebee'">
                <i class="fas fa-ban"></i>
                Permanent Delete
            </button>

            <!-- Spacer if button is hidden -->
            <div id="footerSpacer" style="flex: 1;"></div>

            <div style="display: flex; gap: 12px;">
                <!-- Close Button -->
                <button onclick="closeViewUserModal()" style="background: #ffffff;
                               color: #757575;
                               border: 2px solid #e5e5e5;
                               padding: 10px 20px;
                               font-size: 14px;
                               font-weight: 600;
                               cursor: pointer;
                               border-radius: 6px;
                               transition: all 0.2s ease;" onmouseover="this.style.borderColor='#757575'"
                    onmouseout="this.style.borderColor='#e5e5e5'">
                    Close
                </button>

                <!-- Edit Button -->
                <button onclick="switchToEditMode()" style="background: #ff6b00;
                               color: #ffffff;
                               border: none;
                               padding: 10px 20px;
                               font-size: 14px;
                               font-weight: 600;
                               cursor: pointer;
                               border-radius: 6px;
                               transition: all 0.2s ease;
                               display: flex;
                               align-items: center;
                               gap: 6px;" onmouseover="this.style.background='#e55a00'"
                    onmouseout="this.style.background='#ff6b00'">
                    <i class="fas fa-edit"></i>
                    Edit
                </button>
            </div>
        </div>

        <!-- Modal Footer - Edit Mode -->
        <div id="editModeFooter" style="display: none; padding: 16px 24px;
                    border-top: 2px solid #e5e5e5;
                    justify-content: flex-end;
                    gap: 12px;">
            <!-- Cancel Button -->
            <button onclick="switchToViewMode()" style="background: #ffffff;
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

            <!-- Save Button -->
            <button onclick="saveUserFromModal()" id="saveUserFromModalBtn" style="background: #ff6b00;
                           color: #ffffff;
                           border: none;
                           padding: 10px 20px;
                           font-size: 14px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;
                           display: flex;
                           align-items: center;
                           gap: 6px;" onmouseover="this.style.background='#e55a00'"
                onmouseout="this.style.background='#ff6b00'">
                <i class="fas fa-save"></i>
                Save Changes
            </button>
        </div>
    </div>
</div>

<script>
    var currentViewUserId = null;
    var currentUserData = null;
    var isModalEditMode = false;

    // Show toast notification
    function showToast(message, type) {
        type = type || 'success';
        var $container = $('#toastContainer');

        var bgColor = type === 'success' ? '#2e7d32' : type === 'error' ? '#c62828' : '#ff6b00';
        var icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-times-circle' : 'fa-info-circle';

        var $toast = $('<div></div>').css({
            'background': bgColor,
            'color': '#ffffff',
            'padding': '14px 20px',
            'border-radius': '8px',
            'box-shadow': '0 4px 12px rgba(0, 0, 0, 0.15)',
            'display': 'flex',
            'align-items': 'center',
            'gap': '10px',
            'font-size': '14px',
            'font-weight': '500',
            'min-width': '280px',
            'max-width': '400px',
            'animation': 'slideIn 0.3s ease'
        });

        $toast.html(
            '<i class="fas ' + icon + '"></i>' +
            '<span style="flex: 1;">' + message + '</span>' +
            '<button onclick="$(this).parent().remove()" style="background: none; border: none; color: #ffffff; cursor: pointer; padding: 0; opacity: 0.7;">' +
            '<i class="fas fa-times"></i>' +
            '</button>'
        );

        $container.append($toast);

        // Auto remove after 4 seconds
        setTimeout(function () {
            $toast.css('animation', 'slideOut 0.3s ease');
            setTimeout(function () { $toast.remove(); }, 300);
        }, 4000);
    }

    // Add animation styles
    $(function () {
        if ($('#toastAnimationStyles').length === 0) {
            $('<style id="toastAnimationStyles"></style>').text(
                '@keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }' +
                '@keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }'
            ).appendTo('head');
        }
    });

    // Open view user modal
    function openViewUserModal(userId) {
        currentViewUserId = userId;
        isModalEditMode = false;

        // Fetch user data
        $.ajax({
            url: '/Axis/api/admin/users/' + userId,
            method: 'GET',
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    currentUserData = data.data;
                    populateViewUserModal(currentUserData);
                    switchToViewMode();
                    $('#viewUserModal').css('display', 'flex');
                } else {
                    alert(data.message || 'Failed to fetch user data');
                }
            },
            error: function (error) {
                console.error('Error fetching user:', error);
                alert('An error occurred while fetching user data');
            }
        });
    }

    // Update user status from dropdown
    function updateUserStatusFromDropdown(selectElement) {
        var $select = $(selectElement);
        var newStatus = parseInt($select.val());
        var statusText = newStatus === 1 ? 'activate' : 'deactivate';
        var confirmText = newStatus === 1 ? 'Activate' : 'Deactivate';
        var isDanger = newStatus === 0;

        // Reset selection temporarily until confirmed
        var originalStatus = newStatus === 1 ? 0 : 1;

        showConfirmModal(
            confirmText + ' User',
            'Are you sure you want to ' + statusText + ' this user?',
            function () {
                // On confirm - perform update
                $.ajax({
                    url: '/Axis/api/admin/users/' + currentViewUserId + '/status',
                    method: 'PATCH',
                    contentType: 'application/json',
                    data: JSON.stringify({ status: newStatus }),
                    dataType: 'json',
                    success: function (data) {
                        if (data.success) {
                            // Update local data
                            currentUserData.Status = newStatus;

                            // Update UI styling for dropdown
                            updateStatusDropdownStyle(selectElement, newStatus);

                            // Update Permanent Delete button visibility
                            var $permDeleteBtn = $('#permanentDeleteUserBtn');
                            if ($permDeleteBtn.length) {
                                $permDeleteBtn.css('display', newStatus === 0 ? 'flex' : 'none');
                            }

                            loadUsers(currentPage);
                            showToast('User ' + statusText + 'd successfully', 'success');
                        } else {
                            $select.val(originalStatus); // Revert on failure
                            showToast(data.message || 'Failed to update status', 'error');
                        }
                    },
                    error: function (error) {
                        $select.val(originalStatus); // Revert on error
                        console.error('Error updating status:', error);
                        showToast('An error occurred while updating status', 'error');
                    }
                });
            },
            function () {
                // On cancel - revert selection
                $select.val(originalStatus);
            },
            {
                isDanger: isDanger,
                confirmText: confirmText,
                cancelText: 'Cancel'
            }
        );
    }

    function updateStatusDropdownStyle(element, status) {
        var $el = $(element);
        if (status == 1) {
            $el.css({ 'background': '#e8f5e9', 'color': '#2e7d32' });
        } else {
            $el.css({ 'background': '#ffebee', 'color': '#c62828' });
        }
    }

    // Populate view modal with user data
    function populateViewUserModal(user) {
        // Avatar
        var $avatarContainer = $('#viewUserAvatar');
        if (user.ProfilePicture) {
            $avatarContainer.html('<img src="data:image/jpeg;base64,' + user.ProfilePicture + '" ' +
                'style="width: 100%; height: 100%; object-fit: cover;" ' +
                'onerror="$(this).parent().html(\'<div style=\\\'width: 100%; height: 100%; background: #f5f5f5; display: flex; align-items: center; justify-content: center;\\\'><i class=\\\'fas fa-user\\\' style=\\\'color: #757575; font-size: 40px;\\\'></i></div>\')">');
        } else {
            $avatarContainer.html('<div style="width: 100%; height: 100%; background: #f5f5f5; display: flex; align-items: center; justify-content: center;">' +
                '<i class="fas fa-user" style="color: #757575; font-size: 40px;"></i>' +
                '</div>');
        }

        // Basic Info - View
        $('#viewUserUsername').text(user.Username || 'N/A');
        $('#viewUserEmail').text(user.Email || 'N/A');
        $('#viewUserID').text('#' + user.UserID);

        // Basic Info - Edit
        $('#editUserUsername').val(user.Username || '');
        $('#editUserEmail').val(user.Email || '');
        $('#editUserDOB').val(user.DOB || '');
        $('#editUserRole').val(user.Role);
        // Status is not editable in form anymore
        $('#editUserEmailVerified').prop('checked', user.EmailVerified == 1);

        // Role Badge
        var $roleBadge = $('#viewUserRoleBadge');
        if (user.Role == 0) {
            $roleBadge.text('Admin').css({ 'background': '#ff6b00', 'color': '#ffffff' });
        } else {
            $roleBadge.text('Customer').css({ 'background': '#f5f5f5', 'color': '#757575' });
        }

        // Status Dropdown
        var $statusDropdown = $('#viewUserStatusDropdown');
        $statusDropdown.val(user.Status);
        updateStatusDropdownStyle($statusDropdown[0], user.Status);

        // Permanent Delete Button Visibility
        var $permDeleteBtn = $('#permanentDeleteUserBtn');
        if ($permDeleteBtn.length) {
            $permDeleteBtn.css('display', user.Status == 0 ? 'flex' : 'none');
        }

        // Date of Birth
        var $dobElement = $('#viewUserDOB');
        if (user.DOB) {
            var dob = new Date(user.DOB);
            $dobElement.text(dob.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }));
        } else {
            $dobElement.text('Not set').css('color', '#9e9e9e');
        }

        // Email Verified
        var $emailVerifiedElement = $('#viewUserEmailVerified');
        if (user.EmailVerified == 1) {
            $emailVerifiedElement.html('<i class="fas fa-check-circle" style="color: #2e7d32;"></i> Yes').css('color', '#2e7d32');
        } else {
            $emailVerifiedElement.html('<i class="fas fa-times-circle" style="color: #c62828;"></i> No').css('color', '#c62828');
        }

        // Google Account
        var $googleElement = $('#viewUserGoogle');
        if (user.GoogleID) {
            $googleElement.html('<i class="fab fa-google" style="color: #4285f4;"></i> Linked').css('color', '#4285f4');
        } else {
            $googleElement.text('Not linked').css('color', '#9e9e9e');
        }

        // Created At
        var $createdAtElement = $('#viewUserCreatedAt');
        if (user.CreatedAt) {
            var createdAt = new Date(user.CreatedAt);
            $createdAtElement.text(createdAt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }));
        } else {
            $createdAtElement.text('N/A');
        }

        // Last Login
        var $lastLoginElement = $('#viewUserLastLogin');
        if (user.LastLogin) {
            var lastLogin = new Date(user.LastLogin);
            $lastLoginElement.text(lastLogin.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
        } else {
            $lastLoginElement.text('Never').css('color', '#9e9e9e');
        }
    }

    // Switch to view mode
    function switchToViewMode() {
        isModalEditMode = false;
        $('#modalHeaderTitle').text('User Details');

        // Show view elements, hide edit elements
        $('#viewUserUsername').show();
        $('#editUserUsername').hide();
        $('#viewUserEmail').show();
        $('#editEmailRoleRow').hide();
        $('#viewBadges').css('display', 'flex');
        $('#viewUserDOB').css('display', 'inline');
        $('#editUserDOB').hide();
        $('#viewUserEmailVerified').css('display', 'inline');
        $('#editUserEmailVerifiedLabel').hide();

        // Show view footer, hide edit footer
        $('#viewModeFooter').css('display', 'flex');
        $('#editModeFooter').hide();

        // Hide error
        $('#editUserError').hide();
    }

    // Switch to edit mode
    function switchToEditMode() {
        isModalEditMode = true;
        $('#modalHeaderTitle').text('Edit User');

        // Hide view elements, show edit elements
        $('#viewUserUsername').hide();
        $('#editUserUsername').show();
        $('#viewUserEmail').hide();
        $('#editEmailRoleRow').css('display', 'flex');
        $('#viewBadges').hide();
        $('#viewUserDOB').hide();
        $('#editUserDOB').css('display', 'inline');
        $('#viewUserEmailVerified').hide();
        $('#editUserEmailVerifiedLabel').css('display', 'inline');

        // Hide view footer, show edit footer
        $('#viewModeFooter').hide();
        $('#editModeFooter').css('display', 'flex');
    }

    // Save user from modal
    function saveUserFromModal() {
        var $errorDiv = $('#editUserError');
        $errorDiv.hide();

        // Get form values
        var username = $('#editUserUsername').val().trim();
        var email = $('#editUserEmail').val().trim();
        var dob = $('#editUserDOB').val();
        var role = parseInt($('#editUserRole').val());
        // Use existing status since it's not in the form
        var status = currentUserData.Status;
        var emailVerified = $('#editUserEmailVerified').prop('checked') ? 1 : 0;

        // Basic validation
        if (!username) {
            $errorDiv.text('Username is required').show();
            return;
        }

        if (!email) {
            $errorDiv.text('Email is required').show();
            return;
        }

        // Build request data
        var data = {
            Username: username,
            Email: email,
            DOB: dob || null,
            Role: role,
            Status: status,
            EmailVerified: emailVerified
        };

        // Disable save button
        var $saveBtn = $('#saveUserFromModalBtn');
        $saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        // Send PUT request
        $.ajax({
            url: '/Axis/api/admin/users/' + currentViewUserId,
            method: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify(data),
            dataType: 'json',
            success: function (result) {
                $saveBtn.prop('disabled', false).html('<i class="fas fa-save"></i> Save Changes');

                if (result.success) {
                    // Close modal, refresh table, show toast
                    closeViewUserModal();
                    loadUsers(currentPage);
                    showToast('User updated successfully', 'success');
                } else {
                    $errorDiv.text(result.message || 'Failed to update user').show();
                }
            },
            error: function (error) {
                $saveBtn.prop('disabled', false).html('<i class="fas fa-save"></i> Save Changes');
                console.error('Error updating user:', error);
                $errorDiv.text('An error occurred while updating user').show();
            }
        });
    }

    // Close view user modal
    function closeViewUserModal() {
        $('#viewUserModal').hide();
        currentViewUserId = null;
        currentUserData = null;
        isModalEditMode = false;
    }

    // Delete user from view modal
    function deleteUserFromView() {
        if (!currentViewUserId) return;

        var username = currentUserData ? currentUserData.Username : 'this user';

        showConfirmModal(
            'Delete User',
            'Are you sure you want to delete "' + username + '"? This action cannot be undone.',
            function () {
                // On confirm - perform delete
                $.ajax({
                    url: '/Axis/api/admin/users/' + currentViewUserId,
                    method: 'DELETE',
                    dataType: 'json',
                    success: function (data) {
                        if (data.success) {
                            closeViewUserModal();
                            loadUsers(currentPage);
                            showToast('User deleted successfully', 'success');
                        } else {
                            showToast(data.message || 'Failed to delete user', 'error');
                        }
                    },
                    error: function (error) {
                        console.error('Error deleting user:', error);
                        showToast('An error occurred while deleting user', 'error');
                    }
                });
            },
            null,
            {
                isDanger: true,
                confirmText: 'Delete',
                cancelText: 'Cancel'
            }
        );
    }

    // Restore user from view modal
    function restoreUserFromView() {
        if (!currentViewUserId) return;

        var username = currentUserData ? currentUserData.Username : 'this user';

        showConfirmModal(
            'Restore User',
            'Are you sure you want to restore "' + username + '"?',
            function () {
                // On confirm - perform restore (update status to 1)
                $.ajax({
                    url: '/Axis/api/admin/users/' + currentViewUserId + '/status',
                    method: 'PATCH',
                    contentType: 'application/json',
                    data: JSON.stringify({ status: 1 }),
                    dataType: 'json',
                    success: function (data) {
                        if (data.success) {
                            closeViewUserModal();
                            loadUsers(currentPage);
                            showToast('User restored successfully', 'success');
                        } else {
                            showToast(data.message || 'Failed to restore user', 'error');
                        }
                    },
                    error: function (error) {
                        console.error('Error restoring user:', error);
                        showToast('An error occurred while restoring user', 'error');
                    }
                });
            },
            null,
            {
                isDanger: false,
                confirmText: 'Restore',
                cancelText: 'Cancel'
            }
        );
    }

    // Permanent delete user from view modal
    function permanentDeleteUserFromView() {
        if (!currentViewUserId) return;

        var username = currentUserData ? currentUserData.Username : 'this user';

        showConfirmModal(
            'Permanent Delete',
            'Are you sure you want to PERMANENTLY delete "' + username + '"? This action CANNOT be undone.',
            function () {
                // On confirm - perform hard delete
                $.ajax({
                    url: '/Axis/api/admin/users/' + currentViewUserId + '/permanent',
                    method: 'DELETE',
                    dataType: 'json',
                    success: function (data) {
                        if (data.success) {
                            closeViewUserModal();
                            loadUsers(currentPage);
                            showToast('User permanently deleted', 'success');
                        } else {
                            showToast(data.message || 'Failed to delete user', 'error');
                        }
                    },
                    error: function (error) {
                        console.error('Error deleting user:', error);
                        showToast('An error occurred while deleting user', 'error');
                    }
                });
            },
            null,
            {
                isDanger: true,
                confirmText: 'Permanent Delete',
                cancelText: 'Cancel'
            }
        );
    }

    // Close modal on Escape key
    $(document).on('keyup', function (e) {
        if (e.key === 'Escape') {
            closeViewUserModal();
        }
    });

    // Close modal when clicking outside
    $(document).on('click', '#viewUserModal', function (e) {
        if ($(e.target).is('#viewUserModal')) {
            closeViewUserModal();
        }
    });
</script>