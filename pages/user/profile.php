<?php
// User Profile Page
// $userData is passed from UserController::showProfile()
// Add a guard to prevent direct access outside the router.

require_once $_SERVER['DOCUMENT_ROOT'] . '/Axis/config/config.php';

// Only allow authenticated customers (role = 1)
if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['logged_in'] !== true ||
    (int)($_SESSION['role'] ?? -1) !== 1
) {
    header('Location: /Axis/auth/login');
    exit;
}

// Include header
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    body {
        background: #f5f5f5;
        font-family: 'Helvetica Neue', Arial, sans-serif;
    }

    /* Notification animation */
    @keyframes slideInRight {
        from {
            transform: translateX(400px);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
</style>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Profile Header -->
    <div style="background: #000000; color: #ffffff; padding: 40px; margin-bottom: 30px; border-radius: 0;">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="position: relative;">
                <?php if (!empty($userData['ProfilePictureDataUri'])): ?>
                    <!-- Show profile picture (URL for Google, base64 for uploaded) -->
                    <div
                        style="width: 120px; height: 120px; border-radius: 50%; overflow: hidden; border: 3px solid #ffffff; background: #f0f0f0;">
                        <img src="<?php echo htmlspecialchars($userData['ProfilePictureDataUri']); ?>" alt="Profile Picture"
                            style="width: 100%; height: 100%; object-fit: cover;" referrerpolicy="no-referrer"
                            crossorigin="anonymous">
                    </div>
                <?php else: ?>
                    <!-- Show initials if no profile picture -->
                    <div
                        style="width: 120px; height: 120px; background: #ffffff; color: #000000; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 48px; font-weight: 900; text-transform: uppercase;">
                        <?php
                        $username = $userData['Username'] ?? 'User';
                        $initials = strtoupper(substr($username, 0, 2));
                        echo htmlspecialchars($initials);
                        ?>
                    </div>
                <?php endif; ?>

                <label
                    style="position: absolute; bottom: 0; right: 0; background: #000000; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 3px solid #ffffff; transition: all 0.2s ease;"
                    title="<?php echo !empty($userData['ProfilePicture']) ? 'Change Profile Picture' : 'Add Profile Picture'; ?>">
                    <i class="fas fa-<?php echo !empty($userData['ProfilePicture']) ? 'camera' : 'plus'; ?>"
                        style="color: #ffffff; font-size: 16px;"></i>
                    <input type="file" accept="image/*" onchange="handleProfilePicture(this)" style="display: none;">
                </label>
            </div>
            <div>
                <h1 style="margin: 0 0 8px 0; 
                           font-size: 32px; 
                           font-weight: 900; 
                           text-transform: uppercase; 
                           letter-spacing: 1px;">
                    <?php echo htmlspecialchars($userData['Username'] ?? 'User'); ?>
                </h1>
                <p style="margin: 0; 
                          font-size: 14px; 
                          color: #cccccc; 
                          font-weight: 400;">
                    <?php echo htmlspecialchars($userData['Email'] ?? ''); ?>
                    <?php if (($userData['EmailVerified'] ?? 0) == 1): ?>
                        <i class="fas fa-check-circle" style="color: #00a859; margin-left: 8px;" title="Email Verified"></i>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 300px 1fr; gap: 30px; margin-bottom: 40px;">
        <!-- Sidebar Navigation -->
        <div style="background: #ffffff; padding: 0; border-radius: 0; height: fit-content;">
            <div id="sidebar-account" class="sidebar-item" data-section="account"
                style="padding: 18px 24px; cursor: pointer; transition: all 0.3s ease; border-left: 3px solid #000000; color: #000000; font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; background: #f5f5f5;">
                <i class="fas fa-user" style="margin-right: 10px;"></i> Account Info
            </div>
            <div id="sidebar-orders" class="sidebar-item" data-section="orders"
                style="padding: 18px 24px; cursor: pointer; transition: all 0.3s ease; border-left: 3px solid transparent; color: #757575; font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; background: #ffffff;">
                <i class="fas fa-box" style="margin-right: 10px;"></i> My Orders
            </div>
            <div id="sidebar-address" class="sidebar-item" data-section="address"
                style="padding: 18px 24px; cursor: pointer; transition: all 0.3s ease; border-left: 3px solid transparent; color: #757575; font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; background: #ffffff;">
                <i class="fas fa-map-marker-alt" style="margin-right: 10px;"></i> Address
            </div>
            <div id="sidebar-security" class="sidebar-item" data-section="security"
                style="padding: 18px 24px; cursor: pointer; transition: all 0.3s ease; border-left: 3px solid transparent; color: #757575; font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; background: #ffffff;">
                <i class="fas fa-lock" style="margin-right: 10px;"></i> Security
            </div>
            <div id="sidebar-logout"
                style="padding: 18px 24px; cursor: pointer; transition: all 0.3s ease; border-left: 3px solid transparent; color: #ff0000; font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; background: #ffffff; border-top: 1px solid #e5e5e5;">
                <i class="fas fa-sign-out-alt" style="margin-right: 10px;"></i> Logout
            </div>
        </div>

        <!-- Main Content -->
        <div>
            <!-- Account Information Section -->
            <div id="account-section" style="background: #ffffff; padding: 40px; border-radius: 0;">
                <h2
                    style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 30px; text-transform: uppercase; letter-spacing: 1px;">
                    Account Information</h2>

                <!-- Profile Data (Server-side rendered) -->
                <div id="profile-data">
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 30px;">
                        <div style="padding: 20px; background: #f5f5f5; border-radius: 0;">
                            <div
                                style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                                Username</div>
                            <div id="profile-username" style="font-size: 15px; color: #000000; font-weight: 600;">
                                <?php echo htmlspecialchars($userData['Username'] ?? '-'); ?>
                            </div>
                        </div>

                        <div style="padding: 20px; background: #f5f5f5; border-radius: 0;">
                            <div
                                style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                                Email Address</div>
                            <div id="profile-email"
                                style="font-size: 15px; color: #000000; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <span><?php echo htmlspecialchars($userData['Email'] ?? '-'); ?></span>
                                <?php if (($userData['EmailVerified'] ?? 0) == 1): ?>
                                    <i class="fas fa-check-circle" style="color: #00a859;" title="Email Verified"></i>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="padding: 20px; background: #f5f5f5; border-radius: 0;">
                            <div
                                style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                                Date of Birth</div>
                            <div id="profile-dob" style="font-size: 15px; color: #000000; font-weight: 600;">
                                <?php
                                if (!empty($userData['DOB'])) {
                                    echo date('F j, Y', strtotime($userData['DOB']));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </div>
                        </div>

                        <div style="padding: 20px; background: #f5f5f5; border-radius: 0;">
                            <div
                                style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                                Member Since</div>
                            <div id="profile-member-since" style="font-size: 15px; color: #000000; font-weight: 600;">
                                <?php
                                if (!empty($userData['CreatedAt'])) {
                                    echo date('F j, Y', strtotime($userData['CreatedAt']));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </div>
                        </div>

                        <div style="padding: 20px; background: #f5f5f5; border-radius: 0; grid-column: 1 / -1;">
                            <div
                                style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                                Last Login</div>
                            <div id="profile-last-login" style="font-size: 15px; color: #000000; font-weight: 600;">
                                <?php
                                if (!empty($userData['LastLogin'])) {
                                    echo date('F j, Y \a\t g:i A', strtotime($userData['LastLogin']));
                                } else {
                                    echo 'Never';
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 30px;">
                        <button onclick="openEditProfileModal()"
                            style="background: #000000; color: #ffffff; border: none; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                            <i class="fas fa-edit" style="margin-right: 8px;"></i>Edit Profile
                        </button>
                    </div>
                </div>
            </div>

            <!-- Orders Section -->
            <div id="orders-section" style="background: #ffffff; padding: 40px; border-radius: 0; display: none;">
                <h2
                    style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 30px; text-transform: uppercase; letter-spacing: 1px;">
                    My Orders</h2>

                <!-- Loading State -->
                <div id="ordersLoading" style="text-align: center; padding: 60px 20px; display: none;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 40px; color: #000000; margin-bottom: 16px;"></i>
                    <div style="font-size: 14px; color: #757575;">Loading orders...</div>
                </div>

                <!-- Error State -->
                <div id="ordersError"
                    style="display: none; text-align: center; padding: 60px 20px; background: #ffebee;">
                    <i class="fas fa-exclamation-circle"
                        style="font-size: 48px; color: #f44336; margin-bottom: 16px;"></i>
                    <div class="error-message" style="font-size: 14px; color: #f44336; margin-bottom: 20px;">Failed to
                        load orders.</div>
                    <button type="button" id="ordersRetryBtn"
                        style="background: #000000; color: #ffffff; border: none; padding: 12px 24px; border-radius: 0; font-weight: 700; cursor: pointer; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">
                        <i class="fas fa-redo" style="margin-right: 6px;"></i>Retry
                    </button>
                </div>

                <!-- Empty State -->
                <div id="ordersEmpty" style="display: none; text-align: center; padding: 60px 20px; color: #757575;">
                    <i class="fas fa-box-open" style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3 style="margin: 20px 0 10px 0; color: #000000;">No Orders Yet</h3>
                    <p>Start shopping to see your orders here.</p>
                    <a href="/Axis/products"
                        style="display: inline-block; margin-top: 20px; text-decoration: none; background: #000000; color: #ffffff; border: none; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                        Shop Now
                    </a>
                </div>

                <!-- Order Cards Container -->
                <div id="ordersCards" style="display: none;">
                    <!-- Order cards rendered by JS -->
                </div>

                <!-- Pagination -->
                <div id="ordersPagination" style="display: none;">
                    <!-- Pagination rendered by JS -->
                </div>
            </div>

            <!-- Address Section -->
            <div id="address-section" style="background: #ffffff; padding: 40px; border-radius: 0; display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h2
                        style="font-size: 24px; font-weight: 700; color: #000000; margin: 0; text-transform: uppercase; letter-spacing: 1px;">
                        My Addresses</h2>
                    <button onclick="openAddAddressModal()"
                        style="background: #000000; color: #ffffff; border: none; padding: 12px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">
                        <i class="fas fa-plus"></i> Add New Address
                    </button>
                </div>

                <!-- Address List Container -->
                <div id="addresses-container">
                    <!-- Addresses will be loaded here dynamically -->
                    <div style="text-align: center; padding: 60px 20px; color: #757575;">
                        <i class="fas fa-spinner fa-spin" style="font-size: 32px; margin-bottom: 16px;"></i>
                        <div style="font-size: 14px;">Loading addresses...</div>
                    </div>
                </div>

                <!-- Empty State (shown when no addresses) -->
                <div id="addresses-empty-state"
                    style="display: none; text-align: center; padding: 60px 20px; background: #f5f5f5;">
                    <i class="fas fa-map-marker-alt" style="font-size: 48px; color: #e5e5e5; margin-bottom: 20px;"></i>
                    <h3
                        style="font-size: 18px; font-weight: 700; color: #000000; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 1px;">
                        No Addresses Yet</h3>
                    <p style="font-size: 14px; color: #757575; margin-bottom: 24px;">Add a delivery address to enable
                        faster checkout!</p>
                    <button onclick="openAddAddressModal()"
                        style="background: #000000; color: #ffffff; border: none; padding: 12px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">
                        <i class="fas fa-plus"></i> Add Your First Address
                    </button>
                </div>
            </div>

            <!-- Security Section -->
            <div id="security-section" style="background: #ffffff; padding: 40px; border-radius: 0; display: none;">
                <h2
                    style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 30px; text-transform: uppercase; letter-spacing: 1px;">
                    Security Settings</h2>

                <?php if (!empty($userData['GoogleID'])): ?>
                    <!-- User has Google account linked - Show Google Account Info -->
                    <div style="padding: 20px; background: #f5f5f5; border-radius: 0; margin-bottom: 20px;">
                        <div
                            style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                            Login Method</div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <i class="fab fa-google" style="color: #4285f4; font-size: 20px;"></i>
                            <span style="font-size: 15px; color: #000000; font-weight: 600;">Google Account Linked</span>
                        </div>
                        <p style="font-size: 12px; color: #757575; margin: 10px 0 0 0;">
                            You can login with
                            Google<?php echo !empty($userData['Password']) ? ' or your password' : ''; ?>.
                        </p>
                    </div>

                    <div style="margin-top: 30px;">
                        <button onclick="window.location.href='/Axis/auth/google/relink'"
                            style="background: #000000; color: #ffffff; border: none; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                            <i class="fab fa-google"></i> Link Different Google Account
                        </button>
                        <p style="font-size: 12px; color: #757575; margin: 10px 0 0 0;">
                            Change your email by linking a different Google account
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Password Section -->
                <?php if (!empty($userData['Password'])): ?>
                    <!-- User has a password - Show Password Management -->
                    <div
                        style="<?php echo !empty($userData['GoogleID']) ? 'margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e5e5;' : ''; ?>">
                        <div style="padding: 20px; background: #f5f5f5; border-radius: 0; margin-bottom: 20px;">
                            <div
                                style="font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                                Password</div>
                            <div style="font-size: 15px; color: #000000; font-weight: 600; margin-bottom: 10px;">
                                ••••••••••••</div>
                            <p style="font-size: 12px; color: #757575; margin: 0;">
                                Keep your account secure with a strong password.
                            </p>
                        </div>

                        <div>
                            <button id="btn-change-password"
                                style="background: #000000; color: #ffffff; border: none; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </div>
                    </div>

                    <?php if (empty($userData['GoogleID'])): ?>
                        <!-- User has password but no Google - Show Link Google Account -->
                        <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e5e5;">
                            <h3 style="font-size: 18px; font-weight: 700; color: #000000; margin-bottom: 20px;">
                                Link Google Account
                            </h3>
                            <p style="color: #757575; font-size: 14px; line-height: 1.6; margin-bottom: 20px;">
                                Link your Google account for easier sign-in. You'll be able to login with either your password
                                or Google.
                            </p>
                            <button onclick="window.location.href='/Axis/auth/google/relink'"
                                style="background: #ffffff; color: #4285f4; border: 1px solid #4285f4; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                                <i class="fab fa-google"></i> Link Google Account
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- User has NO password (Google-only user) - Show Set Password -->
                    <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e5e5;">
                        <h3 style="font-size: 18px; font-weight: 700; color: #000000; margin-bottom: 20px;">
                            Set Password
                        </h3>
                        <p style="color: #757575; font-size: 14px; line-height: 1.6; margin-bottom: 20px;">
                            You currently login with Google. You can set a password to login with your email address as
                            well.
                        </p>
                        <button onclick="openSetPasswordModal()"
                            style="background: #ffffff; color: #000000; border: 1px solid #000000; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                            Set Password
                        </button>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e5e5;">
                    <h3 style="font-size: 18px; font-weight: 700; color: #ff0000; margin-bottom: 20px;">
                        Danger Zone
                    </h3>
                    <p style="color: #757575; font-size: 14px; line-height: 1.6; margin-bottom: 20px;">
                        Once you delete your account, there is no going back. Please be certain.
                    </p>
                    <button id="btn-delete-account"
                        style="background: #ffffff; color: #ff0000; border: 1px solid #ff0000; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-left: 0px;">
                        Delete Account
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include Modals
require_once __DIR__ . '/modal/edit-profile-modal.php';
require_once __DIR__ . '/modal/add-address-modal.php';
require_once __DIR__ . '/modal/edit-address-modal.php';
require_once __DIR__ . '/modal/change-password-modal.php';
require_once __DIR__ . '/modal/set-password-modal.php';
require_once __DIR__ . '/modal/delete-account-modal.php';
require_once __DIR__ . '/modal/view-order-modal.php';
?>

<!-- Include Confirm Modal Script -->
<script src="/Axis/assets/js/confirm-modal.js"></script>
<!-- Include Profile Orders Script -->
<script src="/Axis/assets/js/profile-orders.js"></script>

<script>



    /**
     * Handle profile picture upload (called from file input)
     */
    function handleProfilePicture(input) {
        const file = input.files[0];

        if (!file) {
            return;
        }

        // Validate file size (5MB max)
        const maxSize = 5 * 1024 * 1024;
        if (file.size > maxSize) {
            showConfirmModal(
                'File Too Large',
                `File size is ${(file.size / 1024 / 1024).toFixed(2)}MB. Maximum allowed is 5MB.`,
                null,
                null,
                { confirmText: 'OK', cancelText: null }
            );
            $(input).val('');
            return;
        }

        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showConfirmModal(
                'Invalid File Type',
                'Please select a valid image file (JPG, PNG, GIF, or WebP).',
                null,
                null,
                { confirmText: 'OK', cancelText: null }
            );
            $(input).val('');
            return;
        }

        // Show confirmation with preview
        const reader = new FileReader();
        reader.onload = function (e) {
            const previewMessage = `A preview will be shown after upload.\nSize: ${(file.size / 1024).toFixed(2)} KB`;
            showConfirmModal(
                'Upload Profile Picture?',
                previewMessage,
                function () { uploadProfilePicture(file); },
                null,
                { confirmText: 'Upload', cancelText: 'Cancel' }
            );
        };
        reader.readAsDataURL(file);

        // Reset input
        $(input).val('');
    }

    /**
     * Upload profile picture to server
     */
    function uploadProfilePicture(file) {
        const formData = new FormData();
        formData.append('profile_picture', file);
        formData.append('userid', CURRENT_USER_ID);

        // Show loading indicator
        console.log('Uploading profile picture...');

        $.ajax({
            url: '/Axis/user/upload-profile-picture',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (data) {
                console.log('Upload response:', data);

                if (data.success && data.payload) {
                    showConfirmModal(
                        'Success!',
                        'Profile picture uploaded successfully.',
                        function () { window.location.reload(); },
                        null,
                        { confirmText: 'OK', cancelText: null }
                    );
                } else {
                    showConfirmModal(
                        'Upload Failed',
                        data.message || 'Failed to upload profile picture.',
                        null,
                        null,
                        { confirmText: 'OK', cancelText: null, isDanger: true }
                    );
                }
            },
            error: function (xhr, status, error) {
                console.error('Upload error:', error);
                showConfirmModal(
                    'Error',
                    'Network error. Please try again.',
                    null,
                    null,
                    { confirmText: 'OK', cancelText: null, isDanger: true }
                );
            }
        });
    }

    /**
     * Show section navigation - with hash navigation support
     */
    $(document).ready(function () {
        const allowedSections = ['account', 'orders', 'address', 'security'];

        function normalizeSection(section) {
            if (!section) return 'account';
            const s = String(section).toLowerCase().trim();
            return allowedSections.includes(s) ? s : 'account';
        }

        function getSectionFromHash() {
            // Supports URLs like: /Axis/user/profile#orders
            const raw = (window.location.hash || '').replace('#', '').trim();
            return normalizeSection(raw);
        }

        // Handle sidebar navigation clicks
        $('.sidebar-item').on('click', function () {
            const section = normalizeSection($(this).data('section'));
            showSection(section);
        });

        // Handle logout click
        $('#sidebar-logout').on('click', function () {
            window.location.href = '/Axis/auth/logout';
        });

        // Initial section based on URL hash
        const initialSection = getSectionFromHash();
        if (initialSection && initialSection !== 'account') {
            showSection(initialSection);
        }

        // Support back/forward navigation between hashes
        $(window).on('hashchange', function () {
            const section = getSectionFromHash();
            showSection(section);
        });
    });

    function showSection(section) {
        const allowedSections = ['account', 'orders', 'address', 'security'];
        const s = (section ? String(section).toLowerCase().trim() : 'account');
        const normalized = allowedSections.includes(s) ? s : 'account';

        console.log('📑 Switching to section:', normalized);

        // Hide all sections
        $('#account-section, #orders-section, #address-section, #security-section').hide();

        // Remove active state from all sidebar items
        $('.sidebar-item').css({
            'border-left': '3px solid transparent',
            'background': '#ffffff',
            'color': '#757575'
        });

        // Show selected section
        $('#' + normalized + '-section').show();

        // Add active state to selected sidebar item
        $('#sidebar-' + normalized).css({
            'border-left': '3px solid #000000',
            'background': '#f5f5f5',
            'color': '#000000'
        });

        // Keep URL in sync (hash-based sections) without reloading
        // Use replaceState so it won't create a long history stack.
        const baseUrl = window.location.pathname + window.location.search;
        const nextHash = normalized === 'account' ? '' : ('#' + normalized);
        const desired = baseUrl + nextHash;
        const current = window.location.pathname + window.location.search + (window.location.hash || '');
        if (current !== desired) {
            history.replaceState(null, '', desired);
        }

        // If user opens Address via hash (or programmatic), we must load addresses
        if (normalized === 'address' && typeof loadAddresses === 'function') {
            loadAddresses();
        }

        // If user opens Orders section, load orders via AJAX
        if (normalized === 'orders' && typeof loadOrders === 'function') {
            if (!window.ordersState || !window.ordersState.loadedOnce) {
                loadOrders(1);
            }
        }
    }

    // ==================== ADDRESS MANAGEMENT ====================

    /**
     * Load all addresses for the current user
     */
    function loadAddresses() {
        console.log('📍 Loading addresses...');

        $.ajax({
            url: '/Axis/api/addresses',
            type: 'GET',
            success: function (response) {
                console.log('✅ Addresses loaded:', response);

                if (response.success) {
                    if (response.count === 0) {
                        // Show empty state
                        $('#addresses-container').hide();
                        $('#addresses-empty-state').show();
                    } else {
                        // Render addresses
                        renderAddresses(response.data);
                        $('#addresses-container').show();
                        $('#addresses-empty-state').hide();
                    }
                }
            },
            error: function (xhr, status, error) {
                console.error('❌ Error loading addresses:', error);
                $('#addresses-container').html(
                    '<div style="text-align: center; padding: 40px; color: #ff0000;">' +
                    '<i class="fas fa-exclamation-triangle" style="font-size: 32px; margin-bottom: 16px;"></i>' +
                    '<div style="font-size: 14px;">Failed to load addresses. Please try again.</div>' +
                    '</div>'
                );
            }
        });
    }

    /**
     * Render addresses as cards
     */
    function renderAddresses(addresses) {
        let html = '';

        addresses.forEach(function (address) {
            const isDefault = parseInt(address.IsDefault) === 1;
            const borderStyle = isDefault ? 'border: 2px solid #000000;' : 'border: 1px solid #e5e5e5;';
            const bgStyle = isDefault ? 'background: #f5f5f5;' : 'background: #ffffff;';

            html += `
                <div class="address-card" data-address-id="${address.AddressID}" style="${borderStyle} ${bgStyle} padding: 24px; margin-bottom: 20px; position: relative; transition: opacity 0.3s ease;">
                    ${isDefault ? `
                    <div style="position: absolute; top: 12px; right: 12px;">
                        <span style="background: #000000; color: #ffffff; padding: 4px 12px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">
                            DEFAULT
                        </span>
                    </div>
                    ` : ''}
                    
                    <div style="margin-bottom: 15px;">
                        <div style="font-size: 18px; font-weight: 700; color: #000000; margin-bottom: 4px;">
                            ${escapeHtml(address.Name)}
                        </div>
                        <div style="font-size: 14px; color: #757575;">
                            <i class="fas fa-phone"></i> ${escapeHtml(address.ContactNo)}
                        </div>
                    </div>
                    
                    <div style="font-size: 14px; color: #000000; line-height: 1.8;">
                        <div>${escapeHtml(address.Address1)}</div>
                        ${address.Address2 ? `<div>${escapeHtml(address.Address2)}</div>` : ''}
                        ${address.Address3 ? `<div>${escapeHtml(address.Address3)}</div>` : ''}
                        <div>${escapeHtml(address.State)}, ${escapeHtml(address.Postcode)}</div>
                        <div>${escapeHtml(address.Country)}</div>
                    </div>
                    
                    <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e5e5;">
                        ${!isDefault ? `
                        <button onclick="setDefaultAddress(${address.AddressID})" style="background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 10px 20px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin: 0 10px 10px 0;">
                            <i class="fas fa-star"></i> Set as Default
                        </button>
                        ` : ''}
                        <button onclick="openEditAddressModal(${address.AddressID})" style="background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 10px 20px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin: 0 10px 10px 0;">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="deleteAddress(${address.AddressID})" style="background: #ffffff; color: #ff0000; border: 1px solid #ff0000; padding: 10px 20px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin: 0;">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            `;
        });

        $('#addresses-container').html(html);
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    /**
     * NOTE: openAddAddressModal() and openEditAddressModal() are defined in the modal files:
     * - add-address-modal.php
     * - edit-address-modal.php
     * These files are included at the bottom of this page, so the functions are available globally.
     */

    /**
     * Set address as default
     */
    function setDefaultAddress(addressId) {
        console.log('⭐ Setting address as default:', addressId);

        // Use custom confirm modal
        showConfirmModal(
            'Set Default Address',
            'Set this address as your default delivery address?',
            function () {
                // User confirmed - proceed with API call
                performSetDefault(addressId);
            }
        );
    }

    /**
     * Perform the actual set default API call
     */
    function performSetDefault(addressId) {
        // Show loading indicator
        const $card = $(`[data-address-id="${addressId}"]`);
        if ($card.length) {
            $card.css('opacity', '0.5');
        }

        // Call API
        $.ajax({
            url: `/Axis/api/addresses/${addressId}/default`,
            type: 'PUT',
            contentType: 'application/json',
            success: function (response) {
                console.log('✅ Set default response:', response);

                if (response.success) {
                    // Show success message
                    showNotification('Default address updated successfully!', 'success');

                    // Reload addresses to reflect changes
                    loadAddresses();
                } else {
                    // Show error
                    showNotification(response.message || 'Failed to set default address', 'error');

                    // Restore card opacity
                    if ($card.length) {
                        $card.css('opacity', '1');
                    }
                }
            },
            error: function (xhr, status, error) {
                console.error('❌ Set default error:', error, xhr.responseText);

                // Try to parse error response
                let errorMessage = 'Failed to set default address. Please try again.';
                try {
                    const errorResponse = JSON.parse(xhr.responseText);
                    errorMessage = errorResponse.message || errorMessage;
                } catch (e) {
                    console.error('Failed to parse error response:', e);
                }

                showNotification(errorMessage, 'error');

                // Restore card opacity
                if ($card.length) {
                    $card.css('opacity', '1');
                }
            }
        });
    }

    /**
     * Delete address with confirmation
     */
    function deleteAddress(addressId) {
        console.log('🗑️ Deleting address:', addressId);

        // Use custom confirm modal with danger styling
        showConfirmModal(
            'Delete Address',
            'Are you sure you want to delete this address?\n\nThis action cannot be undone.',
            function () {
                // User confirmed - proceed with deletion
                performDeleteAddress(addressId);
            },
            null, // onCancel callback (not needed)
            {
                isDanger: true,
                confirmText: 'Delete',
                cancelText: 'Cancel'
            }
        );
    }

    /**
     * Perform the actual delete API call
     */
    function performDeleteAddress(addressId) {
        // Show loading indicator
        const $card = $(`[data-address-id="${addressId}"]`);
        if ($card.length) {
            $card.css('opacity', '0.5');
        }

        // Call API
        $.ajax({
            url: `/Axis/api/addresses/${addressId}`,
            type: 'DELETE',
            success: function (response) {
                console.log('✅ Delete response:', response);

                if (response.success) {
                    // Show success message
                    showNotification('Address deleted successfully!', 'success');

                    // Remove card with animation
                    if ($card.length) {
                        $card.fadeOut(300, function () {
                            $(this).remove();

                            // Check if no addresses left
                            if ($('#addresses-container .address-card').length === 0) {
                                $('#addresses-container').hide();
                                $('#addresses-empty-state').show();
                            }
                        });
                    } else {
                        // Fallback: reload addresses
                        loadAddresses();
                    }
                } else {
                    // Show error
                    showNotification(response.message || 'Failed to delete address', 'error');

                    // Restore card opacity
                    if ($card.length) {
                        $card.css('opacity', '1');
                    }
                }
            },
            error: function (xhr, status, error) {
                console.error('❌ Delete error:', error, xhr.responseText);

                // Try to parse error response
                let errorMessage = 'Failed to delete address. Please try again.';
                try {
                    const errorResponse = JSON.parse(xhr.responseText);
                    errorMessage = errorResponse.message || errorMessage;
                } catch (e) {
                    console.error('Failed to parse error response:', e);
                }

                showNotification(errorMessage, 'error');

                // Restore card opacity
                if ($card.length) {
                    $card.css('opacity', '1');
                }
            }
        });
    }

    /**
     * Show notification message
     */
    function showNotification(message, type = 'success') {
        // Remove any existing notifications
        $('.address-notification').remove();

        // Create notification
        const bgColor = type === 'success' ? '#e8f5e9' : '#ffebee';
        const borderColor = type === 'success' ? '#4caf50' : '#ff0000';
        const iconColor = type === 'success' ? '#4caf50' : '#ff0000';
        const icon = type === 'success' ? 'check-circle' : 'exclamation-circle';

        const $notification = $(`
            <div class="address-notification" style="
                position: fixed;
                top: 80px;
                right: 20px;
                z-index: 10000;
                background: ${bgColor};
                border-left: 4px solid ${borderColor};
                padding: 16px 20px;
                border-radius: 4px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                max-width: 400px;
                animation: slideInRight 0.3s ease;
            ">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-${icon}" style="color: ${iconColor}; font-size: 20px;"></i>
                    <span style="color: ${iconColor}; font-size: 14px; font-weight: 600;">${message}</span>
                </div>
            </div>
        `);

        // Add to body
        $('body').append($notification);

        // Auto remove after 5 seconds
        setTimeout(() => {
            $notification.fadeOut(300, function () {
                $(this).remove();
            });
        }, 5000);
    }


    // Change Password button
    $(document).on('click', '#btn-change-password', function () {
        openChangePasswordModal();
    });

    // Delete Account button
    $(document).on('click', '#btn-delete-account', function () {
        openDeleteAccountModal();
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
