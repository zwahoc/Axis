<?php
session_start();

// Detect if this is admin or user based on redirect URL
$redirectUrl = $_SESSION['redirect_after_login'] ?? '';
$authError = $_SESSION['auth_error'] ?? 'You do not have permission to access this page.';
$isAdmin = str_contains($redirectUrl, '/admin') || str_contains($redirectUrl, 'admin');

// Clear the session messages after reading
unset($_SESSION['auth_error']);

// Determine login page and messaging
if ($isAdmin) {
    $loginUrl = '/Axis/admin/login';
    $pageTitle = 'Admin Access Required';
    $icon = '🔐';
    $message = 'This page is restricted to administrators only.';
    $loginButtonText = 'Go to Admin Login';
} else {
    $loginUrl = '/Axis/auth/login';
    $pageTitle = 'Login Required';
    $icon = '🔒';
    $message = 'Please log in to access this page.';
    $loginButtonText = 'Go to Login';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - AXIS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #000000;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: #111111;
            border: 1px solid #222222;
            border-radius: 0;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
            max-width: 600px;
            width: 100%;
            padding: 60px 40px;
            text-align: center;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            font-size: 48px;
            font-weight: 900;
            letter-spacing: -1px;
            color: #ffffff;
            margin-bottom: 30px;
        }

        .icon {
            font-size: 80px;
            margin-bottom: 20px;
            display: block;
            color: #ff0000;
        }

        h1 {
            font-size: 28px;
            color: #ffffff;
            margin-bottom: 15px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .error-message {
            color: #ff4444;
            background: rgba(255, 68, 68, 0.1);
            border: 1px solid rgba(255, 68, 68, 0.3);
            border-radius: 0;
            padding: 16px 20px;
            margin-bottom: 25px;
            font-size: 14px;
            line-height: 1.6;
            font-weight: 500;
        }

        .description {
            color: #aaaaaa;
            font-size: 16px;
            line-height: 1.8;
            margin-bottom: 35px;
        }

        .button-group {
            display: flex;
            gap: 12px;
            flex-direction: column;
        }

        .btn {
            display: inline-block;
            padding: 16px 32px;
            border-radius: 0;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-primary {
            background: #ffffff;
            color: #000000;
        }

        .btn-primary:hover {
            background: #e5e5e5;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.2);
        }

        .btn-secondary {
            background: transparent;
            color: #ffffff;
            border: 2px solid #333333;
        }

        .btn-secondary:hover {
            background: #1a1a1a;
            border-color: #555555;
        }

        .admin-badge {
            display: inline-block;
            background: rgba(255, 0, 0, 0.1);
            color: #ff0000;
            padding: 8px 16px;
            border-radius: 0;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 20px;
            border: 1px solid rgba(255, 0, 0, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        @media (max-width: 480px) {
            .container {
                padding: 40px 24px;
            }

            .logo {
                font-size: 36px;
            }

            h1 {
                font-size: 22px;
            }

            .icon {
                font-size: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- AXIS Logo -->
        <div class="logo">AXIS</div>

        <?php if ($isAdmin): ?>
            <span class="admin-badge">ADMIN AREA</span>
        <?php endif; ?>

        <i class="fas fa-lock icon"></i>

        <h1><?php echo htmlspecialchars($pageTitle); ?></h1>

        <?php if ($authError !== 'You do not have permission to access this page.'): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($authError); ?>
            </div>
        <?php endif; ?>

        <p class="description">
            <?php echo htmlspecialchars($message); ?>
            <?php if ($isAdmin): ?>
                <br><br>
                <strong style="color: #ffffff;">Please log in with your administrator credentials to continue.</strong>
            <?php endif; ?>
        </p>

        <div class="button-group">
            <a href="<?php echo htmlspecialchars($loginUrl); ?>" class="btn btn-primary">
                <?php echo htmlspecialchars($loginButtonText); ?>
            </a>
            <a href="/Axis/home" class="btn btn-secondary">
                Back to Home
            </a>
        </div>
    </div>
</body>
</html>
