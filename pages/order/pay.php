<?php
/**
 * Payment Countdown Page (pay.php)
 * 
 * Rendered from OrderController::createOrderAndPay via:
 *   render('/order/pay', compact('order', 'message', 'countdownSeconds', 'errorMessage', 'errors', 'code'));
 * 
 * This page displays:
 * - Order summary (ref no, amount, status)
 * - 15-minute countdown timer
 * - Retry payment button with 60s cooldown
 * - Polling to detect payment success/failure via webhook updates
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/header.php';

// Check for error state
$hasError = !empty($errorMessage);
$order = $order ?? [];
$countdownSeconds = (int) ($countdownSeconds ?? 0);

// Extract order data
$orderId = (int) ($order['order_id'] ?? 0);
$payRefNo = $order['pay_ref_no'] ?? 'N/A';
$finalPrice = (float) ($order['final_price'] ?? 0);
$beforePrice = (float) ($order['before_price'] ?? 0);
$discountAmount = (float) ($order['discount_amount'] ?? 0);
$deliveryCharge = (float) ($order['delivery_charge'] ?? 0);
$currency = strtoupper($order['currency'] ?? 'MYR');
$expiresAt = $order['expires_at'] ?? null;
?>

<style>
  body {
    background: #f5f5f5;
    font-family: 'Helvetica Neue', Arial, sans-serif;
  }

  .pay-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 40px 20px;
  }

  .pay-header {
    text-align: center;
    margin-bottom: 40px;
  }

  .pay-header h1 {
    font-size: 32px;
    font-weight: 900;
    color: #000000;
    margin: 0 0 10px 0;
    text-transform: uppercase;
    letter-spacing: 1px;
  }

  .pay-header p {
    font-size: 14px;
    color: #757575;
    margin: 0;
  }

  /* Main Panel */
  .pay-panel {
    background: #ffffff;
    border: 2px solid #e5e5e5;
    padding: 40px;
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

  .error-list {
    text-align: left;
    max-width: 500px;
    margin: 0 auto 25px auto;
    background: #fff;
    border: 1px solid #f44336;
    padding: 15px 20px;
  }

  .error-list li {
    font-size: 13px;
    color: #666666;
    margin-bottom: 6px;
  }

  .error-list li:last-child {
    margin-bottom: 0;
  }

  /* Countdown Section */
  .countdown-section {
    text-align: center;
    padding: 30px 0;
    border-bottom: 1px solid #e5e5e5;
    margin-bottom: 30px;
  }

  .countdown-label {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #757575;
    margin-bottom: 15px;
  }

  .countdown-timer {
    font-size: 56px;
    font-weight: 900;
    color: #000000;
    font-family: 'Monaco', 'Consolas', monospace;
    letter-spacing: 4px;
  }

  .countdown-timer.urgent {
    color: #ff0000;
  }

  .countdown-timer.expired {
    color: #f44336;
  }

  /* Status Section */
  .status-section {
    text-align: center;
    padding: 20px 0 30px 0;
    border-bottom: 1px solid #e5e5e5;
    margin-bottom: 30px;
  }

  .status-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 28px;
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
  }

  .status-badge.pending {
    background: #fff3e0;
    color: #ff9800;
    border: 2px solid #ff9800;
  }

  .status-badge.processing {
    background: #e3f2fd;
    color: #2196f3;
    border: 2px solid #2196f3;
  }

  .status-badge.paid {
    background: #e8f5e9;
    color: #00a859;
    border: 2px solid #00a859;
  }

  .status-badge.expired {
    background: #ffebee;
    color: #f44336;
    border: 2px solid #f44336;
  }

  .status-badge.failed {
    background: #ffebee;
    color: #f44336;
    border: 2px solid #f44336;
  }

  .status-message {
    margin-top: 15px;
    font-size: 14px;
    color: #757575;
  }

  /* Order Summary */
  .order-summary {
    background: #f5f5f5;
    padding: 25px;
    margin-bottom: 30px;
  }

  .order-summary-title {
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #000000;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid #000000;
  }

  .order-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    font-size: 14px;
  }

  .order-row .label {
    color: #757575;
  }

  .order-row .value {
    font-weight: 600;
    color: #000000;
  }

  .order-row.total {
    padding-top: 15px;
    margin-top: 10px;
    border-top: 2px solid #e5e5e5;
  }

  .order-row.total .label {
    font-weight: 700;
    font-size: 16px;
    color: #000000;
  }

  .order-row.total .value {
    font-weight: 800;
    font-size: 24px;
  }

  .order-row.discount .value {
    color: #00a859;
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

  .primary-btn:hover:not(:disabled) {
    background: #ff0000;
    border-color: #ff0000;
  }

  .primary-btn:disabled {
    background: #cccccc;
    border-color: #cccccc;
    cursor: not-allowed;
  }

  .primary-btn.is-loading {
    position: relative;
    color: transparent;
  }

  .primary-btn.is-loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid #ffffff;
    border-top-color: transparent;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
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

  .secondary-btn:hover:not(:disabled) {
    border-color: #ff0000;
    color: #ff0000;
  }

  .secondary-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
  }

  .cooldown-text {
    margin-top: 15px;
    font-size: 13px;
    color: #ff9800;
  }

  .cooldown-text.hidden {
    display: none;
  }

  /* Success State */
  .success-panel {
    text-align: center;
    padding: 40px 0;
  }

  .success-panel i {
    font-size: 80px;
    color: #00a859;
    margin-bottom: 25px;
  }

  .success-panel h2 {
    font-size: 24px;
    font-weight: 700;
    color: #000000;
    margin-bottom: 10px;
  }

  .success-panel p {
    font-size: 14px;
    color: #757575;
    margin-bottom: 30px;
  }

  /* Expired State */
  .expired-panel {
    text-align: center;
    padding: 40px 0;
  }

  .expired-panel i {
    font-size: 80px;
    color: #f44336;
    margin-bottom: 25px;
  }

  .expired-panel h2 {
    font-size: 24px;
    font-weight: 700;
    color: #000000;
    margin-bottom: 10px;
  }

  .expired-panel p {
    font-size: 14px;
    color: #757575;
    margin-bottom: 30px;
  }

  @keyframes spin {
    to {
      transform: rotate(360deg);
    }
  }

  /* Pulse animation for processing state */
  @keyframes pulse {

    0%,
    100% {
      opacity: 1;
    }

    50% {
      opacity: 0.6;
    }
  }

  .status-badge.processing {
    animation: pulse 1.5s ease-in-out infinite;
  }

  /* Card Info Display */
  .card-info {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 15px;
    padding: 10px 16px;
    background: #f5f5f5;
    font-size: 13px;
    color: #333;
  }

  .card-info i {
    font-size: 16px;
    color: #000;
  }
