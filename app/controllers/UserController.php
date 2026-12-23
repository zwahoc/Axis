<?php
namespace App\Controllers;

use App\Services\UserService;
use App\Helpers\Attributes\Route;
use App\Helpers\JsonResponse;

/**
 * UserController
 * 
 * API routing layer for user profile and account management endpoints.
 * Thin controller - delegates business logic to UserService.
 */
class UserController
{
    private $userService;

    public function __construct()
    {
        $this->userService = new UserService();
    }

    /**
     * GET /user/profile
     * Render user profile page with server-side data
     * 
     * @return void - Renders profile.php view
     */
    #[Route('user/profile', method: 'GET')]
    public function showProfile()
    {
        try {
            // Route protection ensures user is authenticated
            $userid = $_SESSION['user_id'];

            // Fetch user profile data
            $result = $this->userService->getUserProfile($userid);

            if ($result['success']) {
                // Extract user data
                $userData = $result['data'];

                // Render profile page with user data
                render('user/profile', compact('userData'));
            } else {
                // Show error page
                echo "<h1>Error Loading Profile</h1>";
                echo "<p>Message: " . htmlspecialchars($result['message'] ?? 'Unknown error') . "</p>";
            }

        } catch (\Exception $e) {
            echo "<h1>Exception in Profile Controller</h1>";
            echo "<p>Message: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }


    /**
     * POST /api/user/upload-profile-picture
     * Upload and save user profile picture
     * 
     * @return void - Outputs JSON response
     */
    #[Route('user/upload-profile-picture', method: 'POST')]
    public function uploadProfilePicture()
    {
        try {
            // Get user ID from POST or session
            $userid = $_POST['userid'] ?? ($_SESSION['user_id'] ?? null);

            // Get uploaded file
            $file = $_FILES['profile_picture'] ?? null;

            // Delegate to service
            $result = $this->userService->uploadProfilePicture($userid, $file);

            // Return appropriate response
            if ($result['success']) {
                JsonResponse::data($result['data'], $result['code']);
            } else {
                JsonResponse::error($result['message'], $result['code']);
            }

        } catch (\Exception $e) {
            JsonResponse::fromException($e, 500);
        }
    }

    #[Route('api/user/profile', method: 'PUT')]
    public function updateProfile()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            JsonResponse::error('Invalid JSON payload', 400);
            return;
        }

        $result = $this->userService->updateProfile($userId, $payload);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    #[Route('api/user/profile/email-request', method: 'POST')]
    public function requestEmailChange()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $email = $payload['email'] ?? null;
        if (!$email) {
            JsonResponse::error('Email is required', 400);
            return;
        }

        $result = $this->userService->requestEmailChange($userId, $email);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    #[Route('api/user/profile/email-confirm', method: 'POST')]
    public function confirmEmailChange()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $otp = $payload['otp'] ?? null;
        if (!$otp) {
            JsonResponse::error('Verification code is required', 400);
            return;
        }

        $result = $this->userService->confirmEmailChange($userId, $otp);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * PUT /api/user/change-password
     * Change user password (for non-Google accounts)
     */
    #[Route('api/user/change-password', method: 'PUT')]
    public function changePassword()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Unauthorized', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $currentPassword = $payload['current_password'] ?? null;
        $newPassword = $payload['new_password'] ?? null;

        if (!$currentPassword || !$newPassword) {
            JsonResponse::error('Current password and new password are required', 400);
            return;
        }

        $result = $this->userService->changePassword($userId, $currentPassword, $newPassword);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * POST /api/user/set-password
     * Set password for users who don't have one (e.g. Google users)
     */
    #[Route('api/user/set-password', method: 'POST')]
    public function setPassword()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Unauthorized', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $password = $payload['password'] ?? null;

        if (!$password) {
            JsonResponse::error('Password is required', 400);
            return;
        }

        $result = $this->userService->setPassword($userId, $password);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * POST /api/user/account/delete-request
     * Request account deletion (checks orders and sends OTP)
     */
    #[Route('api/user/account/delete-request', method: 'POST')]
    public function requestAccountDeletion()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Unauthorized', 401);
            return;
        }

