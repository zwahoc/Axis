<?php
namespace App\Classes;

use PDO;
use PDOException;

/**
 * User Class
 * 
 * Handles database operations for user account information only.
 * Focuses on account-related queries: profile retrieval, profile picture updates.
 */
class User
{
    private PDO $db;

    /**
     * Constructor
     * @param PDO $db - PDO database instance
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Get user by ID
     * Retrieves complete user account information (without password)
     * 
     * @param int $userID - The user ID to fetch
     * @return array|null - User data array or null if not found
     */
    public function getUserByID($userID)
    {
        try {
            $sql = "SELECT UserID, Username, Email, DOB, Role, Status, CreatedAt, 
                           GoogleID, ProfilePicture, EmailVerified, LastLogin, Password
                    FROM User 
                    WHERE UserID = :userID AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return $result ?: null;

        } catch (PDOException $e) {
            error_log('Error fetching user by ID: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get user by ID with password (for authentication purposes only)
     * Only use this when you need to verify passwords
     * 
     * @param int $userID - The user ID to fetch
     * @return array|null - User data with password or null if not found
     */
    public function getUserWithPassword(int $userID): ?array
    {
        try {
            $sql = "SELECT UserID, Username, Email, Password, GoogleID, Status
                    FROM User 
                    WHERE UserID = :userID AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return $result ?: null;

        } catch (PDOException $e) {
            error_log('Error fetching user with password: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update profile picture
     * Updates user's profile picture filename in database
     * 
     * @param int $userID - The user ID
     * @param string|null $filename - Profile picture filename or null to clear
     * @return bool - Success status
     */
    public function updateProfilePicture($userID, $filename)
    {
        try {
            $sql = "UPDATE User 
                    SET ProfilePicture = :filename 
                    WHERE UserID = :userID AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':filename', $filename);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

            $result = $stmt->execute();

            return $result;

        } catch (PDOException $e) {
            error_log('Error updating profile picture: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get profile picture
     * Retrieves the profile picture filename for a user
     * 
     * @param int $userID - The user ID
     * @return string|null - Profile picture filename or null if not set
     */
    public function getProfilePicture($userID)
    {
        try {
            $sql = "SELECT ProfilePicture 
                    FROM User 
                    WHERE UserID = :userID AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return $result ? $result['ProfilePicture'] : null;

        } catch (PDOException $e) {
            error_log('Error fetching profile picture: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update basic profile fields (username, dob)
     */
    public function updateProfileFields(int $userID, string $username, ?string $dob): bool
    {
        try {
            $sql = "UPDATE User 
                    SET Username = :username, DOB = :dob 
                    WHERE UserID = :userID AND Status = TRUE";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':dob', $dob);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Error updating profile fields: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update email address (and mark verified)
     */
    public function updateEmail(int $userID, string $email): bool
    {
        try {
            $sql = "UPDATE User 
                    SET Email = :email, EmailVerified = 1 
                    WHERE UserID = :userID AND Status = TRUE";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Error updating email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update user password
     * 
     * @param int $userID - The user ID
     * @param string $hashedPassword - The new hashed password
     * @return bool - True on success, false on failure
     */
    public function updatePassword(int $userID, string $hashedPassword): bool
    {
        try {
            $sql = "UPDATE User 
                    SET Password = :password 
                    WHERE UserID = :userID AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Error updating password: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Soft delete user (set Status = 0)
     *
     * @param int $userID - The user ID
     * @return bool - True on success, false on failure
     */
    public function softDeleteUser(int $userID): bool
    {
        try {
            $sql = "UPDATE User
                    SET Status = 0
                    WHERE UserID = :userID";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Error soft deleting user: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Hard delete user (Permanent)
     *
     * @param int $userID
     * @return bool
     */
    public function hardDeleteUser(int $userID): bool
    {
        try {
            $sql = "DELETE FROM User WHERE UserID = :userID";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Error hard deleting user: ' . $e->getMessage());
            return false;
        }
    }

    // ========================================
    // ADMIN CRUD METHODS (Pure Database Queries)
    // ========================================

    /**
     * Get all users (pure query)
     *
     * @param int $limit - Items per page
     * @param int $offset - Offset for pagination
     * @return array - Array of users
     */
    public function getAllUsers(int $limit, int $offset): array
    {
        try {
            $sql = "SELECT UserID, Username, Email, DOB, Role, Status, CreatedAt,
                           GoogleID, ProfilePicture, EmailVerified, LastLogin
                    FROM User
                    ORDER BY CreatedAt DESC
                    LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log('Error fetching all users: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get users with filters (pure query)
     *
     * @param int $limit
     * @param int $offset
     * @param string|null $search - Search term for LIKE query
     * @param int|null $role
     * @param int|null $status
     * @return array
     */
    public function getUsersFiltered(int $limit, int $offset, ?string $search, ?int $role, ?int $status): array
    {
        try {
            $sql = "SELECT UserID, Username, Email, DOB, Role, Status, CreatedAt,
                           GoogleID, ProfilePicture, EmailVerified, LastLogin
                    FROM User
                    WHERE 1=1";

            $params = [];

            if ($search !== null) {
                $sql .= " AND (Username LIKE :searchUser OR Email LIKE :searchEmail)";
                $params[':searchUser'] = '%' . $search . '%';
                $params[':searchEmail'] = '%' . $search . '%';
            }

            if ($role !== null) {
                $sql .= " AND Role = :role";
                $params[':role'] = $role;
            }

            if ($status !== null) {
                $sql .= " AND Status = :status";
                $params[':status'] = $status;
            }

            $sql .= " ORDER BY CreatedAt DESC LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);

            foreach ($params as $key => $value) {
                if ($key === ':role' || $key === ':status') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }

            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log('Error fetching filtered users: ' . $e->getMessage());
            return [];
        }
    }


    /**
     * Count total users (pure query)
     *
     * @return int
     */
    public function countAllUsers(): int
    {
        try {
            $sql = "SELECT COUNT(*) as total FROM User";
            $stmt = $this->db->query($sql);
            return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        } catch (PDOException $e) {
            error_log('Error counting users: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Count users with filters (pure query)
     *
     * @param string|null $search
     * @param int|null $role
     * @param int|null $status
     * @return int
     */
    public function countUsersFiltered(?string $search, ?int $role, ?int $status): int
    {
        try {
            $sql = "SELECT COUNT(*) as total FROM User WHERE 1=1";
            $params = [];

            if ($search !== null) {
                $sql .= " AND (Username LIKE :searchUser OR Email LIKE :searchEmail)";
                $params[':searchUser'] = '%' . $search . '%';
                $params[':searchEmail'] = '%' . $search . '%';
            }

            if ($role !== null) {
                $sql .= " AND Role = :role";
                $params[':role'] = $role;
            }

            if ($status !== null) {
                $sql .= " AND Status = :status";
                $params[':status'] = $status;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        } catch (PDOException $e) {
            error_log('Error counting filtered users: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get user by ID without status filter (pure query)
     *
     * @param int $userID
     * @return array|null
     */
    public function getUserByIDAdmin(int $userID): ?array
    {
        try {
            $sql = "SELECT UserID, Username, Email, DOB, Role, Status, CreatedAt,
                           GoogleID, ProfilePicture, EmailVerified, LastLogin
                    FROM User
                    WHERE UserID = :userID";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;

        } catch (PDOException $e) {
            error_log('Error fetching user by ID (admin): ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Insert new user (pure query)
     *
     * @param string $username
     * @param string $email
     * @param string $password - Already hashed
     * @param string|null $dob
     * @param int $role
     * @param int $status
     * @param int $emailVerified
     * @return int|false - UserID on success
     */
    public function insertUser(string $username, string $email, string $password, ?string $dob, int $role, int $status, int $emailVerified)
    {
        try {
            $sql = "INSERT INTO User (Username, Email, Password, DOB, Role, Status, EmailVerified, CreatedAt)
                    VALUES (:username, :email, :password, :dob, :role, :status, :emailVerified, NOW())";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $password);
            $stmt->bindParam(':dob', $dob);
            $stmt->bindParam(':role', $role, PDO::PARAM_INT);
            $stmt->bindParam(':status', $status, PDO::PARAM_INT);
            $stmt->bindParam(':emailVerified', $emailVerified, PDO::PARAM_INT);

            if ($stmt->execute()) {
                return (int) $this->db->lastInsertId();
            }

            return false;

        } catch (PDOException $e) {
            error_log('Error inserting user: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update user fields (pure query)
     *
     * @param int $userID
     * @param string $username
     * @param string $email
     * @param string|null $dob
     * @param int $role
     * @param int $status
     * @param int $emailVerified
     * @return bool
     */
    public function updateUserAdmin(int $userID, string $username, string $email, ?string $dob, int $role, int $status, int $emailVerified): bool
    {
        try {
            $sql = "UPDATE User
                    SET Username = :username, Email = :email, DOB = :dob,
                        Role = :role, Status = :status, EmailVerified = :emailVerified
                    WHERE UserID = :userID";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':dob', $dob);
            $stmt->bindParam(':role', $role, PDO::PARAM_INT);
            $stmt->bindParam(':status', $status, PDO::PARAM_INT);
            $stmt->bindParam(':emailVerified', $emailVerified, PDO::PARAM_INT);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log('Error updating user (admin): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update user status (pure query)
     *
     * @param int $userID
     * @param int $status
     * @return bool
     */
    public function updateUserStatus(int $userID, int $status): bool
    {
        try {
            $sql = "UPDATE User SET Status = :status WHERE UserID = :userID";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':status', $status, PDO::PARAM_INT);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log('Error updating user status: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update user role (pure query)
     *
     * @param int $userID
     * @param int $role
     * @return bool
     */
    public function updateUserRole(int $userID, int $role): bool
    {
        try {
            $sql = "UPDATE User SET Role = :role WHERE UserID = :userID";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':role', $role, PDO::PARAM_INT);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log('Error updating user role: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if email exists (pure query)
     *
     * @param string $email
     * @param int|null $excludeUserID
     * @return bool
     */
    public function emailExists(string $email, ?int $excludeUserID = null): bool
    {
        try {
            if ($excludeUserID !== null) {
                $sql = "SELECT COUNT(*) as count FROM User WHERE Email = :email AND UserID != :userID";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':email', $email);
                $stmt->bindValue(':userID', $excludeUserID, PDO::PARAM_INT);
            } else {
                $sql = "SELECT COUNT(*) as count FROM User WHERE Email = :email";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':email', $email);
            }

            $stmt->execute();
            return (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;

        } catch (PDOException $e) {
            error_log('Error checking email exists: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if username exists (pure query)
     *
     * @param string $username
     * @param int|null $excludeUserID
     * @return bool
     */
    public function usernameExists(string $username, ?int $excludeUserID = null): bool
    {
        try {
            if ($excludeUserID !== null) {
                $sql = "SELECT COUNT(*) as count FROM User WHERE Username = :username AND UserID != :userID";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':username', $username);
                $stmt->bindValue(':userID', $excludeUserID, PDO::PARAM_INT);
            } else {
                $sql = "SELECT COUNT(*) as count FROM User WHERE Username = :username";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':username', $username);
            }

            $stmt->execute();
            return (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;

        } catch (PDOException $e) {
            error_log('Error checking username exists: ' . $e->getMessage());
            return false;
        }
    }

    // ========================================
    // ADMIN PROFILE METHODS
    // ========================================

    /**
     * Get admin user by ID (requires Role = 0)
     * Used for admin self-service profile operations
     *
     * @param int $userID
     * @return array|null - Admin data or null if not found/not admin
     */
    public function getAdminByID(int $userID): ?array
    {
        try {
            $sql = "SELECT UserID, Username, Email, DOB, Role, Status, CreatedAt,
                           GoogleID, ProfilePicture, EmailVerified, LastLogin
                    FROM User
                    WHERE UserID = :userID AND Role = 0 AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;

        } catch (PDOException $e) {
            error_log('Error fetching admin by ID: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update admin profile fields (username only for now)
     *
     * @param int $userID
     * @param string $username
     * @return bool
     */
    public function updateAdminProfileFields(int $userID, string $username): bool
    {
        try {
            $sql = "UPDATE User 
                    SET Username = :username 
                    WHERE UserID = :userID AND Role = 0 AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log('Error updating admin profile fields: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get admin with password (for password change verification)
     *
     * @param int $userID
     * @return array|null
     */
    public function getAdminWithPassword(int $userID): ?array
    {
        try {
            $sql = "SELECT UserID, Username, Email, Password, GoogleID, Status, Role
                    FROM User 
                    WHERE UserID = :userID AND Role = 0 AND Status = TRUE";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;

        } catch (PDOException $e) {
            error_log('Error fetching admin with password: ' . $e->getMessage());
            return null;
        }
    }

}