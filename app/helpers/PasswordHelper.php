<?php
namespace App\Helpers;

/**
 * PasswordHelper
 * Static helper class for password hashing and verification
 */
class PasswordHelper
{
    /**
     * Hash a password using the default algorithm (currently Bcrypt)
     * 
     * @param string $password - The plain text password
     * @return string - The hashed password
     */
    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Verify a password against a hash
     * 
     * @param string $password - The plain text password
     * @param string $hash - The stored hash
     * @return bool - True if password matches, false otherwise
     */
    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Check if a password needs re-hashing (e.g. if algorithm changed)
     * 
     * @param string $hash - The stored hash
     * @return bool - True if re-hash is needed
     */
    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_DEFAULT);
    }
}
