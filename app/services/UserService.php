<?php
namespace App\Services;

require_once __DIR__ . '/../helpers/ImageHelper.php';
require_once __DIR__ . '/../helpers/PasswordHelper.php';
use App\Classes\Database;
use App\Classes\User;
use App\Classes\Auth;
use App\Services\MailerService;
use App\Helpers\ImageHelper;
use App\Helpers\PasswordHelper;

/**
 * UserService
 * 
 * Business logic and validation layer for user operations.
 * Handles validation, format checking, and business flow orchestration.
 * Does NOT handle database operations (delegated to User DAO).
 * 
 * ============================================================================
 * FILE STRUCTURE:
 * ============================================================================
 * 
 * SECTION 1: USER PROFILE & SELF-SERVICE METHODS (Lines ~37-930)
 * - getUserProfile()              - Get current user's profile
 * - uploadProfilePicture()        - Upload user's profile picture
 * - updateProfile()               - Update user's own profile
 * - requestEmailChange()          - Request to change email
 * - confirmEmailChange()          - Confirm email change with OTP
 * - changePassword()              - Change user's password
 * - requestAccountDeletion()      - Request account deletion
 * - confirmAccountDeletion()      - Confirm deletion with OTP
 * - resendDeleteOTP()             - Resend deletion OTP
 * 
 * SECTION 2: ADMIN USER MANAGEMENT METHODS (Lines ~930+)
 * - listUsers()                   - List all users with pagination
 * - getUserById()                 - Get user by ID (admin)
 * - createUser()                  - Create new user (admin)
 * - updateUser()                  - Update user (admin)
 * - updateUserStatusAdmin()       - Update user status (admin)
 * - deleteUser()                  - Soft delete user (admin)
 * - validatePasswordStrength()    - Validate password (private helper)
 * 
 * ============================================================================
 */
