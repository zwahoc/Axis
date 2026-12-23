<?php
namespace App\Controllers;

use App\Services\AuthServices;
use App\Services\GoogleAuthService;
use App\Helpers\JsonResponse;
use App\Helpers\Attributes\Route;


/**
 * AuthController
 * Handles authentication API endpoints
 * Delegates all business logic to AuthServices
 */
class AuthController
{
    private $authService;
    private $googleAuthService;

    public function __construct()
    {
        $this->authService = new AuthServices();
        $this->googleAuthService = new GoogleAuthService();
    }

    /**
     * Display login page
     */
    #[Route('auth/login', method: 'GET')]
    public function showLogin()
    {
        render('auth/login');
    }

    /**
     * Display admin login page
     */
    #[Route('admin/login', method: 'GET')]
    public function showAdminLogin()
    {
        render('auth/admin_login');
    }

    /**
     * Process admin login (API)
     */
    #[Route('admin/process_login', method: 'POST')]
    public function processAdminLogin()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            JsonResponse::send(['success' => false, 'message' => 'Invalid JSON'], 400);
            return;
        }

        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        $result = $this->authService->loginAdmin($email, $password);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * Display registration page
     */
    #[Route('auth/register', method: 'GET')]
    public function showRegister()
    {
        render('auth/register');
    }

    /**
     * Display forgot password page
     */
    #[Route('auth/forgot-password', method: 'GET')]
    public function showForgotPassword()
    {
        render('auth/forgot_password');
    }

    /**
     * API Route: Request password recovery OTP
     * POST /auth/forgot-password
     */
    #[Route('auth/forgot-password', method: 'POST')]
    public function requestPasswordRecovery()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Invalid JSON data',
                'code' => 400
            ], 400);
            return;
        }

        $email = $data['email'] ?? '';
        $result = $this->authService->forgotPassword($email);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * Display change password page after OTP verification
     */
    #[Route('auth/change-password', method: 'GET')]
    public function changePasswordPage()
    {
        // Check if user has verified OTP (password_reset_verified flag set)
        if (!isset($_SESSION['password_reset_verified']) || !isset($_SESSION['reset_email']) || !$_SESSION['password_reset_verified']) {
            header('Location: /Axis/auth/forgot-password');
            exit();
        }

        // Pass email to view
        $email = $_SESSION['reset_email'];
        render('auth/change_password', compact('email'));
    }

    /**
     * API Route: Reset password after OTP verification
     * POST /auth/reset-password
     */
    #[Route('auth/reset-password', method: 'POST')]
    public function resetPassword()
    {
        // Check if user has verified OTP
        if (!isset($_SESSION['password_reset_verified']) || !isset($_SESSION['reset_email']) || !$_SESSION['password_reset_verified']) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Session expired. Please start the password reset process again.',
                'code' => 401
            ], 401);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Invalid JSON data',
                'code' => 400
            ], 400);
            return;
        }

        // Get email from session
        $email = $_SESSION['reset_email'];
        $newPassword = $data['new_password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        // Delegate to AuthServices for password reset
        $result = $this->authService->resetPassword($email, $newPassword, $confirmPassword);

        // Clear session data on success
        if ($result['success']) {
            unset($_SESSION['password_reset_verified']);
            unset($_SESSION['reset_email']);
        }

        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * Handle user logout
     * Clears session and redirects to login
     */
    #[Route('auth/logout', method: 'GET')]
    public function logout()
    {
        $result = $this->authService->logout();
        header('Location: ' . ($result['redirect'] ?? '/Axis/auth/login'));
        exit;
    }

    /**
     * Initiate Google login
     */
    #[Route('auth/google-login', method: 'GET')]
    public function googleLogin()
    {
        $result = $this->googleAuthService->initiateLogin();

        if ($result['success']) {
            header('Location: ' . $result['redirect']);
            exit;
        }

        $_SESSION['error'] = $result['message'] ?? 'Unable to start Google login.';
        header('Location: ' . ($result['redirect'] ?? '/Axis/auth/login'));
        exit;
    }

    /**
     * Handle Google callback
     */
    #[Route('auth/google-callback', method: 'GET')]
    public function googleCallback()
    {
        $result = $this->googleAuthService->handleCallback($_GET);

        if ($result['success']) {
            // Don't store success message in session - user is already logged in
            header('Location: ' . ($result['redirect'] ?? '/Axis/home'));
            exit;
        }

        if (!empty($result['message'])) {
            $_SESSION['error'] = $result['message'];
        }
        header('Location: ' . ($result['redirect'] ?? '/Axis/auth/login'));
        exit;
    }

    /**
     * Initiate Google re-link (change Google account for existing user)
     */
    #[Route('auth/google/relink', method: 'GET')]
    public function googleRelink()
    {
        // Must be logged in to relink
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            $_SESSION['error'] = 'You must be logged in to change your Google account.';
            header('Location: /Axis/auth/login');
            exit;
        }

        // Set relink data in session (format expected by GoogleAuthService)
        $_SESSION['google_relink'] = [
            'user_id' => $userId,
            'redirect' => '/Axis/user/profile',
            'expires_at' => time() + 900 // 15 minutes
        ];

        // Initiate Google OAuth
        $result = $this->googleAuthService->initiateLogin();

        if ($result['success']) {
            header('Location: ' . $result['redirect']);
            exit;
        }

        unset($_SESSION['google_relink']);
        $_SESSION['error'] = $result['message'] ?? 'Unable to start Google authentication.';
        header('Location: /Axis/user/profile');
        exit;
    }

    /**
     * API Route: Verify OTP via AJAX
     * POST /api/auth/verify-otp
     * 
     */
    #[Route('auth/verify-otp', method: 'POST')]
    public function verifyOTPAPI()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data || !isset($data['email']) || !isset($data['otp'])) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Email and OTP are required',
                'code' => 400
            ], 400);
            return;
        }

        $result = $this->authService->verifyOTP($data['email'], $data['otp']);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * API Route: Send Email Verification OTP
     * POST /api/auth/send-verification-otp
     * 
     */
    #[Route('auth/send-verification-otp', method: 'POST')]
    public function sendVerificationOTP()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data || !isset($data['email'])) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Email is required',
                'code' => 400
            ], 400);
            return;
        }

        $result = $this->authService->sendEmailVerificationOTP($data['email']);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * API Route: Verify Email OTP
     * POST /api/auth/verify-email-otp
     * 
     */
    #[Route('auth/verify-email-otp', method: 'POST')]
    public function verifyEmailOTP()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data || !isset($data['email']) || !isset($data['otp'])) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Email and OTP are required',
                'code' => 400
            ], 400);
            return;
        }

        $result = $this->authService->verifyEmailVerificationOTP($data['email'], $data['otp']);
        JsonResponse::send($result, $result['code'] ?? 200);
    }



    #[Route('auth/process_register', method: 'POST')]
    public function processRegister()
    {
        // Get JSON data
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate JSON input (basic controller validation)
        if (json_last_error() !== JSON_ERROR_NONE) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Invalid JSON data',
                'code' => 400
            ], 400);
            return;
        }

        // Delegate to AuthServices for registration (service handles all validation)
        $result = $this->authService->register($data);

        JsonResponse::send($result, statusCode: $result['code'] ?? 200);
    }

    #[Route('auth/process_login', method: 'POST')]
    public function processLogin()
    {
        // Get JSON data
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate JSON input (basic controller validation)
        if (json_last_error() !== JSON_ERROR_NONE) {
            JsonResponse::send([
                'success' => false,
                'message' => 'Invalid JSON data',
                'code' => 400
            ], 400);
            return;
        }

        // Delegate to AuthServices for login (service handles all validation)
        $result = $this->authService->login($data['email'] ?? '', $data['password'] ?? '');

        // Handle remember me cookie (controller responsibility)
        if ($result['success'] && !empty($data['remember'])) {
            setcookie('remember_token', session_id(), time() + (3 * 24 * 60 * 60), '/');
        }

        JsonResponse::send($result, $result['code'] ?? 200);
    }
}

