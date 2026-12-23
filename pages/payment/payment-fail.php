<?php
/**
 * Payment Fail/Cancel Page (payment-fail.php)
 * 
 * Rendered from OrderController::paymentCancel via:
 *   render("payment/payment-fail", compact('result'));
 * 
 * Shows payment cancellation info with:
 * - Status message
 * - Order summary
 * - Retry option (if allowed)
 * - Delivery address
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/header.php';

// Extract data from result
$success = $result['success'] ?? false;
$message = $result['message'] ?? 'Payment was not completed.';
$data = $result['data'] ?? [];

$order = $data['order'] ?? [];
$address = $data['address'] ?? [];
$items = $data['items'] ?? [];
$payment = $data['payment'] ?? [];

// Decision flags
$canRetry = (bool) ($data['can_retry'] ?? false);
$reason = $data['reason'] ?? null;
$statusCode = $data['status_code'] ?? '';

// Order fields
$orderId = (int) ($order['order_id'] ?? 0);
$payRefNo = $order['pay_ref_no'] ?? 'N/A';
$statusLabel = $order['status_label'] ?? $statusCode;
$expiresAt = $order['expires_at'] ?? null;
$beforePrice = (float) ($order['before_price'] ?? 0);
$discountAmount = (float) ($order['discount_amount'] ?? 0);
$deliveryCharge = (float) ($order['delivery_charge'] ?? 0);
$finalPrice = (float) ($order['final_price'] ?? 0);

// Promo fields
$promoCode = $order['promo_code'] ?? null;

// Address fields
$recipientName = $address['recipient_name'] ?? '';
$phone = $address['phone'] ?? '';
$addr1 = $address['address1'] ?? '';
$addr2 = $address['address2'] ?? '';
$addr3 = $address['address3'] ?? '';
$postcode = $address['postcode'] ?? '';
$state = $address['state'] ?? '';
$country = $address['country'] ?? 'Malaysia';

// Format expiry
$expiresFormatted = $expiresAt ? date('d M Y, h:i A', strtotime($expiresAt)) : null;
?>

<style>
  body {
    background: #f5f5f5;
    font-family: 'Helvetica Neue', Arial, sans-serif;
  }

  .cancel-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 40px 20px;
  }

  /* Cancel Header */
  .cancel-header {
    text-align: center;
    margin-bottom: 40px;
  }

  .cancel-header .warning-icon {
    width: 80px;
    height: 80px;
    background: #ff9800;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px auto;
  }

  .cancel-header .warning-icon i {
    font-size: 40px;
    color: #ffffff;
  }

  .cancel-header h1 {
    font-size: 28px;
    font-weight: 900;
    color: #000000;
    margin: 0 0 10px 0;
    text-transform: uppercase;
    letter-spacing: 1px;
  }

  .cancel-header p {
    font-size: 14px;
    color: #757575;
    margin: 0;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
  }

  .cancel-header .order-ref {
    font-size: 16px;
    font-weight: 700;
    color: #000000;
    margin-top: 15px;
  }

  /* Main Panel */
  .cancel-panel {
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

  /* Status Info */
  .status-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
  }

  .status-row:last-child {
    border-bottom: none;
  }

  .status-row .label {
    font-size: 14px;
    color: #757575;
  }

  .status-row .value {
    font-size: 14px;
    font-weight: 600;
    color: #000000;
  }

  .status-row .value.warning {
    color: #ff9800;
  }

  .status-row .value.danger {
    color: #f44336;
  }

  .status-row .value.success {
    color: #00a859;
  }

  /* Retry Notice */
  .retry-notice {
    background: #fff8e1;
    border: 1px solid #ffcc80;
    padding: 20px 25px;
    margin: 25px 0;
    font-size: 14px;
    color: #e65100;
  }

  .retry-notice i {
    margin-right: 10px;
  }

  .expired-notice {
    background: #ffebee;
    border: 1px solid #ef9a9a;
    padding: 20px 25px;
    margin: 25px 0;
    font-size: 14px;
    color: #c62828;
  }

  .expired-notice i {
    margin-right: 10px;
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

  /* Tips Box */
  .tips-box {
    background: #f5f5f5;
    padding: 25px 30px;
    font-size: 13px;
    color: #757575;
  }

  .tips-box h4 {
    font-size: 14px;
    font-weight: 700;
    color: #000000;
    margin: 0 0 15px 0;
    text-transform: uppercase;
  }

  .tips-box ul {
    margin: 0;
    padding-left: 20px;
  }

  .tips-box li {
    margin-bottom: 8px;
  }

  .tips-box li:last-child {
    margin-bottom: 0;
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

<div class="cancel-container">
  <?php if (!$success): ?>
    <!-- Error State -->
    <div class="error-panel">
      <i class="fas fa-exclamation-circle"></i>
      <h2>Unable to Load Order</h2>
      <p><?php echo htmlspecialchars($message); ?></p>
      <div style="display: flex; gap: 15px; justify-content: center;">
        <a href="/Axis/cart" class="primary-btn">Return to Cart</a>
        <a href="/Axis/user/profile#orders" class="secondary-btn">View My Orders</a>
      </div>
    </div>
  <?php else: ?>
    <!-- Cancel State -->
    <div class="cancel-header">
      <div class="warning-icon">
        <i class="fas fa-times"></i>
      </div>
      <h1>Payment Not Completed</h1>
      <p><?php echo htmlspecialchars($message); ?></p>
      <div class="order-ref">Order Reference: <?php echo htmlspecialchars($payRefNo); ?></div>
    </div>

    <!-- Action Buttons (Top) -->
    <div class="action-section">
      <div class="action-buttons-row">
        <?php if ($canRetry): ?>
          <a href="/Axis/order/pay?orderRefNo=<?php echo urlencode($payRefNo); ?>" class="primary-btn">
            Retry Payment
          </a>
          <a href="/Axis/user/profile#orders" class="secondary-btn">
            View My Orders
          </a>
        <?php else: ?>
          <a href="/Axis/cart" class="primary-btn">
            Return to Cart
          </a>
          <a href="/Axis/user/profile#orders" class="secondary-btn">
            View My Orders
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Order Status Panel -->
    <div class="cancel-panel">
      <div class="section-header">Order Status</div>
      <div class="section-content">
        <div class="status-row">
          <span class="label">Order Reference</span>
          <span class="value"><?php echo htmlspecialchars($payRefNo); ?></span>
        </div>
        <div class="status-row">
          <span class="label">Status</span>
          <span
            class="value <?php echo $statusCode === 'EXPIRED' ? 'danger' : ($statusCode === 'PAID' ? 'success' : 'warning'); ?>">
            <?php echo htmlspecialchars($statusLabel); ?>
          </span>
        </div>
        <?php if ($expiresFormatted && $canRetry): ?>
          <div class="status-row">
            <span class="label">Payment Expires</span>
            <span class="value warning"><?php echo htmlspecialchars($expiresFormatted); ?></span>
          </div>
        <?php endif; ?>
        <div class="status-row">
          <span class="label">Total Amount</span>
          <span class="value">RM <?php echo number_format($finalPrice, 2); ?></span>
        </div>

        <?php if ($canRetry && $expiresAt): ?>
          <div class="retry-notice">
            <i class="fas fa-clock"></i>
            You can retry payment until <?php echo htmlspecialchars($expiresFormatted); ?>.
          </div>
        <?php elseif ($reason): ?>
          <div class="expired-notice">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo htmlspecialchars($reason); ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Order Items Panel -->
    <?php if (!empty($items)): ?>
      <div class="cancel-panel">
        <div class="section-header">Order Items</div>
        <div class="section-content">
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
                  <div class="item-total">RM <?php echo number_format((float) ($item['line_total'] ?? 0), 2); ?></div>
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
              <span class="label">Discount<?php echo $promoCode ? ' (' . htmlspecialchars($promoCode) . ')' : ''; ?></span>
              <span class="value">-RM <?php echo number_format($discountAmount, 2); ?></span>
            </div>
          <?php endif; ?>

          <div class="summary-row">
            <span class="label">Delivery</span>
            <span
              class="value"><?php echo $deliveryCharge > 0 ? 'RM ' . number_format($deliveryCharge, 2) : 'FREE'; ?></span>
          </div>

          <div class="summary-row total">
            <span class="label">Total</span>
            <span class="value">RM <?php echo number_format($finalPrice, 2); ?></span>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Delivery Address Panel -->
    <?php if ($recipientName): ?>
      <div class="cancel-panel">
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
    <?php endif; ?>

    <!-- Tips Panel -->
    <div class="cancel-panel">
      <div class="section-header">What Happened?</div>
      <div class="tips-box">
        <h4>Possible Reasons</h4>
        <ul>
          <li>You may have closed the Stripe checkout window or pressed back.</li>
          <li>The payment session may have timed out.</li>
          <li>If you were charged but this page still shows pending, please refresh later or contact support.</li>
        </ul>
      </div>
    </div>

    <!-- Support Info -->
    <div style="text-align: center; padding: 20px; color: #757575; font-size: 13px;">
      <p>Need help? Contact our support team with your Order Reference:
        <strong><?php echo htmlspecialchars($payRefNo); ?></strong></p>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>