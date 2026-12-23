<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | AXIS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .error-container {
            background: #ffffff;
            border: 2px solid #e5e5e5;
            max-width: 600px;
            width: 100%;
            padding: 60px 40px;
            text-align: center;
            animation: slideUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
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

        .brand {
            font-size: 28px;
            font-weight: 900;
            color: #000000;
            letter-spacing: -1px;
            margin-bottom: 40px;
        }

        .error-code {
            font-size: 120px;
            font-weight: 900;
            color: #000000;
            line-height: 1;
            margin-bottom: 10px;
            letter-spacing: -5px;
        }

        .error-icon {
            font-size: 60px;
            color: #e5e5e5;
            margin-bottom: 25px;
        }

        .error-title {
            font-size: 24px;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }

        .error-message {
            font-size: 15px;
            color: #757575;
            line-height: 1.7;
            margin-bottom: 40px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }

        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 16px 32px;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .btn-primary {
            background: #000000;
            color: #ffffff;
            border-color: #000000;
        }

        .btn-primary:hover {
            background: #ff0000;
            border-color: #ff0000;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 0, 0, 0.3);
        }

        .btn-secondary {
            background: #ffffff;
            color: #000000;
            border-color: #e5e5e5;
        }

        .btn-secondary:hover {
            border-color: #000000;
        }

        .suggestions {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid #e5e5e5;
        }

        .suggestions-title {
            font-size: 12px;
            font-weight: 700;
            color: #757575;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        .suggestions-links {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .suggestions-links a {
            color: #000000;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .suggestions-links a:hover {
            color: #ff0000;
        }

        @media (max-width: 480px) {
            .error-container {
                padding: 40px 24px;
            }

            .error-code {
                font-size: 80px;
            }

            .error-title {
                font-size: 20px;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="brand">AXIS</div>
        
        <div class="error-code">404</div>
        
        <i class="fas fa-shoe-prints error-icon"></i>
        
        <h1 class="error-title">Page Not Found</h1>
        
        <p class="error-message">
            Oops! The page you're looking for seems to have wandered off. 
            It might have been moved, deleted, or never existed in the first place.
        </p>

        <div class="button-group">
            <a href="/Axis/home" class="btn btn-primary">
                <i class="fas fa-home"></i>
                Back to Home
            </a>
            <a href="/Axis/products" class="btn btn-secondary">
                <i class="fas fa-shopping-bag"></i>
                Browse Products
            </a>
        </div>

        <div class="suggestions">
            <div class="suggestions-title">Quick Links</div>
            <div class="suggestions-links">
                <a href="/Axis/home">Home</a>
                <a href="/Axis/products">Products</a>
                <a href="/Axis/cart">Cart</a>
                <a href="/Axis/auth/login">Login</a>
            </div>
        </div>
    </div>
</body>
</html>