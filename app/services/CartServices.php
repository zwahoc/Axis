<?php

namespace App\Services;

use App\Classes\Cart;
use App\Classes\Database;
use App\Classes\Product;
use App\Services\PromoServices;

class CartServices
{
    private Cart $cartDAO;
    private Product $productDAO;
    private PromoServices $promoServices;
    private $db;

    public function __construct()
    {
        $this->cartDAO = new Cart();
        $this->productDAO = new Product();
        $this->promoServices = new PromoServices();
        $this->db = Database::getInstance();
    }

    /**
     * Add an item to the cart for a specific user.
     *
     * Expected payload:
     * [
     *   'sku_id'   => int,
     *   'quantity' => int
     * ]
     *
     * @param int   $userId
     * @param array $payload
     * @return array
     */
    public function addToCart(int $userId, array $payload): array
    {
        // 1. Basic payload validation
        if (empty($payload['sku_id']) || empty($payload['quantity'])) {
            return [
                'success' => false,
                'message' => 'SKU ID and quantity are required.',
            ];
        }

        $skuId = (int) $payload['sku_id'];
        $quantity = (int) $payload['quantity'];

        if ($skuId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid SKU ID.',
            ];
        }

        if ($quantity <= 0) {
            return [
                'success' => false,
                'message' => 'Quantity must be greater than zero.',
            ];
        }

        // 2. Validate SKU exists & is available
        $sku = $this->productDAO->getSkuById($skuId);
        if (!$sku) {
            return [
                'success' => false,
                'message' => 'SKU not found.',
            ];
        }

        if (empty($sku['Availability'])) {
            return [
                'success' => false,
                'message' => 'This SKU is not available.',
            ];
        }

        $stockQty = (int) $sku['Quantity'];
        if ($stockQty <= 0) {
            return [
                'success' => false,
                'message' => 'This SKU is out of stock.',
            ];
        }

        // 3. Check if item already exists in cart
        $existing = $this->cartDAO->getCartItem($userId, $skuId);
        $currentQty = $existing ? (int) $existing['Quantity'] : 0;

        $newQty = $currentQty + $quantity;

        // 4. Validate stock against new total quantity
        if ($newQty > $stockQty) {
            return [
                'success' => false,
                'message' => 'Insufficient stock for requested quantity. Please check your cart.',
            ];
        }

