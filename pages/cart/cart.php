<?php
/**
 * Cart Page (User-Side)
 * 
 * This view is rendered from CartController via:
 *   render('/cart/cart', compact('result'));
 * 
 * Expected $result structure - see comments above for full details
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/header.php';

?>

<!--
==============================
How to access $result (PHP)
==============================

This page expects `$result` to be an associative array (array in PHP) returned by CartServices::getCart($userId).

Common access patterns:

1) Read a top-level key
   $items = $result['items'] ?? [];
   $totals = $result['totals'] ?? [];

2) Read nested keys safely
   $itemsCount = (int) ($totals['items_count'] ?? 0);
   $subtotal   = (float) ($totals['subtotal'] ?? 0);

3) Read a list item in a foreach loop
   foreach ($items as $item) {
       $skuId       = (int) ($item['sku_id'] ?? 0);
       $productName = $item['product_name'] ?? '';
   }

4) If your controller passes a wrapper (example: ['success'=>true,'payload'=>[...]])
   then you must unwrap first:

   $payload = $result['payload'] ?? $result;
   $items   = $payload['items'] ?? [];
   $totals  = $payload['totals'] ?? [];

Notes:
- Use ?? to avoid “Undefined index” warnings.
- Use (int)/(float) casts when you expect numbers.
-->

<?php

// Extract cart data
// Controller may pass either the raw payload OR a wrapper like:
//   ['success' => true, 'data' => [...]]
//   ['success' => true, 'payload' => [...]]
$payload = $result['data'] ?? ($result['payload'] ?? $result);

$items = $payload['items'] ?? [];
$totals = $payload['totals'] ?? [];
$eligiblePromos = $payload['eligible_promos'] ?? [];
$eligibleCount = (int) ($payload['eligible_promos_count'] ?? 0);

// Totals
$itemsCount = (int) ($totals['items_count'] ?? 0);
$totalQuantity = (int) ($totals['total_quantity'] ?? 0);
$subtotal = (float) ($totals['subtotal'] ?? 0);
$currency = $totals['currency'] ?? 'MYR';
$canCheckoutAll = (bool) ($totals['can_checkout_all'] ?? false);
$hasOutOfStock = (bool) ($totals['has_out_of_stock_items'] ?? false);
$hasExceedsStock = (bool) ($totals['has_exceeds_stock_items'] ?? false);
?>

<style>
    body {
        background: #f5f5f5;
        font-family: 'Helvetica Neue', Arial, sans-serif;
    }

    .cart-item {
        background: #ffffff;
        border: 2px solid #e5e5e5;
        padding: 20px;
        display: flex;
        gap: 20px;
        align-items: flex-start;
        transition: all 0.2s ease;
    }

    .cart-item:hover {
        border-color: #cccccc;
    }

    .cart-item.out-of-stock {
        background: #fff5f5;
        border-color: #f44336;
    }

    .cart-item.exceeds-stock {
        background: #fffbf0;
        border-color: #ff9800;
    }

    .cart-item-image {
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, #f5f5f5 0%, #e5e5e5 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid #e5e5e5;
    }

    .cart-item-details {
        flex: 1;
        min-width: 0;
    }

    .cart-item-brand {
        font-size: 11px;
        color: #ff0000;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .cart-item-name {
        font-size: 16px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 4px;
        text-decoration: none;
    }

    .cart-item-name:hover {
        color: #ff0000;
    }

    .cart-item-variant {
        font-size: 13px;
        color: #757575;
        margin-bottom: 8px;
    }

    .cart-item-price {
        font-size: 16px;
        font-weight: 700;
        color: #000000;
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 0;
        border: 2px solid #e5e5e5;
    }

    .quantity-btn {
        width: 36px;
        height: 36px;
        background: #f5f5f5;
        border: none;
        cursor: pointer;
        font-size: 16px;
        font-weight: 700;
        color: #000000;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .quantity-btn:hover:not(:disabled) {
        background: #000000;
        color: #ffffff;
    }

    .quantity-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .quantity-input {
        width: 50px;
        height: 36px;
        border: none;
        border-left: 1px solid #e5e5e5;
        border-right: 1px solid #e5e5e5;
        text-align: center;
        font-size: 14px;
        font-weight: 700;
        color: #000000;
    }

    .quantity-input:focus {
        outline: none;
    }

    .remove-btn {
        background: none;
        border: none;
        color: #757575;
        cursor: pointer;
        font-size: 18px;
        padding: 8px;
        transition: all 0.2s ease;
    }

    .remove-btn:hover {
        color: #f44336;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-badge.out-of-stock {
        background: #ffebee;
        color: #f44336;
    }

    .status-badge.exceeds-stock {
        background: #fff3e0;
        color: #ff9800;
    }

    .status-badge.in-stock {
        background: #e8f5e9;
        color: #00a859;
    }

    .cart-summary {
        background: #ffffff;
        border: 2px solid #e5e5e5;
        padding: 30px;
        position: sticky;
        top: 100px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #e5e5e5;
    }

    .summary-row:last-child {
        border-bottom: none;
    }

    .summary-row.total {
        padding-top: 20px;
        border-top: 2px solid #000000;
        border-bottom: none;
    }

    .checkout-btn {
        width: 100%;
        background: #000000;
        color: #ffffff;
        border: none;
        padding: 18px 30px;
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: block;
        text-align: center;
    }

    .checkout-btn:hover:not(:disabled) {
        background: #ff0000;
        color: #ffffff;
    }

    .checkout-btn:disabled {
        background: #cccccc;
        cursor: not-allowed;
    }

    .secondary-btn {
        width: 100%;
        background: #ffffff;
        color: #000000;
        border: 2px solid #000000;
        padding: 18px 30px;
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: block;
        text-align: center;
    }

    .secondary-btn:hover {
        border-color: #ff0000;
        color: #ff0000;
    }

    .promo-banner {
        background: #fff5f0;
        border: 2px solid #ff0000;
        padding: 15px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .promo-banner i {
        color: #ff0000;
        font-size: 20px;
    }

    .empty-cart {
        text-align: center;
        padding: 80px 40px;
        background: #ffffff;
        border: 2px solid #e5e5e5;
    }

    /* Animations */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .js-continue-shopping:hover {
        color: #ff0000 !important;
    }

    .js-copy-promo:hover {
        color: #000000 !important;
    }

    .js-empty-cart-cta:hover {
        background: #ff0000 !important;
    }

    /* Loading States */
    .cart-item.is-loading {
        opacity: 0.6;
        pointer-events: none;
    }

    .cart-item.is-loading .quantity-control {
        position: relative;
    }

    .cart-item.is-loading .quantity-control::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 20px;
        height: 20px;
        margin: -10px 0 0 -10px;
        border: 2px solid #e5e5e5;
        border-top-color: #ff0000;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }

    .cart-summary.is-loading {
        opacity: 0.6;
        pointer-events: none;
    }

    /* Inline Error Message */
    .cart-item-error {
        background: #ffebee;
        color: #f44336;
        font-size: 12px;
        padding: 8px 12px;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .cart-item-error i {
        flex-shrink: 0;
    }

    /* Stock Changed Warning */
    .cart-item-stock-warning {
        background: #fff3e0;
        color: #ff9800;
        font-size: 12px;
        padding: 8px 12px;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
</style>


<div style="max-width: 1400px; margin: 0 auto; padding: 40px 20px;">

    <!-- Page Header -->
    <div style="margin-bottom: 30px;">
        <h1 style="font-size: 32px; 
                   font-weight: 900; 
                   color: #000000; 
                   margin: 0 0 10px 0;
                   text-transform: uppercase;
                   letter-spacing: 1px;">
            Shopping Cart
        </h1>
        <p id="cart-items-count-text"
            style="font-size: 14px; color: #757575; margin: 0; <?php echo $itemsCount > 0 ? '' : 'display:none;'; ?>">
            <?php echo $itemsCount; ?> item<?php echo $itemsCount !== 1 ? 's' : ''; ?> in your cart
        </p>
    </div>

    <div id="cart-body">
        <?php if ($itemsCount === 0): ?>
            <!-- Empty Cart -->
            <div class="empty-cart">
                <i class="fas fa-shopping-cart" style="font-size: 80px; color: #e5e5e5; margin-bottom: 30px;"></i>
                <h2 style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 15px;">
                    Your cart is empty
                </h2>
                <p style="font-size: 14px; color: #757575; margin-bottom: 30px;">
                    Looks like you haven't added any items to your cart yet.
                </p>
                <a href="/Axis/products" style="background: #000000; 
                      color: #ffffff; 
                      border: none; 
                      padding: 16px 40px; 
                      font-size: 14px; 
                      font-weight: 700; 
                      text-transform: uppercase; 
                      letter-spacing: 1px; 
                      cursor: pointer;
                      text-decoration: none;
                      display: inline-block;
                      transition: all 0.3s ease;" onmouseover="this.style.background='#ff0000'"
                    onmouseout="this.style.background='#000000'">
                    <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Continue Shopping
                </a>
            </div>
        <?php else: ?>
            <!-- Cart Content -->
            <div style="display: grid; grid-template-columns: 1fr 380px; gap: 30px; align-items: start;">

                <!-- Cart Items -->
                <div style="display: flex; flex-direction: column; gap: 15px;">

                    <!-- Warning Banner if issues exist -->
                    <?php if ($hasOutOfStock || $hasExceedsStock): ?>
                        <div style="background: #fff3e0; 
                                border: 2px solid #ff9800; 
                                padding: 15px 20px; 
                                display: flex; 
                                align-items: center; 
                                gap: 12px;
                                margin-bottom: 10px;">
                            <i class="fas fa-exclamation-triangle" style="color: #ff9800; font-size: 20px;"></i>
                            <div>
                                <strong style="color: #000000;">Some items require attention</strong>
                                <p style="margin: 4px 0 0 0; font-size: 13px; color: #757575;">
                                    Please review items marked below before checkout.
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($items as $index => $item):
                        $skuId = (int) ($item['sku_id'] ?? 0);
                        $productId = (int) ($item['product_id'] ?? 0);
                        $productName = $item['product_name'] ?? '';
                        $brandName = $item['brand_name'] ?? '';
                        $variantName = $item['variant_name'] ?? '';
                        $unitPrice = (float) ($item['unit_price'] ?? 0);
                        $cartQty = (int) ($item['cart_quantity'] ?? 0);
                        $stockQty = (int) ($item['stock_quantity'] ?? 0);
                        $lineSubtotal = (float) ($item['subtotal'] ?? 0);
                        $outOfStock = (bool) ($item['out_of_stock'] ?? false);
                        $exceedsStock = (bool) ($item['exceeds_stock'] ?? false);
                        $available = (bool) ($item['available'] ?? true);
                        $canCheckout = (bool) ($item['can_checkout_item'] ?? true);

                        // Determine item status class
                        $itemClass = 'cart-item animate-fade-in';
                        if ($outOfStock) {
                            $itemClass .= ' out-of-stock';
                        } elseif ($exceedsStock) {
                            $itemClass .= ' exceeds-stock';
                        }
                        $animationDelay = min($index * 0.05, 0.5);
                        ?>
                        <div class="<?php echo $itemClass; ?>" data-sku-id="<?php echo $skuId; ?>" style="animation-delay: <?= $animationDelay ?>s; opacity: 0;">
                            <!-- Product Image -->
                            <div class="cart-item-image">
                                <?php 
                                $primaryImageId = $item['primary_image_id'] ?? null;
                                $imageUrl = $primaryImageId ? "/Axis/product/image?id={$primaryImageId}" : "/Axis/assets/images/Axis_Default_Img.png";
                                ?>
                                <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($productName); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>

                            <!-- Product Details -->
                            <div class="cart-item-details">
                                <?php if ($brandName): ?>
                                    <div class="cart-item-brand"><?php echo htmlspecialchars($brandName); ?></div>
                                <?php endif; ?>

                                <a href="/Axis/product/detail?product_id=<?php echo $productId; ?>" class="cart-item-name">
                                    <?php echo htmlspecialchars($productName); ?>
                                </a>

                                <?php if ($variantName): ?>
                                    <div class="cart-item-variant"><?php echo htmlspecialchars($variantName); ?></div>
                                <?php endif; ?>

                                <div class="cart-item-price">RM <?php echo number_format($unitPrice, 2); ?></div>

                                <!-- Status Badge -->
                                <?php if ($outOfStock): ?>
                                    <span class="status-badge out-of-stock" style="margin-top: 8px;">
                                        <i class="fas fa-times-circle"></i> Out of Stock
                                    </span>
                                <?php elseif ($exceedsStock): ?>
                                    <span class="status-badge exceeds-stock" style="margin-top: 8px;">
                                        <i class="fas fa-exclamation-triangle"></i> Only <?php echo $stockQty; ?> available
                                    </span>
                                <?php elseif ($stockQty <= 5): ?>
                                    <span class="status-badge" style="margin-top: 8px; background: #fff3e0; color: #ff9800;">
                                        <i class="fas fa-info-circle"></i> Only <?php echo $stockQty; ?> left
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Quantity & Actions -->
                            <div
                                style="display: flex; flex-direction: column; align-items: flex-end; gap: 15px; min-width: 180px;">
                                <!-- Quantity Controls -->
                                <div class="quantity-control">
                                    <button type="button" class="quantity-btn js-qty-btn" data-sku-id="<?php echo $skuId; ?>"
                                        data-delta="-1" <?php echo ($cartQty <= 1 || $outOfStock) ? 'disabled' : ''; ?>>
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="text" class="quantity-input js-qty-input" id="qty-<?php echo $skuId; ?>"
                                        value="<?php echo $cartQty; ?>" inputmode="numeric" autocomplete="off"
                                        data-sku-id="<?php echo $skuId; ?>" data-stock="<?php echo $stockQty; ?>"
                                        data-original-qty="<?php echo $cartQty; ?>"
                                               <?php echo $outOfStock ? 'disabled' : ''; ?>>
                                        <button type="button"
                                                class="quantity-btn js-qty-btn"
                                                data-sku-id="<?php echo $skuId; ?>"
                                                data-delta="1"
                                                <?php echo ($cartQty >= $stockQty || $outOfStock) ? 'disabled' : ''; ?>>
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>

                                    <!-- Line Subtotal -->
                                    <div style="font-size: 18px; font-weight: 800; color: #000000;">
                                        RM <?php echo number_format($lineSubtotal, 2); ?>
                                    </div>

                                    <!-- Remove Button -->
                                    <button type="button"
                                            class="remove-btn js-remove-item"
                                            data-sku-id="<?php echo $skuId; ?>"
                                            title="Remove item">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                    <?php endforeach; ?>

                </div>

                <!-- Order Summary -->
                <div class="cart-summary">
                    <h2 style="font-size: 18px; 
                           font-weight: 700; 
                           color: #000000; 
                           margin: 0 0 20px 0;
                           text-transform: uppercase;
                           letter-spacing: 0.5px;">
                        Order Summary
                    </h2>

                    <div class="summary-row">
                        <span style="color: #757575;">Items (<?php echo $totalQuantity; ?>)</span>
                        <span style="font-weight: 600; color: #000000;">RM <?php echo number_format($subtotal, 2); ?></span>
                    </div>

                    <?php
                    $shippingFee = ($subtotal >= 500) ? 0 : 25;
                    $grandTotal = $subtotal + $shippingFee;
                    ?>
                    <div class="summary-row">
                        <div>
                            <span style="color: #757575;">Shipping</span>
                            <?php if ($shippingFee > 0): ?>
                                    <div style="font-size: 11px; color: #757575; margin-top: 2px;">
                                        <i class="fas fa-info-circle"></i> Free shipping on orders RM500+
                                    </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($shippingFee === 0): ?>
                                <span style="font-weight: 600; color: #00a859;">FREE</span>
                        <?php else: ?>
                                <span style="font-weight: 600; color: #000000;">RM <?php echo number_format($shippingFee, 2); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="summary-row total">
                        <span style="font-size: 16px; font-weight: 700; color: #000000;">Total</span>
                        <span style="font-size: 24px; font-weight: 800; color: #000000;">
                            RM <?php echo number_format($grandTotal, 2); ?>
                        </span>
                    </div>

                    <!-- Checkout Button -->
                    <div style="margin-top: 25px;">
                        <a href="/Axis/products" class="secondary-btn" style="margin-bottom: 12px;">
                            <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> CONTINUE SHOPPING
                        </a>

                        <?php if ($canCheckoutAll): ?>
                                <a href="/Axis/cart/checkout" class="checkout-btn">
                                    <i class="fas fa-lock" style="margin-right: 8px;"></i> Proceed to Checkout
                                </a>
                        <?php else: ?>
                                <button class="checkout-btn" disabled>
                                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i>
                                    <?php if ($hasOutOfStock): ?>
                                            Remove Out of Stock Items
                                    <?php elseif ($hasExceedsStock): ?>
                                            Adjust Quantities First
                                    <?php else: ?>
                                            Cannot Checkout
                                    <?php endif; ?>
                                </button>
                                <p style="font-size: 12px; color: #f44336; margin-top: 10px; text-align: center;">
                                    Please resolve cart issues before checkout
                                </p>
                        <?php endif; ?>
                    </div>

                    <!-- Promo Code Section -->
                    <?php if ($eligibleCount > 0): ?>
                            <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #e5e5e5;">
                                <div style="font-size: 12px; 
                                    font-weight: 700; 
                                    text-transform: uppercase; 
                                    letter-spacing: 0.5px; 
                                    color: #757575;
                                    margin-bottom: 12px;">
                                    Available Promo Codes
                                </div>
                                <?php foreach (array_slice($eligiblePromos, 0, 5) as $promo):
                                    $promoCode = $promo['Code'] ?? '';
                                    $promoName = $promo['PromoName'] ?? '';
                                    $discountRate = (float) ($promo['DiscountRate'] ?? 0);
                                    $discountPercent = round($discountRate * 100);
                                    ?>
                                        <div style="background: #f5f5f5; 
                                        padding: 10px 12px; 
                                        margin-bottom: 8px;
                                        display: flex;
                                        justify-content: space-between;
                                        align-items: center;">
                                            <div>
                                                <span style="font-weight: 700; color: #ff0000; font-size: 13px;">
                                                    <?php echo htmlspecialchars($promoCode); ?>
                                                </span>
                                                <span style="font-size: 12px; color: #757575; margin-left: 8px;">
                                                    <?php echo $discountPercent; ?>% off
                                                </span>
                                            </div>
                                            <button type="button"
                                                    class="js-copy-promo"
                                                    data-code="<?php echo htmlspecialchars($promoCode); ?>"
                                                    style="background: none;
                                               border: none;
                                               color: #757575;
                                               cursor: pointer;
                                               font-size: 12px;"
                                                    onmouseover="this.style.color='#000000'"
                                                    onmouseout="this.style.color='#757575'">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                <?php endforeach; ?>
                            </div>
                    <?php endif; ?>

                    <!-- Security Note -->
                    <div style="margin-top: 25px; 
                            padding-top: 20px; 
                            border-top: 1px solid #e5e5e5;
                            text-align: center;">
                        <i class="fas fa-shield-alt" style="color: #00a859; margin-right: 6px;"></i>
                        <span style="font-size: 12px; color: #757575;">Secure checkout</span>
                    </div>
                </div>
            </div>
    <?php endif; ?>
    </div>
</div>

<!-- Alert Modal -->
<script src="/Axis/assets/js/alert-modal.js"></script>
<!-- Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<script>
    // jQuery-only cart interactions with AJAX UI refresh.
    // NOTE: This page assumes jQuery is already loaded (typically via header.php).

    $(function () {
        console.log('Cart page JS loaded. jQuery version =', $.fn && $.fn.jquery ? $.fn.jquery : 'unknown');
        var isRefreshing = false;
        var lastSuccessModalAt = 0;

        // Listen for changes from header cart dropdown
        window.addEventListener('cart:dropdown-changed', function (e) {
            console.log('Cart page received dropdown change event:', e.detail);
            // Refresh cart UI without page reload
            if (!isRefreshing) {
                refreshCartUI();
            }
        });

        // Debounce timers per SKU
        var debounceTimers = {};
        var DEBOUNCE_DELAY = 400; // ms

        // Pending requests per SKU (to show loading state)
        var pendingRequests = {};

        function showSuccessModal(message) {
            var now = Date.now();
            // Prevent spamming modals when user clicks +/- quickly
            if (now - lastSuccessModalAt < 1200) return;
            lastSuccessModalAt = now;
            showAlertModal('Success', message, null, { type: 'success' });
        }
        var moneyFmt = new Intl.NumberFormat('en-MY', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

        // ---------- Loading State Helpers ----------
        function setItemLoading(skuId, isLoading) {
            var $item = $('.cart-item[data-sku-id="' + skuId + '"]');
            if ($item.length) {
                $item.toggleClass('is-loading', isLoading);
                $item.find('.js-qty-btn, .js-qty-input, .js-remove-item').prop('disabled', isLoading);
            }
        }

        function setSummaryLoading(isLoading) {
            // Disabled - only show loading state on cart items, not summary
        }

        // ---------- Inline Error Helpers ----------
        function showItemError(skuId, message) {
            clearItemError(skuId);
            var $item = $('.cart-item[data-sku-id="' + skuId + '"]');
            if ($item.length) {
                var errorHtml = '<div class="cart-item-error js-item-error" data-sku-id="' + skuId + '">' +
                    '<i class="fas fa-exclamation-circle"></i> ' + esc(message) +
                    '</div>';
                $item.find('.cart-item-details').append(errorHtml);
            }
        }

        function showItemStockWarning(skuId, message) {
            clearItemError(skuId);
            var $item = $('.cart-item[data-sku-id="' + skuId + '"]');
            if ($item.length) {
                var warningHtml = '<div class="cart-item-stock-warning js-item-error" data-sku-id="' + skuId + '">' +
                    '<i class="fas fa-exclamation-triangle"></i> ' + esc(message) +
                    '</div>';
                $item.find('.cart-item-details').append(warningHtml);
            }
        }

        function clearItemError(skuId) {
            $('.js-item-error[data-sku-id="' + skuId + '"]').remove();
        }

        function clearAllItemErrors() {
            $('.js-item-error').remove();
        }

        // ---------- Debounce Helper ----------
        function debounceUpdate(skuId, quantity) {
            // Clear existing timer for this SKU
            if (debounceTimers[skuId]) {
                clearTimeout(debounceTimers[skuId]);
            }

            // Set loading state immediately for visual feedback
            setItemLoading(skuId, true);
            clearItemError(skuId);

            // Debounce the actual request
            debounceTimers[skuId] = setTimeout(function () {
                delete debounceTimers[skuId];
                sendUpdateRequest(skuId, quantity);
            }, DEBOUNCE_DELAY);
        }

        // +/- buttons (immediate send, no debounce needed for clicks)
        $(document).on('click', '.js-qty-btn', function () {
            var $btn = $(this);
            var skuId = parseInt($btn.data('sku-id'), 10) || 0;
            var delta = parseInt($btn.data('delta'), 10) || 0;
            if (!skuId || !delta) return;

            var $input = $('#qty-' + skuId);
            if ($input.length === 0 || $input.prop('disabled')) return;

            var currentQty = parseInt($input.val(), 10) || 1;
            var maxStock = parseInt($input.data('stock'), 10) || 99;

            var newQty = currentQty + delta;
            if (newQty < 1) newQty = 1;
            if (newQty > maxStock) newQty = maxStock;
            if (newQty === currentQty) return;

            $input.val(newQty);
            
            // Use debounce for rapid clicking
            debounceUpdate(skuId, newQty);
        });

        // Quantity manual edit - only update on blur or Enter, not on every keystroke
        // This allows typing multi-digit numbers (e.g., changing 10 to 20)
        $(document).on('keydown', '.js-qty-input', function (e) {
            // On Enter key, trigger blur to save
            if (e.keyCode === 13 || e.key === 'Enter') {
                e.preventDefault();
                $(this).blur();
            }
        });

        // On blur, normalize and send final value
        $(document).on('blur', '.js-qty-input', function () {
            var $input = $(this);
            var skuId = parseInt($input.data('sku-id'), 10) || 0;
            if (!skuId || $input.prop('disabled')) return;

            var raw = String($input.val() || '').replace(/[^0-9]/g, '');
            var newQty = raw === '' ? 1 : parseInt(raw, 10);
            var maxStock = parseInt($input.data('stock'), 10) || 99;
            var originalQty = parseInt($input.data('original-qty'), 10) || newQty;

            if (newQty < 1) newQty = 1;
            if (newQty > maxStock) newQty = maxStock;

            $input.val(newQty);
            
            // Only send update if quantity actually changed
            if (newQty !== originalQty) {
                // Cancel any pending debounce and send immediately
                if (debounceTimers[skuId]) {
                    clearTimeout(debounceTimers[skuId]);
                    delete debounceTimers[skuId];
                }
                sendUpdateRequest(skuId, newQty);
                // Update original-qty after sending
                $input.data('original-qty', newQty);
            }
        });

        // Remove item
        $(document).on('click', '.js-remove-item', function () {
            var skuId = parseInt($(this).data('sku-id'), 10) || 0;
            if (!skuId) return;
            // Use custom Confirm Modal (no browser confirm)
            showConfirmModal(
                'Remove Item',
                'Remove this item from your cart?',
                {
                    isDanger: true,
                    confirmText: 'Remove',
                    cancelText: 'Cancel',
                    onConfirm: function () {
                        setItemLoading(skuId, true);
                        setSummaryLoading(true);
                        
                        $.ajax({
                            url: '/Axis/cart/api/delete',
                            method: 'POST',
                            data: JSON.stringify({ sku_id: skuId }),
                            contentType: 'application/json; charset=utf-8',
                            dataType: 'json',
                            timeout: 15000,
                        })
                            .done(function (resp) {
                                if (resp && resp.success) {
                                    showSuccessModal('Item removed from your cart.');
                                    // Notify header dropdown to refresh
                                    window.dispatchEvent(new CustomEvent('cart:updated', { detail: { action: 'delete', sku_id: skuId } }));
                                    refreshCartUI();
                                } else {
                                    var msg = (resp && resp.message) || 'Failed to remove item.';
                                    setItemLoading(skuId, false);
                                    setSummaryLoading(false);
                                    showItemError(skuId, msg);
                                }
                            })
                            .fail(function (xhr) {
                                var msg = 'Failed to remove item.';
                                try {
                                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                                        msg = xhr.responseJSON.message;
                                    }
                                } catch (e) {}
                                console.log('AJAX failed. status=', xhr && xhr.status, 'responseText=', xhr && xhr.responseText);
                                setItemLoading(skuId, false);
                                setSummaryLoading(false);
                                showItemError(skuId, msg);
                            });
                    },
                    onCancel: function () {
                        // user cancelled
                    },
                }
            );
            return;
        });

        // Copy promo code
        $(document).on('click', '.js-copy-promo', function () {
            var code = String($(this).data('code') || '');
            if (!code) return;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard
                    .writeText(code)
                    .then(function () {
                        showAlertModal('Copied!', 'Promo code "' + code + '" copied to clipboard.', null, { type: 'success' });
                    })
                    .catch(function () {
                        showAlertModal('Info', 'Promo code: ' + code, null, { type: 'info' });
                    });
            } else {
                showAlertModal('Info', 'Promo code: ' + code, null, { type: 'info' });
            }
        });

        function sendUpdateRequest(skuId, quantity) {
            // Track pending request
            pendingRequests[skuId] = true;
            setItemLoading(skuId, true);
            setSummaryLoading(true);
            clearItemError(skuId);

            $.ajax({
                url: '/Axis/cart/api/update',
                method: 'POST',
                data: JSON.stringify({ sku_id: skuId, quantity: quantity }),
                contentType: 'application/json; charset=utf-8',
                dataType: 'json',
                timeout: 15000,
            })
                .done(function (resp) {
                    delete pendingRequests[skuId];

                    if (resp && resp.success) {
                        var data = resp.data || resp.payload || {};
                        
                        // Check if stock changed (server returns updated stock info)
                        if (data.stock_quantity !== undefined) {
                            var newStock = parseInt(data.stock_quantity, 10) || 0;
                            var $input = $('#qty-' + skuId);
                            var oldStock = parseInt($input.data('stock'), 10) || 0;
                            
                            // Stock changed - update UI and show warning
                            if (newStock !== oldStock && newStock > 0) {
                                $input.data('stock', newStock);
                                showItemStockWarning(skuId, 'Stock updated: ' + newStock + ' available');
                            } else if (newStock === 0) {
                                showItemStockWarning(skuId, 'This item is now out of stock');
                            }
                        }

                        // Refresh the full cart UI
                        // Notify header dropdown to refresh
                        window.dispatchEvent(new CustomEvent('cart:updated', { detail: { action: 'update', sku_id: skuId, quantity: quantity } }));
                        refreshCartUI();
                    } else {
                        var msg = (resp && resp.message) || 'Failed to update cart.';
                        setItemLoading(skuId, false);
                        setSummaryLoading(false);
                        
                        // Check for stock-related errors
                        if (msg.toLowerCase().includes('stock') || msg.toLowerCase().includes('available')) {
                            showItemStockWarning(skuId, msg);
                        } else {
                            showItemError(skuId, msg);
                        }
                    }
                })
                .fail(function (xhr) {
                    delete pendingRequests[skuId];
                    
                    var msg = 'Failed to update cart.';
                    try {
                        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                    } catch (e) {}
                    console.log('AJAX failed. status=', xhr && xhr.status, 'responseText=', xhr && xhr.responseText);
                    
                    setItemLoading(skuId, false);
                    setSummaryLoading(false);
                    showItemError(skuId, msg);
                });
        }

        function refreshCartUI() {
            if (isRefreshing) return;
            isRefreshing = true;

            // Set summary loading (items already have loading state from individual actions)
            setSummaryLoading(true);

            console.log('Refreshing cart UI via GET /Axis/cart/api');
            $.ajax({
                url: '/Axis/cart/api',
                method: 'GET',
                dataType: 'json',
                timeout: 15000,
            })
                .done(function (resp) {
                    var data = null;
                    if (resp && resp.success) {
                        // Support both response shapes:
                        // { success:true, data:{...} } OR { success:true, payload:{...} }
                        data = resp.data || resp.payload || null;
                    }

                    if (!data) {
                        var msg = (resp && resp.message) || 'Failed to refresh cart.';
                        console.log('Cart refresh failed. Raw response =', resp);
                        setSummaryLoading(false);
                        showAlertModal('Error', msg, null, { type: 'error' });
                        return;
                    }

                    console.log('Cart API response totals =', data && data.totals ? data.totals : null);

                    // Clear all pending states and errors (fresh render clears them anyway)
                    clearAllItemErrors();
                    pendingRequests = {};

                    // Update header text
                    var itemsCount = parseInt((data.totals && data.totals.items_count) || 0, 10) || 0;
                    var $countText = $('#cart-items-count-text');
                    if ($countText.length) {
                        if (itemsCount > 0) {
                            $countText
                                .text(itemsCount + ' item' + (itemsCount !== 1 ? 's' : '') + ' in your cart')
                                .show();
                        } else {
                            $countText.hide();
                        }
                    }

                    // Re-render cart body
                    $('#cart-body').html(renderCartBody(data));
                })
                .fail(function (xhr) {
                    var msg = 'Failed to refresh cart.';
                    try {
                        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                    } catch (e) {}
                    console.log('Cart refresh AJAX failed. status=', xhr && xhr.status, 'responseText=', xhr && xhr.responseText);
                    showAlertModal('Error', msg, null, { type: 'error' });
                })
                .always(function () {
                    isRefreshing = false;
                    setSummaryLoading(false);
                });
        }

        function esc(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function fmtMoney(n) {
            return moneyFmt.format(Number(n || 0));
        }

        function renderEmptyCart() {
            return (
                '<div class="empty-cart">' +
                '  <i class="fas fa-shopping-cart" style="font-size: 80px; color: #e5e5e5; margin-bottom: 30px;"></i>' +
                '  <h2 style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 15px;">Your cart is empty</h2>' +
                '  <p style="font-size: 14px; color: #757575; margin-bottom: 30px;">Looks like you have not added any items to your cart yet.</p>' +
                '  <a href="/Axis/products" class="js-empty-cart-cta" style="background: #000000; color: #ffffff; border: none; padding: 16px 40px; font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; text-decoration: none; display: inline-block; transition: all 0.3s ease;">' +
                '    <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Continue Shopping' +
                '  </a>' +
                '</div>'
            );
        }

        function renderCartItem(item) {
            var skuId = parseInt(item.sku_id, 10) || 0;
            var productId = parseInt(item.product_id, 10) || 0;
            var productName = esc(item.product_name || '');
            var brandName = esc(item.brand_name || '');
            var variantName = esc(item.variant_name || '');
            var unitPrice = Number(item.unit_price || 0);
            var cartQty = parseInt(item.cart_quantity, 10) || 0;
            var stockQty = parseInt(item.stock_quantity, 10) || 0;
            var lineSubtotal = Number(item.subtotal || (cartQty * unitPrice));
            var outOfStock = !!item.out_of_stock;
            var exceedsStock = !!item.exceeds_stock;
            var primaryImageId = item.primary_image_id || null;

            var itemClass = 'cart-item';
            if (outOfStock) itemClass += ' out-of-stock';
            else if (exceedsStock) itemClass += ' exceeds-stock';

            var minusDisabled = cartQty <= 1 || outOfStock ? 'disabled' : '';
            var plusDisabled = cartQty >= stockQty || outOfStock ? 'disabled' : '';
            var inputDisabled = outOfStock ? 'disabled' : '';

            var statusHtml = '';
            if (outOfStock) {
                statusHtml =
                    '<span class="status-badge out-of-stock" style="margin-top: 8px;">' +
                    '  <i class="fas fa-times-circle"></i> Out of Stock' +
                    '</span>';
            } else if (exceedsStock) {
                statusHtml =
                    '<span class="status-badge exceeds-stock" style="margin-top: 8px;">' +
                    '  <i class="fas fa-exclamation-triangle"></i> Only ' +
                    esc(stockQty) +
                    ' available' +
                    '</span>';
            } else if (stockQty <= 5) {
                statusHtml =
                    '<span class="status-badge" style="margin-top: 8px; background: #fff3e0; color: #ff9800;">' +
                    '  <i class="fas fa-info-circle"></i> Only ' +
                    esc(stockQty) +
                    ' left' +
                    '</span>';
            }

            // Build image HTML - use actual product image or fallback to placeholder
            var imageHtml = '';
            if (primaryImageId) {
                imageHtml = '<img src="/Axis/product/image?id=' + esc(primaryImageId) + '" alt="' + productName + '" style="width: 100%; height: 100%; object-fit: cover;">';
            } else {
                imageHtml = '<i class="fas fa-box" style="font-size: 32px; color: #cccccc;"></i>';
            }

            return (
                '<div class="' +
                itemClass +
                '" data-sku-id="' +
                esc(skuId) +
                '">' +
                '  <div class="cart-item-image">' + imageHtml + '</div>' +
                '  <div class="cart-item-details">' +
                (brandName ? '    <div class="cart-item-brand">' + brandName + '</div>' : '') +
                '    <a href="/Axis/product/detail?product_id=' +
                esc(productId) +
                '" class="cart-item-name">' +
                productName +
                '</a>' +
                (variantName ? '    <div class="cart-item-variant">' + variantName + '</div>' : '') +
                '    <div class="cart-item-price">RM ' +
                fmtMoney(unitPrice) +
                '</div>' +
                statusHtml +
                '  </div>' +
                '  <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 15px; min-width: 180px;">' +
                '    <div class="quantity-control">' +
                '      <button type="button" class="quantity-btn js-qty-btn" data-sku-id="' +
                esc(skuId) +
                '" data-delta="-1" ' +
                minusDisabled +
                '><i class="fas fa-minus"></i></button>' +
                '      <input type="text" class="quantity-input js-qty-input" id="qty-' +
                esc(skuId) +
                '" value="' +
                esc(cartQty) +
                '" inputmode="numeric" autocomplete="off" data-sku-id="' +
                esc(skuId) +
                '" data-stock="' +
                esc(stockQty) +
                '" data-original-qty="' +
                esc(cartQty) +
                '" ' +
                inputDisabled +
                '>' +
                '      <button type="button" class="quantity-btn js-qty-btn" data-sku-id="' +
                esc(skuId) +
                '" data-delta="1" ' +
                plusDisabled +
                '><i class="fas fa-plus"></i></button>' +
                '    </div>' +
                '    <div style="font-size: 18px; font-weight: 800; color: #000000;">RM ' +
                fmtMoney(lineSubtotal) +
                '</div>' +
                '    <button type="button" class="remove-btn js-remove-item" data-sku-id="' +
                esc(skuId) +
                '" title="Remove item"><i class="fas fa-trash-alt"></i></button>' +
                '  </div>' +
                '</div>'
            );
        }

        function renderPromos(promos, eligibleCount) {
            if (!eligibleCount || !Array.isArray(promos) || promos.length === 0) return '';

            var html =
                '<div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #e5e5e5;">' +
                '  <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #757575; margin-bottom: 12px;">Available Promo Codes</div>';

            var slice = promos.slice(0, 5);
            for (var i = 0; i < slice.length; i++) {
                var p = slice[i] || {};
                var code = esc(p.Code || '');
                var rate = Number(p.DiscountRate || 0);
                var percent = Math.round(rate * 100);

                html +=
                    '<div style="background: #f5f5f5; padding: 10px 12px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">' +
                    '  <div>' +
                    '    <span style="font-weight: 700; color: #ff0000; font-size: 13px;">' +
                    code +
                    '</span>' +
                    '    <span style="font-size: 12px; color: #757575; margin-left: 8px;">' +
                    esc(percent) +
                    '% off</span>' +
                    '  </div>' +
                    '  <button type="button" class="js-copy-promo" data-code="' +
                    code +
                    '" style="background: none; border: none; color: #757575; cursor: pointer; font-size: 12px;">' +
                    '    <i class="fas fa-copy"></i>' +
                    '  </button>' +
                    '</div>';
            }

            html += '</div>';
            return html;
        }

        function renderCartBody(data) {
            var totals = data.totals || {};
            var items = Array.isArray(data.items) ? data.items : [];
            var promos = Array.isArray(data.eligible_promos) ? data.eligible_promos : [];

            var itemsCount = parseInt(totals.items_count || 0, 10) || 0;
            if (itemsCount === 0) {
                return renderEmptyCart();
            }

            var totalQuantity = parseInt(totals.total_quantity || 0, 10) || 0;
            var subtotal = Number(totals.subtotal || 0);
            var canCheckoutAll = !!totals.can_checkout_all;
            var hasOutOfStock = !!totals.has_out_of_stock_items;
            var hasExceedsStock = !!totals.has_exceeds_stock_items;
            var eligibleCount = parseInt(data.eligible_promos_count || 0, 10) || 0;

            var warningHtml = '';
            if (hasOutOfStock || hasExceedsStock) {
                warningHtml =
                    '<div style="background: #fff3e0; border: 2px solid #ff9800; padding: 15px 20px; display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">' +
                    '  <i class="fas fa-exclamation-triangle" style="color: #ff9800; font-size: 20px;"></i>' +
                    '  <div>' +
                    '    <strong style="color: #000000;">Some items require attention</strong>' +
                    '    <p style="margin: 4px 0 0 0; font-size: 13px; color: #757575;">Please review items marked below before checkout.</p>' +
                    '  </div>' +
                    '</div>';
            }

            var itemsHtml = warningHtml;
            for (var i = 0; i < items.length; i++) {
                itemsHtml += renderCartItem(items[i]);
            }

            // Removed bottom continue shopping link

            var checkoutHtml = '';
            if (canCheckoutAll) {
                checkoutHtml =
                    '<a href="/Axis/cart/checkout" class="checkout-btn">' +
                    '  <i class="fas fa-lock" style="margin-right: 8px;"></i> Proceed to Checkout' +
                    '</a>';
            } else {
                var label = 'Cannot Checkout';
                if (hasOutOfStock) label = 'Remove Out of Stock Items';
                else if (hasExceedsStock) label = 'Adjust Quantities First';

                checkoutHtml =
                    '<button class="checkout-btn" disabled>' +
                    '  <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> ' +
                    esc(label) +
                    '</button>' +
                    '<p style="font-size: 12px; color: #f44336; margin-top: 10px; text-align: center;">Please resolve cart issues before checkout</p>';
            }

            var promoHtml = renderPromos(promos, eligibleCount);

            var summaryHtml =
                '<div class="cart-summary">' +
                '  <h2 style="font-size: 18px; font-weight: 700; color: #000000; margin: 0 0 20px 0; text-transform: uppercase; letter-spacing: 0.5px;">Order Summary</h2>' +
                '  <div class="summary-row">' +
                '    <span style="color: #757575;">Items (' +
                esc(totalQuantity) +
                ')</span>' +
                '    <span style="font-weight: 600; color: #000000;">RM ' +
                fmtMoney(subtotal) +
                '</span>' +
                '  </div>' +
                (function() {
                    var shippingFee = subtotal >= 500 ? 0 : 25;
                    var grandTotal = subtotal + shippingFee;
                    var shippingHtml = '  <div class="summary-row">' +
                        '    <div>' +
                        '      <span style="color: #757575;">Shipping</span>';
                    
                    if (shippingFee > 0) {
                        shippingHtml += '      <div style="font-size: 11px; color: #757575; margin-top: 2px;">' +
                            '        <i class="fas fa-info-circle"></i> Free shipping on orders RM500+' +
                            '      </div>';
                    }
                    
                    shippingHtml += '    </div>';
                    
                    if (shippingFee === 0) {
                        shippingHtml += '    <span style="font-weight: 600; color: #00a859;">FREE</span>';
                    } else {
                        shippingHtml += '    <span style="font-weight: 600; color: #000000;">RM ' + fmtMoney(shippingFee) + '</span>';
                    }
                    shippingHtml += '  </div>';
                    
                    shippingHtml += '  <div class="summary-row total">' +
                        '    <span style="font-size: 16px; font-weight: 700; color: #000000;">Total</span>' +
                        '    <span style="font-size: 24px; font-weight: 800; color: #000000;">RM ' + fmtMoney(grandTotal) + '</span>' +
                        '  </div>';
                    
                    return shippingHtml;
                })() +
                '  <div style="margin-top: 25px;">' +
                '    <a href="/Axis/products" class="secondary-btn" style="margin-bottom: 12px;">' +
                '      <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> CONTINUE SHOPPING' +
                '    </a>' +
                checkoutHtml +
                '  </div>' +
                promoHtml +
                '  <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #e5e5e5; text-align: center;">' +
                '    <i class="fas fa-shield-alt" style="color: #00a859; margin-right: 6px;"></i>' +
                '    <span style="font-size: 12px; color: #757575;">Secure checkout</span>' +
                '  </div>' +
                '</div>';

            return (
                '<div style="display: grid; grid-template-columns: 1fr 380px; gap: 30px; align-items: start;">' +
                '  <div style="display: flex; flex-direction: column; gap: 15px;">' +
                itemsHtml +
                '  </div>' +
                '  ' +
                summaryHtml +
                '</div>'
            );
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>