</style>

<div class="pay-container">
  <?php if ($hasError): ?>
    <!-- Error State -->
    <div class="error-panel">
      <i class="fas fa-exclamation-circle"></i>
      <h2>Unable to Process Payment</h2>
      <p><?php echo htmlspecialchars($errorMessage); ?></p>

      <?php if (!empty($errors) && is_array($errors)): ?>
        <ul class="error-list">
          <?php foreach ($errors as $err): ?>
            <li><?php echo htmlspecialchars(is_array($err) ? ($err['message'] ?? json_encode($err)) : $err); ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
        <a href="/Axis/cart" style="background: #000000; 
           color: #ffffff; 
           padding: 14px 30px; 
           text-decoration: none; 
           font-weight: 700; 
           text-transform: uppercase; 
           font-size: 13px;
           display: inline-block;
           transition: all 0.3s ease;" onmouseover="this.style.background='#ff0000'"
          onmouseout="this.style.background='#000000'">
          Return to Cart
        </a>
        <a href="/Axis/user/profile#orders" style="background: #ffffff; 
           color: #000000; 
           padding: 14px 30px; 
           text-decoration: none; 
           font-weight: 700; 
           text-transform: uppercase; 
           font-size: 13px;
           display: inline-block;
           border: 2px solid #000000;
           transition: all 0.3s ease;" onmouseover="this.style.borderColor='#ff0000'; this.style.color='#ff0000'"
          onmouseout="this.style.borderColor='#000000'; this.style.color='#000000'">
          View My Orders
        </a>
      </div>
    </div>
  <?php elseif ($orderId > 0): ?>
    <!-- Payment Countdown Page -->
    <div class="pay-header">
      <h1>Complete Your Payment</h1>
      <p>Order Reference: <strong><?php echo htmlspecialchars($payRefNo); ?></strong></p>
    </div>

    <div class="pay-panel" id="pay-panel">
      <!-- Countdown Section -->
      <div class="countdown-section" id="countdown-section">
        <div class="countdown-label">Time Remaining to Pay</div>
        <div class="countdown-timer" id="countdown-timer">--:--</div>
      </div>

      <!-- Status Section -->
      <div class="status-section" id="status-section">
        <div class="status-badge processing" id="status-badge">
          <span id="status-text"><i class="fas fa-spinner fa-spin"></i> Preparing Payment...</span>
        </div>
        <div class="status-message" id="status-message">
          Please wait while we prepare your payment session.
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="action-section" id="action-section">
        <div class="action-buttons-row">
          <button type="button" class="primary-btn" id="btn-pay">
            <i class="fas fa-lock" style="margin-right: 8px;"></i>Pay Now
          </button>

          <button type="button" class="secondary-btn" id="btn-cancel">
            <i class="fas fa-times" style="margin-right: 8px;"></i>Cancel Order
          </button>
        </div>

        <div class="cooldown-text hidden" id="cooldown-text">
          <i class="fas fa-hourglass-half"></i> Please wait <span id="cooldown-seconds">--</span>s before retrying
        </div>
      </div>

      <!-- Order Summary (at bottom) -->
      <div class="order-summary">
        <div class="order-summary-title">
          Order Summary
        </div>

        <div class="order-row">
          <span class="label">Order Reference</span>
          <span class="value"><?php echo htmlspecialchars($payRefNo); ?></span>
        </div>

        <?php if ($beforePrice > 0): ?>
          <div class="order-row">
            <span class="label">Subtotal</span>
            <span class="value">RM <?php echo number_format($beforePrice, 2); ?></span>
          </div>
        <?php endif; ?>

        <?php if ($discountAmount > 0): ?>
          <div class="order-row discount">
            <span class="label">Discount</span>
            <span class="value">-RM <?php echo number_format($discountAmount, 2); ?></span>
          </div>
        <?php endif; ?>

        <?php if ($deliveryCharge > 0): ?>
          <div class="order-row">
            <span class="label">Delivery</span>
            <span class="value">RM <?php echo number_format($deliveryCharge, 2); ?></span>
          </div>
        <?php endif; ?>

        <div class="order-row total">
          <span class="label">Total Amount</span>
          <span class="value">RM <?php echo number_format($finalPrice, 2); ?></span>
        </div>
      </div>

      <!-- Success State (hidden by default) -->
      <div class="success-panel" id="success-panel" style="display: none;">
        <i class="fas fa-check-circle"></i>
        <h2>Payment Confirmed!</h2>
        <p>Your order has been successfully paid. Thank you for your purchase.</p>
        <div id="success-order-summary-container"></div>
        <a href="/Axis/user/profile#orders" class="primary-btn" style="margin-top: 25px;">
          View Order
        </a>
      </div>

      <!-- Expired State (hidden by default) -->
      <div class="expired-panel" id="expired-panel" style="display: none;">
        <i class="fas fa-times-circle"></i>
        <h2>Order Expired</h2>
        <p>This order has expired. Please return to your cart to create a new order.</p>
        <div id="expired-order-summary-container"></div>
        <a href="/Axis/cart" class="primary-btn" style="margin-top: 25px;">
          Return to Cart
        </a>
      </div>
    </div>
  <?php else: ?>
    <!-- No Order Data -->
    <div class="error-panel">
      <i class="fas fa-question-circle"></i>
      <h2>No Order Found</h2>
      <p>We couldn't find an order to process. Please start from your cart.</p>
      <a href="/Axis/cart" style="background: #000000; 
         color: #ffffff; 
         padding: 14px 30px; 
         text-decoration: none; 
         font-weight: 700; 
         text-transform: uppercase; 
         font-size: 13px;
         display: inline-block;
         transition: all 0.3s ease;" onmouseover="this.style.background='#ff0000'"
        onmouseout="this.style.background='#000000'">
        <i class="fas fa-shopping-cart" style="margin-right: 8px;"></i> Go to Cart
      </a>
    </div>
  <?php endif; ?>
