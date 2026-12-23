<?php
/**
 * Product Detail Page (User-Side)
 *
 * This view is rendered from ProductController, typically via:
 *   return render('product/product_detail', compact('result'));
 *
 * That means inside this file you will get ONE main PHP variable:
 *   - $result  (an associative array)
 *
 * Expected $result structure from ProductServices::getProductDetail($productId):
 *
 * $result = [
 *     'product' => [
 *         'product_id'    => int,
 *         'name'          => string,
 *         'description'   => string,
 *         'brand_id'      => int,
 *         'brand_name'    => string,
 *         'category_id'   => int,
 *         'category_name' => string,
 *         'min_price'     => float,   // lowest SKU price
 *         'max_price'     => float,   // highest SKU price
 *         // (optionally) other fields like 'deleted', 'gender', etc.
 *     ],
 *
 *     // List of SKUs/variants for this product
 *     'skus' => [
 *         [
 *             'sku_id'         => int,
 *             'variant_name'   => string,
 *             'unit_price'     => float,
 *             'stock_quantity' => int,
 *             'available'      => bool,   // true if Availability = 1 and stock > 0
 *             'attributes'     => [
 *                 // Attribute/value pairs for this SKU (e.g. Size, Color)
 *                 [
 *                     'name'  => 'Size',
 *                     'value' => '44',
 *                 ],
 *                 [
 *                     'name'  => 'Color',
 *                     'value' => 'Black',
 *                 ],
 *                 // ...
 *             ],
 *         ],
 *         // ...
 *     ],
 *
 *     // Optional extra data (only if you implement it in the service):
 *     // 'images' => [
 *     //     ['image_id' => 1, 'url' => '/path/to/image1.jpg'],
 *     //     ['image_id' => 2, 'url' => '/path/to/image2.jpg'],
 *     // ],
 *
 *     // Note: for image, just build a container putting a placeholder for now (backend not ready)
 * ];
 */

require_once __DIR__ . '/../../config/config.php';

// Check login status early
$isLoggedIn = isset($_SESSION['logged_in'])
    && $_SESSION['logged_in'] === true
    && isset($_SESSION['user_id'])
    && !empty($_SESSION['user_id']);

// Include header
require_once __DIR__ . '/../includes/header.php';

// Extract product data with defaults
$product = $result['product'] ?? [];

// Support BOTH shapes:
//  - New: $result['product']['skus']
//  - Old: $result['skus']
$skus = $product['skus'] ?? ($result['skus'] ?? []);

$images = $result['images'] ?? [];

// Product details
$productId = $product['product_id'] ?? 0;
$productName = $product['name'] ?? 'Product';
$productDescription = $product['description'] ?? '';
// Support both old (flat) and new (nested) product structures
$brandName = $product['brand_name'] ?? ($product['brand']['name'] ?? '');
$brandId = $product['brand_id'] ?? ($product['brand']['id'] ?? 0);
$categoryName = $product['category_name'] ?? ($product['category']['name'] ?? '');
$categoryID = $product['category_id'] ?? ($product['category']['id'] ?? 0);
// Price range (prefer service-provided min/max, otherwise compute from SKU prices)
$minPrice = isset($product['min_price']) ? (float) $product['min_price'] : 0.0;
$maxPrice = isset($product['max_price']) ? (float) $product['max_price'] : 0.0;

// Fallback: compute from SKUs if min/max not provided
if (($minPrice <= 0 && $maxPrice <= 0) && !empty($skus)) {
  $prices = [];
  foreach ($skus as $sku) {
    if (isset($sku['price'])) {
      $prices[] = (float) $sku['price'];
    } elseif (isset($sku['unit_price'])) {
      $prices[] = (float) $sku['unit_price'];
    }
  }

  if (!empty($prices)) {
    $minPrice = min($prices);
    $maxPrice = max($prices);
  }
}

