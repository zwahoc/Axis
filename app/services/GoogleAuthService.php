<?php
namespace App\Services;

require_once __DIR__ . '/AddressService.php';



use App\Classes\Auth;
use App\Classes\Database;

/**
 * GoogleAuthService
 *
 * Handles the Google OAuth business logic and delegates
 * persistence to the Auth DAO.
 */
class GoogleAuthService
{
    private Auth $authDAO;
    private array $config;

    private AddressService $addressService;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->authDAO = new Auth($db);
        $this->config = require __DIR__ . '/../../config/google_config.php';
        $this->addressService = new AddressService();
    }

    /**
     * Build Google OAuth URL and return redirect payload.
     */
    public function initiateLogin(): array
    {
        if (empty($this->config['client_id']) || empty($this->config['client_secret'])) {
            return $this->errorResult('Google OAuth credentials are missing. Please contact support.');
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['google_oauth_state'] = $state;

        $params = [
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $this->config['redirect_uri'],
            'response_type' => 'code',
            'scope' => implode(' ', $this->config['scopes']),
            'state' => $state,
            'access_type' => 'offline',
            'prompt' => 'select_account'  // Force account selection every time
        ];

        $authUrl = $this->config['auth_url'] . '?' . http_build_query($params);

        return [
            'success' => true,
            'redirect' => $authUrl,
            'message' => null
        ];
    }

    /**
     * Handle callback from Google after user consent.
     */
    public function handleCallback(array $params): array
    {
        if (isset($params['error'])) {
            return $this->errorResult('Google login was cancelled or failed.');
        }

        $stateInSession = $_SESSION['google_oauth_state'] ?? null;
        if (empty($params['state']) || $params['state'] !== $stateInSession) {
            return $this->errorResult('Invalid state parameter. Please try again.');
        }
        unset($_SESSION['google_oauth_state']);

        if (empty($params['code'])) {
            return $this->errorResult('Authorization code not received from Google.');
        }

        $accessToken = $this->exchangeAuthorizationCode($params['code']);
        if (!$accessToken) {
            return $this->errorResult('Failed to retrieve access token from Google.');
        }

        $googleUser = $this->fetchGoogleUser($accessToken);
        if (!$googleUser) {
            return $this->errorResult('Failed to retrieve user information from Google.');
        }

        $googleId = $googleUser['id'] ?? null;
        $email = $googleUser['email'] ?? null;
        if (!$googleId || !$email) {
            return $this->errorResult('Required Google account information is missing.');
        }

        // Handle explicit relink request
        if (!empty($_SESSION['google_relink'])) {
            $sessionUserId = $_SESSION['user_id'] ?? null;

            // If user is no longer logged in, discard stale relink state and treat as normal login
            if (!$sessionUserId) {
                unset($_SESSION['google_relink']);
            } else {
                $relinkData = $_SESSION['google_relink'];
                unset($_SESSION['google_relink']);

                $redirect = $relinkData['redirect'] ?? '/Axis/user/profile';
                if (!isset($relinkData['expires_at']) || $relinkData['expires_at'] < time()) {
                    return $this->errorResult('Google reconnect request expired. Please try again.', $redirect);
                }

                if ((int) $sessionUserId !== (int) $relinkData['user_id']) {
                    return $this->errorResult('Invalid reconnect session. Please login again.', '/Axis/auth/login');
                }

                return $this->completeGoogleRelink((int) $relinkData['user_id'], $googleUser, $redirect);
            }
        }

        // Scenario A: User already linked with Google
        $existingGoogleUser = $this->authDAO->findUserByGoogleId($googleId);
        if ($existingGoogleUser) {
            error_log("🔵 Google Login: Found existing user with GoogleID: {$googleId}, UserID: {$existingGoogleUser['UserID']}");

            // Check if account is active (not soft-deleted)
            if (($existingGoogleUser['Status'] ?? 1) != 1) {
                error_log("🔴 Google Login: Account is deactivated/deleted - UserID: {$existingGoogleUser['UserID']}");
                return $this->errorResult('Your account has been deactivated. Please contact support.');
            }

            $this->authDAO->updateLastLogin((int) $existingGoogleUser['UserID']);

            try {
                $this->loginUser($existingGoogleUser);
            } catch (\Exception $e) {
                return $this->errorResult($e->getMessage());
            }

            return $this->successResult('Welcome back!');
        }

        // Scenario B: Email exists
        $existingEmailUser = $this->authDAO->findUserByEmailWithAuth($email);
        if ($existingEmailUser) {
            error_log("🟡 Google Login: Found existing user with Email: {$email}, UserID: {$existingEmailUser['UserID']}, linking GoogleID: {$googleId}");

            // Check if account is active (not soft-deleted)
            if (($existingEmailUser['Status'] ?? 1) != 1) {
                error_log("🔴 Google Login: Account is deactivated/deleted - UserID: {$existingEmailUser['UserID']}");
                return $this->errorResult('Your account has been deactivated. Please contact support.');
            }

            // Link Google account to existing user (regardless of whether they have a password)
            // Only update profile picture if the user doesn't have one
            $profilePictureBytes = null;
            if (empty($existingEmailUser['ProfilePicture'])) {
                $profilePictureBytes = $this->fetchImageBytes($googleUser['picture'] ?? null);
            }

            $this->authDAO->linkGoogleAccount(
                (int) $existingEmailUser['UserID'],
                $googleId,
                $profilePictureBytes,
                $email
            );

            $this->authDAO->updateLastLogin((int) $existingEmailUser['UserID']);

            try {
                $this->loginUser($existingEmailUser);
            } catch (\Exception $e) {
                return $this->errorResult($e->getMessage());
            }

            return $this->successResult('Google account linked successfully!');
        }

        // Scenario C: brand new account
        $googleUser['picture_bytes'] = $this->fetchImageBytes($googleUser['picture'] ?? null);
        $newUser = $this->authDAO->createUserFromGoogle($googleUser);
        if (!$newUser) {
            return $this->errorResult('Failed to create your account. Please try again.');
        }

        try {
            $this->loginUser($newUser);
        } catch (\Exception $e) {
            return $this->errorResult($e->getMessage());
        }

        return $this->successResult('Welcome to AXIS! Your account has been created.');
    }

    private function exchangeAuthorizationCode(string $code): ?string
    {
        $payload = [
            'code' => $code,
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
            'redirect_uri' => $this->config['redirect_uri'],
            'grant_type' => 'authorization_code'
        ];

        $ch = curl_init($this->config['token_url']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status !== 200 || !$response) {
            return null;
        }

        $decoded = json_decode($response, true);
        return $decoded['access_token'] ?? null;
    }

    private function fetchGoogleUser(string $accessToken): ?array
    {
        $ch = curl_init($this->config['userinfo_url']);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status !== 200 || !$response) {
            return null;
        }

        return json_decode($response, true);
    }

    private function completeGoogleRelink(int $userId, array $googleUser, string $redirect): array
    {
        $googleId = $googleUser['id'] ?? null;
        $email = $googleUser['email'] ?? null;

        if (!$googleId || !$email) {
            return $this->errorResult('Google account information is incomplete.', $redirect);
        }

        $existingGoogleUser = $this->authDAO->findUserByGoogleId($googleId);
        if ($existingGoogleUser && (int) $existingGoogleUser['UserID'] !== $userId) {
            return $this->errorResult('This Google account is already linked to another AXIS user.', $redirect);
        }

        $emailOwner = $this->authDAO->findUserByEmailWithAuth($email);
        if ($emailOwner && (int) $emailOwner['UserID'] !== $userId) {
            return $this->errorResult('Another account already uses this email address.', $redirect);
        }

        $profilePictureBytes = $this->fetchImageBytes($googleUser['picture'] ?? null);

        $updated = $this->authDAO->linkGoogleAccount(
            $userId,
            $googleId,
            $profilePictureBytes,
            $email
        );

        if (!$updated) {
            return $this->errorResult('Failed to update your account. Please try again.', $redirect);
        }

        $this->authDAO->updateLastLogin($userId);
        $updatedUser = $this->authDAO->findUserById($userId);
        if ($updatedUser) {
            try {
                $this->loginUser($updatedUser);
            } catch (\Exception $e) {
                return $this->errorResult($e->getMessage(), $redirect);
            }
        }

        return $this->successResult('Google account reconnected successfully.', $redirect);
    }

    private function loginUser(array $user): void
    {
        // Prevent admin accounts (Role = 0) from logging into user interface
        if (isset($user['Role']) && (int) $user['Role'] === 0) {
            error_log("Security Warning: Admin user {$user['Email']} attempted to login via Google OAuth on user interface");
            throw new \Exception('Admin accounts cannot log in here. Please use the admin login page.');
        }

        // Rotate session ID to prevent fixation on social login
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['UserID'];
        $_SESSION['role'] = $user['Role'] ?? 1;
        $_SESSION['logged_in'] = true;

        // Load default address ID into session (same as normal login)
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
            error_log('Failed to load default address on Google login: ' . $e->getMessage());
        }
    }

    /**
     * Fetch image bytes from a URL. Returns null on failure.
     */
    private function fetchImageBytes(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $context = stream_context_create([
            'http' => ['timeout' => 3],
            'https' => ['timeout' => 3]
        ]);
        $data = @file_get_contents($url, false, $context);
        if ($data === false || strlen($data) === 0) {
            return null;
        }
        return $data;
    }

    private function errorResult(string $message, string $redirect = '/Axis/auth/login'): array
    {
        return [
            'success' => false,
            'message' => $message,
            'redirect' => $redirect
        ];
    }

    private function successResult(string $message, string $redirect = '/Axis/home'): array
    {
        return [
            'success' => true,
            'message' => $message,
            'redirect' => $redirect
        ];
    }
}
?>