</div>

<!-- Alert Modal -->
<script src="/Axis/assets/js/alert-modal.js"></script>
<!-- Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>


<?php if (!$hasError && $orderId > 0): ?>
  <script>
    (function () {
      'use strict';

      // =====================================================================
      // State variables (embedded from PHP)
      // =====================================================================
      var STATE = {
        orderId: <?php echo json_encode($orderId); ?>,
        payRefNo: <?php echo json_encode($payRefNo); ?>,
        expiresAt: <?php echo json_encode($expiresAt); ?>,
        countdownSeconds: <?php echo json_encode($countdownSeconds); ?>,
        finalPrice: <?php echo json_encode($finalPrice); ?>,

        // Runtime state
        currentStatus: 'PENDING_PAYMENT',
        lastCheckoutUrl: null,
        retryCooldownUntil: 0,
        isPolling: false,
        pollingInterval: null,
        countdownInterval: null,
        stripeOpened: false,
        isCreatingSession: false
      };

      var POLL_INTERVAL_MS = 3000;     // Poll every 3 seconds
      var COOLDOWN_SECONDS = 60;       // 60 seconds between payment attempts

      // =====================================================================
      // DOM Elements
      // =====================================================================
      var $countdownTimer = $('#countdown-timer');
      var $countdownSection = $('#countdown-section');
      var $statusBadge = $('#status-badge');
      var $statusText = $('#status-text');
      var $statusMessage = $('#status-message');
      var $btnPay = $('#btn-pay');
      var $cooldownText = $('#cooldown-text');
      var $cooldownSeconds = $('#cooldown-seconds');
      var $actionSection = $('#action-section');
      var $successPanel = $('#success-panel');
      var $expiredPanel = $('#expired-panel');

      // =====================================================================
      // Utility Functions
      // =====================================================================
      function formatTime(seconds) {
        if (seconds <= 0) return '00:00';
        var mins = Math.floor(seconds / 60);
        var secs = seconds % 60;
        return (mins < 10 ? '0' : '') + mins + ':' + (secs < 10 ? '0' : '') + secs;
      }

      function setButtonLoading(isLoading) {
        if (isLoading) {
          $btnPay.addClass('is-loading').prop('disabled', true);
        } else {
          $btnPay.removeClass('is-loading');
          updateButtonState();
        }
      }

      function updateButtonState() {
        var now = Date.now();
        var cooldownRemaining = Math.max(0, Math.ceil((STATE.retryCooldownUntil - now) / 1000));

        if (STATE.currentStatus === 'PAID' || STATE.currentStatus === 'EXPIRED') {
          $btnPay.prop('disabled', true);
          $cooldownText.addClass('hidden');
          return;
        }

        if (cooldownRemaining > 0) {
          $btnPay.prop('disabled', true);
          $cooldownSeconds.text(cooldownRemaining);
          $cooldownText.removeClass('hidden');
        } else {
          $btnPay.prop('disabled', false);
          $cooldownText.addClass('hidden');
        }
      }

      // =====================================================================
      // Countdown Timer
      // =====================================================================
      function startCountdown() {
        if (!STATE.expiresAt) {
          $countdownTimer.text('--:--');
          return;
        }

        var expiresTs = new Date(STATE.expiresAt.replace(' ', 'T')).getTime();

        function tick() {
          var now = Date.now();
          var remaining = Math.max(0, Math.floor((expiresTs - now) / 1000));

          $countdownTimer.text(formatTime(remaining));

          if (remaining <= 60) {
            $countdownTimer.addClass('urgent');
          }

          if (remaining <= 0) {
            clearInterval(STATE.countdownInterval);
            $countdownTimer.addClass('expired').text('00:00');
            handleExpired();
          }
        }

        tick();
        STATE.countdownInterval = setInterval(tick, 1000);
      }

      // =====================================================================
      // Status Updates
      // =====================================================================
      function updateStatusUI(action, message, paymentStatus) {
        // Remove all status classes
        $statusBadge.removeClass('pending processing paid expired failed');

        // Map action to UI state - simplified: only processing with spinner
        switch (action) {
          case 'PAID':
            $statusBadge.addClass('paid');
            $statusText.text('Payment Confirmed');
            break;

          case 'EXPIRED':
            $statusBadge.addClass('expired');
            $statusText.text('Expired');
            break;

          case 'WAIT':
          case 'BLOCKED':
          case 'RETRY_ALLOWED':
          default:
            // Always show processing with spinner
            $statusBadge.addClass('processing');
            if (paymentStatus === 'FAILED') {
              $statusText.html('<i class="fas fa-spinner fa-spin"></i> Payment Failed - You can retry');
            } else {
              $statusText.html('<i class="fas fa-spinner fa-spin"></i> Processing...');
            }
        }

        $statusMessage.text(message || '');
      }

      function showSuccess(cardBrand, cardLast4) {
        STATE.currentStatus = 'PAID';

        // Stop all intervals
        clearInterval(STATE.countdownInterval);
        stopPolling();

        // Hide normal UI, show success
        $countdownSection.hide();
        $('#status-section').hide();
        $actionSection.hide();
        $('.pay-header').hide(); // Hide "Complete Your Payment" header

        // Move order summary into success panel
        var $orderSummary = $('.order-summary');
        $('#success-order-summary-container').append($orderSummary);

        $successPanel.show();
      }

      function handleExpired() {
        STATE.currentStatus = 'EXPIRED';

        // Stop all intervals
        clearInterval(STATE.countdownInterval);
        stopPolling();

        // Hide normal UI, show expired
        $countdownSection.hide();
        $('#status-section').hide();
        $actionSection.hide();
        $('.pay-header').hide(); // Hide "Complete Your Payment" header

        // Move order summary into expired panel
        var $orderSummary = $('.order-summary');
        $('#expired-order-summary-container').append($orderSummary);

        $expiredPanel.show();
      }

      // =====================================================================
      // Create Checkout Session
      // =====================================================================
      // prepareOnly: if true, just fetch the URL but don't open (for page load)
      // openNow: if true, open immediately (for button click)
      function createCheckoutSession(openNow) {
        if (STATE.isCreatingSession) {
          console.log('Already creating session, skipping...');
          return;
        }

        if (STATE.currentStatus === 'PAID' || STATE.currentStatus === 'EXPIRED') {
          console.log('Order is ' + STATE.currentStatus + ', not creating session.');
          return;
        }

        STATE.isCreatingSession = true;
        setButtonLoading(true);

        $.ajax({
          url: '/Axis/payment/create-checkout',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ order_id: STATE.orderId }),
          dataType: 'json'
        })
          .done(function (response) {
            console.log('create-checkout response:', response);

            if (response.success && response.payload) {
              // Success: store checkout URL
              var data = response.payload;
              STATE.lastCheckoutUrl = data.checkout_url;
              STATE.sessionReady = true;

              // Set cooldown
              STATE.retryCooldownUntil = Date.now() + (COOLDOWN_SECONDS * 1000);

              // Only open if triggered by user action (openNow=true)
              if (openNow && data.checkout_url) {
                openStripeCheckout(data.checkout_url);
              } else if (data.checkout_url) {
                // Session ready but page load - show alert modal to prompt user
                // User clicking OK is a user gesture, so window.open will work
                showAlertModal(
                  'Payment Ready',
                  'Your payment session is ready. Click OK to open Stripe Checkout in a new tab.',
                  function () {
                    openStripeCheckout(STATE.lastCheckoutUrl);
                  },
                  { type: 'info', buttonText: 'Open Stripe Checkout' }
                );
                updateStatusUI('RETRY_ALLOWED', 'Payment session ready.');
                startPolling(); // Start polling anyway in case user has another tab open
              }

            } else if (response.success === false) {
              // Check for cooldown/blocked response
              var payload = response.payload || response.data || {};
              var retryInfo = payload.retry || {};

              if (response.code === 429 || retryInfo.allowed === false) {
                // Cooldown active
                var retryIn = retryInfo.retry_in_seconds || COOLDOWN_SECONDS;
                STATE.retryCooldownUntil = Date.now() + (retryIn * 1000);

                // If we have an existing checkout URL, store it
                var existingUrl = payload.checkout_url || retryInfo.existing_checkout_url;
                if (existingUrl) {
                  STATE.lastCheckoutUrl = existingUrl;
                  STATE.sessionReady = true;

                  // Only open if triggered by user action
                  if (openNow) {
                    openStripeCheckout(existingUrl);
                  } else {
                    // Show alert modal to prompt user to open existing session
                    showAlertModal(
                      'Payment Ready',
                      'Your payment session is ready. Click OK to open Stripe Checkout in a new tab.',
                      function () {
                        openStripeCheckout(STATE.lastCheckoutUrl);
                      },
                      { type: 'info', buttonText: 'Open Stripe Checkout' }
                    );
                    updateStatusUI('RETRY_ALLOWED', 'Payment session ready.');
                    startPolling();
                  }
                } else if (!openNow) {
                  // No URL yet on page load - just show waiting state
                  updateStatusUI('BLOCKED', response.message || 'Please wait before retrying.');
                  updateButtonState(); // Show cooldown message immediately
                  startPolling(); // Start polling to track cooldown
                } else {
                  showAlertModal('Cooldown Active', response.message || 'Please wait before retrying.', null, { type: 'warning' });
                  updateButtonState(); // Show cooldown message immediately
                }

              } else {
                // Other error
                showAlertModal('Error', response.message || 'Failed to create payment session.', null, { type: 'error' });
              }
            }
          })
          .fail(function (xhr) {
            console.error('create-checkout error:', xhr);
            var msg = 'Failed to create payment session.';
            try {
              var errData = JSON.parse(xhr.responseText);
              msg = errData.message || msg;
            } catch (e) { }
            showAlertModal('Error', msg, null, { type: 'error' });
          })
          .always(function () {
            STATE.isCreatingSession = false;
            setButtonLoading(false);
          });
      }

      function openStripeCheckout(url) {
        if (!url) return;

        console.log('Opening Stripe checkout:', url);
        window.open(url, '_blank');
        STATE.stripeOpened = true;

        updateStatusUI('WAIT', 'Stripe checkout opened in a new tab. Complete your payment there.');

        // Start polling if not already
        if (!STATE.isPolling) {
          startPolling();
        }
      }

      // =====================================================================
      // Polling
      // =====================================================================
      function startPolling() {
        if (STATE.isPolling) return;

        STATE.isPolling = true;
        console.log('Starting polling...');

        function poll() {
          if (!STATE.isPolling) return;

          $.ajax({
            url: '/Axis/payment/api/poll',
            method: 'GET',
            data: { order_id: STATE.orderId },
            dataType: 'json'
          })
            .done(function (response) {
              console.log('poll response:', response);

              if (response.success && response.payload) {
                handlePollResponse(response.payload);
              }
            })
            .fail(function (xhr) {
              console.error('poll error:', xhr);
            });
        }

        poll(); // Immediate first poll
        STATE.pollingInterval = setInterval(poll, POLL_INTERVAL_MS);
      }

      function stopPolling() {
        STATE.isPolling = false;
        if (STATE.pollingInterval) {
          clearInterval(STATE.pollingInterval);
          STATE.pollingInterval = null;
        }
        console.log('Polling stopped.');
      }

      function handlePollResponse(payload) {
        var order = payload.order || {};
        var latestPayment = payload.latest_payment || null;
        var retry = payload.retry || {};
        var uiHint = payload.ui_hint || {};

        var orderStatus = order.status_code || 'PENDING_PAYMENT';
        var action = uiHint.action || 'WAIT';
        var message = uiHint.message || '';
        var paymentStatus = latestPayment ? latestPayment.status : null;

        // Update cooldown from server
        if (!retry.allowed && retry.retry_in_seconds > 0) {
          STATE.retryCooldownUntil = Date.now() + (retry.retry_in_seconds * 1000);
        } else if (retry.allowed) {
          STATE.retryCooldownUntil = 0;
        }

        // Update seconds to expiry if provided (more accurate than client-side)
        if (order.seconds_to_expiry !== null && order.seconds_to_expiry !== undefined) {
          var expiresTs = Date.now() + (order.seconds_to_expiry * 1000);
          // Only update if significantly different (avoid jitter)
          var currentExpiresTs = STATE.expiresAt ? new Date(STATE.expiresAt.replace(' ', 'T')).getTime() : 0;
          if (Math.abs(expiresTs - currentExpiresTs) > 5000) {
            // Recalculate countdown
            STATE.expiresAt = new Date(expiresTs).toISOString().replace('T', ' ').substring(0, 19);
          }
        }

        // Handle final states
        if (action === 'PAID') {
          var cardBrand = latestPayment ? latestPayment.card_brand : null;
          var cardLast4 = latestPayment ? latestPayment.card_last4 : null;
          showSuccess(cardBrand, cardLast4);
          return;
        }

        if (action === 'EXPIRED') {
          handleExpired();
          return;
        }

        // Update state
        STATE.currentStatus = orderStatus;
        if (latestPayment && latestPayment.checkout_url) {
          STATE.lastCheckoutUrl = latestPayment.checkout_url;
        }

        // Update UI
        updateStatusUI(action, message, paymentStatus);
        updateButtonState();
      }

      // =====================================================================
      // Event Handlers
      // =====================================================================
      $btnPay.on('click', function () {
        if ($(this).prop('disabled') || STATE.isCreatingSession) return;

        // If we already have a checkout URL ready, open it directly
        if (STATE.lastCheckoutUrl && STATE.sessionReady) {
          openStripeCheckout(STATE.lastCheckoutUrl);
        } else {
          // Otherwise create new session - will open because triggered by user click
          createCheckoutSession(true);
        }
      });

      // Cancel Order button
      $('#btn-cancel').on('click', function () {
        var $btn = $(this);

        showConfirmModal(
          'Cancel Order',
          'Are you sure you want to cancel this order? This action cannot be undone.',
          {
            isDanger: true,
            confirmText: 'Yes, Cancel Order',
            cancelText: 'No, Keep Order',
            onConfirm: function () {
              // Show loading state
              $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Cancelling...');

              $.ajax({
                url: '/Axis/order/user/cancel',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ order_id: STATE.orderId }),
                dataType: 'json'
              })
                .done(function (response) {
                  if (response.success) {
                    showAlertModal(
                      'Order Cancelled',
                      'Your order has been cancelled successfully.',
                      function () {
                        window.location.href = '/Axis/user/profile#orders';
                      },
                      { type: 'success' }
                    );
                  } else {
                    showAlertModal(
                      'Cannot Cancel Order',
                      response.message || 'Failed to cancel order.',
                      null,
                      { type: 'error' }
                    );
                    $btn.prop('disabled', false).html('<i class="fas fa-times" style="margin-right: 8px;"></i>Cancel Order');
                  }
                })
                .fail(function (xhr) {
                  var msg = 'Failed to cancel order.';
                  try {
                    var errData = JSON.parse(xhr.responseText);
                    msg = errData.message || msg;
                  } catch (e) { }
                  showAlertModal('Error', msg, null, { type: 'error' });
                  $btn.prop('disabled', false).html('<i class="fas fa-times" style="margin-right: 8px;"></i>Cancel Order');
                });
            }
          }
        );
      });

      // Update cooldown display periodically
      setInterval(function () {
        updateButtonState();
      }, 1000);

      // =====================================================================
      // Initialization
      // =====================================================================
      $(function () {
        console.log('Pay page initialized. Order ID:', STATE.orderId);

        // Start countdown
        startCountdown();

        // Start polling immediately to get current retry status
        startPolling();

        // Prepare checkout session on page load (but DON'T open - popup blocker will block it)
        // The URL will be stored and opened when user clicks the button
        setTimeout(function () {
          createCheckoutSession(false); // false = don't open, just prepare
        }, 500);
      });

    })();
  </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>