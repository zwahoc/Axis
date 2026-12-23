<?php
/**
 * Checkout Page (User-Side)
 * 
 * This view is rendered from CartController::prepareCheckout via:
 *   render('/cart/checkout', compact('addresses', 'validationResult', 'subtotal', 'eligiblePromo'));
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/header.php';

// Extract data from controller
// $addresses comes as ['success'=>true, 'data'=>[...], 'count'=>n]
$addressesResponse = $addresses ?? [];
$addresses = $addressesResponse['data'] ?? [];
$validationResult = $validationResult ?? [];
$subtotal = (float) ($subtotal ?? 0);
// $eligiblePromo comes as ['promos'=>[...], 'total'=>n]
$eligiblePromoResponse = $eligiblePromo ?? [];
$eligiblePromos = $eligiblePromoResponse['promos'] ?? [];
// Sort promos by discount rate (highest first)
usort($eligiblePromos, function ($a, $b) {
  return (float) ($b['DiscountRate'] ?? 0) <=> (float) ($a['DiscountRate'] ?? 0);
});

// Validation result data
$isValid = (bool) ($validationResult['ok'] ?? false);
$reason = $validationResult['reason'] ?? null;
$items = $validationResult['items'] ?? [];
$totals = $validationResult['totals'] ?? [];
$errors = $validationResult['errors'] ?? [];

// Totals
$itemsCount = (int) ($totals['validated_items_count'] ?? 0);
$totalQuantity = (int) ($totals['validated_total_quantity'] ?? 0);
$validatedSubtotal = (float) ($totals['validated_subtotal'] ?? $subtotal);
$currency = $totals['currency'] ?? 'MYR';

// Shipping calculation
$shippingFee = ($validatedSubtotal >= 500) ? 0 : 25;
$grandTotal = $validatedSubtotal + $shippingFee;

// Check for validation errors
$hasMissingSkus = (bool) ($errors['has_missing_skus'] ?? false);
$hasUnavailableSkus = (bool) ($errors['has_unavailable_skus'] ?? false);
$hasInsufficientStock = (bool) ($errors['has_insufficient_stock'] ?? false);
$hasAnyErrors = $hasMissingSkus || $hasUnavailableSkus || $hasInsufficientStock;

// Address check
$hasAddresses = !empty($addresses);
$canCheckout = $isValid && $hasAddresses && !$hasAnyErrors;

// Get default address (first one or one marked as default)
$defaultAddressId = null;
if ($hasAddresses) {
  foreach ($addresses as $addr) {
    if (!empty($addr['IsDefault'])) {
      $defaultAddressId = $addr['AddressID'] ?? null;
      break;
    }
  }
  if (!$defaultAddressId) {
    $defaultAddressId = $addresses[0]['AddressID'] ?? null;
  }
}
?>

<style>
  body {
    background: #f5f5f5;
    font-family: 'Helvetica Neue', Arial, sans-serif;
  }

  .checkout-section {
    background: #ffffff;
    border: 2px solid #e5e5e5;
    padding: 25px;
    margin-bottom: 20px;
  }

  .section-title {
    font-size: 16px;
    font-weight: 700;
    color: #000000;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin: 0 0 20px 0;
    padding-bottom: 15px;
    border-bottom: 2px solid #000000;
  }

  .checkout-item {
    display: flex;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #e5e5e5;
  }

  .checkout-item:last-child {
    border-bottom: none;
  }

  .checkout-item-image {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #f5f5f5 0%, #e5e5e5 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 1px solid #e5e5e5;
  }

  .checkout-item-details {
    flex: 1;
    min-width: 0;
  }

  .checkout-item-brand {
    font-size: 10px;
    color: #ff0000;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 700;
    margin-bottom: 2px;
  }

  .checkout-item-name {
    font-size: 14px;
    font-weight: 700;
    color: #000000;
    margin-bottom: 2px;
  }

  .checkout-item-variant {
    font-size: 12px;
    color: #757575;
    margin-bottom: 4px;
  }

  .checkout-item-qty {
    font-size: 12px;
    color: #757575;
  }

  .checkout-item-price {
    text-align: right;
    min-width: 100px;
  }

  .checkout-item-unit {
    font-size: 12px;
    color: #757575;
  }

  .checkout-item-subtotal {
    font-size: 16px;
    font-weight: 700;
    color: #000000;
  }

  /* Address Cards */
  .address-card {
    position: relative;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding: 20px;
    padding-bottom: 28px;
    /* Extra space for default indicator */
    border: 2px solid #e5e5e5;
    margin-bottom: 12px;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .address-card:hover {
    border-color: #cccccc;
  }

  .address-card.selected {
    border-color: #00a859;
    background: #f8fff9;
  }

  .address-card-info {
    display: flex;
    gap: 30px;
    flex: 1;
  }

  .address-card-name {
    min-width: 160px;
    position: relative;
    min-height: 104px;
    /* Match details height */
  }

  .address-card-name-text {
    font-size: 14px;
    font-weight: 700;
    color: #000000;
    margin-bottom: 4px;
  }

  .address-card-label {
    font-size: 11px;
    color: #757575;
  }

  .address-card-details {
    flex: 1;
    font-size: 13px;
    color: #333333;
    line-height: 1.6;
    min-height: 104px;
    /* Fixed height for 5 lines */
  }

  .address-line {
    min-height: 20px;
  }

  .address-card-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 100px;
    align-items: flex-end;
  }

  .address-selected-badge {
    background: #ffffff;
    border: 2px solid #00a859;
    color: #00a859;
    padding: 8px 16px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .address-select-btn {
    background: #ffffff;
    border: 2px solid #e5e5e5;
    color: #000000;
    padding: 8px 16px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .address-select-btn:hover {
    border-color: #000000;
  }

  .address-edit-btn {
    background: #ffffff;
    border: 2px solid #e5e5e5;
    color: #757575;
    padding: 8px 16px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .address-edit-btn:hover {
    border-color: #000000;
    color: #000000;
  }

  .add-address-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 16px;
    border: 2px dashed #e5e5e5;
    background: transparent;
    color: #757575;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .add-address-btn:hover {
    border-color: #000000;
    color: #000000;
  }

  /* DEFAULT badge */
  .address-default-badge {
    position: absolute;
    bottom: 0;
    left: 0;
    font-size: 9px;
    font-weight: 600;
    color: #999999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border: 1px solid #999999;
    padding: 2px 6px;
  }

  /* Promo Applied State */
  .promo-applied-state {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #e8f5e9;
    border: 2px solid #00a859;
    padding: 12px 14px;
  }

  .promo-applied-info {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .promo-applied-code {
    font-size: 13px;
    font-weight: 700;
    color: #00a859;
  }

  .promo-applied-discount {
    font-size: 12px;
    color: #333333;
  }

  .promo-remove-btn {
    background: transparent;
    border: 1px solid #fa6359ff;
    color: #f44336;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    cursor: pointer;
    padding: 4px 8px;
    transition: all 0.2s ease;
  }

  .promo-remove-btn:hover {
    background: #ffebee;
  }

  .promo-input:disabled {
    background: #f5f5f5;
    color: #999999;
  }

  /* Promo Section (Compact) */
  .promo-compact {
    background: #f5f5f5;
    padding: 15px;
    margin-bottom: 20px;
  }

  .promo-compact-title {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #757575;
    margin-bottom: 10px;
  }

  .promo-input-group {
    display: flex;
    gap: 8px;
  }

  .promo-input {
    flex: 1;
    padding: 10px 12px;
    border: 2px solid #e5e5e5;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: #ffffff;
  }

  .promo-input:focus {
    outline: none;
    border-color: #000000;
  }

  .promo-btn {
    padding: 10px 16px;
    background: #000000;
    color: #ffffff;
    border: none;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    cursor: pointer;
    transition: all 0.2s ease;
    min-width: 70px;
  }

  .promo-btn:hover:not(:disabled) {
    background: #333333;
  }

  .promo-btn:disabled {
    background: #cccccc;
    cursor: not-allowed;
  }

  .promo-btn.is-loading {
    position: relative;
    color: transparent;
  }

  .promo-btn.is-loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 14px;
    height: 14px;
    margin: -7px 0 0 -7px;
    border: 2px solid #ffffff;
    border-top-color: transparent;
    border-radius: 50%;
    animation: spin 1.2s linear infinite;
  }

  @keyframes spin {
    to {
      transform: rotate(360deg);
    }
  }

  .promo-feedback {
    margin-top: 8px;
    font-size: 11px;
    padding: 8px 10px;
  }

  .promo-feedback.success {
    background: #e8f5e9;
    color: #00a859;
  }

  .promo-feedback.error {
    background: #ffebee;
    color: #f44336;
  }

  .promo-tags {
    margin-top: 10px;
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    max-height: 80px;
    overflow-y: auto;
  }

  .promo-tag {
    display: inline-block;
    background: #ffffff;
    border: 1px solid #e5e5e5;
    padding: 4px 8px;
    font-size: 10px;
    font-weight: 600;
    color: #ff0000;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .promo-tag:hover {
    border-color: #ff0000;
  }

  /* Order Summary */
  .summary-sidebar {
    background: #ffffff;
    border: 2px solid #e5e5e5;
    position: sticky;
    top: 100px;
  }

  .summary-content {
    padding: 25px;
  }

  .summary-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 12px 0;
    border-bottom: 1px solid #e5e5e5;
  }

  .summary-row:last-child {
    border-bottom: none;
  }

  .summary-row.total {
    padding-top: 20px;
    margin-top: 10px;
    border-top: 2px solid #000000;
    border-bottom: none;
  }

  .summary-row.discount {
    color: #00a859;
  }


  .place-order-btn {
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

  .place-order-btn:hover:not(:disabled) {
    border-color: #ff0000;
    color: #ff0000;
  }

  .place-order-btn:disabled {
    background: #cccccc;
    cursor: not-allowed;
  }

  /* Error/Warning Boxes */
  .error-box {
    background: #ffebee;
    border: 2px solid #f44336;
    padding: 20px;
    margin-bottom: 20px;
  }

  .error-box-title {
    font-weight: 700;
    color: #f44336;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .error-list {
    margin: 0;
    padding-left: 20px;
    color: #666666;
    font-size: 13px;
  }

  .warning-box {
    background: #fff3e0;
    border: 2px solid #ff9800;
    padding: 20px;
    margin-bottom: 20px;
  }

  .warning-box-title {
    font-weight: 700;
    color: #ff9800;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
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
      Checkout
    </h1>
    <p style="font-size: 14px; color: #757575; margin: 0;">
      Review your order and complete payment
    </p>
  </div>

  <?php if ($reason === 'empty_cart'): ?>
    <!-- Empty Cart -->
    <div class="error-box" style="text-align: center; padding: 60px 40px;">
      <i class="fas fa-shopping-cart" style="font-size: 60px; color: #f44336; margin-bottom: 20px;"></i>
      <h2 style="font-size: 20px; font-weight: 700; color: #000000; margin-bottom: 10px;">Your cart is empty</h2>
      <p style="font-size: 14px; color: #757575; margin-bottom: 25px;">Add items to your cart before checkout.</p>
      <a href="/Axis/products"
        style="background: #000000; color: #ffffff; padding: 14px 30px; text-decoration: none; font-weight: 700; text-transform: uppercase; font-size: 13px;">
        <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Browse Products
      </a>
    </div>
  <?php else: ?>
    <!-- Checkout Content -->
    <div style="display: grid; grid-template-columns: 1fr 380px; gap: 30px; align-items: start;">

      <!-- Left Column: Items, Address -->
      <div>
        <!-- Validation Errors -->
        <?php if ($hasAnyErrors): ?>
          <div class="error-box">
            <div class="error-box-title">
              <i class="fas fa-exclamation-circle"></i> Cannot proceed to checkout
            </div>
            <p style="margin: 0 0 15px 0; font-size: 13px; color: #666666;">
              Please go back to your cart and resolve these issues:
            </p>

            <?php if ($hasMissingSkus && !empty($errors['missing_skus'])): ?>
              <div style="margin-bottom: 10px;">
                <strong style="font-size: 12px;">Missing Products:</strong>
                <ul class="error-list">
                  <?php foreach ($errors['missing_skus'] as $item): ?>
                    <?php
                    $itemName = $item['product_name'] ?? 'Unknown Product';
                    $itemVariant = $item['variant_name'] ?? '';
                    $displayName = $itemVariant ? $itemName . ' - ' . $itemVariant : $itemName;
                    ?>
                    <li><?php echo htmlspecialchars($displayName); ?> no longer exists</li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <?php if ($hasUnavailableSkus && !empty($errors['unavailable_skus'])): ?>
              <div style="margin-bottom: 10px;">
                <strong style="font-size: 12px;">Unavailable Items:</strong>
                <ul class="error-list">
                  <?php foreach ($errors['unavailable_skus'] as $item): ?>
                    <?php
                    $itemName = $item['product_name'] ?? 'Unknown Product';
                    $itemVariant = $item['variant_name'] ?? '';
                    $displayName = $itemVariant ? $itemName . ' - ' . $itemVariant : $itemName;
                    ?>
                    <li><?php echo htmlspecialchars($displayName); ?> is no longer available</li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <?php if ($hasInsufficientStock && !empty($errors['insufficient_stock'])): ?>
              <div>
                <strong style="font-size: 12px;">Insufficient Stock:</strong>
                <ul class="error-list">
                  <?php foreach ($errors['insufficient_stock'] as $item): ?>
                    <?php
                    $itemName = $item['product_name'] ?? 'Unknown Product';
                    $itemVariant = $item['variant_name'] ?? '';
                    $displayName = $itemVariant ? $itemName . ' - ' . $itemVariant : $itemName;
                    $requested = (int) ($item['cart_quantity'] ?? 0);
                    $available = (int) ($item['stock_quantity'] ?? 0);
                    ?>
                    <li>
                      <?php echo htmlspecialchars($displayName); ?>:
                      requested <?php echo $requested; ?>, only <?php echo $available; ?> available
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <a href="/Axis/cart"
              style="display: inline-block; margin-top: 15px; color: #f44336; font-weight: 700; font-size: 13px; text-decoration: none;">
              <i class="fas fa-arrow-left"></i> Return to Cart
            </a>
          </div>
        <?php endif; ?>

        <!-- Order Items -->
        <div class="checkout-section">
          <h2 class="section-title">
            <i class="fas fa-shopping-bag" style="margin-right: 8px;"></i>
            Order Items (<?php echo $totalQuantity; ?>)
          </h2>

          <?php foreach ($items as $item):
            $skuId = (int) ($item['sku_id'] ?? 0);
            $productName = $item['product_name'] ?? '';
            $variantName = $item['variant_name'] ?? '';
            $brandName = $item['brand_name'] ?? '';
            $unitPrice = (float) ($item['unit_price'] ?? 0);
            $qty = (int) ($item['cart_quantity'] ?? 0);
            $lineSubtotal = (float) ($item['line_subtotal'] ?? ($unitPrice * $qty));
            ?>
            <div class="checkout-item">
              <div class="checkout-item-image">
                <?php
                $primaryImageId = $item['primary_image_id'] ?? null;
                $imageUrl = $primaryImageId ? "/Axis/product/image?id={$primaryImageId}" : "/Axis/assets/images/Axis_Default_Img.png";
                ?>
                <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($productName); ?>"
                  style="width: 100%; height: 100%; object-fit: cover;">
              </div>
              <div class="checkout-item-details">
                <?php if ($brandName): ?>
                  <div class="checkout-item-brand"><?php echo htmlspecialchars($brandName); ?></div>
                <?php endif; ?>
                <div class="checkout-item-name"><?php echo htmlspecialchars($productName); ?></div>
                <?php if ($variantName): ?>
                  <div class="checkout-item-variant"><?php echo htmlspecialchars($variantName); ?></div>
                <?php endif; ?>
                <div class="checkout-item-qty">Qty: <?php echo $qty; ?></div>
              </div>
              <div class="checkout-item-price">
                <div class="checkout-item-unit">RM <?php echo number_format($unitPrice, 2); ?> each</div>
                <div class="checkout-item-subtotal">RM <?php echo number_format($lineSubtotal, 2); ?></div>
              </div>
            </div>
          <?php endforeach; ?>

          <div style="padding-top: 15px; text-align: right;">
            <a href="/Axis/cart" style="color: #757575; font-size: 13px; text-decoration: none;">
              <i class="fas fa-edit"></i> Edit Cart
            </a>
          </div>
        </div>

        <!-- Delivery Address -->
        <div class="checkout-section">
          <h2 class="section-title">
            <i class="fas fa-map-marker-alt" style="margin-right: 8px;"></i>
            Delivery Address
          </h2>

          <?php if ($hasAddresses): ?>
            <input type="hidden" id="selectedAddressId" value="<?php echo htmlspecialchars($defaultAddressId); ?>">

            <?php foreach ($addresses as $addr):
              $addrId = $addr['AddressID'] ?? 0;
              $addrName = $addr['Name'] ?? 'Address';
              $addrContact = $addr['ContactNo'] ?? '';
              $addrLine1 = $addr['Address1'] ?? '';
              $addrLine2 = $addr['Address2'] ?? '';
              $addrLine3 = $addr['Address3'] ?? '';
              $addrState = $addr['State'] ?? '';
              $addrPostcode = $addr['Postcode'] ?? '';
              $addrCountry = $addr['Country'] ?? 'Malaysia';
              $isDefault = !empty($addr['IsDefault']);
              $isSelected = ($addrId == $defaultAddressId);
              ?>
              <div class="address-card <?php echo $isSelected ? 'selected' : ''; ?>"
                data-address-id="<?php echo htmlspecialchars($addrId); ?>"
                data-is-default="<?php echo $isDefault ? '1' : '0'; ?>">
                <div class="address-card-info">
                  <div class="address-card-name">
                    <div class="address-card-name-text"><?php echo htmlspecialchars($addrName); ?></div>
                    <?php if ($addrContact): ?>
                      <div class="address-card-label"><?php echo htmlspecialchars($addrContact); ?></div>
                    <?php endif; ?>
                    <?php if ($isDefault): ?>
                      <span class="address-default-badge">Default</span>
                    <?php endif; ?>
                  </div>
                  <div class="address-card-details">
                    <div class="address-line"><?php echo htmlspecialchars($addrLine1); ?></div>
                    <?php if ($addrLine2): ?>
                      <div class="address-line"><?php echo htmlspecialchars($addrLine2); ?></div>
                    <?php endif; ?>
                    <?php if ($addrLine3): ?>
                      <div class="address-line"><?php echo htmlspecialchars($addrLine3); ?></div>
                    <?php endif; ?>
                    <div class="address-line"><?php echo htmlspecialchars($addrPostcode); ?>
                      <?php echo htmlspecialchars($addrState); ?>
                    </div>
                    <div class="address-line"><?php echo htmlspecialchars($addrCountry); ?></div>
                  </div>
                </div>
                <div class="address-card-actions">
                  <?php if ($isSelected): ?>
                    <div class="address-selected-badge">
                      <i class="fas fa-check"></i> SELECTED
                    </div>
                  <?php else: ?>
                    <button type="button" class="address-select-btn js-select-address"
                      data-address-id="<?php echo htmlspecialchars($addrId); ?>">
                      SELECT
                    </button>
                  <?php endif; ?>
                  <button type="button" class="address-edit-btn js-edit-address"
                    data-address-id="<?php echo htmlspecialchars($addrId); ?>">
                    EDIT
                  </button>
                </div>
              </div>
            <?php endforeach; ?>

            <button type="button" class="add-address-btn js-add-address">
              <i class="fas fa-plus"></i> Add New Address
            </button>
          <?php else: ?>
            <div class="warning-box" style="margin: 0;">
              <div class="warning-box-title">
                <i class="fas fa-exclamation-triangle"></i> No delivery address
              </div>
              <p style="margin: 0 0 15px 0; font-size: 13px; color: #666666;">
                Please add a delivery address before checkout.
              </p>
              <button type="button" class="js-add-address"
                style="background: #ff9800; color: #ffffff; padding: 10px 20px; border: none; font-weight: 700; font-size: 12px; text-transform: uppercase; cursor: pointer;">
                <i class="fas fa-plus"></i> Add Address
              </button>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right Column: Promo + Order Summary -->
      <div class="summary-sidebar">
        <!-- Promo Code (Compact) -->
        <div class="promo-compact">
          <div class="promo-compact-title">
            <i class="fas fa-tag" style="margin-right: 4px;"></i> Promo Code
          </div>
          <div class="promo-input-group" id="promoInputGroup">
            <input type="text" id="promoInput" class="promo-input" placeholder="Enter code" maxlength="20">
            <button type="button" id="applyPromoBtn" class="promo-btn">
              APPLY
            </button>
          </div>
          <div id="promoFeedback"></div>

          <?php if (!empty($eligiblePromos)): ?>
            <div class="promo-tags">
              <?php foreach ($eligiblePromos as $promo):
                $code = $promo['Code'] ?? '';
                $rate = (float) ($promo['DiscountRate'] ?? 0);
                $percent = round($rate * 100);
                ?>
                <span class="promo-tag" data-code="<?php echo htmlspecialchars($code); ?>">
                  <?php echo htmlspecialchars($code); ?>       <?php echo $percent; ?>%
                </span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Order Summary -->
        <div class="summary-content">
          <h2 class="section-title" style="border-bottom-color: #e5e5e5;">
            Order Summary
          </h2>

          <div class="summary-row">
            <span style="color: #757575;">Subtotal (<?php echo $totalQuantity; ?> items)</span>
            <span style="font-weight: 600; color: #000000;">RM <?php echo number_format($validatedSubtotal, 2); ?></span>
          </div>

          <div class="summary-row discount" id="discountRow" style="display: none;">
            <span>Discount</span>
            <span id="discountAmount">- RM 0.00</span>
          </div>

          <div class="summary-row">
            <div>
              <span style="color: #757575;">Shipping</span>
              <?php if ($shippingFee > 0): ?>
                <div style="font-size: 10px; color: #757575; margin-top: 2px;">
                  Free on orders RM500+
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
            <span id="grandTotal" style="font-size: 24px; font-weight: 800; color: #000000;">
              RM <?php echo number_format($grandTotal, 2); ?>
            </span>
          </div>

          <button type="button" id="placeOrderBtn" class="place-order-btn" <?php echo !$canCheckout ? 'disabled' : ''; ?>>
            <i class="fas fa-lock" style="margin-right: 8px;"></i>
            <?php if (!$hasAddresses): ?>
              Add Address First
            <?php elseif (!$isValid || $hasAnyErrors): ?>
              Fix Cart Issues First
            <?php else: ?>
              Place Order & Pay
            <?php endif; ?>
          </button>

          <?php if (!$canCheckout): ?>
            <p style="font-size: 11px; color: #f44336; margin-top: 10px; text-align: center;">
              <?php if (!$hasAddresses): ?>
                Please add a delivery address
              <?php elseif (!$isValid || $hasAnyErrors): ?>
                Please resolve cart issues first
              <?php endif; ?>
            </p>
          <?php endif; ?>

          <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e5e5; text-align: center;">
            <i class="fas fa-shield-alt" style="color: #00a859; margin-right: 6px;"></i>
            <span style="font-size: 11px; color: #757575;">Secure payment via Stripe</span>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Alert Modal -->
<script src="/Axis/assets/js/alert-modal.js"></script>
<!-- Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<script>
  $(function () {
    // ========================================
    // STATE MANAGEMENT
    // ========================================
    var subtotal = <?php echo json_encode($validatedSubtotal); ?>;
    var shippingFee = <?php echo json_encode($shippingFee); ?>;
    var appliedPromoCode = null;
    var discountAmount = 0;

    // Address state
    var addresses = <?php echo json_encode($addresses); ?>;
    var selectedAddressId = <?php echo json_encode($defaultAddressId); ?>;

    var moneyFmt = new Intl.NumberFormat('en-MY', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });

    // ========================================
    // HELPER FUNCTIONS
    // ========================================

    function updateTotals() {
      var grandTotal = subtotal - discountAmount + shippingFee;
      if (grandTotal < 0) grandTotal = 0;

      if (discountAmount > 0) {
        $('#discountRow').show();
        $('#discountAmount').text('- RM ' + moneyFmt.format(discountAmount));
      } else {
        $('#discountRow').hide();
      }

      $('#grandTotal').text('RM ' + moneyFmt.format(grandTotal));
    }

    function renderAddressCard(addr, isSelected) {
      var isDefault = parseInt(addr.IsDefault) === 1;
      var defaultBadge = isDefault
        ? '<span class="address-default-badge">Default</span>'
        : '';
      var selectBtn = isSelected
        ? '<div class="address-selected-badge"><i class="fas fa-check"></i> SELECTED</div>'
        : '<button type="button" class="address-select-btn js-select-address" data-address-id="' + addr.AddressID + '">SELECT</button>';

      // Build address lines (no empty gaps)
      var addressLines = '<div class="address-line">' + (addr.Address1 || '') + '</div>';
      if (addr.Address2) {
        addressLines += '<div class="address-line">' + addr.Address2 + '</div>';
      }
      if (addr.Address3) {
        addressLines += '<div class="address-line">' + addr.Address3 + '</div>';
      }
      addressLines += '<div class="address-line">' + (addr.Postcode || '') + ' ' + (addr.State || '') + '</div>';
      addressLines += '<div class="address-line">' + (addr.Country || 'Malaysia') + '</div>';

      return '<div class="address-card ' + (isSelected ? 'selected' : '') + '" ' +
        'data-address-id="' + addr.AddressID + '" data-is-default="' + (isDefault ? '1' : '0') + '">' +
        '<div class="address-card-info">' +
        '  <div class="address-card-name">' +
        '    <div class="address-card-name-text">' + (addr.Name || 'Address') + '</div>' +
        (addr.ContactNo ? '<div class="address-card-label">' + addr.ContactNo + '</div>' : '') +
        defaultBadge +
        '  </div>' +
        '  <div class="address-card-details">' + addressLines + '</div>' +
        '</div>' +
        '<div class="address-card-actions">' +
        selectBtn +
        '<button type="button" class="address-edit-btn js-edit-address" data-address-id="' + addr.AddressID + '">EDIT</button>' +
        '</div>' +
        '</div>';
    }

    function renderAddressList() {
      var $container = $('.checkout-section').filter(function () {
        return $(this).find('.section-title').text().indexOf('Delivery Address') >= 0;
      });

      if (addresses.length === 0) {
        // Show "no address" warning
        $container.find('.address-card, .add-address-btn').remove();
        if (!$container.find('.warning-box').length) {
          $container.find('.section-title').after(
            '<div class="warning-box" style="margin: 0;">' +
            '  <div class="warning-box-title"><i class="fas fa-exclamation-triangle"></i> No delivery address</div>' +
            '  <p style="margin: 0 0 15px 0; font-size: 13px; color: #666666;">Please add a delivery address before checkout.</p>' +
            '  <button type="button" class="js-add-address" style="background: #ff9800; color: #ffffff; padding: 10px 20px; border: none; font-weight: 700; font-size: 12px; text-transform: uppercase; cursor: pointer;"><i class="fas fa-plus"></i> Add Address</button>' +
            '</div>'
          );
        }
        $('#selectedAddressId').val('');
        selectedAddressId = null;
        return;
      }

      // Remove warning box if present
      $container.find('.warning-box').remove();

      // Render address cards
      var html = '<input type="hidden" id="selectedAddressId" value="' + (selectedAddressId || '') + '">';
      for (var i = 0; i < addresses.length; i++) {
        html += renderAddressCard(addresses[i], addresses[i].AddressID == selectedAddressId);
      }
      html += '<button type="button" class="add-address-btn js-add-address"><i class="fas fa-plus"></i> Add New Address</button>';

      $container.find('.section-title').nextAll().remove();
      $container.append(html);
    }

    function selectAddress(addressId) {
      selectedAddressId = addressId;
      $('#selectedAddressId').val(addressId);

      // Update UI
      $('.address-card').removeClass('selected');
      $('.address-card[data-address-id="' + addressId + '"]').addClass('selected');

      // Update buttons
      $('.address-card-actions').each(function () {
        var $actions = $(this);
        var cardId = $actions.closest('.address-card').data('address-id');

        if (cardId == addressId) {
          $actions.find('.address-select-btn').replaceWith(
            '<div class="address-selected-badge"><i class="fas fa-check"></i> SELECTED</div>'
          );
        } else {
          if ($actions.find('.address-selected-badge').length) {
            $actions.find('.address-selected-badge').replaceWith(
              '<button type="button" class="address-select-btn js-select-address" data-address-id="' + cardId + '">SELECT</button>'
            );
          }
        }
      });

      // Enable place order button if we have a valid address
      updatePlaceOrderButton();
    }

    function updatePlaceOrderButton() {
      var canCheckout = selectedAddressId && addresses.length > 0;
      $('#placeOrderBtn').prop('disabled', !canCheckout);
      if (canCheckout) {
        $('#placeOrderBtn').html('<i class="fas fa-lock" style="margin-right: 8px;"></i> Place Order & Pay');
      }
    }

    function showPromoAppliedState(code, discount) {
      $('#promoInputGroup').hide();
      $('#promoFeedback').html(
        '<div class="promo-applied-state">' +
        '  <div class="promo-applied-info">' +
        '    <i class="fas fa-check-circle" style="color: #00a859; font-size: 18px;"></i>' +
        '    <div>' +
        '      <div class="promo-applied-code">' + code + '</div>' +
        '      <div class="promo-applied-discount">-RM ' + moneyFmt.format(discount) + ' discount</div>' +
        '    </div>' +
        '  </div>' +
        '  <button type="button" class="promo-remove-btn" id="removePromoBtn">' +
        '    <i class="fas fa-times"></i> Remove' +
        '  </button>' +
        '</div>'
      );
      $('.promo-tags').hide();
    }

    function showPromoInputState() {
      $('#promoInputGroup').show();
      $('#promoInput').val('').prop('disabled', false);
      $('#promoFeedback').empty();
      $('.promo-tags').show();
    }

    function removePromo() {
      appliedPromoCode = null;
      discountAmount = 0;
      showPromoInputState();
      updateTotals();
    }

    // ========================================
    // GLOBAL CALLBACKS FOR MODALS
    // ========================================

    window.onAddressAdded = function (newAddress) {
      // Add to state
      addresses.push(newAddress);

      // If new one is default, un-default others
      if (parseInt(newAddress.IsDefault) === 1) {
        for (var i = 0; i < addresses.length - 1; i++) {
          addresses[i].IsDefault = 0;
        }
      }

      // Always select the newly added address
      selectedAddressId = newAddress.AddressID;

      renderAddressList();
      updatePlaceOrderButton();
    };

    window.onAddressUpdated = function (updatedAddress) {
      // Update in state
      for (var i = 0; i < addresses.length; i++) {
        if (addresses[i].AddressID == updatedAddress.AddressID) {
          addresses[i] = updatedAddress;
        } else if (parseInt(updatedAddress.IsDefault) === 1) {
          // If updated one is default, un-default others
          addresses[i].IsDefault = 0;
        }
      }

      // Always select the edited address
      selectedAddressId = updatedAddress.AddressID;

      renderAddressList();
    };

    // ========================================
    // PROMO CODE HANDLERS
    // ========================================

    $('#applyPromoBtn').on('click', function () {
      var code = $.trim($('#promoInput').val()).toUpperCase();
      if (!code) {
        showAlertModal('Error', 'Please enter a promo code.', null, { type: 'warning' });
        return;
      }

      var $btn = $(this);
      $btn.addClass('is-loading').prop('disabled', true);
      $('#promoFeedback').empty();

      var startTime = Date.now();
      var minLoadingTime = 800;

      $.ajax({
        url: '/Axis/promo/validate',
        method: 'POST',
        data: JSON.stringify({ code: code }),
        contentType: 'application/json; charset=utf-8',
        dataType: 'json',
        timeout: 15000,
      })
        .done(function (resp) {
          window._promoResponse = { success: true, resp: resp };
        })
        .fail(function (xhr) {
          window._promoResponse = { success: false, xhr: xhr };
        })
        .always(function () {
          var elapsed = Date.now() - startTime;
          var remainingTime = Math.max(0, minLoadingTime - elapsed);

          setTimeout(function () {
            $btn.removeClass('is-loading').prop('disabled', false);

            if (window._promoResponse && window._promoResponse.success) {
              var resp = window._promoResponse.resp;

              if (resp && resp.success) {
                var data = resp.data || resp.payload || {};
                appliedPromoCode = code;
                discountAmount = Number(data.discount_amount || 0);

                showPromoAppliedState(code, discountAmount);
                updateTotals();
              } else {
                var msg = (resp && resp.message) || 'Invalid promo code.';
                appliedPromoCode = null;
                discountAmount = 0;

                $('#promoFeedback').html(
                  '<div class="promo-feedback error">' +
                  '  <i class="fas fa-times-circle"></i> ' + msg +
                  '</div>'
                );

                updateTotals();
              }
            } else if (window._promoResponse && !window._promoResponse.success) {
              var xhr = window._promoResponse.xhr;
              var msg = 'Failed to validate promo code.';
              try {
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                  msg = xhr.responseJSON.message;
                }
              } catch (e) { }

              $('#promoFeedback').html(
                '<div class="promo-feedback error">' +
                '  <i class="fas fa-times-circle"></i> ' + msg +
                '</div>'
              );
            }

            delete window._promoResponse;
          }, remainingTime);
        });
    });

    // Remove promo
    $(document).on('click', '#removePromoBtn', function () {
      removePromo();
    });

    // Click promo tag
    $(document).on('click', '.promo-tag', function () {
      var code = $(this).data('code');
      if (code) {
        $('#promoInput').val(code);
        $('#applyPromoBtn').click();
      }
    });

    // Enter key on promo input
    $('#promoInput').on('keypress', function (e) {
      if (e.which === 13) {
        e.preventDefault();
        $('#applyPromoBtn').click();
      }
    });

    // ========================================
    // ADDRESS HANDLERS
    // ========================================

    // Select address
    $(document).on('click', '.js-select-address', function () {
      var addressId = $(this).data('address-id');
      selectAddress(addressId);
    });

    // Edit address - open modal
    $(document).on('click', '.js-edit-address', function () {
      var addressId = $(this).data('address-id');
      openCheckoutEditAddressModal(addressId);
    });

    // Add address - open modal
    $(document).on('click', '.js-add-address', function () {
      openCheckoutAddAddressModal();
    });

    // ========================================
    // PLACE ORDER
    // ========================================

    $('#placeOrderBtn').on('click', function () {
      if ($(this).prop('disabled')) return;

      if (!selectedAddressId) {
        showAlertModal('Error', 'Please select a delivery address.', null, { type: 'warning' });
        return;
      }

      showConfirmModal(
        'Confirm Order',
        'You will be redirected to complete your payment. Continue?',
        {
          confirmText: 'Continue to Payment',
          cancelText: 'Cancel',
          onConfirm: function () {
            // Build URL with query parameters
            var payUrl = '/Axis/order/pay?address_id=' + encodeURIComponent(selectedAddressId);

            // Add promo code if applied
            if (appliedPromoCode) {
              payUrl += '&promo_code=' + encodeURIComponent(appliedPromoCode);
            }

            // Redirect to payment page (order will be created server-side)
            window.location.href = payUrl;
          }
        }
      );
    });

  });
</script>

<!-- Restrict cart dropdown edits on checkout page -->
<script>
  $(function () {
    // On checkout page, disable cart editing via dropdown
    // Hide qty controls and delete buttons, show message instead
    var $dropdown = $('#headerCartDropdown');
    if ($dropdown.length) {
      // Override dropdown item controls with read-only version
      var styleOverride = document.createElement('style');
      styleOverride.innerHTML = `
        #headerCartDropdown .cart-qty-controls,
        #headerCartDropdown .cart-remove-btn {
          display: none !important;
        }
        #headerCartDropdown .cart-item-actions::after {
          content: 'Checkout in progress';
          font-size: 11px;
          color: #757575;
          font-style: italic;
        }
        #headerCartDropdown #headerCartFooter a[href="/Axis/cart"] {
          pointer-events: none;
          opacity: 0.5;
        }
      `;
      document.head.appendChild(styleOverride);
    }
  });
</script>

<!-- Address Modals -->
<?php require_once __DIR__ . '/modal/add-address-modal.php'; ?>
<?php require_once __DIR__ . '/modal/edit-address-modal.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>