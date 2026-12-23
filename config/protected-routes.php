<?php
/**
 * Protected Routes Configuration
 *
 * Define which routes require session/authentication and role-based access.
 * Supports wildcard patterns using asterisk (*).
 * Routes are checked in order - first match wins.
 *
 * Format:
 * 'route/pattern' => [
 *     'session' => true,           // Requires active session
 *     'role' => 0,                 // 0 = admin, 1 = shopper
 *     'roles' => [0, 1]            // Accept multiple roles (optional)
 * ]
 */

$admin = ['session' => true, 'role' => 0];

return [
    // Keep the login form and its submission public before the admin wildcard.
    'admin/login' => [],
    'admin/process_login' => [],
    'admin/*' => $admin,
    'api/admin/*' => $admin,
    'dashboard/metrics' => $admin,
    'order/admin/*' => $admin,
    'promo/admin/*' => $admin,
    'product/admin/*' => $admin,
    'product/api/create' => $admin,
    'product/api/update' => $admin,
    'product/api/sku/*' => $admin,
    'product/api/delete' => $admin,
    'product/api/restore' => $admin,
    'payment/list' => $admin,
    'payment/detail' => $admin,
    'reports/*' => $admin,

    // ============================================
    // AUTHENTICATED USER ROUTES - Customer Role Only (Role = 1)
    // ============================================

    // User Profile & Account
    'user/profile' => [
        'session' => true,
        'role' => 1  // 1 = Customer (prevent admin access)
    ],
    'user/upload-profile-picture' => [
        'session' => true,
        'role' => 1
    ],
    'api/user/*' => [
        'session' => true,
        'role' => 1
    ],
    'auth/google/relink' => [
        'session' => true,
        'role' => 1
    ],

    // Address Management
    'api/addresses*' => [
        'session' => true,
        'role' => 1
    ],

    // Shopping Cart
    'cart*' => [
        'session' => true,
        'role' => 1
    ],

    // Orders
    'order/create' => [
        'session' => true,
        'role' => 1
    ],
    'order/pay' => [
        'session' => true,
        'role' => 1
    ],
    'order/api/*' => [
        'session' => true,
        'role' => 1
    ],
    'order/payment-success' => [
        'session' => true,
        'role' => 1
    ],
    'order/payment-fail' => [
        'session' => true,
        'role' => 1
    ],
    'order/user/cancel' => [
        'session' => true,
        'role' => 1
    ],
    'order/receipt' => [
        'session' => true,
        'role' => 1
    ],
    'order/email-receipt' => [
        'session' => true,
        'role' => 1
    ],

    // Promo Codes (User)
    'promo/validate' => [
        'session' => true,
        'role' => 1
    ],
    'promo/eligible' => [
        'session' => true,
        'role' => 1
    ],

    // Payment
    'payment/create-checkout' => [
        'session' => true,
        'role' => 1
    ],
    'payment/api/poll' => [
        'session' => true,
        'role' => 1
    ],

    // ============================================
    // PUBLIC ROUTES - No configuration needed
    // ============================================
    // The following routes are intentionally left PUBLIC:
    // - /auth/* (login, register, forgot password, etc.)
    // - /products (product browsing)
    // - /product/api/* (product details, filters, brands, categories)
    // - /api/banners (public banners)
    // - /home (landing page)
    // - /payment/stripe-webhook (verified via Stripe signature)
];
