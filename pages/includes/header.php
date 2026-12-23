<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AXIS - Premium Gym Equipments</title>
    <script src="https://code.jquery.com/jquery-3.7.1.js"
        integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link
        href="<?php echo $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . '/Axis/'; ?>assets/css/style.css"
        rel="stylesheet">

    <style>
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Hidden utility */
        .hidden {
            display: none !important;
        }

        /* Cart Dropdown Item Styles - prefixed for specificity */
        #headerCartDropdown .cart-dropdown-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 20px;
            border-bottom: 1px solid #222222;
            transition: background 0.2s ease;
        }

        #headerCartDropdown .cart-dropdown-item:hover {
            background: #1a1a1a;
        }

        #headerCartDropdown .cart-dropdown-item:last-child {
            border-bottom: none;
        }

        /* Image Placeholder */
        #headerCartDropdown .cart-item-image {
            width: 50px;
            height: 50px;
            background: #1a1a1a;
            border: 1px solid #333333;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        #headerCartDropdown .cart-item-image i {
            font-size: 14px;
            color: #ffffff;
        }

        /* Item Body (info + actions) */
        #headerCartDropdown .cart-item-body {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        #headerCartDropdown .cart-item-info {
            flex: 1;
            min-width: 0;
        }

        #headerCartDropdown .cart-item-name {
            font-size: 14px;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #headerCartDropdown .cart-item-variant {
            font-size: 12px;
            color: #aaaaaa;
            margin-bottom: 4px;
        }

        #headerCartDropdown .cart-item-price {
            font-size: 13px;
            font-weight: 600;
            color: #ffffff;
        }

        #headerCartDropdown .cart-item-warning {
            display: inline-block;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 3px;
            margin-top: 4px;
        }

        #headerCartDropdown .cart-item-warning.out-of-stock {
            background: #4a0000;
            color: #ff6666;
        }

        #headerCartDropdown .cart-item-warning.exceeds-stock {
            background: #4a3000;
            color: #ffaa00;
        }

        /* Actions row (qty controls + delete at ends) */
        #headerCartDropdown .cart-item-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        #headerCartDropdown .cart-qty-controls {
            display: flex;
            align-items: center;
            background: #222222;
            border: 1px solid #444444;
            border-radius: 4px;
            overflow: hidden;
        }

        #headerCartDropdown .cart-qty-btn {
            width: 28px;
            height: 28px;
            background: #333333;
            border: none;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        #headerCartDropdown .cart-qty-btn:hover:not(:disabled) {
            background: #555555;
        }

        #headerCartDropdown .cart-qty-btn:disabled {
            color: #555555;
            cursor: not-allowed;
        }

        #headerCartDropdown .cart-qty-value {
            min-width: 28px;
            text-align: center;
            font-size: 13px;
            font-weight: 600;
            color: #ffffff;
        }

        #headerCartDropdown .cart-remove-btn {
            width: 28px;
            height: 28px;
            background: transparent;
            border: none;
            color: #ff4444;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            border-radius: 4px;
        }

        #headerCartDropdown .cart-remove-btn:hover:not(:disabled) {
            background: #4a0000;
        }

        #headerCartDropdown .cart-remove-btn:disabled {
            color: #555555;
            cursor: not-allowed;
        }

        /* Scrollbar for cart items */
        #headerCartContent::-webkit-scrollbar {
            width: 6px;
        }

        #headerCartContent::-webkit-scrollbar-track {
            background: #111111;
        }

        #headerCartContent::-webkit-scrollbar-thumb {
            background: #333333;
            border-radius: 3px;
        }

        #headerCartContent::-webkit-scrollbar-thumb:hover {
            background: #444444;
        }

        /* Mega Dropdown Styles */
        .nav-dropdown-trigger {
            position: static;
        }

        .mega-dropdown {
            position: fixed;
            top: 65px;
            left: 0;
            right: 0;
            width: 100%;
            background: #111111;
            border: none;
            border-top: 1px solid #222222;
            border-bottom: 1px solid #222222;
            border-radius: 0;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.6);
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s ease;
            z-index: 1100;
        }

        .mega-dropdown.show {
            opacity: 1;
            visibility: visible;
            animation: slideDown 0.2s ease;
        }

        .mega-dropdown-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 0;
            padding: 20px 40px;
            max-width: 1400px;
            margin: 0 auto;
            max-height: 400px;
            overflow-y: auto;
        }

        .mega-dropdown-item {
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .mega-dropdown-item:hover {
            background: #1a1a1a;
            color: #ff0000;
        }

        .mega-dropdown-item i {
            font-size: 12px;
            color: #666666;
            width: 16px;
            text-align: center;
        }

        .mega-dropdown-item:hover i {
            color: #ff0000;
        }

        .mega-dropdown-footer {
            border-top: 1px solid #222222;
            padding: 12px 20px;
        }

        .mega-dropdown-view-all {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #ffffff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.2s ease;
        }

        .mega-dropdown-view-all:hover {
            color: #ff0000;
        }

        .mega-dropdown-grid::-webkit-scrollbar {
            width: 4px;
        }

        .mega-dropdown-grid::-webkit-scrollbar-track {
            background: #111111;
        }

        .mega-dropdown-grid::-webkit-scrollbar-thumb {
            background: #333333;
            border-radius: 2px;
        }

        .nav-dropdown-link:hover {
            opacity: 0.6;
        }
    </style>
</head>

<body>

    <!-- Navigation Bar - Athletic Style -->
    <?php
    // Check login status early for use in Cart and Profile sections
    // Only show user interface elements for customers (Role = 1), not admins (Role = 0)
    $isLoggedIn = isset($_SESSION['logged_in'])
        && $_SESSION['logged_in'] === true
        && isset($_SESSION['user_id'])
        && !empty($_SESSION['user_id'])
        && isset($_SESSION['role'])
        && (int)$_SESSION['role'] === 1; // Only customers, not admins
    ?>
    <nav style="background: #000000; 
            padding: 16px 0; 
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); 
            position: sticky; 
            top: 0; 
            z-index: 1000; 
            border-bottom: 1px solid #111111;">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between">
                <!-- Logo - Bold & Simple -->
                <a href="/Axis/home" class="text-decoration-none" style="font-size: 32px; 
                      font-weight: 900; 
                      letter-spacing: -1px; 
                      color: #ffffff; 
                      transition: all 0.2s ease;" onmouseover="this.style.opacity='0.7'"
                    onmouseout="this.style.opacity='1'">
                    AXIS
                </a>

                <!-- Navigation Links - Clean & Minimal -->
                <ul class="d-none d-lg-flex list-unstyled m-0 gap-4 align-items-center" style="gap: 35px !important;">

                    <!-- Products (no dropdown) -->
                    <li><a href="/Axis/products" style="color: #ffffff; 
                                                         font-weight: 600; 
                                                         text-decoration: none; 
                                                         transition: all 0.2s ease; 
                                                         font-size: 15px; 
                                                         text-transform: uppercase; 
                                                         letter-spacing: 0.5px;" onmouseover="this.style.opacity='0.6'"
                            onmouseout="this.style.opacity='1'">
                            Products
                        </a></li>

                    <!-- Categories with Dropdown -->
                    <li class="nav-dropdown-trigger">
                        <a href="/Axis/products" class="nav-dropdown-link" style="color: #ffffff; 
                                                font-weight: 600; 
                                                text-decoration: none; 
                                                transition: all 0.2s ease; 
                                                font-size: 15px; 
                                                text-transform: uppercase; 
                                                letter-spacing: 0.5px;">
                            Categories
                        </a>
                        <div class="mega-dropdown" id="navCategoriesDropdown">
                            <!-- Content loaded by JS -->
                            <div style="padding: 30px; text-align: center; color: #757575;">
                                <i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i> Loading...
                            </div>
                        </div>
                    </li>

                    <!-- Brands with Dropdown -->
                    <li class="nav-dropdown-trigger">
                        <a href="/Axis/products" class="nav-dropdown-link" style="color: #ffffff; 
                                                font-weight: 600; 
                                                text-decoration: none; 
                                                transition: all 0.2s ease; 
                                                font-size: 15px; 
                                                text-transform: uppercase; 
                                                letter-spacing: 0.5px;">
                            Brands
                        </a>
                        <div class="mega-dropdown" id="navBrandsDropdown">
                            <!-- Content loaded by JS -->
                            <div style="padding: 30px; text-align: center; color: #757575;">
                                <i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i> Loading...
                            </div>
                        </div>
                    </li>
                </ul>

                <!-- Right Side Actions -->
                <div class="d-flex align-items-center gap-3">
                    <!-- Cart Dropdown Wrapper -->
                    <div id="headerCartWrapper" style="position: relative;"
                        data-logged-in="<?php echo $isLoggedIn ? 'true' : 'false'; ?>">
                        <!-- Cart Toggle Button -->
                        <button type="button" id="headerCartToggle" style="position: relative; 
                                                background: transparent;
                                                border: none;
                                                color: #ffffff; 
                                                font-size: 20px; 
                                                cursor: pointer;
                                                transition: all 0.2s ease; 
                                                padding: 8px;" onmouseover="this.style.opacity='0.6'"
                            onmouseout="this.style.opacity='1'">
                            <i class="fas fa-shopping-bag"></i>
                            <span id="headerCartBadge" class="hidden" style="position: absolute; 
                                     top: 0; 
                                     right: 0; 
                                     background: #ff0000; 
                                     color: #ffffff; 
                                     border-radius: 50%; 
                                     width: 18px; 
                                     height: 18px; 
                                     display: flex; 
                                     align-items: center; 
                                     justify-content: center; 
                                     font-size: 10px; 
                                     font-weight: 700;">
                                0
                            </span>
                        </button>

                        <!-- Cart Dropdown Panel -->
                        <div id="headerCartDropdown" class="hidden" style="position: absolute;
                                right: 0;
                                top: calc(100% + 10px);
                                width: 360px;
                                max-height: 480px;
                                background: #111111;
                                color: #ffffff;
                                border: 1px solid #222222;
                                border-radius: 8px;
                                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.6);
                                z-index: 1100;
                                overflow: hidden;
                                animation: slideDown 0.3s ease;">

                            <!-- Dropdown Header -->
                            <div
                                style="display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid #222222;">
                                <span
                                    style="font-size: 16px; font-weight: 700; color: #ffffff; text-transform: uppercase; letter-spacing: 0.5px;">Cart</span>
                                <a href="/Axis/cart"
                                    style="font-size: 13px; color: #ff0000; text-decoration: none; font-weight: 600; transition: all 0.2s ease;"
                                    onmouseover="this.style.opacity='0.7'" onmouseout="this.style.opacity='1'">View
                                    Cart</a>
                            </div>

                            <!-- Loading State -->
                            <div id="headerCartLoading" class="hidden"
                                style="height: 240px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                <div style="margin-bottom: 20px; width: 80%;">
                                    <div
                                        style="height: 40px; background: #1a1a1a; border-radius: 4px; margin-bottom: 10px;">
                                    </div>
                                    <div
                                        style="height: 40px; background: #1a1a1a; border-radius: 4px; margin-bottom: 10px;">
                                    </div>
                                    <div style="height: 40px; background: #1a1a1a; border-radius: 4px;"></div>
                                </div>
                                <span style="color: #757575; font-size: 13px;"><i class="fas fa-spinner fa-spin"
                                        style="margin-right: 8px;"></i>Loading cart...</span>
                            </div>

                            <!-- Empty State -->
                            <div id="headerCartEmpty" class="hidden"
                                style="height: 240px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                <i class="fas fa-shopping-bag"
                                    style="font-size: 40px; color: #333333; margin-bottom: 15px;"></i>
                                <p style="color: #757575; font-size: 14px; margin: 0 0 15px 0;">Your cart is empty</p>
                                <a href="/Axis/products"
                                    style="display: inline-block; background: #ffffff; color: #000000; padding: 10px 24px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: 700; text-transform: uppercase;"
                                    onmouseover="this.style.background='#e5e5e5'"
                                    onmouseout="this.style.background='#ffffff'">Shop Now</a>
                            </div>

                            <!-- Guest State (Not Logged In) -->
                            <div id="headerCartGuest" class="hidden"
                                style="height: 240px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                <i class="fas fa-lock"
                                    style="font-size: 40px; color: #333333; margin-bottom: 15px;"></i>
                                <p style="color: #757575; font-size: 14px; margin: 0 0 15px 0;">Please login to view
                                    cart</p>
                                <a href="/Axis/auth/login"
                                    style="display: inline-block; background: #ffffff; color: #000000; padding: 10px 24px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: 700; text-transform: uppercase;"
                                    onmouseover="this.style.background='#e5e5e5'"
                                    onmouseout="this.style.background='#ffffff'">Login / Register</a>
                            </div>

                            <!-- Error State -->
                            <div id="headerCartError" class="hidden"
                                style="height: 240px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                <i class="fas fa-exclamation-circle"
                                    style="font-size: 40px; color: #f44336; margin-bottom: 15px;"></i>
                                <p class="error-message" style="color: #f44336; font-size: 14px; margin: 0 0 15px 0;">
                                    Failed to load cart.</p>
                                <button type="button" class="cart-retry-btn"
                                    style="background: #333333; color: #ffffff; border: none; padding: 10px 24px; border-radius: 4px; font-size: 13px; font-weight: 600; cursor: pointer;"
                                    onmouseover="this.style.background='#444444'"
                                    onmouseout="this.style.background='#333333'">Retry</button>
                            </div>

                            <!-- Content State (Items List) -->
                            <div id="headerCartContent" class="hidden"
                                style="height: 240px; min-height: 240px; max-height: 240px; overflow-y: auto;">
                                <div id="headerCartItems">
                                    <!-- Items rendered by JS -->
                                </div>
                            </div>

                            <!-- Footer -->
                            <div id="headerCartFooter" class="hidden"
                                style="border-top: 1px solid #222222; padding: 16px 20px;">
                                <div
                                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                    <span id="headerCartItemCount" style="font-size: 13px; color: #757575;">0
                                        items</span>
                                    <span style="font-size: 16px; font-weight: 700; color: #ffffff;">Subtotal: <span
                                            id="headerCartSubtotal">RM 0.00</span></span>
                                </div>
                                <a href="/Axis/cart"
                                    style="display: block; background: #ff0000; color: #ffffff; padding: 14px 20px; border-radius: 4px; text-decoration: none; font-size: 14px; font-weight: 700; text-transform: uppercase; text-align: center; transition: all 0.3s ease;"
                                    onmouseover="this.style.background='#cc0000'"
                                    onmouseout="this.style.background='#ff0000'">View Cart & Checkout</a>
                            </div>
                        </div>
                    </div>

                    <!-- User Account - Conditional based on login state -->
                    <?php
                    // $isLoggedIn is already defined at the top of the file
                    if ($isLoggedIn):
                        ?>
                        <!-- Profile Dropdown -->
                        <div class="dropdown" style="position: relative;">
                            <button class="profile-dropdown-btn" style="background: transparent;
                                       border: 2px solid rgba(255, 255, 255, 0.3);
                                       border-radius: 50%;
                                       width: 44px;
                                       height: 44px;
                                       padding: 0;
                                       cursor: pointer;
                                       display: flex;
                                       align-items: center;
                                       justify-content: center;
                                       transition: all 0.3s ease;
                                       overflow: hidden;
                                       position: relative;" onclick="toggleProfileDropdown()"
                                onmouseover="this.style.borderColor='rgba(255, 255, 255, 0.8)'; this.style.transform='scale(1.05)'"
                                onmouseout="this.style.borderColor='rgba(255, 255, 255, 0.3)'; this.style.transform='scale(1)'">
                                <?php if (!empty($_SESSION['profile_picture'])): ?>
                                    <img src="<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" alt="Profile"
                                        style="width: 100%; 
                                            height: 100%; 
                                            object-fit: cover; 
                                            border-radius: 50%;">
                                <?php else: ?>
                                    <i class="fas fa-user" style="color: #ffffff; font-size: 18px;"></i>
                                <?php endif; ?>
                            </button>

                            <!-- Dropdown Menu -->
                            <div id="profileDropdownMenu" style="position: absolute;
                                    top: 60px;
                                    right: 0;
                                    background: #111111;
                                    border-radius: 8px;
                                    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.6);
                                    border: 1px solid #222222;
                                    min-width: 200px;
                                    display: none;
                                    z-index: 1001;
                                    overflow: hidden;
                                    animation: slideDown 0.3s ease;">

                                <!-- Menu Items -->
                                <div style="padding: 8px 0;">
                                    <a href="/Axis/user/profile" style="display: flex;
                                          align-items: center;
                                          gap: 12px;
                                          padding: 12px 20px;
                                          color: #ffffff;
                                          text-decoration: none;
                                          transition: all 0.2s ease;
                                          font-size: 14px;
                                          font-weight: 500;" onmouseover="this.style.backgroundColor='#1a1a1a'"
                                        onmouseout="this.style.backgroundColor='transparent'">
                                        <i class="fas fa-user" style="width: 20px; color: #ffffff;"></i>
                                        <span>My Profile</span>
                                    </a>

                                    <a href="/Axis/user/profile#orders" style="display: flex;
                                          align-items: center;
                                          gap: 12px;
                                          padding: 12px 20px;
                                          color: #ffffff;
                                          text-decoration: none;
                                          transition: all 0.2s ease;
                                          font-size: 14px;
                                          font-weight: 500;" onmouseover="this.style.backgroundColor='#1a1a1a'"
                                        onmouseout="this.style.backgroundColor='transparent'">
                                        <i class="fas fa-shopping-bag" style="width: 20px; color: #ffffff;"></i>
                                        <span>Orders</span>
                                    </a>

                                    <div style="height: 1px; background: #222222; margin: 8px 0;"></div>

                                    <a href="/Axis/auth/logout" style="display: flex;
                                          align-items: center;
                                          gap: 12px;
                                          padding: 12px 20px;
                                          color: #ff4444;
                                          text-decoration: none;
                                          transition: all 0.2s ease;
                                          font-size: 14px;
                                          font-weight: 500;" onmouseover="this.style.backgroundColor='#1a0000'"
                                        onmouseout="this.style.backgroundColor='transparent'">
                                        <i class="fas fa-sign-out-alt" style="width: 20px;"></i>
                                        <span>Logout</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="/Axis/auth/login" style="background: #ffffff;
                                                     color: #000000;
                                                     padding: 10px 20px;
                                                     border-radius: 25px;
                                                     text-decoration: none;
                                                     font-weight: 700;
                                                     font-size: 14px;
                                                     transition: all 0.3s ease;
                                                     text-transform: uppercase;
                                                     letter-spacing: 0.5px;
                                                     box-shadow: 0 2px 8px rgba(255, 255, 255, 0.2);"
                            onmouseover="this.style.backgroundColor='#e5e5e5'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(255, 255, 255, 0.3)'"
                            onmouseout="this.style.backgroundColor='#ffffff'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(255, 255, 255, 0.2)'">
                            Join Us
                        </a>
                    <?php endif; ?>





                    <!-- Mobile Menu Toggle -->
                    <button class="d-lg-none" style="background: transparent; 
                                                 border: none; 
                                                 color: #ffffff; 
                                                 font-size: 24px; 
                                                 cursor: pointer;">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Modal Scripts -->
    <script src="/Axis/assets/js/alert-modal.js"></script>
    <script src="/Axis/assets/js/confirm-modal.js"></script>
    <!-- Cart Dropdown Script -->
    <script src="/Axis/assets/js/ajax_cart.js"></script>
    <!-- Navigation Dropdown Script -->
    <script src="/Axis/assets/js/nav-dropdown.js"></script>

    <script>
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdownMenu');
            dropdown.style.display = dropdown.style.display === 'none' || dropdown.style.display === '' ? 'block' : 'none';
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function (event) {
            const dropdown = document.getElementById('profileDropdownMenu');
            const button = document.querySelector('.profile-dropdown-btn');

            if (dropdown && button && !dropdown.contains(event.target) && !button.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });
    </script>

    <?php
    // DEBUG PANEL - Shows on every page
    /*
    if (isset($_SESSION)) {
        echo '<div id="debug-panel" style="position: fixed; top: 10px; right: 10px; background: #000; color: #0f0; padding: 20px; border: 2px solid #0f0; border-radius: 8px; font-family: monospace; font-size: 12px; max-width: 400px; z-index: 99999; max-height: 80vh; overflow-y: auto;">';
        echo '<strong style="color: #fff; font-size: 14px;">🔍 SESSION DEBUG</strong><br><br>';
        echo '<strong>Session ID:</strong> ' . session_id() . '<br><br>';

        // Show login check status
        $debugLoggedIn = isset($_SESSION['logged_in'])
            && $_SESSION['logged_in'] === true
            && isset($_SESSION['user_id'])
            && !empty($_SESSION['user_id']);
        $statusColor = $debugLoggedIn ? '#0f0' : '#f00';
        echo '<strong>Login Status:</strong> <span style="color: ' . $statusColor . '; font-weight: bold;">'
            . ($debugLoggedIn ? 'LOGGED IN ✓' : 'NOT LOGGED IN ✗') . '</span><br>';
        echo '<strong>$_SESSION[\'logged_in\']:</strong> ' . (isset($_SESSION['logged_in']) ? ($_SESSION['logged_in'] ? 'true' : 'false') : 'not set') . '<br>';
        echo '<strong>$_SESSION[\'user_id\']:</strong> ' . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'not set') . '<br><br>';

        echo '<strong>Full Session Data:</strong><br>';
        echo '<pre style="margin: 10px 0; color: #0f0; font-size: 11px; white-space: pre-wrap;">' . print_r($_SESSION, true) . '</pre>';

        echo '<button onclick="this.parentElement.remove()" style="background: #0f0; color: #000; border: none; padding: 8px 16px; cursor: pointer; font-weight: bold; margin-top: 10px; border-radius: 4px;">Close Debug</button>';
        echo '</div>';
    }
    */
    ?>