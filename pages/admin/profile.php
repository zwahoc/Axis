<?php
// Admin Profile Page
// Route protection ensures admin is authenticated
use App\Services\UserService;

// Set page variables
$current_page = 'settings';
$page_title = 'Admin Profile';
$page_icon = 'fas fa-user-shield';

// Fetch admin data from session
$adminId = $_SESSION['user_id'];

$userService = new UserService();
$result = $userService->getAdminProfile($adminId);

$adminData = $result['success'] ? $result['data'] : [
    'Username' => 'Admin',
    'Email' => 'admin@axis.com',
    'RoleLabel' => 'Administrator',
    'LastLogin' => date('Y-m-d H:i:s'),
    'CreatedAt' => date('Y-m-d'),
    'ProfilePictureDataUri' => null
];

// Include header
include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<!-- Include Custom Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<div id="mainContent"
    style="margin-left: 280px; padding: 110px 40px 40px 40px; transition: margin-left 0.3s ease; min-height: 100vh; font-family: 'Helvetica Neue', Arial, sans-serif; background: #f5f5f5;">

    <!-- Profile Header -->
    <div
        style="background: linear-gradient(135deg, #ff6b00, #ff8533); padding: 40px; display: flex; align-items: center; gap: 30px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(255,107,0,0.2);">
        <div style="position: relative;">
            <?php if (!empty($adminData['ProfilePictureDataUri'])): ?>
                <img src="<?php echo htmlspecialchars($adminData['ProfilePictureDataUri']); ?>" alt="Profile"
                    id="avatar-img"
                    style="width: 120px; height: 120px; border-radius: 50%; border: 4px solid #fff; object-fit: cover; background: #fff;">
            <?php else: ?>
                <div id="avatar-initials"
                    style="width: 120px; height: 120px; border-radius: 50%; border: 4px solid #fff; background: #fff; color: #ff6b00; display: flex; align-items: center; justify-content: center; font-size: 42px; font-weight: 900;">
                    <?php echo htmlspecialchars(strtoupper(substr($adminData['Username'] ?? 'A', 0, 2))); ?>
                </div>
            <?php endif; ?>
            <label
                style="position: absolute; bottom: 5px; right: 5px; width: 36px; height: 36px; background: #fff; border: none; border-radius: 50%; color: #ff6b00; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.15); transition: all 0.2s;"
                title="Change Profile Picture"
                onmouseover="this.style.background='#ff6b00'; this.style.color='#fff'; this.style.transform='scale(1.1)';"
                onmouseout="this.style.background='#fff'; this.style.color='#ff6b00'; this.style.transform='scale(1)';">
                <i class="fas fa-camera"></i>
                <input type="file" accept="image/*" onchange="handleProfilePicture(this)" style="display: none;">
            </label>
        </div>
        <div>
            <h1 id="header-username"
                style="margin: 0 0 8px; font-size: 32px; font-weight: 900; color: #fff; text-transform: uppercase; letter-spacing: 1px;">
                <?php echo htmlspecialchars($adminData['Username']); ?>
            </h1>
            <p style="margin: 0; font-size: 14px; color: rgba(255,255,255,0.85); font-weight: 500;">
                <i class="fas fa-envelope"></i> <span
                    id="header-email"><?php echo htmlspecialchars($adminData['Email']); ?></span>
            </p>
            <div
                style="display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.2); padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; color: #fff; text-transform: uppercase; margin-top: 12px;">
                <i class="fas fa-shield-alt"></i>
                <?php echo htmlspecialchars($adminData['RoleLabel'] ?? 'Administrator'); ?>
            </div>
        </div>
    </div>

    <!-- Content Card with Integrated Tabs -->
    <div style="background: #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.03); border: 1px solid #e5e5e5;">
        
        <!-- Tab Navigation (Inside Card) -->
        <div style="display: flex; gap: 0; border-bottom: 2px solid #e5e5e5;">
            <button class="profile-tab active" data-section="account"
                style="padding: 18px 30px; border: none; background: transparent; color: #ff6b00; font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 10px; border-bottom: 3px solid #ff6b00; margin-bottom: -2px;">
                <i class="fas fa-user"></i> Account Info
            </button>
            <button class="profile-tab" data-section="security"
                style="padding: 18px 30px; border: none; background: transparent; color: #757575; font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 10px; border-bottom: 3px solid transparent; margin-bottom: -2px;">
                <i class="fas fa-lock"></i> Security
            </button>
        </div>

        <!-- Account Section -->
        <div id="account-section" style="padding: 40px;">
            <h2 style="font-size: 18px; font-weight: 700; color: #000; margin: 0 0 30px; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-user-circle" style="color: #ff6b00;"></i> Account Information
            </h2>
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
            <div style="padding: 20px; background: #f9f9f9; border-left: 3px solid #ff6b00;">
                <div
                    style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                    Username</div>
                <div id="info-username" style="font-size: 15px; color: #000; font-weight: 600;">
                    <?php echo htmlspecialchars($adminData['Username']); ?></div>
            </div>
            <div style="padding: 20px; background: #f9f9f9; border-left: 3px solid #ff6b00;">
                <div
                    style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                    Email Address</div>
                <div
                    style="font-size: 15px; color: #000; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <?php echo htmlspecialchars($adminData['Email']); ?> <i class="fas fa-check-circle"
                        style="color: #00a859;"></i>
                </div>
            </div>
            <div style="padding: 20px; background: #f9f9f9; border-left: 3px solid #ff6b00;">
                <div
                    style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                    Role</div>
                <div
                    style="font-size: 15px; color: #000; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-shield-alt" style="color: #ff6b00;"></i>
                    <?php echo htmlspecialchars($adminData['RoleLabel'] ?? 'Administrator'); ?>
                </div>
            </div>
            <div style="padding: 20px; background: #f9f9f9; border-left: 3px solid #ff6b00;">
                <div
                    style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                    Account Created</div>
                <div style="font-size: 15px; color: #000; font-weight: 600;">
                    <?php echo !empty($adminData['CreatedAt']) ? date('F j, Y', strtotime($adminData['CreatedAt'])) : '-'; ?>
                </div>
            </div>
            <div style="padding: 20px; background: #f9f9f9; border-left: 3px solid #ff6b00; grid-column: 1 / -1;">
                <div
                    style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                    Last Login</div>
                <div
                    style="font-size: 15px; color: #000; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-clock" style="color: #757575;"></i>
                    <?php echo !empty($adminData['LastLogin']) ? date('F j, Y \a\t g:i A', strtotime($adminData['LastLogin'])) : 'Never'; ?>
                </div>
            </div>
        </div>
        <div style="display: flex; gap: 15px; margin-top: 30px;">
            <button onclick="openEditProfileModal()"
                style="background: #ff6b00; color: #fff; border: none; padding: 14px 30px; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; display: inline-flex; align-items: center; gap: 8px;"
                onmouseover="this.style.background='#e65c00'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(255,107,0,0.3)';"
                onmouseout="this.style.background='#ff6b00'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                <i class="fas fa-edit"></i> Edit Profile
            </button>
        </div>
    </div>

        <!-- Security Section -->
        <div id="security-section" style="display: none; padding: 40px;">
        <h2
            style="font-size: 18px; font-weight: 700; color: #000; margin: 0 0 30px; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-shield-alt" style="color: #ff6b00;"></i> Security Settings
        </h2>

        <div
            style="padding: 24px; background: #f9f9f9; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; border-left: 3px solid #ff6b00;">
            <div>
                <h4 style="margin: 0 0 8px; font-size: 15px; font-weight: 700; color: #000;"><i class="fas fa-key"></i>
                    Password</h4>
                <p style="margin: 0; font-size: 13px; color: #757575;">Keep your account secure with a strong password.
                </p>
            </div>
            <button onclick="openChangePasswordModal()"
                style="background: #fff; color: #000; border: 1px solid #e5e5e5; padding: 14px 30px; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;"
                onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00';"
                onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000';">
                Change Password
            </button>
        </div>

        <div style="margin-top: 40px; padding-top: 30px; border-top: 2px solid #ff0000;">
            <h3
                style="font-size: 16px; font-weight: 700; color: #ff0000; margin: 0 0 15px; text-transform: uppercase; letter-spacing: 1px;">
                <i class="fas fa-exclamation-triangle"></i> Danger Zone
            </h3>
            <p style="font-size: 14px; color: #757575; margin: 0 0 20px; line-height: 1.6;">Once you delete your admin
                account, there is no going back. Please be certain.</p>
            <button onclick="confirmDeleteAccount()"
                style="background: #fff; color: #ff0000; border: 1px solid #ff0000; padding: 14px 30px; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; display: inline-flex; align-items: center; gap: 8px;"
                onmouseover="this.style.background='#ff0000'; this.style.color='#fff';"
                onmouseout="this.style.background='#fff'; this.style.color='#ff0000';">
                <i class="fas fa-trash"></i> Delete Account
            </button>
        </div>
    </div>

    </div> <!-- End Content Card -->

