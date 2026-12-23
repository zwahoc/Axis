<?php
/**
 * Payment Success Page (payment-success.php)
 * 
 * Rendered from OrderController::paymentSuccess via:
 *   render("payment/payment-success", compact('result'));
 * 
 * Shows order confirmation with:
 * - Success message
 * - Order summary (items, pricing)
 * - Delivery address
 * - Payment method (card details if available)
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/header.php';

// Extract data from result
$isSuccess = $result['success'] ?? false;
$payload = $result['data'] ?? [];

$order = $payload['order'] ?? [];
$address = $payload['address'] ?? [];
$items = $payload['items'] ?? [];
$payment = $payload['payment'] ?? [];

// Order fields
$orderId = $order['order_id'] ?? null;
$payRefNo = $order['pay_ref_no'] ?? 'N/A';
$statusCode = $order['status_code'] ?? '';
$statusLabel = $order['status_label'] ?? 'Unknown';
$orderDate = $order['order_date'] ?? null;
$beforePrice = (float) ($order['before_price'] ?? 0);
$discountAmount = (float) ($order['discount_amount'] ?? 0);
$deliveryCharge = (float) ($order['delivery_charge'] ?? 0);
$finalPrice = (float) ($order['final_price'] ?? 0);

// Promo fields
$promoCode = $order['promo_code'] ?? null;
$promoName = $order['promo_name'] ?? null;

// Address fields
$recipientName = $address['recipient_name'] ?? '';
$phone = $address['phone'] ?? '';
$addr1 = $address['address1'] ?? '';
$addr2 = $address['address2'] ?? '';
$addr3 = $address['address3'] ?? '';
$postcode = $address['postcode'] ?? '';
$state = $address['state'] ?? '';
$country = $address['country'] ?? 'Malaysia';

// Payment fields
$cardBrand = $payment['card_brand'] ?? null;
$cardLast4 = $payment['card_last4'] ?? null;
$paidAt = $payment['paid_at'] ?? null;

// Check states
$isPaid = ($payload['is_paid'] ?? false);
$hasError = !$isSuccess;
?>

<style>
    body {
        background: #f5f5f5;
        font-family: 'Helvetica Neue', Arial, sans-serif;
    }

    .success-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 40px 20px;
    }

    /* Success Header */
    .success-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .success-header .check-icon {
        width: 80px;
        height: 80px;
        background: #00a859;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px auto;
    }

    .success-header .check-icon i {
        font-size: 40px;
        color: #ffffff;
    }

    .success-header h1 {
        font-size: 28px;
        font-weight: 900;
        color: #000000;
        margin: 0 0 10px 0;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .success-header p {
        font-size: 14px;
        color: #757575;
        margin: 0;
    }

    .success-header .order-ref {
        font-size: 16px;
        font-weight: 700;
        color: #000000;
        margin-top: 15px;
    }

    /* Main Panel */
    .success-panel {
        background: #ffffff;
        border: 2px solid #e5e5e5;
        padding: 0;
        margin-bottom: 30px;
    }

    /* Section Headers */
    .section-header {
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #000000;
        padding: 20px 30px;
        border-bottom: 2px solid #000000;
        background: #f5f5f5;
    }

    .section-content {
        padding: 25px 30px;
    }

    /* Items List */
    .order-items {
        border-bottom: 1px solid #e5e5e5;
        padding-bottom: 20px;
        margin-bottom: 20px;
    }

    .item-row {
        display: flex;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .item-row:last-child {
        border-bottom: none;
    }

    .item-image {
        width: 60px;
        height: 60px;
        background: #f5f5f5;
        border: 1px solid #e5e5e5;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 20px;
        flex-shrink: 0;
    }

    .item-image i {
        font-size: 24px;
        color: #cccccc;
    }

    .item-details {
        flex: 1;
    }

    .item-name {
        font-size: 14px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 4px;
    }

    .item-variant {
        font-size: 12px;
        color: #757575;
        margin-bottom: 4px;
    }

    .item-brand {
        font-size: 11px;
        color: #ff0000;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .item-qty-price {
        text-align: right;
    }

    .item-qty {
        font-size: 13px;
        color: #757575;
        margin-bottom: 4px;
    }

    .item-total {
        font-size: 14px;
        font-weight: 700;
        color: #000000;
    }

    /* Summary Rows */
    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        font-size: 14px;
    }

    .summary-row .label {
        color: #757575;
    }

    .summary-row .value {
        font-weight: 600;
        color: #000000;
    }

    .summary-row.discount .value {
        color: #00a859;
    }

    .summary-row.total {
        border-top: 2px solid #000000;
        padding-top: 15px;
        margin-top: 15px;
    }

    .summary-row.total .label {
        font-size: 16px;
        font-weight: 700;
        color: #000000;
    }

    .summary-row.total .value {
        font-size: 24px;
        font-weight: 800;
    }

    /* Address Section */
    .address-box {
        background: #f9f9f9;
        padding: 25px 30px;
        font-size: 14px;
        line-height: 1.7;
        color: #333333;
    }

    .address-name {
        font-weight: 700;
        color: #000000;
        margin-bottom: 5px;
    }

    .address-phone {
        color: #757575;
        margin-bottom: 10px;
    }

    /* Payment Info */
    .payment-info {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 25px 30px;
        background: #f9f9f9;
    }

    .payment-info i {
        font-size: 24px;
        color: #000000;
    }

    .payment-details {
        font-size: 14px;
    }

    .payment-method {
        font-weight: 700;
        color: #000000;
    }

    .payment-date {
        font-size: 12px;
        color: #757575;
        margin-top: 2px;
    }

    /* Action Buttons */
    .action-section {
        text-align: center;
        margin-bottom: 30px;
    }

    .action-buttons-row {
        display: flex;
        gap: 15px;
        justify-content: center;
    }

    .primary-btn {
        display: inline-block;
        background: #000000;
        color: #ffffff;
        border: 2px solid #000000;
        padding: 18px 0;
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        flex: 1;
        max-width: 200px;
        min-width: 180px;
        text-align: center;
    }

    .primary-btn:hover {
        background: #ff0000;
        border-color: #ff0000;
    }

    .secondary-btn {
        display: inline-block;
        background: #ffffff;
        color: #000000;
        border: 2px solid #000000;
        padding: 18px 0;
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        flex: 1;
        max-width: 200px;
        min-width: 180px;
        text-align: center;
    }

    .secondary-btn:hover {
        border-color: #ff0000;
        color: #ff0000;
    }

    /* Error State */
    .error-panel {
        background: #ffebee;
        border: 2px solid #f44336;
        padding: 60px 40px;
        text-align: center;
    }

    .error-panel i {
        font-size: 60px;
        color: #f44336;
        margin-bottom: 20px;
    }

    .error-panel h2 {
        font-size: 20px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 10px;
    }

    .error-panel p {
        font-size: 14px;
        color: #757575;
        margin-bottom: 25px;
    }
</style>

<div class="success-container">
    <?php if ($hasError): ?>
        <!-- Error State -->
        <div class="error-panel">
            <i class="fas fa-exclamation-circle"></i>
            <h2>Unable to Load Order</h2>
            <p><?php echo htmlspecialchars($result['message'] ?? 'An error occurred while loading your order.'); ?></p>
            <a href="/Axis/products" class="primary-btn">
                Continue Shopping
            </a>
        </div>
    <?php elseif ($isPaid): ?>
        <!-- Success State -->
        <div class="success-header">
            <div class="check-icon">
                <i class="fas fa-check"></i>
            </div>
            <h1>Payment Successful!</h1>
            <p>Thank you for your purchase. Your order has been confirmed.</p>
            <div class="order-ref">Order Reference: <?php echo htmlspecialchars($payRefNo); ?></div>
        </div>

        <!-- Order Details Panel -->
        <div class="success-panel">
            <div class="section-header">Order Details</div>
            <div class="section-content">
                <!-- Items List -->
                <div class="order-items">
                    <?php foreach ($items as $item): 
                        $primaryImageId = $item['primary_image_id'] ?? null;
                        $imageUrl = $primaryImageId ? "/Axis/product/image?id={$primaryImageId}" : null;
                    ?>
                        <div class="item-row">
                            <div class="item-image">
                                <?php if ($imageUrl): ?>
                                    <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($item['product_name'] ?? 'Product'); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <i class="fas fa-box"></i>
                                <?php endif; ?>
                            </div>
                            <div class="item-details">
                                <?php if (!empty($item['brand_name'])): ?>
                                    <div class="item-brand"><?php echo htmlspecialchars($item['brand_name']); ?></div>
                                <?php endif; ?>
                                <div class="item-name"><?php echo htmlspecialchars($item['product_name'] ?? 'Product'); ?></div>
                                <?php if (!empty($item['variant_name'])): ?>
                                    <div class="item-variant"><?php echo htmlspecialchars($item['variant_name']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="item-qty-price">
                                <div class="item-qty">× <?php echo (int) ($item['quantity'] ?? 0); ?></div>
                                <div class="item-total">RM <?php echo number_format((float) ($item['line_total'] ?? 0), 2); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Summary -->
                <div class="summary-row">
                    <span class="label">Subtotal</span>
                    <span class="value">RM <?php echo number_format($beforePrice, 2); ?></span>
                </div>

                <?php if ($discountAmount > 0): ?>
                    <div class="summary-row discount">
                        <span
                            class="label">Discount<?php echo $promoCode ? ' (' . htmlspecialchars($promoCode) . ')' : ''; ?></span>
                        <span class="value">-RM <?php echo number_format($discountAmount, 2); ?></span>
                    </div>
                <?php endif; ?>

                <div class="summary-row">
                    <span class="label">Delivery</span>
                    <span
                        class="value"><?php echo $deliveryCharge > 0 ? 'RM ' . number_format($deliveryCharge, 2) : 'FREE'; ?></span>
                </div>

                <div class="summary-row total">
                    <span class="label">Total Paid</span>
                    <span class="value">RM <?php echo number_format($finalPrice, 2); ?></span>
                </div>
            </div>
        </div>

        <!-- Delivery Address Panel -->
        <div class="success-panel">
            <div class="section-header">Delivery Address</div>
            <div class="address-box">
                <div class="address-name"><?php echo htmlspecialchars($recipientName); ?></div>
                <?php if ($phone): ?>
                    <div class="address-phone"><?php echo htmlspecialchars($phone); ?></div>
                <?php endif; ?>
                <div><?php echo htmlspecialchars($addr1); ?></div>
                <?php if ($addr2): ?>
                    <div><?php echo htmlspecialchars($addr2); ?></div>
                <?php endif; ?>
                <?php if ($addr3): ?>
                    <div><?php echo htmlspecialchars($addr3); ?></div>
                <?php endif; ?>
                <div><?php echo htmlspecialchars($postcode . ' ' . $state); ?></div>
                <div><?php echo htmlspecialchars($country); ?></div>
            </div>
        </div>

        <!-- Payment Method Panel -->
        <?php if ($cardBrand && $cardLast4): ?>
            <div class="success-panel">
                <div class="section-header">Payment Method</div>
                <div class="payment-info">
                    <i class="fas fa-credit-card"></i>
                    <div class="payment-details">
                        <div class="payment-method">
                            <?php echo ucfirst(strtolower($cardBrand)); ?> •••• <?php echo htmlspecialchars($cardLast4); ?>
                        </div>
                        <?php if ($paidAt): ?>
                            <div class="payment-date">Paid on <?php echo date('d M Y, h:i A', strtotime($paidAt)); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="action-section">
            <div class="action-buttons-row">
                <a href="/Axis/user/profile#orders" class="primary-btn">
                    View My Orders
                </a>
                <a href="/Axis/products" class="secondary-btn">
                    Continue Shopping
                </a>
            </div>
        </div>

    <?php else: ?>
        <!-- Pending/Processing State -->
        <div class="success-header">
            <div class="check-icon" style="background: #ff9800;">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <h1>Payment Processing</h1>
            <p>Your payment is being processed. Please check back shortly.</p>
            <div class="order-ref">Order Reference: <?php echo htmlspecialchars($payRefNo); ?></div>
        </div>

        <div class="action-section">
            <div class="action-buttons-row">
                <a href="/Axis/user/profile#orders" class="primary-btn">
                    View My Orders
                </a>
                <a href="/Axis/products" class="secondary-btn">
                    Continue Shopping
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>