        // 5. Insert or update
        if ($existing) {
            $ok = $this->cartDAO->updateCartItemQuantity($userId, $skuId, $newQty);
        } else {
            $ok = $this->cartDAO->insertCartItem($userId, $skuId, $newQty);
        }

        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update cart.',
            ];
        }

        return [
            'success' => true,
            'item' => [
                'sku_id' => $skuId,
                'quantity' => $newQty,
            ],
        ];
    }

    /**
     * Update cart quantity using an absolute value.
     *
     * Expected payload:
     * [
     *   'sku_id'   => int,  // required
     *   'quantity' => int   // required, >= 0
     * ]
     *
     * Behaviour:
     * - quantity == 0 → delete cart row (item removed).
     * - quantity > 0:
     *     - validate SKU exists & is available
     *     - validate quantity <= stock
     *     - update existing cart row
     */
    public function updateCartQuantity(int $userId, array $payload): array
    {
        // 1. Validate basic params
        if (empty($payload['sku_id']) || !isset($payload['quantity'])) {
            return [
                'success' => false,
                'message' => 'SKU ID and quantity are required.',
            ];
        }

        $skuId = (int) $payload['sku_id'];
        $quantity = (int) $payload['quantity'];

        if ($skuId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid SKU ID.',
            ];
        }

        if ($quantity < 0) {
            return [
                'success' => false,
                'message' => 'Quantity cannot be negative.',
            ];
        }

        // 2. Check if item exists in cart
        $existingCart = $this->cartDAO->getCartItem($userId, $skuId);

        if (!$existingCart) {
            return [
                'success' => false,
                'message' => 'Item is not in cart.',
            ];
        }

        // 3. If quantity == 0 → delete cart item
        if ($quantity === 0) {
            $ok = $this->cartDAO->deleteCartItem($userId, $skuId);

            if (!$ok) {
                return [
                    'success' => false,
                    'message' => 'Failed to remove item from cart.',
                ];
            }

            return [
                'success' => true,
                'item' => [
                    'sku_id' => $skuId,
                    'quantity' => 0,
                    'removed' => true,
                    'stock_quantity' => null,
                ],
            ];
        }

        // 4. For quantity > 0, validate SKU + stock
        $sku = $this->productDAO->getSkuById($skuId);
        if (!$sku) {
            return [
                'success' => false,
                'message' => 'SKU not found.',
            ];
        }

        if (empty($sku['Availability'])) {
            return [
                'success' => false,
                'message' => 'This SKU is not available.',
            ];
        }

        $stockQty = (int) $sku['Quantity'];

        if ($stockQty <= 0) {
            return [
                'success' => false,
                'message' => 'This SKU is out of stock.',
            ];
        }

        if ($quantity > $stockQty) {
            return [
                'success' => false,
                'message' => "Only {$stockQty} units are available for this item.",
            ];
        }

        // 5. Persist the new quantity
        $ok = $this->cartDAO->updateCartItemQuantity($userId, $skuId, $quantity);

        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update cart.',
            ];
        }

        return [
            'success' => true,
            'item' => [
                'sku_id' => $skuId,
                'quantity' => $quantity,
                'removed' => false,
                'stock_quantity' => $stockQty,
            ],
        ];
    }

    /**
     * Delete a single cart item.
     *
     * Expected payload:
     * [
     *   'sku_id' => int  // required
     * ]
     */
    public function deleteCartItem(int $userId, array $payload): array
    {
        if (empty($payload['sku_id'])) {
            return [
                'success' => false,
                'message' => 'SKU ID is required.',
            ];
        }

        $skuId = (int) $payload['sku_id'];

        if ($skuId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid SKU ID.',
            ];
        }

        // Optional: check if it exists in cart first
        $existing = $this->cartDAO->getCartItem($userId, $skuId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Item is not in cart.',
            ];
        }

        $ok = $this->cartDAO->deleteCartItem($userId, $skuId);

        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to delete cart item.',
            ];
        }

        return [
            'success' => true,
            'sku_id' => $skuId,
        ];
    }

    /**
     * Get full cart for a user: items + totals + flags.
     *
     * @param int $userId
     * @return array
     */
    public function getCart(int $userId): array
    {
        $rows = $this->cartDAO->getCart($userId);

        $items = [];
        $totalQuantity = 0;
        $subtotal = 0.0;

        $hasOutOfStock = false;
        $hasExceedsStock = false;

        foreach ($rows as $row) {
            $skuId = isset($row['sku_id']) ? (int) $row['sku_id'] : null;
            $cartQty = isset($row['cart_quantity']) ? (int) $row['cart_quantity'] : 0;
            $stockQty = isset($row['stock_quantity']) ? (int) $row['stock_quantity'] : 0;
            $unitPrice = isset($row['unit_price']) ? (float) $row['unit_price'] : 0.0;
            $availability = $row['availability'] ?? 0;

            // MySQL TINYINT(1) may come as "0"/"1"
            $available = (bool) $availability;

            $outOfStock = !$available || $stockQty <= 0;
            $exceedsStock = !$outOfStock && $cartQty > $stockQty;
            $canCheckoutItem = !$outOfStock && !$exceedsStock;

            $lineSubtotal = $cartQty * $unitPrice;

            $items[] = [
                'sku_id' => $skuId,
                'product_id' => isset($row['product_id']) ? (int) $row['product_id'] : null,
                'product_name' => $row['product_name'] ?? null,
                'brand_name' => $row['brand_name'] ?? null,
                'variant_name' => $row['variant_name'] ?? null,
                'unit_price' => $unitPrice,
                'cart_quantity' => $cartQty,
                'stock_quantity' => $stockQty,
                'available' => $available,
                'out_of_stock' => $outOfStock,
                'exceeds_stock' => $exceedsStock,
                'can_checkout_item' => $canCheckoutItem,
                'subtotal' => $lineSubtotal,
                'primary_image_id' => isset($row['primary_image_id']) ? (int) $row['primary_image_id'] : null,
            ];

            $totalQuantity += $cartQty;
            $subtotal += $lineSubtotal;
            if ($outOfStock) {
                $hasOutOfStock = true;
            }
            if ($exceedsStock) {
                $hasExceedsStock = true;
            }
        }

        $itemsCount = count($items);
        $canCheckoutAll = $itemsCount > 0 && !$hasOutOfStock && !$hasExceedsStock;

        // Base cart data
        $cartData = [
            'items' => $items,
            'totals' => [
                'items_count' => $itemsCount,
                'total_quantity' => $totalQuantity,
                'subtotal' => $subtotal,
                'has_out_of_stock_items' => $hasOutOfStock,
                'has_exceeds_stock_items' => $hasExceedsStock,
                'can_checkout_all' => $canCheckoutAll,
                'currency' => 'MYR',
            ],
        ];

        // Attach eligible promos based on current cart subtotal
        // This delegates to PromoServices so promo rules stay centralised.
        try {
            $eligibleResult = $this->promoServices->getEligiblePromosForAmount($subtotal);

            $cartData['eligible_promos'] = $eligibleResult['promos'] ?? [];
            $cartData['eligible_promos_count'] = (int) ($eligibleResult['total'] ?? 0);

            error_log(
                'CartServices::getCart eligible_promos_count = ' .
                $cartData['eligible_promos_count']
            );
        } catch (\Throwable $e) {
            error_log('CartServices::getCart eligible promos error: ' . $e->getMessage());
            $cartData['eligible_promos'] = [];
            $cartData['eligible_promos_count'] = 0;
        }

        return $cartData;
    }

    public function validatePromoForCurrentCart(int $userId, string $code): array
    {
        $cart = $this->getCart($userId);
        $items = $cart['items'] ?? [];
        $totals = $cart['totals'] ?? [];

        if (empty($items)) {
            return [
                'success' => false,
                'message' => 'Your cart is empty.',
            ];
        }

        $subtotal = (float) ($totals['subtotal'] ?? 0);
        if ($subtotal <= 0) {
            return [
                'success' => false,
                'message' => 'Cart subtotal must be greater than 0.',
            ];
        }

        return $this->promoServices->validatePromoForAmount($code, $subtotal);
    }

    public function getCartSubtotal(int $userId): array
    {
        $cart = $this->getCart($userId);
        return $cart['totals'] ?? [];
    }
}