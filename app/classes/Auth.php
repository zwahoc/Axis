<?php
namespace App\Classes;

use PDO;
use PDOException;

/**
 * Auth Class - Authentication Operations
 * Handles all authentication-related database operations
 *
 * Contains ONLY database queries (pure data access layer).
 * Business logic is handled in AuthServices.
 */
class Auth
{
    private PDO $db;

    public function __construct(PDO $database)
    {
        $this->db = $database;
    }

    // ========================================
    // NEW PURE QUERY METHODS (Refactored)
    // ========================================

    /**
     * Get user by email for authentication (pure query)
     * Returns all auth-related fields for service layer validation
     * 
     * @param string $email
     * @return array|null
     */
    public function getUserByEmailForAuth(string $email): ?array
    {
        try {
            $sql = "SELECT UserID, Username, Email, Password, Role, Status, EmailVerified, GoogleID 
                    FROM User 
                    WHERE Email = :email";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            return $user ?: null;
        } catch (PDOException $e) {
            error_log("getUserByEmailForAuth error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Store OTP in database (pure query)
     * No validation - just stores the OTP
     * 
     * @param string $email
     * @param string $otp
     * @param string $expiry
     * @return bool
     */
    public function storeOTP(string $email, string $otp, string $expiry): bool
    {
        try {
            $sql = "UPDATE User SET OTP = :otp, OTPExpiry = :expiry WHERE Email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':otp' => $otp,
                ':expiry' => $expiry,
                ':email' => $email
            ]);

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("storeOTP error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user with OTP data (pure query)
     * 
     * @param string $email
     * @return array|null
     */
    public function getUserWithOTP(string $email): ?array
    {
        try {
            $sql = "SELECT UserID, Email, Password, OTP, OTPExpiry FROM User WHERE Email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            return $user ?: null;
        } catch (PDOException $e) {
            error_log("getUserWithOTP error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Clear OTP from database (pure query)
     *
     * @param string $email
     * @return bool
     */
    public function clearOTP(string $email): bool
    {
        try {
            $sql = "UPDATE User SET OTP = NULL, OTPExpiry = NULL WHERE Email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);

            return true;
        } catch (PDOException $e) {
            error_log("clearOTP error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update user password (pure query)
     *
     * @param string $email
     * @param string $hashedPassword
     * @return bool
     */
    public function updatePassword(string $email, string $hashedPassword): bool
    {
        try {
            $sql = "UPDATE User SET Password = :password WHERE Email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':password' => $hashedPassword,
                ':email' => $email
            ]);

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("updatePassword error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Insert new user (pure query)
     * No validation - just inserts the user
     * 
     * @param array $userData
     * @return int|false - UserID on success, false on failure
     */
    public function insertUser(array $userData)
    {
        try {
            $sql = "INSERT INTO User (Username, Email, Password, DOB, Role, Status, EmailVerified, CreatedAt) 
                    VALUES (:username, :email, :password, :dob, 1, 1, 1, NOW())";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':username' => $userData['username'],
                ':email' => $userData['email'],
                ':password' => $userData['password'],
                ':dob' => $userData['dob']
            ]);

            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("insertUser error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if username exists (helper for service layer)
     * 
     * @param string $username
     * @return bool
     */
    public function usernameExists(string $username): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM User WHERE Username = :username";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            $count = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            return $count > 0;
        } catch (PDOException $e) {
            error_log('usernameExists error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Count usernames starting with pattern (helper for service layer)
     * 
     * @param string $pattern - e.g., "john%"
     * @return int
     */
    public function countUsernamesLike(string $pattern): int
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM User WHERE Username LIKE :username";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $pattern);
            $stmt->execute();
            return (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        } catch (PDOException $e) {
            error_log('countUsernamesLike error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Check if user ID exists (helper for service layer)
     * 
     * @param string $userId
     * @return bool
     */
    public function userIdExists(string $userId): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM User WHERE UserID = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $userId);
            $stmt->execute();
            $exists = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
            return $exists;
        } catch (PDOException $e) {
            error_log('userIdExists error: ' . $e->getMessage());
            return false;
        }
    }

    // ========================================
    // ADDITIONAL PURE QUERY METHODS
    // ========================================

    /**
     * Get user by email address (pure query)
     *
     * @param string $email - User's email
     * @return array|null - User data or null if not found
     */
    public function getUserByEmail(string $email): ?array
    {
        try {
            $sql = "SELECT UserID, Username, Email, Role, Status, EmailVerified
                    FROM User
                    WHERE Email = :email";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            return $user ?: null;

        } catch (PDOException $e) {
            error_log("getUserByEmail error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Find user by Google ID (pure query)
     */
    public function findUserByGoogleId(string $googleId): ?array
    {
        try {
            $sql = "SELECT * FROM User WHERE GoogleID = :google_id LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':google_id', $googleId);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (PDOException $e) {
            error_log('findUserByGoogleId error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch user by ID including auth columns
     */
    public function findUserById(int $userId): ?array
    {
        try {
            $sql = "SELECT * FROM User WHERE UserID = :userID LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (PDOException $e) {
            error_log('findUserById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find user by email including password/GoogleID columns
     */
    public function findUserByEmailWithAuth(string $email): ?array
    {
        try {
            $sql = "SELECT * FROM User WHERE Email = :email LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (PDOException $e) {
            error_log('findUserByEmailWithAuth error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(int $userId): bool
    {
        try {
            $sql = "UPDATE User SET LastLogin = NOW() WHERE UserID = :userID";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('updateLastLogin error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Link Google account to an existing user
     */
    public function linkGoogleAccount(int $userId, string $googleId, ?string $profilePicture, ?string $email = null): bool
    {
        try {
            $fields = "GoogleID = :google_id, EmailVerified = 1";
            
            if ($email !== null) {
                $fields .= ", Email = :email";
            }
            
            // Only update profile picture if a new one is provided (not null)
            if ($profilePicture !== null) {
                $fields .= ", ProfilePicture = :picture";
            }

            $sql = "UPDATE User SET {$fields} WHERE UserID = :userID";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':google_id', $googleId);
            $stmt->bindParam(':userID', $userId, PDO::PARAM_INT);
            
            if ($email !== null) {
                $stmt->bindParam(':email', $email);
            }
            
            if ($profilePicture !== null) {
                $stmt->bindParam(':picture', $profilePicture);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('linkGoogleAccount error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Create new user from Google profile data
     */
    public function createUserFromGoogle(array $googleUser): ?array
    {
        try {
            $username = $this->generateUniqueUsername($googleUser['email'] ?? '');

            error_log("🟢 Creating Google user - Username: {$username}, Email: {$googleUser['email']}, GoogleID: {$googleUser['id']}");

            // Let MySQL AUTO_INCREMENT handle UserID
            $sql = "INSERT INTO User (Username, Email, GoogleID, ProfilePicture, EmailVerified, CreatedAt, Role, Status) 
                    VALUES (:username, :email, :google_id, :picture, :verified, NOW(), 1, 1)";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $googleUser['email']);
            $stmt->bindParam(':google_id', $googleUser['id']);
            // Expect raw image bytes in picture_bytes if provided
            $picture = $googleUser['picture_bytes'] ?? null;
            $stmt->bindParam(':picture', $picture, PDO::PARAM_LOB);
            $verified = !empty($googleUser['verified_email']) ? 1 : 0;
            $stmt->bindParam(':verified', $verified, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $userId = (int) $this->db->lastInsertId();
                error_log("✅ Successfully created Google user with ID: {$userId}");
                return [
                    'UserID' => $userId,
                    'Username' => $username,
                    'Email' => $googleUser['email'],
                    'Role' => 1
                ];
            }

            error_log("❌ Failed to execute INSERT for Google user");
            return null;
        } catch (PDOException $e) {
            error_log('❌ createUserFromGoogle error: ' . $e->getMessage());
            error_log('❌ SQL Error Code: ' . $e->getCode());
            return null;
        }
    }

    private function generateUniqueUsername(string $email): string
    {
        $base = strtolower(explode('@', $email)[0] ?? 'user');
        $base = preg_replace('/[^a-z0-9_]/', '', $base) ?: 'user';

        $sql = "SELECT COUNT(*) as count FROM User WHERE Username LIKE :username";
        $stmt = $this->db->prepare($sql);
        $like = $base . '%';
        $stmt->bindParam(':username', $like);
        $stmt->execute();
        $count = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        return $count > 0 ? $base . ($count + 1) : $base;
    }

}
?>