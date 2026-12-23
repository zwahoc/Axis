<?php
namespace App\Services;

require_once __DIR__ . '/../helpers/RateLimiter.php';
require_once __DIR__ . '/AddressService.php';


use App\Classes\Database;
use App\Classes\Auth;
use App\Services\MailerService;
use App\Helpers\RateLimiter;
use App\Helpers\PasswordHelper;

/**
 * AuthServices
 * 
 * Business logic and validation layer for authentication operations.
 * Handles validation, format checking, and business flow orchestration.
 * Does NOT handle direct database operations (delegated to Auth class).
 */
class AuthServices
{
    private $authDAO;
    private $mailer;
    private $addressService;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->authDAO = new Auth($db);
        $this->mailer = new MailerService();
        $this->addressService = new AddressService();

    }

    /**
     * Handle user login
     * Validates credentials and creates session
     * 
     * @param string $email - User's email
     * @param string $password - User's password
     * @return array - Response with success, message, data, code
     */
    public function login($email, $password)
    {
        // Step 1: Rate limiting (5 attempts per 15 minutes)
        $rateLimit = RateLimiter::attempt('login:' . $email, 5, 15);

        if (!$rateLimit['allowed']) {
            $retryTime = RateLimiter::formatRetryTime($rateLimit['retry_after']);
            return [
                'success' => false,
                'message' => "Too many login attempts. Please try again in {$retryTime}.",
                'code' => 429
            ];
        }

        // Step 2: Validate input
        if (empty($email) || empty($password)) {
            return [
                'success' => false,
                'message' => 'Email and password are required',
                'code' => 400
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address',
                'code' => 400
            ];
        }

        // Step 3: Get user data from DAO (pure query)
        $user = $this->authDAO->getUserByEmailForAuth($email);

        if (!$user) {
            // Get remaining attempts for user feedback
            $remainingAttempts = RateLimiter::remaining('login:' . $email, 5);

            return [
                'success' => false,
                'message' => 'Invalid email or password',
                'remaining_attempts' => $remainingAttempts,
                'code' => 401
            ];
        }

        // Step 4: Business logic validation (Service layer responsibility)
        // Check if account is active
        if ($user['Status'] != 1) {
            return [
                'success' => false,
                'message' => 'Your account has been deactivated',
                'code' => 403
            ];
        }

        // Prevent admin accounts (Role = 0) from logging into user interface
        if ((int) $user['Role'] === 0) {
            error_log("Security Warning: Admin user {$email} attempted to login via user interface");
            return [
                'success' => false,
                'message' => 'Admin accounts cannot log in here. Please use the admin login page.',
                'code' => 403
            ];
        }

        // Check if account has no password (Google-only account)
        // We allow users with GoogleID to login via password IF they have one set
        if (empty($user['Password'])) {
            return [
                'success' => false,
                'message' => 'This account uses Google Sign-In. Please click "Continue with Google" to login.',
                'code' => 400
            ];
        }

        // Step 5: Verify password using PasswordHelper
        if (!PasswordHelper::verify($password, $user['Password'])) {
            // Get remaining attempts for user feedback
            $remainingAttempts = RateLimiter::remaining('login:' . $email, 5);

            return [
                'success' => false,
                'message' => 'Invalid email or password',
                'remaining_attempts' => $remainingAttempts,
                'code' => 401
            ];
        }

        // Step 5.5: Check if password needs rehash (for future bcrypt cost upgrade)
        if (PasswordHelper::needsRehash($user['Password'])) {
            // Rehash with updated cost when password verification succeeds
            // Note: Rehash update not yet implemented
        }

        // Step 6: Clear rate limit on successful login
        RateLimiter::clear('login:' . $email);

        // Step 6.5: Regenerate Session ID to prevent Session Fixation
        session_regenerate_id(true);

        // Step 7: Set session variables (minimal - only what's essential)
        $_SESSION['user_id'] = $user['UserID'];
        $_SESSION['role'] = $user['Role'];
        $_SESSION['logged_in'] = true;

        // Step 7.5: Update last login timestamp
        $this->authDAO->updateLastLogin($user['UserID']);

        // Step 8: Load default address ID into session (for cart/checkout)
        // Only store the ID, fetch full data when needed
        unset($_SESSION['default_address_id']);

        try {
            $defaultAddressResult = $this->addressService->getDefaultAddress($user['UserID']);

            if ($defaultAddressResult['success'] ?? false) {
                // User has a default address - store only the ID
                $_SESSION['default_address_id'] = $defaultAddressResult['data']['AddressID'];
            }
            // If no default address found, session key remains unset (clean state)
        } catch (\Exception $e) {
            // Silently fail - user may not have addresses yet
            error_log('Failed to load default address on login: ' . $e->getMessage());
        }

        return [
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user_id' => $user['UserID'],
                'username' => $user['Username'],
                'email' => $user['Email'],
                'role' => $user['Role']
            ],
            'redirect' => '/Axis/home',
            'code' => 200
        ];
    }

    /**
     * Handle admin login
     * Validates credentials and ensures user is an Admin (Role 0)
     * 
     * @param string $email
     * @param string $password
     * @return array
     */
    public function loginAdmin($email, $password)
    {
        // Step 1: Rate limiting
        $rateLimit = RateLimiter::attempt('admin_login:' . $email, 3, 15); // Stricter limits for admin

        if (!$rateLimit['allowed']) {
            $retryTime = RateLimiter::formatRetryTime($rateLimit['retry_after']);
            return [
                'success' => false,
                'message' => "Too many attempts. Try again in {$retryTime}.",
                'code' => 429
            ];
        }

        // Step 2: Validate input
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required', 'code' => 400];
        }

        // Step 3: Get user
        $user = $this->authDAO->getUserByEmailForAuth($email);

        if (!$user) {
            RateLimiter::remaining('admin_login:' . $email, 3);
            return ['success' => false, 'message' => 'Invalid credentials', 'code' => 401];
        }

        // Step 4: Check Role (MUST BE 0)
        if (!in_array($user['Role'] ?? null, [0, '0'], true)) {
            error_log('Admin login denied for non-admin role.');
            return ['success' => false, 'message' => 'Access Denied: Insufficient Permissions', 'code' => 403];
        }

        // Step 5: Check Status
        if ($user['Status'] != 1) {
            return ['success' => false, 'message' => 'Account deactivated', 'code' => 403];
        }

        // Step 6: Verify password
        if (!PasswordHelper::verify($password, $user['Password'])) {
            RateLimiter::remaining('admin_login:' . $email, 3);
            return ['success' => false, 'message' => 'Invalid credentials', 'code' => 401];
        }

        // Step 7: Success - Set Session
        RateLimiter::clear('admin_login:' . $email);
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['UserID'];
        $_SESSION['role'] = 0;
        $_SESSION['logged_in'] = true;
        $_SESSION['is_admin'] = true; // Explicit admin flag

        // Step 7.5: Update last login timestamp
        $this->authDAO->updateLastLogin($user['UserID']);

        return [
            'success' => true,
            'message' => 'Admin access granted',
            'redirect' => '/Axis/admin/dashboard',
            'code' => 200
        ];
    }

    /**
     * Handle user registration
     * Validates input and creates new user account
     *
     * @param array $data - Registration data (username, email, password, dob)
     * @param bool $requireEmailVerification - Whether to check email verification session
     * @return array - Response with success, message, data, code
     */
    public function register($data, $requireEmailVerification = true)
    {
        // Step 1: Validate required fields
        if (empty($data['email']) || empty($data['password']) || empty($data['username'])) {
            return [
                'success' => false,
                'message' => 'Username, email, and password are required',
                'code' => 400
            ];
        }

        // Step 2: Verify email was verified (if required)
        if ($requireEmailVerification) {
            if (!isset($_SESSION['email_verified']) || !$_SESSION['email_verified']) {
                return [
                    'success' => false,
                    'message' => 'Please verify your email address before registering',
                    'code' => 400
                ];
            }

            if (!isset($_SESSION['verified_email']) || $_SESSION['verified_email'] !== $data['email']) {
                return [
                    'success' => false,
                    'message' => 'Email verification mismatch. Please verify your email again.',
                    'code' => 400
                ];
            }
        }

        // Step 3: Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address',
                'code' => 400
            ];
        }

        // Step 4: Validate username (3-50 chars, alphanumeric + underscore + spaces)
        if (strlen($data['username']) < 3 || strlen($data['username']) > 50) {
            return [
                'success' => false,
                'message' => 'Username must be between 3 and 50 characters',
                'code' => 400
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9_ ]+$/', $data['username'])) {
            return [
                'success' => false,
                'message' => 'Username can only contain letters, numbers, spaces, and underscores',
                'code' => 400
            ];
        }

        // Step 5: Validate password strength (min 8 chars and at least one letter)
        if (strlen($data['password']) < 8) {
            return [
                'success' => false,
                'message' => 'Password must be at least 8 characters long',
                'code' => 400
            ];
        }

        if (!preg_match('/[a-zA-Z]/', $data['password'])) {
            return [
                'success' => false,
                'message' => 'Password must contain at least one letter',
                'code' => 400
            ];
        }

        // Step 6: Check if email already exists (pure query)
        $existingUser = $this->authDAO->findUserByEmailWithAuth($data['email']);

        if ($existingUser) {
            // Check if it's a Google account
            if (!empty($existingUser['GoogleID'])) {
                return [
                    'success' => false,
                    'message' => 'This email is already registered with Google Sign-In. Please use "Continue with Google" to login.',
                    'code' => 409
                ];
            }
            return [
                'success' => false,
                'message' => 'Email address already registered',
                'code' => 409
            ];
        }

        // Step 7: Hash password and insert user into database
        $data['password'] = PasswordHelper::hash($data['password']);
        $userId = $this->authDAO->insertUser($data);

        if (!$userId) {
            return [
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'code' => 500
            ];
        }

        // Step 8: Clear email verification session data
        if ($requireEmailVerification) {
            unset($_SESSION['email_verified']);
            unset($_SESSION['verified_email']);
            unset($_SESSION['email_verification_otp']);
            unset($_SESSION['email_verification_email']);
            unset($_SESSION['email_verification_time']);
        }

        // Step 9: Clear ALL old session data before setting new user
        // This prevents data leakage from previous user sessions
        session_unset(); // Clear all session variables
        session_regenerate_id(true); // Generate new session ID for security

        // Step 10: Auto-login after registration (minimal session)
        $_SESSION['user_id'] = $userId;
        $_SESSION['role'] = 1; // Default role
        $_SESSION['logged_in'] = true;
        // Note: New user has no addresses yet, so no default_address_id to set

        return [
            'success' => true,
            'message' => 'Registration successful',
            'data' => [
                'user_id' => $userId,
                'username' => $data['username']
            ],
            'redirect' => '/Axis/pages/home.php',
            'code' => 201
        ];
    }

    /**
     * Handle forgot password request
     * Generates OTP and sends via email
     * 
     * @param string $email - User's email
     * @return array - Response with success, message, code
     */
    public function forgotPassword($email)
    {
        // Step 1: Rate limiting (3 attempts per 15 minutes per email)
        $rateLimit = RateLimiter::attempt('forgot_password:' . $email, 3, 15);

        if (!$rateLimit['allowed']) {
            $retryTime = RateLimiter::formatRetryTime($rateLimit['retry_after']);
            return [
                'success' => false,
                'message' => "Too many password recovery attempts. Please try again in {$retryTime}.",
                'code' => 429
            ];
        }

        // Step 2: Validate email
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address',
                'code' => 400
            ];
        }

        // Step 3: Check if user exists (pure query)
        $user = $this->authDAO->findUserByEmailWithAuth($email);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'No account found with this email address',
                'code' => 404
            ];
        }

        // Step 4: Business logic validation (Service layer responsibility)
        // Check if account is active
        if ($user['Status'] != 1) {
            return [
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact support.',
                'code' => 403
            ];
        }

        // Check if account uses Google sign-in
        if (!empty($user['GoogleID'])) {
            return [
                'success' => false,
                'message' => 'This account uses Google sign-in. Please use "Sign in with Google" instead.',
                'code' => 400
            ];
        }

        // Check if password exists
        if (empty($user['Password'])) {
            return [
                'success' => false,
                'message' => 'This account has no password set. Please contact support or use Google sign-in.',
                'code' => 400
            ];
        }

        // Step 5: Generate OTP (Service layer responsibility)
        $otp = random_int(100000, 999999);
        $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Step 6: Store OTP in database (pure query)
        $stored = $this->authDAO->storeOTP($email, $otp, $expiry);

        if (!$stored) {
            return [
                'success' => false,
                'message' => 'Failed to generate verification code',
                'code' => 500
            ];
        }

        // Step 7: Send OTP via email
        $emailSent = $this->mailer->sendOTP($email, $otp, 'password_reset');

        if (!$emailSent['success']) {
            return [
                'success' => false,
                'message' => 'Failed to send email. Please try again later.',
                'code' => 500
            ];
        }

        // Step 8: Store email in session for verification page
        $_SESSION['reset_email'] = $email;

        return [
            'success' => true,
            'message' => 'Verification code sent to your email',
            'code' => 200
        ];
    }

    /**
     * Verify OTP code
     * Validates OTP and returns password if valid
     * 
     * @param string $email - User's email from session
     * @param string $otp - OTP code entered by user
     * @return array - Response with success, message, data, code
     */
    public function verifyOTP($email, $otp)
    {
        // Step 1: Rate limiting (5 attempts per 15 minutes per email)
        $rateLimit = RateLimiter::attempt('verify_otp:' . $email, 5, 15);

        if (!$rateLimit['allowed']) {
            $retryTime = RateLimiter::formatRetryTime($rateLimit['retry_after']);
            return [
                'success' => false,
                'message' => "Too many verification attempts. Please try again in {$retryTime}.",
                'code' => 429
            ];
        }

        // Step 2: Validate input
        if (empty($email) || empty($otp)) {
            return [
                'success' => false,
                'message' => 'Email and OTP code are required',
                'code' => 400
            ];
        }

        // Step 2: Validate OTP format (6 digits)
        if (!preg_match('/^\d{6}$/', $otp)) {
            return [
                'success' => false,
                'message' => 'Invalid OTP format. Must be 6 digits.',
                'code' => 400
            ];
        }

        // Step 3: Get user with OTP data (pure query)
        $user = $this->authDAO->getUserWithOTP($email);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Invalid session. Please start again.',
                'code' => 400
            ];
        }

        // Step 4: Business logic validation (Service layer responsibility)
        // Check if OTP exists
        if (empty($user['OTP'])) {
            return [
                'success' => false,
                'message' => 'No verification code found. Please request a new one.',
                'code' => 400
            ];
        }

        // Check if OTP matches
        if ($user['OTP'] !== $otp) {
            // Get remaining attempts for user feedback
            $remainingAttempts = RateLimiter::remaining('verify_otp:' . $email, 5);

            return [
                'success' => false,
                'message' => 'Invalid verification code',
                'remaining_attempts' => $remainingAttempts,
                'code' => 401
            ];
        }

        // Check if OTP is expired
        if (strtotime($user['OTPExpiry']) < time()) {
            return [
                'success' => false,
                'message' => 'Verification code has expired. Please request a new one.',
                'code' => 410
            ];
        }

        // Step 5: Clear OTP from database (pure query)
        $this->authDAO->clearOTP($email);

        // Step 6: Clear rate limit on successful verification
        RateLimiter::clear('verify_otp:' . $email);

        // Step 7: Set password reset verified flag in session
        $_SESSION['password_reset_verified'] = true;

        return [
            'success' => true,
            'message' => 'Verification successful',
            'data' => [
                'email' => $email
            ],
            'code' => 200
        ];
    }

    /**
     * Reset user password after OTP verification
     * Validates new password and updates in database
     *
     * @param string $email - User's email
     * @param string $newPassword - New password
     * @param string $confirmPassword - Confirm password
     * @return array - Response with success, message, code
     */
    public function resetPassword($email, $newPassword, $confirmPassword)
    {
        // Step 1: Validate inputs
        if (empty($email) || empty($newPassword) || empty($confirmPassword)) {
            return [
                'success' => false,
                'message' => 'All fields are required',
                'code' => 400
            ];
        }

        // Step 2: Check if passwords match
        if ($newPassword !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Passwords do not match',
                'code' => 400
            ];
        }

        // Step 3: Validate password strength (comprehensive validation)
        if (strlen($newPassword) < 8) {
            return [
                'success' => false,
                'message' => 'Password must be at least 8 characters long',
                'code' => 400
            ];
        }

        if (!preg_match('/[a-z]/', $newPassword)) {
            return [
                'success' => false,
                'message' => 'Password must contain at least one lowercase letter',
                'code' => 400
            ];
        }

        if (!preg_match('/[A-Z]/', $newPassword)) {
            return [
                'success' => false,
                'message' => 'Password must contain at least one uppercase letter',
                'code' => 400
            ];
        }

        if (!preg_match('/[0-9]/', $newPassword)) {
            return [
                'success' => false,
                'message' => 'Password must contain at least one number',
                'code' => 400
            ];
        }

        if (!preg_match('/[^A-Za-z0-9]/', $newPassword)) {
            return [
                'success' => false,
                'message' => 'Password must contain at least one special character',
                'code' => 400
            ];
        }

        // Step 4: Verify user exists
        $user = $this->authDAO->findUserByEmailWithAuth($email);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found',
                'code' => 404
            ];
        }

        // Step 5: Hash the new password
        $hashedPassword = PasswordHelper::hash($newPassword);

        // Step 6: Update password in database
        $updated = $this->authDAO->updatePassword($email, $hashedPassword);

        if (!$updated) {
            return [
                'success' => false,
                'message' => 'Failed to update password. Please try again.',
                'code' => 500
            ];
        }

        // Step 7: Clear forgot password rate limit
        RateLimiter::clear('forgot_password:' . $email);

        return [
            'success' => true,
            'message' => 'Password reset successful. You can now login with your new password.',
            'code' => 200
        ];
    }

    /**
     * Send Email Verification OTP
     * Used during registration to verify email ownership
     * Note: Uses session storage since user doesn't exist in DB yet
     * 
     * @param string $email - Email to verify
     * @return array - Response with success, message, code
     */
    public function sendEmailVerificationOTP($email)
    {
        // Step 1: Rate limiting (3 attempts per 15 minutes for verification)
        $rateLimit = RateLimiter::attempt('email_verification:' . $email, 3, 15);

        if (!$rateLimit['allowed']) {
            $retryTime = RateLimiter::formatRetryTime($rateLimit['retry_after']);
            return [
                'success' => false,
                'message' => "Too many verification attempts. Please try again in {$retryTime}.",
                'code' => 429
            ];
        }

        // Step 2: Validate email format
        if (empty($email)) {
            return [
                'success' => false,
                'message' => 'Email is required',
                'code' => 400
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address',
                'code' => 400
            ];
        }

        // Step 3: Check if email already registered
        $existingUser = $this->authDAO->getUserByEmail($email);
        if ($existingUser) {
            return [
                'success' => false,
                'message' => 'This email is already registered',
                'code' => 409
            ];
        }

        // Step 4: Generate 6-digit OTP (using same method as password recovery)
        $otp = (string) random_int(100000, 999999);

        // Step 5: Store in session (can't use DB since user doesn't exist yet)
        $_SESSION['email_verification_otp'] = $otp;
        $_SESSION['email_verification_email'] = $email;
        $_SESSION['email_verification_time'] = time();

        // Step 6: Send OTP via email (reusing existing Mailer)
        try {
            $result = $this->mailer->sendOTP($email, $otp, 'email_verification');
            if (!$result['success']) {
                return [
                    'success' => false,
                    'message' => 'Failed to send verification code: ' . ($result['message'] ?? 'Unknown error'),
                    'code' => 500
                ];
            }
        } catch (\Exception $e) {
            error_log("Failed to send verification OTP: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to send verification code. Please try again.',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Verification code sent to your email',
            'code' => 200
        ];
    }

    /**
     * Verify Email Verification OTP
     * Validates the OTP sent during registration
     * 
     * @param string $email - Email being verified
     * @param string $otp - OTP code entered by user
     * @return array - Response with success, message, code
     */
    public function verifyEmailVerificationOTP($email, $otp)
    {
        // Step 1: Rate limiting (5 attempts per 15 minutes)
        $rateLimit = RateLimiter::attempt('verify_email_otp:' . $email, 5, 15);

        if (!$rateLimit['allowed']) {
            $retryTime = RateLimiter::formatRetryTime($rateLimit['retry_after']);
            return [
                'success' => false,
                'message' => "Too many verification attempts. Please try again in {$retryTime}.",
                'code' => 429
            ];
        }

        // Step 2: Validate inputs
        if (empty($email) || empty($otp)) {
            return [
                'success' => false,
                'message' => 'Email and verification code are required',
                'code' => 400
            ];
        }

        if (!preg_match('/^\d{6}$/', $otp)) {
            return [
                'success' => false,
                'message' => 'Invalid code format. Must be 6 digits.',
                'code' => 400
            ];
        }

        // Step 3: Check if session has OTP
        if (
            !isset($_SESSION['email_verification_otp']) ||
            !isset($_SESSION['email_verification_email']) ||
            !isset($_SESSION['email_verification_time'])
        ) {
            return [
                'success' => false,
                'message' => 'No verification code found. Please request a new one.',
                'code' => 400
            ];
        }

        // Step 4: Verify email matches
        if ($_SESSION['email_verification_email'] !== $email) {
            return [
                'success' => false,
                'message' => 'Email mismatch. Please try again.',
                'code' => 400
            ];
        }

        // Step 5: Check if OTP expired (15 minutes)
        $otpAge = time() - $_SESSION['email_verification_time'];
        if ($otpAge > 900) { // 900 seconds = 15 minutes
            // Clean up expired session data
            unset($_SESSION['email_verification_otp']);
            unset($_SESSION['email_verification_email']);
            unset($_SESSION['email_verification_time']);

            return [
                'success' => false,
                'message' => 'Verification code expired. Please request a new one.',
                'code' => 410
            ];
        }

        // Step 6: Verify OTP matches
        if ($_SESSION['email_verification_otp'] !== $otp) {
            // Get remaining attempts for user feedback
            $remainingAttempts = RateLimiter::remaining('verify_email_otp:' . $email, 5);

            return [
                'success' => false,
                'message' => 'Invalid verification code',
                'remaining_attempts' => $remainingAttempts,
                'code' => 401
            ];
        }

        // Step 7: Clear rate limit on successful verification
        RateLimiter::clear('verify_email_otp:' . $email);
        RateLimiter::clear('email_verification:' . $email);

        // Step 8: Mark email as verified in session
        $_SESSION['email_verified'] = true;
        $_SESSION['verified_email'] = $email;

        // Keep the OTP data in case they need to reference it
        // It will be cleared after successful registration

        return [
            'success' => true,
            'message' => 'Email verified successfully',
            'code' => 200
        ];
    }

    /**
     * Handle user logout
     * Clears all session data and destroys session
     *
     * @return array - Response with success, message, code
     */
    public function logout()
    {
        // Clear all session variables first
        session_unset();

        // Destroy the session
        session_destroy();

        // Clear session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }

        return [
            'success' => true,
            'message' => 'Logged out successfully',
            'redirect' => '/Axis/auth/login',
            'code' => 200
        ];
    }
}
?>