// Pre-rendered range text for JS to restore when no variant is selected
$priceRangeText = '';
if ($minPrice > 0 || $maxPrice > 0) {
  if (abs($minPrice - $maxPrice) < 0.00001) {
    $priceRangeText = 'RM ' . number_format($minPrice, 2);
  } else {
    $priceRangeText = 'RM ' . number_format($minPrice, 2) . ' - RM ' . number_format($maxPrice, 2);
  }
}

// Check if product exists
$productExists = !empty($product) && $productId > 0;

// Group SKUs by attributes for selection
$attributeOptions = [];
foreach ($skus as $sku) {
  if (!empty($sku['attributes'])) {
    foreach ($sku['attributes'] as $attr) {
      $attrName = $attr['name'] ?? '';
      $attrValue = $attr['value'] ?? '';
      if ($attrName && $attrValue) {
        if (!isset($attributeOptions[$attrName])) {
          $attributeOptions[$attrName] = [];
        }
        if (!in_array($attrValue, $attributeOptions[$attrName])) {
          $attributeOptions[$attrName][] = $attrValue;
        }
      }
    }
  }
}
?>

<style>
  body {
    background: #f5f5f5;
    font-family: 'Helvetica Neue', Arial, sans-serif;
  }

  .breadcrumb {
    display: flex;
    gap: 10px;
    align-items: center;
    font-size: 13px;
    margin-bottom: 30px;
  }

  .breadcrumb a {
    color: #757575;
    text-decoration: none;
    transition: color 0.2s ease;
  }

  .breadcrumb a:hover {
    color: #ff0000;
  }

  .breadcrumb span {
    color: #000000;
    font-weight: 600;
  }

  /* Product Gallery - Nike Style */
  .product-gallery {
    display: flex;
    gap: 15px;
  }

  .gallery-thumbnails {
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-height: 550px;
    overflow-y: auto;
    overflow-x: hidden;
    padding-right: 5px;
    scrollbar-width: thin;
    scrollbar-color: #ccc #f5f5f5;
  }

  .gallery-thumbnails::-webkit-scrollbar {
    width: 4px;
  }

  .gallery-thumbnails::-webkit-scrollbar-track {
    background: #f5f5f5;
  }

  .gallery-thumbnails::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 2px;
  }

  .gallery-thumbnails:empty {
    display: none;
  }

  .gallery-thumb {
    width: 70px;
    height: 70px;
    min-height: 70px;
    background: #ffffff;
    border: 2px solid #e5e5e5;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }

  .gallery-thumb:hover {
    border-color: #999999;
  }

  .gallery-thumb.active {
    border-color: #000000;
  }

  .gallery-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .gallery-main {
    flex: 1;
    position: relative;
    background: #f5f5f5;
  }

  .gallery-main-image {
    position: relative;
    width: 570px;
    height: 570px;
    max-width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #f5f5f5;
  }

  .gallery-main-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.15s ease;
  }

  .gallery-nav {
    position: absolute;
    bottom: 20px;
    right: 20px;
    display: flex;
    gap: 8px;
  }

  .gallery-nav-btn {
    width: 44px;
    height: 44px;
    background: #ffffff;
    border: 1px solid #e5e5e5;
    border-radius: 0;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    color: #000000;
    font-size: 14px;
  }

  .gallery-nav-btn:hover {
    background: #000000;
    color: #ffffff;
    border-color: #000000;
  }

  .gallery-nav-btn:active {
    transform: scale(0.95);
  }

  .product-info {
    background: #ffffff;
    border: 2px solid #e5e5e5;
    padding: 40px;
  }

  .attribute-label {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #757575;
    margin-bottom: 12px;
  }

  .attribute-options {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 25px;
  }

  .attribute-btn {
    padding: 12px 24px;
    border: 2px solid #e5e5e5;
    background: #ffffff;
    color: #000000;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .attribute-btn:hover {
    border-color: #000000;
  }

  .attribute-btn.selected {
    border-color: #000000;
    background: #000000;
    color: #ffffff;
  }

  .attribute-btn.unavailable {
    color: #cccccc;
    border-color: #e5e5e5;
    cursor: not-allowed;
    text-decoration: line-through;
  }

  .quantity-selector {
    display: flex;
    align-items: center;
    border: 2px solid #e5e5e5;
    width: fit-content;
  }

  .quantity-btn {
    width: 48px;
    height: 48px;
    background: #f5f5f5;
    border: none;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .quantity-btn:hover {
    background: #e5e5e5;
  }

  .quantity-input {
    width: 60px;
    height: 48px;
    border: none;
    border-left: 2px solid #e5e5e5;
    border-right: 2px solid #e5e5e5;
    text-align: center;
    font-size: 16px;
    font-weight: 700;
    padding: 0;
    outline: none;
  }

  .add-to-cart-btn {
    background: #ff0000;
    color: #ffffff;
    border: none;
    padding: 18px 40px;
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .add-to-cart-btn:hover {
    background: #e55f00;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 107, 0, 0.3);
  }

  .add-to-cart-btn:disabled {
    background: #cccccc;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
  }


  .sku-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
  }

  .sku-table th {
    padding: 15px 20px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #000000;
    background: #f5f5f5;
    border-bottom: 2px solid #e5e5e5;
  }

  .sku-table td {
    padding: 15px 20px;
    font-size: 14px;
    border-bottom: 1px solid #e5e5e5;
  }

  .sku-table tbody tr:hover {
    background: #fafafa;
  }

  .stock-badge {
    display: inline-block;
    padding: 4px 12px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-radius: 20px;
  }

  .stock-badge.in-stock {
    background: #e6f7ed;
    color: #00a859;
  }

  .stock-badge.low-stock {
    background: #fff5e6;
    color: #ff9800;
  }

  .stock-badge.out-of-stock {
    background: #ffebee;
    color: #f44336;
  }
</style>

<div style="max-width: 1400px; margin: 0 auto; padding: 40px 20px;">

  <!-- Breadcrumb -->
  <div class="breadcrumb">
    <a href="/Axis/">Home</a>
    <i class="fas fa-chevron-right" style="font-size: 10px; color: #cccccc;"></i>
    <a href="/Axis/products">Products</a>
    <i class="fas fa-chevron-right" style="font-size: 10px; color: #cccccc;"></i>
    <?php if ($categoryName): ?>
      <a
        href="/Axis/products?category_id=<?php echo urlencode($categoryID); ?>"><?php echo htmlspecialchars($categoryName); ?></a>
      <i class="fas fa-chevron-right" style="font-size: 10px; color: #cccccc;"></i>
    <?php endif; ?>
    <?php if ($brandName): ?>
      <a href="/Axis/products?brand_id=<?php echo urlencode($brandId); ?>"><?php echo htmlspecialchars($brandName); ?></a>
      <i class="fas fa-chevron-right" style="font-size: 10px; color: #cccccc;"></i>
    <?php endif; ?>
    <span><?php echo htmlspecialchars($productName); ?></span>
  </div>

  <?php if (!$productExists): ?>
    <!-- Product Not Found -->
    <div style="background: #ffffff; 
                    border: 2px solid #e5e5e5; 
                    padding: 80px 40px; 
                    text-align: center;">
      <i class="fas fa-search" style="font-size: 64px; color: #e5e5e5; margin-bottom: 20px;"></i>
      <h3 style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 12px;">
        Product Not Found
      </h3>
      <p style="font-size: 14px; color: #757575; margin-bottom: 30px;">
        The product you're looking for doesn't exist or has been removed.
      </p>
      <a href="/Axis/products" style="background: #000000; 
                      color: #ffffff; 
                      border: none; 
                      padding: 14px 30px; 
                      font-size: 14px;
                      font-weight: 700;
                      text-transform: uppercase;
                      letter-spacing: 1px;
                      text-decoration: none;
                      display: inline-block;">
        <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Browse Products
      </a>
    </div>
  <?php else: ?>

    <!-- Product Content -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 50px;">

      <!-- Image Gallery -->
      <div class="product-gallery" id="productGallery" data-product-id="<?php echo (int) $productId; ?>"
        data-product-name="<?php echo htmlspecialchars($productName, ENT_QUOTES); ?>">
        <!-- Gallery will be rendered by JavaScript -->
        <div class="gallery-thumbnails" id="galleryThumbnails"></div>
        <div class="gallery-main">
          <div class="gallery-main-image" id="galleryMainImage">
            <img id="mainProductImage" src="/Axis/assets/images/Axis_Default_Img.png"
              alt="<?php echo htmlspecialchars($productName); ?>">
          </div>
        </div>
      </div>

      <!-- Product Info -->
      <div class="product-info">
        <!-- Brand -->
        <?php if ($brandName): ?>
          <div style="font-size: 13px; 
                                color: #ff0000; 
                                text-transform: uppercase; 
                                letter-spacing: 1px; 
                                font-weight: 700; 
                                margin-bottom: 12px;">
            <?php echo htmlspecialchars($brandName); ?>
          </div>
        <?php endif; ?>

        <!-- Product Name -->
        <h1 style="font-size: 32px; 
                           font-weight: 900; 
                           color: #000000; 
                           margin: 0 0 15px 0;
                           line-height: 1.2;">
          <?php echo htmlspecialchars($productName); ?>
        </h1>

        <!-- Category -->
        <?php if ($categoryName): ?>
          <div style="font-size: 14px; color: #757575; margin-bottom: 20px;">
            <i class="fas fa-tag" style="margin-right: 6px;"></i>
            <?php echo htmlspecialchars($categoryName); ?>
          </div>
        <?php endif; ?>

        <!-- Price -->
        <div style="margin-bottom: 30px;">
          <div id="priceDisplay" data-range-text="<?php echo htmlspecialchars($priceRangeText, ENT_QUOTES); ?>"
            style="font-size: 32px; font-weight: 800; color: #000000;">
            <?php if (!empty($priceRangeText)): ?>
              <?php echo htmlspecialchars($priceRangeText); ?>
            <?php else: ?>
              RM 0.00
            <?php endif; ?>
          </div>
        </div>

        <!-- Attribute Selections -->
        <?php foreach ($attributeOptions as $attrName => $values): ?>
          <div class="attribute-label"><?php echo htmlspecialchars($attrName); ?></div>
          <div class="attribute-options" data-attribute="<?php echo htmlspecialchars($attrName); ?>">
            <?php foreach ($values as $value): ?>
              <button type="button" class="attribute-btn"
                data-attr-name="<?php echo htmlspecialchars($attrName, ENT_QUOTES); ?>"
                data-attr-value="<?php echo htmlspecialchars($value, ENT_QUOTES); ?>">
                <?php echo htmlspecialchars($value); ?>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>

        <!-- Quantity -->
        <div class="attribute-label">Quantity</div>
        <div style="display: flex; gap: 20px; align-items: center; margin-bottom: 30px;">
          <div class="quantity-selector">
            <button type="button" class="quantity-btn" data-change="-1">-</button>
            <input type="text" class="quantity-input" id="quantity" value="1" inputmode="numeric" pattern="[0-9]*"
              autocomplete="off" maxlength="3">
            <button type="button" class="quantity-btn" data-change="1">+</button>
          </div>
          <div id="stockInfo" style="font-size: 14px; color: #757575;">
            Select options to see availability
          </div>
        </div>

        <!-- Action Buttons -->
        <div style="display: flex; gap: 15px; margin-bottom: 30px;">
          <button class="add-to-cart-btn" id="addToCartBtn" <?php echo !$isLoggedIn ? 'disabled' : ''; ?>>
            <i class="fas fa-shopping-bag"></i>
            Add to Cart
          </button>
        </div>
        <?php if (!$isLoggedIn): ?>
        <div style="font-size: 13px; color: #757575; margin-top: -20px; margin-bottom: 30px;">
          <i class="fas fa-info-circle" style="margin-right: 5px;"></i>
          <a href="/Axis/auth/login" style="color: #ff0000; text-decoration: none; font-weight: 600;">Log in</a> to add items to your cart
        </div>
        <?php endif; ?>

        <!-- Description -->
        <?php if ($productDescription): ?>
          <div style="border-top: 1px solid #e5e5e5; padding-top: 30px;">
            <h3 style="font-size: 16px; 
                                   font-weight: 700; 
                                   color: #000000; 
                                   margin-bottom: 15px;
                                   text-transform: uppercase;
                                   letter-spacing: 0.5px;">
              Description
            </h3>
            <div style="font-size: 14px; 
                                    color: #757575; 
                                    line-height: 1.8;">
              <?php echo nl2br(htmlspecialchars($productDescription)); ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>

  <?php endif; ?>
</div>


<script>
  // ====== SKU DATA FROM PHP ======
  // $skus is an array of SKUs with attributes
  const skusData = <?php echo json_encode($skus); ?>;
  const productId = <?php echo (int) $productId; ?>;
  const productName = <?php echo json_encode($productName); ?>;
  const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;

  // Selected attributes keyed by name, e.g. { "Color": "Black", "Size": "42" }
  let selectedAttributes = {};
  let selectedSku = null;

  // Required attribute names (one selection required for each group)
  const requiredAttributes = $('.attribute-options')
    .map(function () {
      return String($(this).data('attribute') || '').trim();
    })
    .get()
    .filter(Boolean);

  function hasSelectedAllAttributes() {
    if (!requiredAttributes.length) return true; // no attributes on this product
    return requiredAttributes.every((name) => {
      return typeof selectedAttributes[name] !== 'undefined' && String(selectedAttributes[name]).trim() !== '';
    });
  }

  function getMissingAttributes() {
    return requiredAttributes.filter((name) => {
      return typeof selectedAttributes[name] === 'undefined' || String(selectedAttributes[name]).trim() === '';
    });
  }

  // ---------- Helpers to read stock/availability safely ----------
  function getSkuStock(sku) {
    if (!sku) return 0;

    // New structure: `quantity`
    if (typeof sku.quantity !== 'undefined' && sku.quantity !== null) {
      return Number(sku.quantity);
    }

    // Old structure: `stock_quantity`
    if (typeof sku.stock_quantity !== 'undefined' && sku.stock_quantity !== null) {
      return Number(sku.stock_quantity);
    }

    return 0;
  }

  function isSkuAvailable(sku) {
    if (!sku) return false;

    // If backend sends an explicit `available` flag, respect it
    if (typeof sku.available !== 'undefined' && sku.available !== null) {
      return !!sku.available;
    }

    // Fallback: available if stock > 0
    return getSkuStock(sku) > 0;
  }

  function getSkuPrice(sku) {
    if (!sku) return null;

    // New structure: `price`
    if (typeof sku.price !== 'undefined' && sku.price !== null) {
      const p = Number(sku.price);
      return Number.isFinite(p) ? p : null;
    }

    // Old structure: `unit_price`
    if (typeof sku.unit_price !== 'undefined' && sku.unit_price !== null) {
      const p = Number(sku.unit_price);
      return Number.isFinite(p) ? p : null;
    }

    return null;
  }

  function formatMoneyMYR(amount) {
    const n = Number(amount);
    if (!Number.isFinite(n)) return '';
    return `RM ${n.toFixed(2)}`;
  }

  function updatePriceInfo() {
    const $priceEl = $('#priceDisplay');
    if ($priceEl.length === 0) return;

    // If SKU selected, show exact SKU price
    if (selectedSku) {
      const price = getSkuPrice(selectedSku);
      if (price !== null) {
        $priceEl.text(formatMoneyMYR(price));
        return;
      }
    }

    // Otherwise show range (server precomputed)
    const rangeText = $priceEl.data('range-text') || '';
    $priceEl.text(rangeText !== '' ? rangeText : 'RM 0.00');
  }

  function updateStockInfo() {
    const $stockInfo = $('#stockInfo');
    const $addBtn = $('#addToCartBtn');
    if ($stockInfo.length === 0) return;

    // Must select all attribute groups first
    if (!hasSelectedAllAttributes()) {
      const missing = getMissingAttributes();
      const missingText = missing.length ? missing.join(', ') : 'all options';
      $stockInfo.html(`Select <b>${missingText}</b> to see availability`);
      $stockInfo.css('color', '#757575');
      if ($addBtn.length) $addBtn.prop('disabled', true);
      return;
    }

    // All attributes selected but no matching SKU (invalid combination)
    if (!selectedSku) {
      $stockInfo.html(
        '<span style="color: #f44336;">' +
        '<i class="fas fa-times-circle"></i> This combination is not available' +
        '</span>'
      );
      if ($addBtn.length) $addBtn.prop('disabled', true);
      return;
    }

    const stock = getSkuStock(selectedSku);
    const available = isSkuAvailable(selectedSku);

    if (!available || stock <= 0) {
      $stockInfo.html(
        '<span style="color: #f44336;">' +
        '<i class="fas fa-times-circle"></i> Out of Stock' +
        '</span>'
      );
      if ($addBtn.length) $addBtn.prop('disabled', true);
    } else if (stock <= 5) {
      $stockInfo.html(
        `<span style="color: #ff9800;">` +
        `<i class="fas fa-exclamation-triangle"></i> Only ${stock} left!` +
        `</span>`
      );
      if ($addBtn.length) $addBtn.prop('disabled', false);
    } else {
      $stockInfo.html(
        `<span style="color: #00a859;">` +
        `<i class="fas fa-check-circle"></i> In Stock (${stock} available)` +
        `</span>`
      );
      if ($addBtn.length) $addBtn.prop('disabled', false);
    }
  }

  function findMatchingSku() {
    // If no attributes selected, reset
    if (Object.keys(selectedAttributes).length === 0) {
      selectedSku = null;
      updateStockInfo();
      updatePriceInfo();
      return;
    }

    // If not all required attributes selected yet, don't try to match a SKU
    if (!hasSelectedAllAttributes()) {
      selectedSku = null;
      updateStockInfo();
      updatePriceInfo();
      validateQuantityAndUpdateUI();
      return;
    }

    // Find the first SKU that matches all selected attributes
    selectedSku = skusData.find((sku) => {
      if (!sku.attributes || !Array.isArray(sku.attributes)) return false;

      return Object.entries(selectedAttributes).every(([name, value]) => {
        return sku.attributes.some((attr) => attr.name === name && attr.value === value);
      });
    }) || null;

    updateStockInfo();
    updatePriceInfo();
    validateQuantityAndUpdateUI();
  }

  function setSelectedAttribute(attrName, attrValue, $btn) {
    // Deselect other buttons in the same attribute group
    const $group = $btn.closest('.attribute-options');
    $group.find('.attribute-btn').removeClass('selected');

    // Mark this button selected
    $btn.addClass('selected');

    // Store selection
    selectedAttributes[attrName] = attrValue;

    // Recompute SKU
    findMatchingSku();
  }

  function validateQuantityAndUpdateUI() {
    const $input = $('#quantity');
    const $stockInfo = $('#stockInfo');
    const $addBtn = $('#addToCartBtn');
    if ($input.length === 0 || $stockInfo.length === 0) return;

    // Allow user to type; treat empty/NaN as 0 while typing
    let raw = String($input.val() ?? '').trim();

    // Keep digits only (because the input is type="text")
    const sanitized = raw.replace(/[^0-9]/g, '');
    if (sanitized !== raw) {
      raw = sanitized;
      $input.val(raw);
    }

    let qty = raw === '' ? 0 : parseInt(raw, 10);
    if (!Number.isFinite(qty)) qty = 0;

    // If required attributes not selected yet, disable Add to Cart
    if (!hasSelectedAllAttributes()) {
      if ($addBtn.length) $addBtn.prop('disabled', true);
      return;
    }

    // If no SKU selected (invalid combo), disable Add to Cart
    if (!selectedSku) {
      if ($addBtn.length) $addBtn.prop('disabled', true);
      return;
    }

    const stock = getSkuStock(selectedSku);
    const available = isSkuAvailable(selectedSku);

    // If SKU itself is unavailable/out of stock, keep the existing out-of-stock UI
    if (!available || stock <= 0) {
      updateStockInfo();
      if ($addBtn.length) $addBtn.prop('disabled', true);
      return;
    }

    // Quantity must be >= 1
    if (qty <= 0) {
      $stockInfo.html(
        '<span style="color: #f44336;">' +
        '<i class="fas fa-exclamation-circle"></i> Quantity must be at least 1' +
        '</span>'
      );
      if ($addBtn.length) $addBtn.prop('disabled', true);
      return;
    }

    // Quantity cannot exceed stock
    if (stock > 0 && qty > stock) {
      $stockInfo.html(
        `<span style="color: #f44336;">` +
        `<i class="fas fa-times-circle"></i> Only ${stock} available. Reduce quantity.` +
        `</span>`
      );
      if ($addBtn.length) $addBtn.prop('disabled', true);
      return;
    }

    // Back to normal stock info (green/orange based on stock)
    updateStockInfo();
    if ($addBtn.length) $addBtn.prop('disabled', false);
  }

  function updateQuantity(change) {
    const $input = $('#quantity');
    if ($input.length === 0) return;

    let value = parseInt($input.val() || '1', 10) + change;

    if (value < 1) value = 1;
    if (value > 99) value = 99;

    $input.val(value);
    validateQuantityAndUpdateUI();
  }

  function addToCart() {
    // Check if user is logged in first
    if (!isLoggedIn) {
      showConfirmModal('Login Required', 'Please log in to add items to your cart.', {
        confirmText: 'Log In',
        cancelText: 'Cancel',
        onConfirm: function () {
          window.location.href = '/Axis/login?redirect=' + encodeURIComponent(window.location.pathname);
        }
      });
      return;
    }

    if (!hasSelectedAllAttributes()) {
      const missing = getMissingAttributes();
      const missingText = missing.length ? missing.join(', ') : 'all options';
      showAlertModal('Selection Required', `Please select ${missingText} before adding to cart.`, null, { type: 'warning' });
      return;
    }

    if (!selectedSku) {
      showAlertModal('Unavailable', 'This option combination is not available. Please choose a different combination.', null, { type: 'warning' });
      return;
    }

    const quantity = parseInt(String($('#quantity').val() || '1').trim(), 10);

    // Guard against invalid qty / exceeding stock
    if (!Number.isFinite(quantity) || quantity <= 0) {
      showAlertModal('Invalid Quantity', 'Quantity must be at least 1.', null, { type: 'warning' });
      return;
    }

    const stock = getSkuStock(selectedSku);
    if (stock > 0 && quantity > stock) {
      showAlertModal('Stock Limit', `Only ${stock} available. Please reduce quantity.`, null, { type: 'warning' });
      return;
    }

    console.log('Adding to cart:', {
      productId: productId,
      skuId: selectedSku.sku_id,
      quantity: quantity,
    });

    // POST to Cart API (JSON). Adjust this URL if your API route differs.
    const url = '/Axis/cart/api/add';

    const payload = {
      sku_id: selectedSku.sku_id,
      quantity: quantity,
    };

    const $btn = $('#addToCartBtn');
    const originalHtml = $btn.html();

    // Prevent double-click while request is in-flight
    $btn.prop('disabled', true);
    $btn.html('<i class="fas fa-spinner fa-spin"></i> Adding...');

    $.ajax({
      url: "/Axis/cart/api/add",
      method: 'POST',
      data: JSON.stringify(payload),
      contentType: 'application/json; charset=utf-8',
      dataType: 'json',
      timeout: 15000,
    })
      .done(function (resp) {
        // Expected: { success: true, ... }
        if (resp && resp.success) {
          // Optional: fire an event so header/cart badge can refresh if you implement it
          try {
            window.dispatchEvent(
              new CustomEvent('cart:updated', {
                detail: {
                  sku_id: payload.sku_id,
                  quantity: payload.quantity,
                  response: resp,
                },
              })
            );
          } catch (e) {
            // ignore
          }

          const chosenVariant = selectedSku && selectedSku.variant_name ? String(selectedSku.variant_name) : '';
          const titleText = productName ? String(productName) : 'Product';

          // Build a cleaner, single-sentence message (avoid \n because the modal may not render newlines)
          const msg = chosenVariant
            ? `${quantity} × ${titleText} (${chosenVariant}) has been added to your cart.`
            : `${quantity} × ${titleText} has been added to your cart.`;

          showConfirmModal('Added to Cart', msg, {
            confirmText: 'Go to Cart',
            cancelText: 'Continue Shopping',
            onConfirm: function () {
              window.location.href = '/Axis/cart';
            },
            onCancel: function () {
              window.location.href = '/Axis/products';
            }
          });
        } else {
          const msg =
            (resp && resp.message) ||
            'Failed to add to cart.';
          showAlertModal('Error', msg, null, { type: 'error' });
        }
      })
      .fail(function (xhr, statusText) {
        // Try to read JSON error
        let msg = 'Failed to add to cart.';
        if (statusText === 'timeout') {
          msg = 'Request timed out. Please try again.';
        }

        try {
          if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
            msg = xhr.responseJSON.message;
          } else if (xhr && typeof xhr.responseText === 'string' && xhr.responseText.trim() !== '') {
            const parsed = JSON.parse(xhr.responseText);
            if (parsed && parsed.message) msg = parsed.message;
          }
        } catch (e) {
          // ignore parse errors
        }

        console.error('Add to cart failed:', {
          status: xhr && xhr.status,
          responseText: xhr && xhr.responseText,
        });

        showAlertModal('Error', msg, null, { type: 'error' });
      })
      .always(function () {
        // Restore button UI
        $btn.html(originalHtml);

        // Re-enable only if current SKU/qty is valid
        validateQuantityAndUpdateUI();
      });
  }

  // ---------- Wire events (jQuery) ----------
  $(function () {
    // Attribute option buttons
    $(document).on('click', '.attribute-btn', function (e) {
      e.preventDefault();
      const $btn = $(this);
      const attrName = String($btn.data('attr-name') || '');
      const attrValue = String($btn.data('attr-value') || '');
      if (!attrName || !attrValue) return;
      setSelectedAttribute(attrName, attrValue, $btn);
    });

    // Quantity +/-
    $(document).on('click', '.quantity-btn', function (e) {
      e.preventDefault();
      const change = parseInt($(this).data('change'), 10) || 0;
      if (change === 0) return;
      updateQuantity(change);
    });

    // Typable quantity: validate against stock as user types
    $(document).on('input', '#quantity', function () {
      validateQuantityAndUpdateUI();
    });

    // On blur, normalize invalid values to at least 1
    $(document).on('blur', '#quantity', function () {
      let raw = String($(this).val() ?? '').trim();
      raw = raw.replace(/[^0-9]/g, '');

      let v = raw === '' ? 0 : parseInt(raw, 10);
      if (!Number.isFinite(v) || v < 1) v = 1;
      if (v > 99) v = 99;

      $(this).val(String(v));
      validateQuantityAndUpdateUI();
    });

    // Add to cart
    $('#addToCartBtn').on('click', function (e) {
      e.preventDefault();
      addToCart();
    });

    // Initial render (show price range + stock hint)
    updateStockInfo();
    updatePriceInfo();
    validateQuantityAndUpdateUI();
  });
</script>

<!-- Product Image Gallery -->
<script src="/Axis/assets/js/product-gallery.js"></script>
<!-- Alert Modal -->
<script src="/Axis/assets/js/alert-modal.js"></script>
<!-- Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>