        // No password required - just check orders and send OTP
        $result = $this->userService->requestAccountDeletion($userId, '');
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * POST /api/user/account/delete-confirm
     * Confirm account deletion with OTP
     */
    #[Route('api/user/account/delete-confirm', method: 'POST')]
    public function confirmAccountDeletion()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Unauthorized', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $otp = $payload['otp'] ?? null;

        if (!$otp) {
            JsonResponse::error('Verification code is required', 400);
            return;
        }

        $result = $this->userService->confirmAccountDeletion($userId, $otp);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * POST /api/user/account/delete-resend-otp
     * Resend OTP for account deletion
     */
    #[Route('api/user/account/delete-resend-otp', method: 'POST')]
    public function resendDeleteOTP()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Unauthorized', 401);
            return;
        }

        $result = $this->userService->resendDeleteOTP($userId);
        JsonResponse::send($result, $result['code'] ?? 200);
    }




    // ============================================================================
    // ADMIN PANEL ROUTES
    // ============================================================================

    /**
     * GET /admin/dashboard
     * Display admin dashboard page
     */
    #[Route('admin/dashboard', method: 'GET')]
    public function showDashboard()
    {
        render('admin/dashboard');
    }

    #[Route('admin/profile', method: 'GET')]
    public function profile()
    {
        render('admin/profile');
    }



    #[Route('admin/banners', method: 'GET')]
    public function showBanners()
    {

        render('admin/manage_banners');
    }

    #[Route('admin/profile', method: 'GET')]
    public function showAdminProfile()
    {
        render('admin/profile');
    }

    /**
     * GET /admin/manage_users
     * Display user management page (renders view only, data loaded via AJAX)
     * 
     * This page uses AJAX to fetch users dynamically, allowing for:
     * - Real-time filtering without page reload
     * - Client-side pagination
     * - Better user experience
     */
    #[Route('admin/users', method: 'GET')]
    public function manageUsers()
    {
        // Simply render the page - data will be loaded via AJAX from getUsersAPI()
        render('admin/manage_users');
    }

    // ============================================================================
    // ADMIN API ENDPOINTS
    // ============================================================================

    /**
     * GET /api/admin/users
     * API endpoint to fetch users with pagination and filters (AJAX)
     * 
     * Query Parameters:
     * - page (int, default: 1) - Current page number
     * - limit (int, default: 10, max: 100) - Items per page
     * - search (string, optional) - Search term for username/email
     * - role (int, optional) - Filter by role (0=Admin, 1=Customer)
     * - status (int, optional) - Filter by status (0=Inactive, 1=Active)
     * 
     * Example Requests:
     * - GET /api/admin/users
     * - GET /api/admin/users?page=2&limit=20
     * - GET /api/admin/users?search=john&role=1
     * - GET /api/admin/users?status=1&search=admin
     * 
     * Response Format:
     * {
     *   "success": true,
     *   "data": {
     *     "users": [...],
     *     "pagination": {
     *       "current_page": 1,
     *       "per_page": 10,
     *       "total": 50,
     *       "total_pages": 5,
     *       "has_prev": false,
     *       "has_next": true
     *     }
     *   },
     *   "code": 200
     * }
     */
    #[Route('api/admin/users', method: 'GET')]
    public function getUsersAPI()
    {
        try {
            // Parse and validate query parameters
            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

            // Sanitize search parameter (trim and check for empty string)
            $search = isset($_GET['search']) ? trim($_GET['search']) : null;
            if ($search === '') {
                $search = null; // Convert empty string to null
            }

            // Parse role filter (0=Admin, 1=Customer)
            $role = isset($_GET['role']) && $_GET['role'] !== '' ? (int) $_GET['role'] : null;

            // Parse status filter (0=Inactive, 1=Active)
            $status = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;

            // Call service layer to fetch users
            // Service handles validation, business logic, and database queries
            $result = $this->userService->listUsers($page, $limit, $search, $role, $status);

            // Send JSON response with appropriate HTTP status code
            JsonResponse::send($result, $result['code'] ?? 200);

        } catch (\Exception $e) {
            // Log error and return 500 response
            error_log('Error in getUsersAPI: ' . $e->getMessage());
            JsonResponse::error('An error occurred while fetching users', 500);
        }
    }

    /**
     * GET /api/admin/users/{id}
     * Get single user by ID
     */
    #[Route('api/admin/users/(\d+)', method: 'GET')]
    public function getUser($userID)
    {
        try {
            $result = $this->userService->getUserById((int) $userID);
            JsonResponse::send($result, $result['code'] ?? 200);
        } catch (\Exception $e) {
            error_log('Error in getUser: ' . $e->getMessage());
            JsonResponse::error('An error occurred while fetching user', 500);
        }
    }

    /**
     * POST /api/admin/users
     * Create new user
     */
    #[Route('api/admin/users', method: 'POST')]
    public function createUser()
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            error_log('📝 Create user request: ' . json_encode($data));

            $result = $this->userService->createUser($data);
            error_log('📝 Create user result: ' . json_encode($result));

            if ($result['success']) {
                // Use send() instead of success() to include data properly
                JsonResponse::send([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => $result['data'] ?? null
                ], $result['code'] ?? 201);
            } else {
                JsonResponse::error($result['message'], $result['code']);
            }
        } catch (\Exception $e) {
            error_log('❌ Create user exception: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile());
            JsonResponse::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/admin/users/{id}
     * Update existing user
     */
    #[Route('api/admin/users/(\d+)', method: 'PUT')]
    public function updateUser($userID)
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                JsonResponse::error('Invalid JSON data', 400);
                return;
            }

            $result = $this->userService->updateUser((int) $userID, $data);
            JsonResponse::send($result, $result['code'] ?? 200);
        } catch (\Exception $e) {
            error_log('Error in updateUser: ' . $e->getMessage());
            JsonResponse::error('An error occurred while updating user', 500);
        }
    }

    /**
     * PATCH /api/admin/users/{id}/status
     * Update user status only
     */
    #[Route('api/admin/users/(\d+)/status', method: 'PATCH')]
    public function updateUserStatus($userID)
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            if (!isset($data['status'])) {
                JsonResponse::error('Status is required', 400);
                return;
            }

            $result = $this->userService->updateUserStatusAdmin((int) $userID, (int) $data['status']);
            JsonResponse::send($result, $result['code'] ?? 200);
        } catch (\Exception $e) {
            error_log('Error in updateUserStatus: ' . $e->getMessage());
            JsonResponse::error('An error occurred while updating user status', 500);
        }
    }

    /**
     * DELETE /api/admin/users/{id}
     * Soft delete user
     */
    #[Route('api/admin/users/(\d+)', method: 'DELETE')]
    public function deleteUser($userID)
    {
        try {
            $result = $this->userService->deleteUser((int) $userID);
            JsonResponse::send($result, $result['code'] ?? 200);
        } catch (\Exception $e) {
            error_log('Error in deleteUser: ' . $e->getMessage());
            JsonResponse::error('An error occurred while deleting user', 500);
        }
    }

    /**
     * DELETE /api/admin/users/{id}/permanent
     * Hard delete user
     */
    #[Route('api/admin/users/(\d+)/permanent', method: 'DELETE')]
    public function hardDeleteUser($userID)
    {
        try {
            $result = $this->userService->hardDeleteUser((int) $userID);
            JsonResponse::send($result, $result['code'] ?? 200);
        } catch (\Exception $e) {
            error_log('Error in hardDeleteUser: ' . $e->getMessage());
            JsonResponse::error('An error occurred while permanently deleting user', 500);
        }
    }

    // ============================================================================
    // ADMIN SELF-SERVICE API ENDPOINTS
    // ============================================================================
    // These endpoints handle admin's own profile management.
    // No session checking - development phase (hardcoded admin ID).
    // ============================================================================

    /**
     * GET /api/admin/profile
     * Get current admin's profile data
     */
    #[Route('api/admin/profile', method: 'GET')]
    public function getAdminProfileAPI()
    {
        try {
            $adminId = $_SESSION['user_id'] ?? null;

            if (!$adminId) {
                JsonResponse::error('Unauthorized', 401);
                return;
            }

            $result = $this->userService->getAdminProfile((int) $adminId);
            JsonResponse::send($result, $result['code'] ?? 200);

        } catch (\Exception $e) {
            error_log('Error in getAdminProfile: ' . $e->getMessage());
            JsonResponse::error('An error occurred while fetching admin profile', 500);
        }
    }

    /**
     * PUT /api/admin/profile
     * Update current admin's profile
     */
    #[Route('api/admin/profile', method: 'PUT')]
    public function updateAdminProfileAPI()
    {
        try {
            $adminId = $_SESSION['user_id'] ?? null;

            if (!$adminId) {
                JsonResponse::error('Unauthorized', 401);
                return;
            }

            $payload = json_decode(file_get_contents('php://input'), true);

            if (!is_array($payload)) {
                JsonResponse::error('Invalid JSON payload', 400);
                return;
            }

            $result = $this->userService->updateAdminProfile((int) $adminId, $payload);
            JsonResponse::send($result, $result['code'] ?? 200);

        } catch (\Exception $e) {
            error_log('Error in updateAdminProfile: ' . $e->getMessage());
            JsonResponse::error('An error occurred while updating admin profile', 500);
        }
    }

    /**
     * PUT /api/admin/change-password
     * Change current admin's password
     */
    #[Route('api/admin/change-password', method: 'PUT')]
    public function changeAdminPasswordAPI()
    {
        try {
            $adminId = $_SESSION['user_id'] ?? null;

            if (!$adminId) {
                JsonResponse::error('Unauthorized', 401);
                return;
            }

            $payload = json_decode(file_get_contents('php://input'), true);
            $currentPassword = $payload['current_password'] ?? null;
            $newPassword = $payload['new_password'] ?? null;

            if (!$currentPassword || !$newPassword) {
                JsonResponse::error('Current password and new password are required', 400);
                return;
            }

            $result = $this->userService->changeAdminPassword((int) $adminId, $currentPassword, $newPassword);
            JsonResponse::send($result, $result['code'] ?? 200);

        } catch (\Exception $e) {
            error_log('Error in changeAdminPassword: ' . $e->getMessage());
            JsonResponse::error('An error occurred while changing password', 500);
        }
    }

    /**
     * POST /api/admin/upload-profile-picture
     * Upload admin profile picture
     */
    #[Route('api/admin/upload-profile-picture', method: 'POST')]
    public function uploadAdminProfilePictureAPI()
    {
        try {
            $adminId = $_SESSION['user_id'] ?? null;

            if (!$adminId) {
                JsonResponse::error('Unauthorized', 401);
                return;
            }

            $file = $_FILES['profile_picture'] ?? null;

            if (!$file) {
                JsonResponse::error('No file uploaded', 400);
                return;
            }

            $result = $this->userService->uploadAdminProfilePicture((int) $adminId, $file);

            if ($result['success']) {
                JsonResponse::data($result['data'], $result['code']);
            } else {
                JsonResponse::error($result['message'], $result['code']);
            }

        } catch (\Exception $e) {
            error_log('Error in uploadAdminProfilePicture: ' . $e->getMessage());
            JsonResponse::error('An error occurred while uploading profile picture', 500);
        }
    }

    /**
     * DELETE /api/admin/account
     * Soft delete current admin's account (requires password confirmation)
     */
    #[Route('api/admin/account', method: 'DELETE')]
    public function deleteAdminAccountAPI()
    {
        try {
            $adminId = $_SESSION['user_id'] ?? null;

            if (!$adminId) {
                JsonResponse::error('Unauthorized', 401);
                return;
            }

            $payload = json_decode(file_get_contents('php://input'), true);
            $password = $payload['password'] ?? null;

            if (!$password) {
                JsonResponse::error('Password is required to confirm account deletion', 400);
                return;
            }

            $result = $this->userService->deleteAdminAccount((int) $adminId, $password);

            if ($result['success']) {
                // Clear session after successful deletion
                session_destroy();
            }

            JsonResponse::send($result, $result['code'] ?? 200);

        } catch (\Exception $e) {
            error_log('Error in deleteAdminAccount: ' . $e->getMessage());
            JsonResponse::error('An error occurred while deleting account', 500);
        }
    }
}
?>