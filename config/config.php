<?php
// Base URL 
define('BASE_URL', 'http://localhost:8888/Axis/');

// Session settings with secure cookie params
if (session_status() === PHP_SESSION_NONE) {
    // Set secure session parameters
    session_start([
        'cookie_lifetime' => 0, // Until browser is closed
        'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Only secure if HTTPS is on
        'cookie_httponly' => true, // Prevent JS access
        'cookie_samesite' => 'Lax', // Prevent CSRF but allow OAuth redirects
        'use_strict_mode' => true // Prevent uninitialized session IDs
    ]);
}
