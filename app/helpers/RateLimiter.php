<?php
namespace App\Helpers;

/**
 * RateLimiter
 * Simple session-based rate limiting for authentication attempts
 */
class RateLimiter
{

    /**
     * Check if action is allowed based on rate limit
     * 
     * @param string $key - Unique identifier (e.g., 'forgot_password:email@example.com')
     * @param int $maxAttempts - Maximum attempts allowed
     * @param int $decayMinutes - Time window in minutes
     * @return array - ['allowed' => bool, 'remaining' => int, 'retry_after' => int]
     */
    public static function attempt($key, $maxAttempts = 5, $decayMinutes = 15)
    {
        $sessionKey = 'rate_limit_' . md5($key);

        // Initialize or get existing attempts data
        if (!isset($_SESSION[$sessionKey])) {
            $_SESSION[$sessionKey] = [
                'attempts' => 0,
                'first_attempt' => time()
            ];
        }

        $data = $_SESSION[$sessionKey];
        $now = time();
        $decaySeconds = $decayMinutes * 60;
        $timePassed = $now - $data['first_attempt'];

        // Reset if decay period has passed
        if ($timePassed > $decaySeconds) {
            $_SESSION[$sessionKey] = [
                'attempts' => 1,
                'first_attempt' => $now
            ];

            return [
                'allowed' => true,
                'remaining' => $maxAttempts - 1,
                'retry_after' => 0
            ];
        }

        // Check if limit exceeded
        if ($data['attempts'] >= $maxAttempts) {
            $retryAfter = $decaySeconds - $timePassed;

            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => $retryAfter
            ];
        }

        // Increment attempts
        $_SESSION[$sessionKey]['attempts']++;

        return [
            'allowed' => true,
            'remaining' => $maxAttempts - $_SESSION[$sessionKey]['attempts'],
            'retry_after' => 0
        ];
    }

    /**
     * Clear rate limit for a specific key
     * 
     * @param string $key - Unique identifier
     */
    public static function clear($key)
    {
        $sessionKey = 'rate_limit_' . md5($key);
        unset($_SESSION[$sessionKey]);
    }

    /**
     * Get remaining attempts for a key
     * 
     * @param string $key - Unique identifier
     * @param int $m    ttempts - Maximum attempts allowed
     * @return int - Remaining attempts
     */
    public static function remaining($key, $maxAttempts = 5)
    {
        $sessionKey = 'rate_limit_' . md5($key);

        if (!isset($_SESSION[$sessionKey])) {
            return $maxAttempts;
        }

        $remaining = $maxAttempts - $_SESSION[$sessionKey]['attempts'];
        return max(0, $remaining);
    }

    /**
     * Format retry time in human-readable format
     * 
     * @param int $seconds - Seconds until retry
     * @return string - Formatted time (e.g., "5 minutes")
     */
    public static function formatRetryTime($seconds)
    {
        if ($seconds < 60) {
            return $seconds . ' second' . ($seconds !== 1 ? 's' : '');
        }

        $minutes = ceil($seconds / 60);
        return $minutes . ' minute' . ($minutes !== 1 ? 's' : '');
    }
}
?>