class UserService
{
    private $userDAO;
    private $authDAO;
    private $mailer;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->userDAO = new User($db);
        $this->authDAO = new Auth($db);
        $this->mailer = new MailerService();
    }

    // ============================================================================
    // SECTION 1: USER PROFILE & SELF-SERVICE METHODS
    // ============================================================================
    // These methods handle user's own profile management and account operations.
    // Users can manage their own data: profile, email, password, account deletion.
    // ============================================================================

    /**
     * Get user profile with business logic
     * Validates and fetches user profile data
     * 
     * @param int $userID - The user ID
     * @return array - Response with success, message, data, code
     */
    public function getUserProfile($userID)
    {
        // Validate user ID format
        if (!$userID || !is_numeric($userID)) {
            return [
                'success' => false,
                'message' => 'Invalid user ID format',
                'code' => 400
            ];
        }

        // Fetch from DAO
        $userData = $this->userDAO->getUserByID($userID);

        if (!$userData) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        // Transform ProfilePicture to display-ready format
        if (!empty($userData['ProfilePicture'])) {
            // Check if it's a URL (shouldn't be after fix) or binary data (uploaded/downloaded)
            if (
                is_string($userData['ProfilePicture']) && (
                    str_starts_with($userData['ProfilePicture'], 'http://') ||
                    str_starts_with($userData['ProfilePicture'], 'https://')
                )
            ) {
                $userData['ProfilePictureDataUri'] = $userData['ProfilePicture'];
            } else {
                $userData['ProfilePictureDataUri'] = ImageHelper::binaryToBase64($userData['ProfilePicture']);
            }
            // Remove original data from response to reduce payload size
            unset($userData['ProfilePicture']);
        } else {
            $userData['ProfilePictureDataUri'] = null;
        }

        return [
            'success' => true,
            'data' => $userData,
            'code' => 200
        ];
    }

    /**
     * Handle profile picture upload business flow
     * Validates, processes, converts to binary, and updates database
     * 
     * @param int $userID - The user ID
     * @param array $file - $_FILES['profile_picture'] array
     * @return array - Response with success, message, data, code
     */
    public function uploadProfilePicture($userID, $file)
    {
        // Step 1: Validate user ID
        if (!$userID || !is_numeric($userID)) {
            return [
                'success' => false,
                'message' => 'Invalid user ID',
                'code' => 400
            ];
        }

        // Step 2: Validate file exists
        if (!$file || !isset($file['tmp_name'])) {
            return [
                'success' => false,
                'message' => 'No file uploaded',
                'code' => 400
            ];
        }

        // Step 3: Validate upload errors
        $uploadValidation = $this->validateUploadError($file);
        if (!$uploadValidation['success']) {
            return $uploadValidation;
        }

        // Step 4: Validate file type (format check)
        $typeValidation = $this->validateFileType($file);
        if (!$typeValidation['success']) {
            return $typeValidation;
        }

        // Step 5: Validate file size (business rule: max 5MB)
        $sizeValidation = $this->validateFileSize($file);
        if (!$sizeValidation['success']) {
            return $sizeValidation;
        }

        // Step 6: Convert file to binary data for LONGBLOB storage
        $binaryResult = ImageHelper::fileToBinary($file);

        if (!$binaryResult['success']) {
            return [
                'success' => false,
                'message' => $binaryResult['error'],
                'code' => 400
            ];
        }

        // Step 7: Update database with binary data via DAO
        $binaryData = $binaryResult['data'];
        $updateSuccess = $this->userDAO->updateProfilePicture($userID, $binaryData);

        if (!$updateSuccess) {
            return [
                'success' => false,
                'message' => 'Failed to update database',
                'code' => 500
            ];
        }

        // Step 8: Return success response
        return [
            'success' => true,
            'message' => 'Profile picture uploaded successfully',
            'data' => [
                'userid' => $userID,
                'mime_type' => $binaryResult['mime_type'],
                'size' => $binaryResult['size']
            ],
            'code' => 200
        ];
    }

    public function updateProfile(int $userID, array $data)
    {
        if (!$userID) {
            return [
                'success' => false,
                'message' => 'You must be logged in to update profile',
                'code' => 401
            ];
        }

        $username = trim($data['Username'] ?? '');
        $dob = $data['DOB'] ?? null;

        if ($username === '' || strlen($username) < 3 || strlen($username) > 50) {
            return [
                'success' => false,
                'message' => 'Username must be between 3 and 50 characters',
                'code' => 400
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9_ ]+$/', $username)) {
            return [
                'success' => false,
                'message' => 'Username can only contain letters, numbers, spaces, and underscores',
                'code' => 400
            ];
        }

        if ($dob) {
            $timestamp = strtotime($dob);
            if (!$timestamp || $timestamp > time()) {
                return [
                    'success' => false,
                    'message' => 'Please provide a valid date of birth',
                    'code' => 400
                ];
            }
            $dob = date('Y-m-d', $timestamp);
        } else {
            $dob = null;
        }

        $userRecord = $this->authDAO->findUserById($userID);
        if (!$userRecord) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        $result = $this->userDAO->updateProfileFields($userID, $username, $dob);
        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to update profile',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Profile updated successfully.',
            'code' => 200
        ];
    }

    public function requestEmailChange(int $userID, string $newEmail)
    {
        $userRecord = $this->authDAO->findUserById($userID);
        if (!$userRecord) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address',
                'code' => 400
            ];
        }

        if (strcasecmp($newEmail, $userRecord['Email']) === 0) {
            return [
                'success' => false,
                'message' => 'Email is unchanged',
                'code' => 400
            ];
        }

        // Google users must change email via Google OAuth re-link, not OTP
        if (!empty($userRecord['GoogleID'])) {
            return [
                'success' => false,
                'message' => 'Google account users must change email by linking a different Google account.',
                'code' => 400
            ];
        }

        $existing = $this->authDAO->findUserByEmailWithAuth($newEmail);
        if ($existing && (int) $existing['UserID'] !== $userID) {
            return [
                'success' => false,
                'message' => 'This email is already in use.',
                'code' => 409
            ];
        }

        $otp = random_int(100000, 999999);
        $_SESSION['pending_email_change'] = [
            'user_id' => $userID,
            'email' => $newEmail,
            'otp' => (string) $otp,
            'expires_at' => time() + 900
        ];

        $mailResult = $this->mailer->sendOTP($newEmail, (string) $otp, 'email_change');
        if (!$mailResult['success']) {
            return [
                'success' => false,
                'message' => 'Failed to send verification email. Please try again.',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Verification code sent to ' . $newEmail,
            'code' => 200
        ];
    }

    public function confirmEmailChange(int $userID, string $otp)
    {
        $pending = $_SESSION['pending_email_change'] ?? null;
        if (!$pending || (int) $pending['user_id'] !== $userID) {
            return [
                'success' => false,
                'message' => 'No pending email change found.',
                'code' => 400
            ];
        }

        if ($pending['expires_at'] < time()) {
            unset($_SESSION['pending_email_change']);
            return [
                'success' => false,
                'message' => 'Verification code expired. Please request a new one.',
                'code' => 410
            ];
        }

        if ($pending['otp'] !== $otp) {
            return [
                'success' => false,
                'message' => 'Invalid verification code.',
                'code' => 400
            ];
        }

        $updated = $this->userDAO->updateEmail($userID, $pending['email']);
        unset($_SESSION['pending_email_change']);

        if (!$updated) {
            return [
                'success' => false,
                'message' => 'Failed to update email. Please try again.',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Email updated successfully.',
            'code' => 200
        ];
    }

    /**
     * Validate upload error (format/business rule check)
     * 
     * @param array $file - $_FILES array element
     * @return array - Validation response
     */
    private function validateUploadError($file)
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => 'File too large (PHP limit)',
                UPLOAD_ERR_FORM_SIZE => 'File too large (form limit)',
                UPLOAD_ERR_PARTIAL => 'File upload incomplete',
                UPLOAD_ERR_NO_FILE => 'No file uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temp directory',
                UPLOAD_ERR_CANT_WRITE => 'Cannot write to disk',
                UPLOAD_ERR_EXTENSION => 'Upload extension blocked'
            ];

            $message = $errorMessages[$file['error']] ?? 'Unknown upload error';

            return [
                'success' => false,
                'message' => $message,
                'code' => 400
            ];
        }

        return ['success' => true];
    }

    /**
     * Validate file type - Business rule: Only images allowed
     * 
     * @param array $file - $_FILES array element
     * @return array - Validation response
     */
    private function validateFileType($file)
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileMime = mime_content_type($file['tmp_name']);

        if (!in_array($fileMime, $allowedMimes)) {
            return [
                'success' => false,
                'message' => 'Invalid file type. Only JPG, PNG, GIF, WebP allowed',
                'code' => 400
            ];
        }

        return ['success' => true];
    }

    /**
     * Validate file size - Business rule: Max 5MB
     * 
     * @param array $file - $_FILES array element
     * @return array - Validation response
     */
    private function validateFileSize($file)
    {
        $maxSize = 5 * 1024 * 1024; // 5MB business rule

        if ($file['size'] > $maxSize) {
            $sizeMB = round($file['size'] / 1024 / 1024, 2);
            return [
                'success' => false,
                'message' => "File size exceeds 5MB limit ({$sizeMB}MB)",
                'code' => 400
            ];
        }

        return ['success' => true];
    }

    /**
     * Save profile picture file to disk
     * Business logic: Create directory, generate filename, save file
     * 
     * @param int $userID - The user ID
     * @param array $file - $_FILES array element
     * @return array - Response with success status and file info
     */
    private function saveProfilePictureFile($userID, $file)
    {
        try {
            // Create upload directory if needed
            $uploadDir = __DIR__ . '/../../uploads/profile_pictures/';
            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0755, true)) {
                    return [
                        'success' => false,
                        'message' => 'Failed to create upload directory',
                        'code' => 500
                    ];
                }
            }

            // Generate unique filename (business rule)
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'user_' . $userID . '_' . time() . '.' . $fileExt;
            $filepath = $uploadDir . $filename;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                return [
                    'success' => false,
                    'message' => 'Failed to save file to disk',
                    'code' => 500
                ];
            }

            return [
                'success' => true,
                'filename' => $filename,
                'filepath' => $filepath
            ];

        } catch (\Exception $e) {
            error_log('Error saving profile picture: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error saving file: ' . $e->getMessage(),
                'code' => 500
            ];
        }
    }

    /**
     * Change user password
     * Validates current password and updates to new password
     * Only works for non-Google accounts
     * 
     * @param int $userID - The user ID
     * @param string $currentPassword - Current password
     * @param string $newPassword - New password
     * @return array - Response with success, message, code
     */
    public function changePassword(int $userID, string $currentPassword, string $newPassword): array
    {
        try {
            // Get user data with password (for verification)
            $userData = $this->userDAO->getUserWithPassword($userID);

            if (!$userData) {
                return [
                    'success' => false,
                    'message' => 'User not found',
                    'code' => 404
                ];
            }

            // Check if user has a Google account (no password change allowed)
            if (!empty($userData['GoogleID'])) {
                return [
                    'success' => false,
                    'message' => 'Cannot change password for Google accounts. Please use Google to manage your account security.',
                    'code' => 403
                ];
            }

            // Check if user has a password (should have for non-Google accounts)
            if (empty($userData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'Account does not have a password set',
                    'code' => 400
                ];
            }

            // Verify current password using PasswordHelper
            if (!PasswordHelper::verify($currentPassword, $userData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect',
                    'code' => 401
                ];
            }

            // Validate new password strength
            if (strlen($newPassword) < 8) {
                return [
                    'success' => false,
                    'message' => 'New password must be at least 8 characters long',
                    'code' => 400
                ];
            }

            if (!preg_match('/[A-Z]/', $newPassword)) {
                return [
                    'success' => false,
                    'message' => 'New password must contain at least one uppercase letter',
                    'code' => 400
                ];
            }

            if (!preg_match('/[a-z]/', $newPassword)) {
                return [
                    'success' => false,
                    'message' => 'New password must contain at least one lowercase letter',
                    'code' => 400
                ];
            }

            if (!preg_match('/[0-9]/', $newPassword)) {
                return [
                    'success' => false,
                    'message' => 'New password must contain at least one number',
                    'code' => 400
                ];
            }

            if (!preg_match('/[^A-Za-z0-9]/', $newPassword)) {
                return [
                    'success' => false,
                    'message' => 'New password must contain at least one special character',
                    'code' => 400
                ];
            }

            // Check if new password is same as current
            if (PasswordHelper::verify($newPassword, $userData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'New password must be different from current password',
                    'code' => 400
                ];
            }

            // Hash password before storing
            $passwordToStore = PasswordHelper::hash($newPassword);

            // Update password in database
            $updateResult = $this->userDAO->updatePassword($userID, $passwordToStore);

            if ($updateResult) {
                return [
                    'success' => true,
                    'message' => 'Password updated successfully',
                    'code' => 200
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update password',
                    'code' => 500
                ];
            }

        } catch (\Exception $e) {
            error_log('Error changing password: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while changing password',
                'code' => 500
            ];
        }
    }

    /**
     * Set password for user who doesn't have one (e.g. Google user)
     * 
     * @param int $userID
     * @param string $password
     * @return array
     */
    public function setPassword(int $userID, string $password): array
    {
        try {
            // Get user data
            $userData = $this->userDAO->getUserWithPassword($userID);

            if (!$userData) {
                return [
                    'success' => false,
                    'message' => 'User not found',
                    'code' => 404
                ];
            }

            // Ensure user doesn't already have a password
            if (!empty($userData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'Account already has a password set. Please use Change Password instead.',
                    'code' => 400
                ];
            }

            // Validate password strength
            if (strlen($password) < 8) {
                return [
                    'success' => false,
                    'message' => 'Password must be at least 8 characters long',
                    'code' => 400
                ];
            }

            // Hash password before storing
            $passwordToStore = PasswordHelper::hash($password);

            // Update password in database
            $updateResult = $this->userDAO->updatePassword($userID, $passwordToStore);

            if ($updateResult) {
                return [
                    'success' => true,
                    'message' => 'Password set successfully',
                    'code' => 200
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to set password',
                    'code' => 500
                ];
            }

        } catch (\Exception $e) {
            error_log('Error setting password: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while setting password',
                'code' => 500
            ];
        }
    }

    /**
     * Request account deletion
     * Checks for pending orders and sends OTP (no password required)
     * 
     * @param int $userID - The user ID
     * @param string $password - Not used, kept for API compatibility
     * @return array - Response with success, message, code
     */
    public function requestAccountDeletion(int $userID, string $password): array
    {
        try {
            error_log('🗑️ Delete account request - UserID: ' . $userID);

            // Rate limiting - check if user requested OTP too recently (within 1 minute)
            if (isset($_SESSION['delete_account_last_request'])) {
                $timeSinceLastRequest = time() - $_SESSION['delete_account_last_request'];
                if ($timeSinceLastRequest < 60) {
                    $waitTime = 60 - $timeSinceLastRequest;
                    error_log('🗑️ Rate limit hit - wait ' . $waitTime . ' seconds');
                    return [
                        'success' => false,
                        'message' => "Please wait {$waitTime} seconds before requesting another code.",
                        'code' => 429
                    ];
                }
            }

            // Get user data
            $userData = $this->userDAO->getUserByID($userID);

            if (!$userData) {
                error_log('🗑️ User not found');
                return [
                    'success' => false,
                    'message' => 'User not found',
                    'code' => 404
                ];
            }

            error_log('🗑️ User found: ' . $userData['Email']);

            // Check for pending/active orders
            // Only allow deletion if ALL orders are delivered, cancelled, or expired
            $orderDAO = new \App\Classes\Order();
            $activeOrders = $orderDAO->getPendingOrdersByUser($userID);

            error_log('🗑️ Active orders count: ' . count($activeOrders));

            if (!empty($activeOrders)) {
                $orderCount = count($activeOrders);

                // Build detailed message with order statuses
                $statusList = array_unique(array_column($activeOrders, 'StatusLabel'));
                $statusText = implode(', ', $statusList);

                error_log('🗑️ Cannot delete - has active orders with status: ' . $statusText);

                return [
                    'success' => false,
                    'message' => "Cannot delete account. You have {$orderCount} active order(s) ({$statusText}). Account deletion is only allowed when all orders are delivered, cancelled, or expired.",
                    'code' => 400
                ];
            }

            // Generate 6-digit OTP (consistent format with other OTP generation)
            $otp = (string) random_int(100000, 999999);
            error_log('🗑️ Generated OTP: ' . $otp);

            // Store OTP in session with expiry (5 minutes)
            $_SESSION['delete_account_otp'] = $otp;
            $_SESSION['delete_account_otp_expiry'] = time() + (5 * 60);
            $_SESSION['delete_account_verified'] = false;
            $_SESSION['delete_account_last_request'] = time(); // Rate limiting

            error_log('🗑️ Sending OTP email to: ' . $userData['Email']);

            // Send OTP via email
            $subject = 'Account Deletion Verification Code';
            $message = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                    <div style='background: #ff0000; padding: 20px; text-align: center;'>
                        <h1 style='color: #fff; margin: 0; font-size: 32px; letter-spacing: 2px;'>AXIS</h1>
                    </div>
                    <div style='padding: 40px 20px; background: #f9f9f9;'>
                        <h2 style='color: #ff0000; margin-bottom: 20px;'>⚠️ Account Deletion Request</h2>
                        <p style='color: #666; font-size: 16px; line-height: 1.6;'>
                            You have requested to delete your account. If this wasn't you, please ignore this email and your account will remain safe.
                        </p>
                        <div style='background: #fff; padding: 30px; text-align: center; margin: 30px 0; border: 2px solid #ff0000;'>
                            <div style='font-size: 14px; color: #999; text-transform: uppercase; margin-bottom: 10px;'>
                                Your Verification Code
                            </div>
                            <div style='font-size: 36px; font-weight: bold; color: #ff0000; letter-spacing: 8px; font-family: monospace;'>
                                {$otp}
                            </div>
                        </div>
                        <p style='color: #666; font-size: 14px;'>
                            <strong>This code will expire in 5 minutes.</strong>
                        </p>
                        <div style='background: #fff5f5; border-left: 4px solid #ff0000; padding: 15px; margin-top: 20px;'>
                            <p style='color: #ff0000; font-size: 13px; margin: 0; font-weight: bold;'>
                                ⚠️ Warning: This action cannot be undone! All your data will be permanently removed.
                            </p>
                        </div>
                    </div>
                    <div style='background: #000; padding: 20px; text-align: center;'>
                        <p style='color: #999; font-size: 12px; margin: 0;'>
                            © 2025 AXIS. All rights reserved.
                        </p>
                    </div>
                </div>
            ";

            $emailSent = $this->mailer->sendEmail($userData['Email'], $subject, $message);

            if (!$emailSent) {
                error_log('🗑️ Failed to send email');
                return [
                    'success' => false,
                    'message' => 'Failed to send verification email',
                    'code' => 500
                ];
            }

            error_log('🗑️ OTP email sent successfully');

            return [
                'success' => true,
                'message' => 'Verification code sent to your email',
                'data' => [
                    'email' => $userData['Email']
                ],
                'code' => 200
            ];

        } catch (\Exception $e) {
            error_log('🗑️ Error requesting account deletion: ' . $e->getMessage());
            error_log('🗑️ Stack trace: ' . $e->getTraceAsString());
            return [
                'success' => false,
                'message' => 'An error occurred while processing your request',
                'code' => 500
            ];
        }
    }

    /**
     * Confirm account deletion with OTP
     * Performs soft deletion of user account
     * 
     * @param int $userID - The user ID
     * @param string $otp - The OTP code
     * @return array - Response with success, message, code
     */
    public function confirmAccountDeletion(int $userID, string $otp): array
    {
        try {
            error_log('🗑️ Confirm deletion - UserID: ' . $userID . ', OTP: ' . $otp);

            // Check if OTP exists in session
            if (!isset($_SESSION['delete_account_otp'])) {
                error_log('🗑️ No OTP in session');
                return [
                    'success' => false,
                    'message' => 'No deletion request found. Please start the process again.',
                    'code' => 400
                ];
            }

            error_log('🗑️ Session OTP: ' . $_SESSION['delete_account_otp']);
            error_log('🗑️ OTP expiry: ' . $_SESSION['delete_account_otp_expiry'] . ' (now: ' . time() . ')');

            // Check if OTP expired
            if (time() > $_SESSION['delete_account_otp_expiry']) {
                error_log('🗑️ OTP expired');
                unset($_SESSION['delete_account_otp']);
                unset($_SESSION['delete_account_otp_expiry']);
                return [
                    'success' => false,
                    'message' => 'Verification code expired. Please request a new one.',
                    'code' => 400
                ];
            }

            // Verify OTP
            if ($otp !== $_SESSION['delete_account_otp']) {
                error_log('🗑️ Invalid OTP');
                return [
                    'success' => false,
                    'message' => 'Invalid verification code',
                    'code' => 401
                ];
            }

            error_log('🗑️ OTP verified, performing soft delete');

            // Perform soft deletion (set Status = 0)
            $result = $this->userDAO->softDeleteUser($userID);

            if (!$result) {
                error_log('🗑️ Soft delete failed');
                return [
                    'success' => false,
                    'message' => 'Failed to delete account',
                    'code' => 500
                ];
            }

            error_log('🗑️ Account soft deleted successfully');

            // Clean up session
            unset($_SESSION['delete_account_otp']);
            unset($_SESSION['delete_account_otp_expiry']);
            unset($_SESSION['delete_account_verified']);

            return [
                'success' => true,
                'message' => 'Account deleted successfully',
                'code' => 200
            ];

        } catch (\Exception $e) {
            error_log('🗑️ Error confirming account deletion: ' . $e->getMessage());
            error_log('🗑️ Stack trace: ' . $e->getTraceAsString());
            return [
                'success' => false,
                'message' => 'An error occurred while deleting your account',
                'code' => 500
            ];
        }
    }

    /**
     * Resend OTP for account deletion
     * 
     * @param int $userID - The user ID
     * @return array - Response with success, message, code
     */
    public function resendDeleteOTP(int $userID): array
    {
        try {
            // Check if there's an active deletion request
            if (!isset($_SESSION['delete_account_otp'])) {
                return [
                    'success' => false,
                    'message' => 'No active deletion request found',
                    'code' => 400
                ];
            }

            // Rate limiting - prevent spam (60 seconds between resends)
            if (isset($_SESSION['delete_account_last_resend'])) {
                $timeSinceLastResend = time() - $_SESSION['delete_account_last_resend'];
                if ($timeSinceLastResend < 60) {
                    $waitTime = 60 - $timeSinceLastResend;
                    return [
                        'success' => false,
                        'message' => "Please wait {$waitTime} seconds before resending.",
                        'code' => 429
                    ];
                }
            }

            // Get user data
            $userData = $this->userDAO->getUserByID($userID);
            if (!$userData) {
                return [
                    'success' => false,
                    'message' => 'User not found',
                    'code' => 404
                ];
            }

            // Generate new OTP (consistent format with other OTP generation)
            $otp = (string) random_int(100000, 999999);

            // Update session
            $_SESSION['delete_account_otp'] = $otp;
            $_SESSION['delete_account_otp_expiry'] = time() + (5 * 60);
            $_SESSION['delete_account_last_resend'] = time(); // Rate limiting

            // Send OTP via email
            $subject = 'Account Deletion Verification Code (Resent)';
            $message = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                    <div style='background: #ff0000; padding: 20px; text-align: center;'>
                        <h1 style='color: #fff; margin: 0; font-size: 32px; letter-spacing: 2px;'>AXIS</h1>
                    </div>
                    <div style='padding: 40px 20px; background: #f9f9f9;'>
                        <h2 style='color: #ff0000; margin-bottom: 20px;'>Account Deletion Request</h2>
                        <p style='color: #666; font-size: 16px; line-height: 1.6;'>
                            Your new verification code is:
                        </p>
                        <div style='background: #fff; padding: 30px; text-align: center; margin: 30px 0; border: 2px solid #ff0000;'>
                            <div style='font-size: 14px; color: #999; text-transform: uppercase; margin-bottom: 10px;'>
                                Your Verification Code
                            </div>
                            <div style='font-size: 36px; font-weight: bold; color: #ff0000; letter-spacing: 8px; font-family: monospace;'>
                                {$otp}
                            </div>
                        </div>
                        <p style='color: #666; font-size: 14px;'>
                            <strong>This code will expire in 5 minutes.</strong>
                        </p>
                    </div>
                    <div style='background: #000; padding: 20px; text-align: center;'>
                        <p style='color: #999; font-size: 12px; margin: 0;'>
                            © 2025 AXIS. All rights reserved.
                        </p>
                    </div>
                </div>
            ";

            $emailSent = $this->mailer->sendEmail($userData['Email'], $subject, $message);

            if (!$emailSent) {
                return [
                    'success' => false,
                    'message' => 'Failed to send verification email',
                    'code' => 500
                ];
            }

            return [
                'success' => true,
                'message' => 'New verification code sent',
                'code' => 200
            ];

        } catch (\Exception $e) {
            error_log('Error resending delete OTP: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred',
                'code' => 500
            ];
        }
    }

    // ============================================================================
    // ADMIN USER MANAGEMENT METHODS
    // ============================================================================
    // The following methods are for admin panel user management operations.
    // These include listing, creating, updating, and deleting users.
    // ============================================================================

    /**
     * List all users with pagination and filters (ADMIN)
     * 
     * Retrieves users from database with optional filtering and pagination.
     * Supports search by username/email, filter by role and status.
     * 
     * @param int $page - Current page number (1-based)
     * @param int $limit - Number of items per page (default 10, max 100)
     * @param string|null $search - Search term for username/email
     * @param int|null $role - Filter by role (0=Admin, 1=Customer)
     * @param int|null $status - Filter by status (0=Inactive, 1=Active)
     * @return array - Response array with success, data, and pagination info
     */
    public function listUsers(int $page = 1, int $limit = 10, ?string $search = null, ?int $role = null, ?int $status = null): array
    {
        try {
            // Validate and sanitize pagination parameters
            if ($page < 1) {
                $page = 1;
            }

            if ($limit < 1 || $limit > 100) {
                $limit = 10;
            }

            // Calculate offset for SQL query
            $offset = ($page - 1) * $limit;

            // Sanitize search term
            if ($search !== null) {
                $search = trim($search);
                if ($search === '') {
                    $search = null;
                }
            }

            // Validate role and status values
            if ($role !== null && !in_array($role, [0, 1])) {
                return [
                    'success' => false,
                    'message' => 'Invalid role value. Must be 0 (Admin) or 1 (Customer)',
                    'code' => 400
                ];
            }

            if ($status !== null && !in_array($status, [0, 1])) {
                return [
                    'success' => false,
                    'message' => 'Invalid status value. Must be 0 (Inactive) or 1 (Active)',
                    'code' => 400
                ];
            }

            // Check if any filters are applied
            $hasFilters = $search !== null || $role !== null || $status !== null;

            // Fetch users based on whether filters are applied
            if ($hasFilters) {
                $users = $this->userDAO->getUsersFiltered($limit, $offset, $search, $role, $status);
                $totalUsers = $this->userDAO->countUsersFiltered($search, $role, $status);
            } else {
                $users = $this->userDAO->getAllUsers($limit, $offset);
                $totalUsers = $this->userDAO->countAllUsers();
            }

            // Process profile pictures - convert BLOB to base64 for JSON compatibility
            foreach ($users as &$user) {
                if (!empty($user['ProfilePicture'])) {
                    $user['ProfilePicture'] = base64_encode($user['ProfilePicture']);
                }
            }
            unset($user); // Break reference

            // Calculate pagination metadata
            $totalPages = $totalUsers > 0 ? (int) ceil($totalUsers / $limit) : 1;
            $hasNext = $page < $totalPages;
            $hasPrev = $page > 1;

            // Return successful response with data and pagination
            return [
                'success' => true,
                'data' => [
                    'users' => $users,
                    'pagination' => [
                        'current_page' => $page,
                        'per_page' => $limit,
                        'total' => $totalUsers,
                        'total_pages' => $totalPages,
                        'has_prev' => $hasPrev,
                        'has_next' => $hasNext
                    ]
                ],
                'code' => 200
            ];

        } catch (\Exception $e) {
            error_log('Error in UserService::listUsers: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while fetching users',
                'code' => 500
            ];
        }
    }

    /**
     * Get single user by ID (ADMIN)
     *
     * @param int $userID
     * @return array
     */
    public function getUserById(int $userID): array
    {
        if ($userID < 1) {
            return [
                'success' => false,
                'message' => 'Invalid user ID',
                'code' => 400
            ];
        }

        $user = $this->userDAO->getUserByIDAdmin($userID);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        // Process profile picture - convert BLOB to base64 for JSON compatibility
        if (!empty($user['ProfilePicture'])) {
            $user['ProfilePicture'] = base64_encode($user['ProfilePicture']);
        }

        return [
            'success' => true,
            'data' => $user,
            'code' => 200
        ];
    }

    /**
     * Create new user (ADMIN)
     *
     * @param array $data - User data
     * @return array
     */
    public function createUser(array $data): array
    {
        // Extract and trim fields
        $username = trim($data['Username'] ?? '');
        $email = trim($data['Email'] ?? '');
        $password = $data['Password'] ?? '';
        $dob = $data['DOB'] ?? null;
        $role = (int) ($data['Role'] ?? 1);
        $status = (int) ($data['Status'] ?? 1);
        $emailVerified = (int) ($data['EmailVerified'] ?? 0);

        // Validate username
        if ($username === '') {
            return [
                'success' => false,
                'message' => 'Username is required',
                'code' => 400
            ];
        }

        if (strlen($username) < 3 || strlen($username) > 50) {
            return [
                'success' => false,
                'message' => 'Username must be between 3 and 50 characters',
                'code' => 400
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9_ ]+$/', $username)) {
            return [
                'success' => false,
                'message' => 'Username can only contain letters, numbers, spaces, and underscores',
                'code' => 400
            ];
        }

        // Validate email
        if ($email === '') {
            return [
                'success' => false,
                'message' => 'Email is required',
                'code' => 400
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Invalid email format',
                'code' => 400
            ];
        }

        // Check email uniqueness
        if ($this->userDAO->emailExists($email)) {
            return [
                'success' => false,
                'message' => 'Email already exists',
                'code' => 409
            ];
        }

        // Check username uniqueness
        if ($this->userDAO->usernameExists($username)) {
            return [
                'success' => false,
                'message' => 'Username already exists',
                'code' => 409
            ];
        }

        // Validate password
        if ($password === '') {
            return [
                'success' => false,
                'message' => 'Password is required',
                'code' => 400
            ];
        }

        $passwordValidation = $this->validatePasswordStrength($password);
        if (!$passwordValidation['valid']) {
            return [
                'success' => false,
                'message' => $passwordValidation['message'],
                'code' => 400
            ];
        }

        // Validate DOB if provided
        if ($dob !== null && $dob !== '') {
            $timestamp = strtotime($dob);
            if (!$timestamp || $timestamp > time()) {
                return [
                    'success' => false,
                    'message' => 'Invalid date of birth',
                    'code' => 400
                ];
            }
            $dob = date('Y-m-d', $timestamp);
        } else {
            $dob = null;
        }

        // Validate role (0 = Admin, 1 = Customer)
        if (!in_array($role, [0, 1])) {
            return [
                'success' => false,
                'message' => 'Invalid role',
                'code' => 400
            ];
        }

        // Validate status (0 = Inactive, 1 = Active)
        if (!in_array($status, [0, 1])) {
            return [
                'success' => false,
                'message' => 'Invalid status',
                'code' => 400
            ];
        }

        // Hash password
        $hashedPassword = PasswordHelper::hash($password);

        // Insert user
        $newUserID = $this->userDAO->insertUser($username, $email, $hashedPassword, $dob, $role, $status, $emailVerified);

        if (!$newUserID) {
            return [
                'success' => false,
                'message' => 'Failed to create user',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'User created successfully',
            'data' => ['UserID' => $newUserID],
            'code' => 201
        ];
    }

    /**
     * Update existing user (ADMIN)
     *
     * @param int $userID
     * @param array $data
     * @return array
     */
    public function updateUser(int $userID, array $data): array
    {
        // Validate user ID
        if ($userID < 1) {
            return [
                'success' => false,
                'message' => 'Invalid user ID',
                'code' => 400
            ];
        }

        // Check user exists
        $existingUser = $this->userDAO->getUserByIDAdmin($userID);
        if (!$existingUser) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        // Extract and trim fields
        $username = trim($data['Username'] ?? '');
        $email = trim($data['Email'] ?? '');
        $dob = $data['DOB'] ?? null;
        $role = (int) ($data['Role'] ?? $existingUser['Role']);
        $status = (int) ($data['Status'] ?? $existingUser['Status']);
        $emailVerified = (int) ($data['EmailVerified'] ?? $existingUser['EmailVerified']);

        // Validate username
        if ($username === '') {
            return [
                'success' => false,
                'message' => 'Username is required',
                'code' => 400
            ];
        }

        if (strlen($username) < 3 || strlen($username) > 50) {
            return [
                'success' => false,
                'message' => 'Username must be between 3 and 50 characters',
                'code' => 400
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9_ ]+$/', $username)) {
            return [
                'success' => false,
                'message' => 'Username can only contain letters, numbers, spaces, and underscores',
                'code' => 400
            ];
        }

        // Validate email
        if ($email === '') {
            return [
                'success' => false,
                'message' => 'Email is required',
                'code' => 400
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Invalid email format',
                'code' => 400
            ];
        }

        // Check email uniqueness (excluding current user)
        if ($this->userDAO->emailExists($email, $userID)) {
            return [
                'success' => false,
                'message' => 'Email already exists',
                'code' => 409
            ];
        }

        // Check username uniqueness (excluding current user)
        if ($this->userDAO->usernameExists($username, $userID)) {
            return [
                'success' => false,
                'message' => 'Username already exists',
                'code' => 409
            ];
        }

        // Validate DOB if provided
        if ($dob !== null && $dob !== '') {
            $timestamp = strtotime($dob);
            if (!$timestamp || $timestamp > time()) {
                return [
                    'success' => false,
                    'message' => 'Invalid date of birth',
                    'code' => 400
                ];
            }
            $dob = date('Y-m-d', $timestamp);
        } else {
            $dob = null;
        }

        // Validate role (0 = Admin, 1 = Customer)
        if (!in_array($role, [0, 1])) {
            return [
                'success' => false,
                'message' => 'Invalid role',
                'code' => 400
            ];
        }

        // Validate status (0 = Inactive, 1 = Active)
        if (!in_array($status, [0, 1])) {
            return [
                'success' => false,
                'message' => 'Invalid status',
                'code' => 400
            ];
        }

        // Update user
        $result = $this->userDAO->updateUserAdmin($userID, $username, $email, $dob, $role, $status, $emailVerified);

        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to update user',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'User updated successfully',
            'code' => 200
        ];
    }

    /**
     * Update user status only (ADMIN)
     *
     * @param int $userID
     * @param int $status
     * @return array
     */
    public function updateUserStatusAdmin(int $userID, int $status): array
    {
        if ($userID < 1) {
            return [
                'success' => false,
                'message' => 'Invalid user ID',
                'code' => 400
            ];
        }

        if (!in_array($status, [0, 1])) {
            return [
                'success' => false,
                'message' => 'Invalid status. Must be 0 (inactive) or 1 (active)',
                'code' => 400
            ];
        }

        // Check user exists
        $existingUser = $this->userDAO->getUserByIDAdmin($userID);
        if (!$existingUser) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        $result = $this->userDAO->updateUserStatus($userID, $status);

        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to update user status',
                'code' => 500
            ];
        }

        $statusText = $status === 1 ? 'activated' : 'deactivated';

        return [
            'success' => true,
            'message' => "User {$statusText} successfully",
            'code' => 200
        ];
    }

    /**
     * Delete user - soft delete (ADMIN)
     *
     * @param int $userID
     * @return array
     */
    public function deleteUser(int $userID): array
    {
        if ($userID < 1) {
            return [
                'success' => false,
                'message' => 'Invalid user ID',
                'code' => 400
            ];
        }

        // Check user exists
        $existingUser = $this->userDAO->getUserByIDAdmin($userID);
        if (!$existingUser) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        // Check if user is already soft deleted
        if (!empty($existingUser['DeletedAt'])) {
            return [
                'success' => false,
                'message' => 'User has already been deleted',
                'code' => 400
            ];
        }

        // Soft delete (set DeletedAt timestamp)
        $result = $this->userDAO->softDeleteUser($userID);

        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to delete user',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'User deleted successfully',
            'code' => 200
        ];
    }

    /**
     * Delete user - hard delete (ADMIN)
     *
     * @param int $userID
     * @return array
     */
    public function hardDeleteUser(int $userID): array
    {
        if ($userID < 1) {
            return [
                'success' => false,
                'message' => 'Invalid user ID',
                'code' => 400
            ];
        }

        // Check user exists
        $existingUser = $this->userDAO->getUserByIDAdmin($userID);
        if (!$existingUser) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        // Hard delete
        $result = $this->userDAO->hardDeleteUser($userID);

        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to permanently delete user',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'User permanently deleted',
            'code' => 200
        ];
    }

    /**
     * Validate password strength (private helper for admin user creation)
     *
     * @param string $password
     * @return array - ['valid' => bool, 'message' => string]
     */
    private function validatePasswordStrength(string $password): array
    {
        if (strlen($password) < 8) {
            return [
                'valid' => false,
                'message' => 'Password must be at least 8 characters long'
            ];
        }

        if (!preg_match('/[A-Z]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least one uppercase letter'
            ];
        }

        if (!preg_match('/[a-z]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least one lowercase letter'
            ];
        }

        if (!preg_match('/[0-9]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least one number'
            ];
        }

        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least one special character'
            ];
        }

        return ['valid' => true, 'message' => ''];
    }

    // ============================================================================
    // SECTION 3: ADMIN SELF-SERVICE METHODS
    // ============================================================================
    // These methods handle admin's own profile management.
    // No session checking - development phase.
    // ============================================================================

    /**
     * Get admin profile data
     * 
     * @param int $adminID - The admin user ID
     * @return array - Response with success, message, data, code
     */
    public function getAdminProfile(int $adminID): array
    {
        // Validate admin ID format
        if (!$adminID || !is_numeric($adminID)) {
            return [
                'success' => false,
                'message' => 'Invalid admin ID format',
                'code' => 400
            ];
        }

        // Fetch from DAO (with Role = 0 check)
        $adminData = $this->userDAO->getAdminByID($adminID);

        if (!$adminData) {
            return [
                'success' => false,
                'message' => 'Admin not found or not authorized',
                'code' => 404
            ];
        }

        // Transform ProfilePicture to display-ready format
        if (!empty($adminData['ProfilePicture'])) {
            if (
                is_string($adminData['ProfilePicture']) && (
                    str_starts_with($adminData['ProfilePicture'], 'http://') ||
                    str_starts_with($adminData['ProfilePicture'], 'https://')
                )
            ) {
                $adminData['ProfilePictureDataUri'] = $adminData['ProfilePicture'];
            } else {
                $adminData['ProfilePictureDataUri'] = ImageHelper::binaryToBase64($adminData['ProfilePicture']);
            }
            unset($adminData['ProfilePicture']);
        } else {
            $adminData['ProfilePictureDataUri'] = null;
        }

        // Add role label
        $adminData['RoleLabel'] = 'Administrator';

        return [
            'success' => true,
            'data' => $adminData,
            'code' => 200
        ];
    }

    /**
     * Update admin profile
     * 
     * @param int $adminID
     * @param array $data - ['Username' => string]
     * @return array
     */
    public function updateAdminProfile(int $adminID, array $data): array
    {
        if (!$adminID) {
            return [
                'success' => false,
                'message' => 'Admin ID is required',
                'code' => 400
            ];
        }

        $username = trim($data['Username'] ?? '');

        // Validate username
        if ($username === '' || strlen($username) < 3 || strlen($username) > 50) {
            return [
                'success' => false,
                'message' => 'Username must be between 3 and 50 characters',
                'code' => 400
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9_ ]+$/', $username)) {
            return [
                'success' => false,
                'message' => 'Username can only contain letters, numbers, spaces, and underscores',
                'code' => 400
            ];
        }

        // Check if admin exists
        $adminData = $this->userDAO->getAdminByID($adminID);
        if (!$adminData) {
            return [
                'success' => false,
                'message' => 'Admin not found',
                'code' => 404
            ];
        }

        // Update profile
        $result = $this->userDAO->updateAdminProfileFields($adminID, $username);
        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to update profile',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Profile updated successfully',
            'code' => 200
        ];
    }

    /**
     * Change admin password
     * 
     * @param int $adminID
     * @param string $currentPassword
     * @param string $newPassword
     * @return array
     */
    public function changeAdminPassword(int $adminID, string $currentPassword, string $newPassword): array
    {
        try {
            // Get admin data with password
            $adminData = $this->userDAO->getAdminWithPassword($adminID);

            if (!$adminData) {
                return [
                    'success' => false,
                    'message' => 'Admin not found',
                    'code' => 404
                ];
            }

            // Check if admin has a password
            if (empty($adminData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'Account does not have a password set',
                    'code' => 400
                ];
            }

            // Verify current password using PasswordHelper
            if (!PasswordHelper::verify($currentPassword, $adminData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect',
                    'code' => 401
                ];
            }

            // Validate new password strength
            $passwordCheck = $this->validatePasswordStrength($newPassword);
            if (!$passwordCheck['valid']) {
                return [
                    'success' => false,
                    'message' => $passwordCheck['message'],
                    'code' => 400
                ];
            }

            // Check if new password is same as current (verify against hash)
            if (PasswordHelper::verify($newPassword, $adminData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'New password must be different from current password',
                    'code' => 400
                ];
            }

            // Hash and update password
            $hashedPassword = PasswordHelper::hash($newPassword);
            $updateResult = $this->userDAO->updatePassword($adminID, $hashedPassword);

            if ($updateResult) {
                return [
                    'success' => true,
                    'message' => 'Password updated successfully',
                    'code' => 200
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update password',
                    'code' => 500
                ];
            }

        } catch (\Exception $e) {
            error_log('Error changing admin password: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while changing password',
                'code' => 500
            ];
        }
    }

    /**
     * Upload admin profile picture
     * Reuses existing file validation logic
     * 
     * @param int $adminID
     * @param array $file - $_FILES['profile_picture']
     * @return array
     */
    public function uploadAdminProfilePicture(int $adminID, array $file): array
    {
        // Validate admin ID
        if (!$adminID || !is_numeric($adminID)) {
            return [
                'success' => false,
                'message' => 'Invalid admin ID',
                'code' => 400
            ];
        }

        // Verify admin exists
        $adminData = $this->userDAO->getAdminByID($adminID);
        if (!$adminData) {
            return [
                'success' => false,
                'message' => 'Admin not found',
                'code' => 404
            ];
        }

        // Reuse existing upload logic from user profile
        // Validate file exists
        if (!$file || !isset($file['tmp_name'])) {
            return [
                'success' => false,
                'message' => 'No file uploaded',
                'code' => 400
            ];
        }

        // Validate upload errors
        $uploadValidation = $this->validateUploadError($file);
        if (!$uploadValidation['success']) {
            return $uploadValidation;
        }

        // Validate file type
        $typeValidation = $this->validateFileType($file);
        if (!$typeValidation['success']) {
            return $typeValidation;
        }

        // Validate file size
        $sizeValidation = $this->validateFileSize($file);
        if (!$sizeValidation['success']) {
            return $sizeValidation;
        }

        // Convert to binary
        $binaryResult = ImageHelper::fileToBinary($file);
        if (!$binaryResult['success']) {
            return [
                'success' => false,
                'message' => $binaryResult['error'],
                'code' => 400
            ];
        }

        // Update database
        $updateSuccess = $this->userDAO->updateProfilePicture($adminID, $binaryResult['data']);

        if (!$updateSuccess) {
            return [
                'success' => false,
                'message' => 'Failed to update database',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Profile picture uploaded successfully',
            'data' => [
                'adminid' => $adminID,
                'mime_type' => $binaryResult['mime_type'],
                'size' => $binaryResult['size']
            ],
            'code' => 200
        ];
    }

    /**
     * Soft delete admin's own account
     * Sets Status = 0 (deactivated) instead of permanent deletion
     *
     * @param int $adminID - The admin's user ID
     * @param string $password - Admin's password for confirmation
     * @return array
     */
    public function deleteAdminAccount(int $adminID, string $password): array
    {
        try {
            // Get admin data with password
            $adminData = $this->userDAO->getAdminWithPassword($adminID);

            if (!$adminData) {
                return [
                    'success' => false,
                    'message' => 'Admin account not found',
                    'code' => 404
                ];
            }

            // Verify password
            if (!PasswordHelper::verify($password, $adminData['Password'])) {
                return [
                    'success' => false,
                    'message' => 'Incorrect password',
                    'code' => 401
                ];
            }

            // Check if already deactivated
            if ((int) $adminData['Status'] === 0) {
                return [
                    'success' => false,
                    'message' => 'Account is already deactivated',
                    'code' => 400
                ];
            }

            // Perform soft delete (set Status = 0)
            $result = $this->userDAO->softDeleteUser($adminID);

            if (!$result) {
                return [
                    'success' => false,
                    'message' => 'Failed to delete account',
                    'code' => 500
                ];
            }

            return [
                'success' => true,
                'message' => 'Account has been deactivated successfully',
                'code' => 200
            ];

        } catch (\Exception $e) {
            error_log('Error deleting admin account: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while deleting account',
                'code' => 500
            ];
        }
    }
}
?>