</div>

<!-- Edit Profile Modal -->
<div id="editProfileModal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: #fff; padding: 0; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
        <div style="background: #ff6b00; color: #fff; padding: 22px 26px; font-weight: 700; font-size: 18px;">Edit
            Profile</div>
        <form id="editProfileForm" style="padding: 26px;">
            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #757575; margin-bottom: 8px;">Username</label>
                <input type="text" id="edit-username" name="Username" required minlength="3" maxlength="50"
                    value="<?php echo htmlspecialchars($adminData['Username']); ?>"
                    style="width: 100%; padding: 14px; border: 1px solid #e5e5e5; font-size: 14px; box-sizing: border-box;"
                    onfocus="this.style.borderColor='#ff6b00'; this.style.outline='none';"
                    onblur="this.style.borderColor='#e5e5e5';">
            </div>
            <div
                style="display: flex; gap: 12px; justify-content: flex-end; padding-top: 16px; border-top: 1px solid #e5e5e5;">
                <button type="button" onclick="closeModal('editProfileModal')"
                    style="background: #fff; color: #757575; border: 2px solid #e5e5e5; padding: 10px 20px; font-weight: 600; cursor: pointer; font-size: 14px; border-radius: 6px;">
                    Cancel
                </button>
                <button type="submit"
                    style="background: #ff6b00; color: #fff; border: none; padding: 10px 20px; font-weight: 600; cursor: pointer; font-size: 14px; border-radius: 6px;">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div id="changePasswordModal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: #fff; padding: 0; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
        <div style="background: #ff6b00; color: #fff; padding: 22px 26px; font-weight: 700; font-size: 18px;">Change
            Password</div>
        <form id="changePasswordForm" style="padding: 26px;">
            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #757575; margin-bottom: 8px;">Current
                    Password</label>
                <input type="password" id="current-password" name="current_password" required
                    style="width: 100%; padding: 14px; border: 1px solid #e5e5e5; font-size: 14px; box-sizing: border-box;"
                    onfocus="this.style.borderColor='#ff6b00'; this.style.outline='none';"
                    onblur="this.style.borderColor='#e5e5e5';">
            </div>
            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #757575; margin-bottom: 8px;">New
                    Password</label>
                <input type="password" id="new-password" name="new_password" required minlength="8"
                    style="width: 100%; padding: 14px; border: 1px solid #e5e5e5; font-size: 14px; box-sizing: border-box;"
                    onfocus="this.style.borderColor='#ff6b00'; this.style.outline='none';"
                    onblur="this.style.borderColor='#e5e5e5';">
            </div>
            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #757575; margin-bottom: 8px;">Confirm
                    New Password</label>
                <input type="password" id="confirm-password" name="confirm_password" required
                    style="width: 100%; padding: 14px; border: 1px solid #e5e5e5; font-size: 14px; box-sizing: border-box;"
                    onfocus="this.style.borderColor='#ff6b00'; this.style.outline='none';"
                    onblur="this.style.borderColor='#e5e5e5';">
            </div>
            <div
                style="display: flex; gap: 12px; justify-content: flex-end; padding-top: 16px; border-top: 1px solid #e5e5e5;">
                <button type="button" onclick="closeModal('changePasswordModal')"
                    style="background: #fff; color: #757575; border: 2px solid #e5e5e5; padding: 10px 20px; font-weight: 600; cursor: pointer; font-size: 14px; border-radius: 6px;">
                    Cancel
                </button>
                <button type="submit"
                    style="background: #ff6b00; color: #fff; border: none; padding: 10px 20px; font-weight: 600; cursor: pointer; font-size: 14px; border-radius: 6px;">
                    <i class="fas fa-key"></i> Update Password
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Account Modal -->
<div id="deleteAccountModal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: #fff; padding: 0; max-width: 450px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
        <div style="background: #ff0000; color: #fff; padding: 22px 26px; font-weight: 700; font-size: 18px;">
            <i class="fas fa-exclamation-triangle"></i> Confirm Account Deletion
        </div>
        <div style="padding: 26px;">
            <p style="font-size: 14px; color: #333; margin: 0 0 20px; line-height: 1.6;">
                Please enter your password to confirm account deletion. Your account will be deactivated and you will be logged out.
            </p>
            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #757575; margin-bottom: 8px;">
                    Password
                </label>
                <input type="password" id="delete-account-password" required
                    style="width: 100%; padding: 14px; border: 1px solid #e5e5e5; font-size: 14px; box-sizing: border-box;"
                    onfocus="this.style.borderColor='#ff0000'; this.style.outline='none';"
                    onblur="this.style.borderColor='#e5e5e5';"
                    placeholder="Enter your password">
            </div>
            <div style="display: flex; gap: 12px; justify-content: flex-end; padding-top: 16px; border-top: 1px solid #e5e5e5;">
                <button type="button" onclick="closeModal('deleteAccountModal'); $('#delete-account-password').val('');"
                    style="background: #fff; color: #757575; border: 2px solid #e5e5e5; padding: 10px 20px; font-weight: 600; cursor: pointer; font-size: 14px; border-radius: 6px;">
                    Cancel
                </button>
                <button type="button" onclick="deleteAccountWithPassword()"
                    style="background: #ff0000; color: #fff; border: none; padding: 10px 20px; font-weight: 600; cursor: pointer; font-size: 14px; border-radius: 6px;">
                    <i class="fas fa-trash"></i> Delete Account
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    // Tab Navigation
    $(document).ready(function () {
        $('.profile-tab').on('click', function () {
            const section = $(this).data('section');

            // Hide all sections
            $('#account-section, #security-section').hide();

            // Reset all tabs (underline style)
            $('.profile-tab').css({
                'background': 'transparent',
                'color': '#757575',
                'border-bottom': '3px solid transparent'
            });

            // Show selected section
            $('#' + section + '-section').show();

            // Highlight selected tab (underline style)
            $(this).css({
                'background': 'transparent',
                'color': '#ff6b00',
                'border-bottom': '3px solid #ff6b00'
            });
        });
    });

    // Modal functions
    function openModal(id) {
        $('#' + id).css('display', 'flex');
    }

    function closeModal(id) {
        $('#' + id).css('display', 'none');
    }

    function openEditProfileModal() {
        openModal('editProfileModal');
    }

    function openChangePasswordModal() {
        openModal('changePasswordModal');
    }

    // Edit Profile Form
    $('#editProfileForm').on('submit', function (e) {
        e.preventDefault();
        const username = $('#edit-username').val().trim();

        $.ajax({
            url: '/Axis/api/admin/profile',
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ Username: username }),
            success: function (res) {
                if (res.success) {
                    showConfirmModal('Success', 'Profile updated successfully!', function () {
                        $('#info-username').text(username);
                        $('#header-username').text(username);
                        closeModal('editProfileModal');
                    }, null, { confirmText: 'OK', cancelText: null });
                } else {
                    showConfirmModal('Error', res.message || 'Failed to update profile', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
                }
            },
            error: function () {
                showConfirmModal('Error', 'Network error. Please try again.', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
            }
        });
    });

    // Change Password Form
    $('#changePasswordForm').on('submit', function (e) {
        e.preventDefault();
        const currentPwd = $('#current-password').val();
        const newPwd = $('#new-password').val();
        const confirmPwd = $('#confirm-password').val();

        if (newPwd !== confirmPwd) {
            showConfirmModal('Error', 'New passwords do not match!', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
            return;
        }

        $.ajax({
            url: '/Axis/api/admin/change-password',
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ current_password: currentPwd, new_password: newPwd }),
            success: function (res) {
                if (res.success) {
                    showConfirmModal('Success', 'Password updated successfully!', function () {
                        closeModal('changePasswordModal');
                        $('#changePasswordForm')[0].reset();
                    }, null, { confirmText: 'OK', cancelText: null });
                } else {
                    showConfirmModal('Error', res.message || 'Failed to update password', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
                }
            },
            error: function () {
                showConfirmModal('Error', 'Network error. Please try again.', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
            }
        });
    });

    // Profile Picture Upload
    function handleProfilePicture(input) {
        const file = input.files[0];
        if (!file) return;

        if (file.size > 5 * 1024 * 1024) {
            showConfirmModal('File Too Large', 'File size must be under 5MB', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showConfirmModal('Invalid File', 'Please select a valid image file (JPG, PNG, GIF, or WebP)', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
            return;
        }

        showConfirmModal('Upload Profile Picture?', 'Upload this image as your profile picture?', function () {
            const formData = new FormData();
            formData.append('profile_picture', file);

            $.ajax({
                url: '/Axis/api/admin/upload-profile-picture',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (res) {
                    if (res.success) {
                        showConfirmModal('Success', 'Profile picture updated!', function () {
                            location.reload();
                        }, null, { confirmText: 'OK', cancelText: null });
                    } else {
                        showConfirmModal('Error', res.message || 'Upload failed', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
                    }
                },
                error: function () {
                    showConfirmModal('Error', 'Network error. Please try again.', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
                }
            });
        }, null, { confirmText: 'Upload', cancelText: 'Cancel' });
    }

    // Logout confirmation
    function confirmLogout() {
        showConfirmModal('Logout', 'Are you sure you want to logout?', function () {
            window.location.href = '/Axis/auth/logout';
        }, null, { confirmText: 'Logout', cancelText: 'Cancel' });
    }

    // Delete account confirmation
    function confirmDeleteAccount() {
        showConfirmModal('Delete Account', 'Are you sure you want to delete your admin account? This action will deactivate your account and you will be logged out.', function () {
            // Show password confirmation modal
            openModal('deleteAccountModal');
        }, null, { confirmText: 'Continue', cancelText: 'Cancel', isDanger: true });
    }

    // Delete account with password
    function deleteAccountWithPassword() {
        const password = $('#delete-account-password').val();
        
        if (!password) {
            showConfirmModal('Error', 'Please enter your password to confirm deletion', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
            return;
        }

        $.ajax({
            url: '/Axis/api/admin/account',
            type: 'DELETE',
            contentType: 'application/json',
            data: JSON.stringify({ password: password }),
            success: function (res) {
                if (res.success) {
                    showConfirmModal('Account Deleted', 'Your account has been deactivated. You will be redirected to the login page.', function () {
                        window.location.href = '/Axis/auth/login';
                    }, null, { confirmText: 'OK', cancelText: null });
                } else {
                    showConfirmModal('Error', res.message || 'Failed to delete account', null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
                }
            },
            error: function (xhr) {
                let errorMsg = 'Network error. Please try again.';
                try {
                    const resp = JSON.parse(xhr.responseText);
                    errorMsg = resp.message || errorMsg;
                } catch (e) {}
                showConfirmModal('Error', errorMsg, null, null, { confirmText: 'OK', cancelText: null, isDanger: true });
            }
        });
    }
</script>

<?php if (file_exists(__DIR__ . '/../includes/admin_footer.php'))
    include __DIR__ . '/../includes/admin_footer.php'; ?>