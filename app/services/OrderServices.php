<?php
namespace App\Services;

use App\Classes\Order;
use App\Classes\Address;
use App\Classes\Cart;
use App\Classes\Product;
use App\Classes\Promo;
use App\Classes\Database;
use App\Classes\Payment;
use App\Classes\User;
use App\Services\PromoServices;
use App\Services\MailerService;

class OrderServices
{
    private Order $orderDAO;
    private Address $addressDAO;
    private Cart $cartDAO;
    private Product $productDAO;
    private Promo $promoDAO;
    private Payment $paymentDAO;
    private User $userDAO;
    private PromoServices $promoServices;
    private MailerService $mailerService;

    public function __construct()
    {
        $db = Database::getInstance(); // returns PDO
        $this->orderDAO = new Order();
        $this->cartDAO = new Cart();
        $this->productDAO = new Product();
        $this->addressDAO = new Address($db);
        $this->promoDAO = new Promo();
        $this->paymentDAO = new Payment();
        $this->userDAO = new User($db);
        $this->promoServices = new PromoServices();
        $this->mailerService = new MailerService();
    }

    /* ================
    #region VALIDATION
    ================ */
    /**
     * Validate the current user's cart before creating an order.
     *
     * Rules:
     * - Cart must not be empty
     * - Each SKU must exist
     * - Each SKU must be available
     * - Each SKU must have enough stock for the requested quantity
     *
     * Returns a structured result:
     * [
     *   'ok'     => bool,
     *   'reason' => 'empty_cart' | null,
     *   'items'  => [
     *          [
     *            'sku_id' => int,
     *           'cart_quantity' => int,
     *           'stock_quantity' => int,
     *           'unit_price' => float,
     *           'line_subtotal' => float,
     *           'product_id' => int,
     *           'product_name' => string,
     *           'variant_name' => string,
     *           'brand_name' => string,
     *          ],
     *      ...],
     *   'totals' => [
     *                  'validated_items_count' => int,
     *                  'validated_total_quantity' => int,
     *                  'validated_subtotal' => float,
     *                  'currency' => 'MYR',
     *               ],
     *   'errors' => [
     *       'has_missing_skus'       => bool,
     *       'has_unavailable_skus'   => bool,
     *       'has_insufficient_stock' => bool,
     *       'missing_skus' => [
     *           [
     *             'sku_id'        => int,
     *             'cart_quantity' => int,
     *             'product_name'  => ?string,
     *             'variant_name'  => ?string,
     *             'brand_name'    => ?string,
     *           ],
     *           ...
     *       ],
     *       'unavailable_skus' => [
     *           [
     *             'sku_id'        => int,
     *             'cart_quantity' => int,
     *             'product_name'  => ?string,
     *             'variant_name'  => ?string,
     *             'brand_name'    => ?string,
     *           ],
     *           ...
     *       ],
     *       'insufficient_stock' => [
     *           [
     *             'sku_id'        => int,
     *             'cart_quantity' => int,
     *             'stock_quantity'=> int,
     *             'product_name'  => ?string,
     *             'variant_name'  => ?string,
     *             'brand_name'    => ?string,
     *           ],
     *           ...
     *       ],
     *   ],
     * ]
     */
    public function validateCartForCheckout(int $userId): array
    {
        // 1. Load cart rows with product/SKU/brand details
        $rows = $this->cartDAO->getCart($userId);

        // If cart is empty, short-circuit
        if (empty($rows)) {
            return [
                'ok' => false,
                'reason' => 'empty_cart',
                'items' => [],
                'totals' => [
                    'validated_items_count' => 0,
                    'validated_total_quantity' => 0,
                    'validated_subtotal' => 0.0,
                    'currency' => 'MYR',
                ],
                'errors' => [
                    'has_missing_skus' => false,
                    'has_unavailable_skus' => false,
                    'has_insufficient_stock' => false,
                    'missing_skus' => [],
                    'unavailable_skus' => [],
                    'insufficient_stock' => [],
                ],
            ];
        }

        $missingSkus = [];
        $unavailableSkus = [];
        $insufficientStock = [];
        $validItems = [];
        // Totals for validated (fully valid) items
        $validatedSubtotal = 0.0;
        $validatedTotalQty = 0;

        foreach ($rows as $row) {
            // Normalize raw DB row
            $skuId = isset($row['sku_id']) ? (int) $row['sku_id'] : null;
            $cartQty = (int) ($row['cart_quantity'] ?? 0);
            $stockQty = $row['stock_quantity'] !== null ? (int) $row['stock_quantity'] : 0;
            $unitPrice = $row['unit_price'] !== null ? (float) $row['unit_price'] : 0.0;
            $availability = $row['availability']; // can be null/0/1
            $variantName = $row['variant_name'] ?? null;
            $productId = $row['product_id'] ?? null;
            $productName = $row['product_name'] ?? null;
            $brandName = $row['brand_name'] ?? null;

            // "Exists" = has a product & SKU row; because LEFT JOIN could give nulls
            $exists = $productId !== null && $unitPrice > 0;

            // --- Rule 1: SKU exists ---
            if (!$exists || $skuId === null) {
                $missingSkus[] = [
                    'sku_id' => $skuId,
                    'cart_quantity' => $cartQty,
                    'product_name' => $productName,
                    'variant_name' => $variantName,
                    'brand_name' => $brandName,
                ];
                // Skip further checks for this line
                continue;
            }

            // Cast availability to bool safely
            $isAvailable = (bool) $availability;

            // --- Rule 2: SKU available ---
            if (!$isAvailable) {
                $unavailableSkus[] = [
                    'sku_id' => $skuId,
                    'cart_quantity' => $cartQty,
                    'product_name' => $productName,
                    'variant_name' => $variantName,
                    'brand_name' => $brandName,
                ];
                continue;
            }

            // --- Rule 3: Stock enough ---
            if ($stockQty < $cartQty) {
                $insufficientStock[] = [
                    'sku_id' => $skuId,
                    'cart_quantity' => $cartQty,
                    'stock_quantity' => $stockQty,
                    'product_name' => $productName,
                    'variant_name' => $variantName,
                    'brand_name' => $brandName,
                ];
                continue;
            }

            // If we reach here, this line is valid and can be used to create the order
            $lineSubtotal = $cartQty * $unitPrice;
            $validatedSubtotal += $lineSubtotal;
            $validatedTotalQty += $cartQty;

            $validItems[] = [
                'sku_id' => $skuId,
                'cart_quantity' => $cartQty,
                'stock_quantity' => $stockQty,
                'unit_price' => $unitPrice,
                'line_subtotal' => $lineSubtotal,
                'product_id' => $productId,
                'product_name' => $productName,
                'variant_name' => $variantName,
                'brand_name' => $brandName,
                'primary_image_id' => isset($row['primary_image_id']) ? (int) $row['primary_image_id'] : null,
            ];
        }

        // If there are any issues, we mark ok=false and return all details
        if (!empty($missingSkus) || !empty($unavailableSkus) || !empty($insufficientStock)) {
            return [
                'ok' => false,
                'reason' => null,
                'items' => $validItems,
                'totals' => [
                    'validated_items_count' => count($validItems),
                    'validated_total_quantity' => $validatedTotalQty,
                    'validated_subtotal' => $validatedSubtotal,
                    'currency' => 'MYR',
                ],
                'errors' => [
                    'has_missing_skus' => !empty($missingSkus),
                    'has_unavailable_skus' => !empty($unavailableSkus),
                    'has_insufficient_stock' => !empty($insufficientStock),
                    'missing_skus' => $missingSkus,
                    'unavailable_skus' => $unavailableSkus,
                    'insufficient_stock' => $insufficientStock,
                ],
            ];
        }

        // All good
        return [
            'ok' => true,
            'reason' => null,
            'items' => $validItems,
            'totals' => [
                'validated_items_count' => count($validItems),
                'validated_total_quantity' => $validatedTotalQty,
                'validated_subtotal' => $validatedSubtotal,
                'currency' => 'MYR',
            ],
            'errors' => [
                'has_missing_skus' => false,
                'has_unavailable_skus' => false,
                'has_insufficient_stock' => false,
                'missing_skus' => [],
                'unavailable_skus' => [],
                'insufficient_stock' => [],
            ],
        ];
    }

    #endregion

    /* ================
    #region CREATE ORDER
    ================ */

    /**
     * Create a new order from the current user's cart.
     *
     * Expected payload ($data):
     * {
     *   "address_id": 1,          // required
     *   "promo_code": "DISCOUNT10",          // optional (voucher / promo id)
     *   "ttl_minutes": 15         // optional, default 15
     * }
     */
    public function createOrderFromCart(int $userId, array $data): array
    {
        // 1) Validate cart + SKUs + stock
        $validation = $this->validateCartForCheckout($userId);

        if (!$validation['ok']) {
            if (($validation['reason'] ?? null) === 'empty_cart') {
                return [
                    'success' => false,
                    'message' => 'Cart is empty.',
                    'code' => 200,
                ];
            }

            // Detailed item-level errors (for frontend UX)
            return [
                'success' => false,
                'message' => 'Some items in your cart are not available.',
                'code' => 200,
                'errors' => $validation['errors'],
            ];
        }

        // From here on, use only normalized valid items
        $validItems = $validation['items'];

        // 2) Validate address
        $addressId = isset($data['address_id']) ? (int) $data['address_id'] : 0;
        if ($addressId <= 0) {
            return [
                'success' => false,
                'message' => 'address_id is required.',
                'code' => 400,
            ];
        }

        $address = $this->addressDAO->getAddressByID($addressId, $userId);
        if (!$address) {
            return [
                'success' => false,
                'message' => 'Invalid address for this user.',
                'code' => 200,
            ];
        }

        // 3) Normalize optional inputs
        $promoCodeString = null;
        if (isset($data['promo_code']) && $data['promo_code'] !== '' && $data['promo_code'] !== null) {
            $promoCodeString = trim((string) $data['promo_code']);
        }

        // Delivery charge is system-calculated (free for >= 500, otherwise 25)

        $ttlMinutes = isset($data['ttl_minutes'])
            ? max(1, (int) $data['ttl_minutes'])
            : 15;

        // 4) Compute pricing + promo in one place
        $pricing = $this->computeOrderPricing($validItems, $promoCodeString);
        if (!$pricing['success']) {
            // e.g. invalid / unavailable promo
            return [
                'success' => false,
                'message' => $pricing['message'] ?? 'Failed to apply promotion.',
                'code' => 200,
            ];
        }

        // 5) Persist: create order, then snapshot items + decrease stock, inside a transaction
        try {
            $db = Database::getInstance(); // PDO
            $db->beginTransaction();

            // 5a) Create Sales_Order header
            $orderHeader = $this->createSalesOrderRecord(
                $userId,
                $addressId,
                $pricing,
                $pricing['promo_id'],
                $ttlMinutes
            );

            if (!($orderHeader['success'] ?? false)) {
                $db->rollBack();
                return $orderHeader;
            }

            $orderId = (int) $orderHeader['order_id'];

            // 5b) Create Order_Product rows + decrease stock + clear cart
            $stockResult = $this->applyOrderItemsAndStock(
                $userId,
                $orderId,
                $validItems
            );

            if (!($stockResult['success'] ?? false)) {
                $db->rollBack();
                return $stockResult;
            }

            $db->commit();

            return [
                'success' => true,
                'message' => 'Order created successfully.',
                'data' => [
                    'order_id' => $orderId,
                    'pay_ref_no' => $orderHeader['pay_ref_no'] ?? null,
                    'before_price' => $pricing['before_price'],
                    'discount_amount' => $pricing['discount_amount'],
                    'delivery_charge' => $pricing['delivery_charge'],
                    'final_price' => $pricing['final_price'],
                    'expires_at' => $orderHeader['expires_at'] ?? null,
                    'promo_code' => $pricing['promo_code'],
                    'promo_id' => $pricing['promo_id'],
                ],
            ];
        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('OrderService::createOrderFromCart error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to create order. Please try again later.',
                'code' => 500,
            ];
        }
    }

    /**
     * Step 1: Compute pricing and promo logic in one method.
     *
     * @param array       $validItems     Cart items that passed validation.
     * @param string|null $promoCode     Optional promo code string (e.g. 'DISCOUNT10').
     *
     * @return array{
     *   success: bool,
     *   message?: string,
     *   before_price: float,
     *   discount_amount: float,
     *   delivery_charge: float,
     *   final_price: float,
     *   promo_id: ?int,
     *   promo_code: ?string
     * }
     */
    private function computeOrderPricing(
        array $validItems,
        ?string $promoCode
    ): array {
        // 1) Sum up cart total (before any discounts)
        $beforePrice = 0.0;

        foreach ($validItems as $item) {
            $qty = (int) ($item['cart_quantity'] ?? 0);
            $price = (float) ($item['unit_price'] ?? 0.0);
            $beforePrice += $qty * $price;
        }

        // Delivery charge rule:
        // - Subtotal >= 500 => free delivery
        // - Subtotal <  500 => 25 delivery charge
        $deliveryCharge = ($beforePrice >= 500.0) ? 0.0 : 25.0;

        $discountAmount = 0.0;
        $promoId = null;

        // 2) If promo code supplied, validate it against the subtotal
        if ($promoCode !== null && $promoCode !== '') {
            $promoResult = $this->promoServices->validatePromoForAmount($promoCode, $beforePrice);

            if (!($promoResult['success'] ?? false)) {
                return [
                    'success' => false,
                    'message' => $promoResult['message'] ?? 'Invalid promo code.',
                    'before_price' => $beforePrice,
                    'discount_amount' => 0.0,
                    'delivery_charge' => $deliveryCharge,
                    'final_price' => max(0.0, $beforePrice + $deliveryCharge),
                    'promo_id' => null,
                    'promo_code' => $promoCode,
                ];
            }

            $promoId = isset($promoResult['promo_id']) ? (int) $promoResult['promo_id'] : null;
            $discountAmount = isset($promoResult['discount_amount'])
                ? (float) $promoResult['discount_amount']
                : 0.0;
        }

        $finalPrice = max(0.0, $beforePrice - $discountAmount + $deliveryCharge);

        return [
            'success' => true,
            'before_price' => $beforePrice,
            'discount_amount' => $discountAmount,
            'delivery_charge' => $deliveryCharge,
            'final_price' => $finalPrice,
            'promo_id' => $promoId,
            'promo_code' => $promoCode,
        ];
    }

    /**
     * Step 2: Create Sales_Order header only (no items, no stock changes).
     *
     * @param int   $userId
     * @param int   $addressId
     * @param array $pricing     Result from computeOrderPricing()
     * @param int|null $promoCodeId
     * @param int   $ttlMinutes
     *
     * @return array ['success' => bool, 'order_id' => int, 'pay_ref_no' => string, 'expires_at' => string, ...]
     */
    private function createSalesOrderRecord(int $userId, int $addressId, array $pricing, ?int $promoCodeId, int $ttlMinutes): array
    {
        // Generate expiry timestamp
        $now = new \DateTimeImmutable('now');
        $expiresAt = $now->modify('+' . $ttlMinutes . ' minutes')->format('Y-m-d H:i:s');

        // delegate to DAO to insert Sales_Order row only
        return $this->orderDAO->createSalesOrderHeader(
            $userId,
            $addressId,
            $pricing['before_price'],
            $pricing['discount_amount'],
            $pricing['delivery_charge'],
            $pricing['final_price'],
            $promoCodeId,
            $expiresAt
        );
    }

    /**
     * Step 3: Snapshot order items + decrease stock levels + clear cart.
     *
     * @param int   $userId
     * @param int   $orderId
     * @param array $validItems
     *
     * @return array ['success' => bool, 'message' => string?]
     */
    private function applyOrderItemsAndStock(int $userId, int $orderId, array $validItems): array
    {
        // Create Order_Product rows from valid cart items
        $okItems = $this->orderDAO->insertOrderProducts($orderId, $validItems);

        if (!$okItems) {
            return [
                'success' => false,
                'message' => 'Failed to create order items.',
            ];
        }

        // Decrease stock levels for each SKU
        $okStock = $this->productDAO->decreaseStockForItems($validItems);

        if (!$okStock) {
            return [
                'success' => false,
                'message' => 'Failed to update stock levels.',
            ];
        }

        // Clear cart for this user (you can implement this in Cart DAO)
        $this->cartDAO->clearCart($userId);

        return [
            'success' => true,
        ];
    }

    /**
     * Restore stock for all items in an order.
     *
     * Called when an order is cancelled or expires to return
     * the reserved stock back to the SKU inventory.
     *
     * @param int $orderId
     * @return bool true if stock was restored successfully
     */ 
    private function restoreStockForOrder(int $orderId): bool
    {
        // Get order items
        $items = $this->orderDAO->getOrderItems($orderId);

        if (empty($items)) {
            // No items to restore
            return true;
        }

        // Restore stock for each item
        $ok = $this->productDAO->restoreStockForItems($items);

        if ($ok) {
            error_log("Stock restored for order #{$orderId}: " . count($items) . " item(s)");
        } else {
            error_log("Failed to restore stock for order #{$orderId}");
        }

        return $ok;
    }

    #endregion

    /* ================
    #region GET ORDER
    ================ */

    /**
     * Get paginated list of orders for a user.
     *
     * @param int   $userId
     * @param array $filters ['status_code', 'start_date', 'end_date']
     * @param int   $page
     * @param int   $perPage
     */
    public function getOrdersForUser(int $userId, array $filters, int $page, int $perPage): array
    {
        // Normalise filters a bit
        if (!empty($filters['status_code'])) {
            $filters['status_code'] = strtoupper(trim($filters['status_code']));
        }

        if (!empty($filters['start_date'])) {
            $filters['start_date'] = trim($filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $filters['end_date'] = trim($filters['end_date']);
        }

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $total = $this->orderDAO->countOrdersForUser($userId, $filters);

        $orders = [];
        if ($total > 0) {
            $orders = $this->orderDAO->getOrdersForUser($userId, $filters, $perPage, $offset);
        }

        return [
            'orders' => $orders,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Get a single order detail (header + address + items) for the given user.
     *
     * Returns null if not found or does not belong to user.
     *
     * @return array|null
     */
    public function getOrderDetailForUser(int $userId, int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        // 1) Load header (includes address + status + promo info)
        $header = $this->orderDAO->getOrderHeaderForUser($userId, $orderId);
        if (!$header) {
            return null;
        }

        // 2) Load items
        $items = $this->orderDAO->getOrderItems($orderId);

        // 3) Build order block (include promo fields)
        $order = [
            'order_id' => (int) $header['order_id'],
            'pay_ref_no' => $header['pay_ref_no'],
            'status_code' => $header['status_code'],
            'status_label' => $header['status_label'],
            'order_date' => $header['order_date'],
            'deliver_date' => $header['deliver_date'],
            'expires_at' => $header['expires_at'],
            'before_price' => (float) $header['before_price'],
            'discount_amount' => (float) $header['discount_amount'],
            'delivery_charge' => (float) $header['delivery_charge'],
            'final_price' => (float) $header['final_price'],

            'promo_code_id' => $header['promo_code_id'] !== null
                ? (int) $header['promo_code_id']
                : null,
            'promo_code' => $header['promo_code'] ?? null,
            'promo_name' => $header['promo_name'] ?? null,
            'promo_desc' => $header['promo_desc'] ?? null,
            'promo_discount_rate' => $header['promo_discount_rate'] !== null
                ? (float) $header['promo_discount_rate']
                : null,
        ];

        // 4) Address block
        $address = [
            'address_id' => (int) $header['address_id'],
            'recipient_name' => $header['recipient_name'],
            'phone' => $header['phone'],
            'address1' => $header['address1'],
            'address2' => $header['address2'],
            'address3' => $header['address3'],
            'postcode' => $header['postcode'],
            'state' => $header['state'],
            'country' => $header['country'],
        ];

        // 5) Optional payment block (latest SUCCEEDED payment, if any)
        $paymentInfo = null;
        $paymentRow = $this->paymentDAO->getLatestSucceededPaymentForOrder((int) $header['order_id']);

        if ($paymentRow) {
            $paymentInfo = [
                'payment_id' => (int) $paymentRow['PaymentID'],
                'gateway_payment_id' => $paymentRow['GatewayPaymentID'] ?? null,
                'payment_intent_id' => $paymentRow['PaymentIntentID'] ?? null,
                'amount' => isset($paymentRow['Amount']) ? (float) $paymentRow['Amount'] : null,
                'currency' => $paymentRow['Currency'] ?? null,
                'status' => $paymentRow['Status'] ?? null,
                'card_brand' => $paymentRow['CardBrand'] ?? null,
                'card_last4' => $paymentRow['CardLast4'] ?? null,
                'paid_at' => $paymentRow['CreatedAt'] ?? null,
            ];
        }

        return [
            'order' => $order,
            'address' => $address,
            'items' => $items,
            'payment' => $paymentInfo,
        ];
    }

    #endregion

    /* ================
    #region UPDATE ORDER
    ================ */

    /**
     * Update order status with basic transition rules.
     *
     * @param int    $orderId
     * @param string $newStatusCode e.g. 'PAID', 'SHIPPED', 'DELIVERED', 'CANCELLED', 'EXPIRED'
     *
     * @return array [
     *   'success' => bool,
     *   'message' => string,
     *   'code'    => int,   // http status
     *   'data'    => [ 'order_id', 'old_status', 'new_status', 'pay_ref_no' ]
     * ]
     */
    public function updateOrderStatus(int $orderId, string $newStatusCode): array
    {
        $newStatusCode = strtoupper(trim($newStatusCode));

        if ($orderId <= 0 || $newStatusCode === '') {
            return [
                'success' => false,
                'message' => 'order_id and new_status are required.',
                'code' => 400,
            ];
        }

        // 1) Load existing order
        $order = $this->orderDAO->getOrderById($orderId);
        if (!$order) {
            return [
                'success' => false,
                'message' => 'Order not found.',
                'code' => 200,
            ];
        }

        $oldStatusCode = $order['status_code'] ?? null;

        if ($oldStatusCode === null) {
            return [
                'success' => false,
                'message' => 'Current order status is invalid.',
                'code' => 500,
            ];
        }

        // 2) Validate allowed transitions
        $allowedTransitions = [
            'PENDING_PAYMENT' => ['PAID', 'CANCELLED', 'EXPIRED'],
            'PAID' => ['SHIPPED', 'CANCELLED'],
            'SHIPPED' => ['DELIVERED'],
            'DELIVERED' => [], // terminal
            'CANCELLED' => [], // terminal
            'EXPIRED' => [], // terminal
        ];

        $upperOld = strtoupper($oldStatusCode);
        $allowedNext = $allowedTransitions[$upperOld] ?? [];

        if (!in_array($newStatusCode, $allowedNext, true)) {
            return [
                'success' => false,
                'message' => "Status change from {$upperOld} to {$newStatusCode} is not allowed.",
                'code' => 200,
            ];
        }

        // 3) Resolve StatusID for new status
        $newStatusId = $this->orderDAO->getStatusIdByCode($newStatusCode);
        if ($newStatusId <= 0) {
            return [
                'success' => false,
                'message' => "Unknown status code: {$newStatusCode}.",
                'code' => 500,
            ];
        }

        // 5) Perform DB update
        $ok = $this->orderDAO->updateOrderStatus($orderId, $newStatusId);

        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update order status.',
                'code' => 500,
            ];
        }

        // 5b) If order is CANCELLED or EXPIRED, restore stock
        if ($newStatusCode === 'CANCELLED' || $newStatusCode === 'EXPIRED') {
            $this->restoreStockForOrder($orderId);
        }

        // 6) Send email notification to user
        $this->sendOrderStatusNotification(
            $orderId,
            $order['user_id'] ?? null,
            $order['pay_ref_no'] ?? null,
            $upperOld,
            $newStatusCode
        );

        return [
            'success' => true,
            'message' => 'Order status updated successfully.',
            'code' => 200,
            'data' => [
                'order_id' => (int) $orderId,
                'pay_ref_no' => $order['pay_ref_no'] ?? null,
                'old_status' => $upperOld,
                'new_status' => $newStatusCode,
            ],
        ];
    }

    /**
     * Send order status update notification email to user.
     *
     * This is a fire-and-forget operation - it will not block or fail the
     * status update if the email fails to send.
     *
     * @param int         $orderId
     * @param int|null    $userId
     * @param string|null $payRefNo
     * @param string      $oldStatus
     * @param string      $newStatus
     */
    private function sendOrderStatusNotification(
        int $orderId,
        ?int $userId,
        ?string $payRefNo,
        string $oldStatus,
        string $newStatus
    ): void {
        try {
            // Skip if no user ID
            if ($userId === null || $userId <= 0) {
                error_log("OrderServices::sendOrderStatusNotification - No user ID for order {$orderId}");
                return;
            }

            // Get user details
            $user = $this->userDAO->getUserByID($userId);
            if (!$user || empty($user['Email'])) {
                error_log("OrderServices::sendOrderStatusNotification - User not found or no email for user {$userId}");
                return;
            }

            $email = $user['Email'];
            $username = $user['Username'] ?? 'Customer';
            $orderRef = $payRefNo ?? "Order #{$orderId}";

            // Send the email (fire-and-forget, log errors but don't throw)
            $result = $this->mailerService->sendOrderStatusUpdateEmail(
                $email,
                $username,
                $orderRef,
                $oldStatus,
                $newStatus
            );

            if (!$result['success']) {
                error_log("OrderServices::sendOrderStatusNotification - Failed to send email: " . ($result['message'] ?? 'Unknown error'));
            }
        } catch (\Throwable $e) {
            // Log but don't throw - email failure should not affect order status update
            error_log("OrderServices::sendOrderStatusNotification error: " . $e->getMessage());
        }
    }

    /* ================
    #region ADMIN GET ORDER
    ================ */

    /**
     * Get paginated list of all orders (admin view).
     *
     * @param array $filters ['status_code' => 'PAID' | 'PENDING_PAYMENT' | ...]
     * @param int   $page
     * @param int   $perPage
     *
     * @return array [
     *   'orders'   => [...],
     *   'total'    => int,
     *   'page'     => int,
     *   'per_page' => int
     * ]
     */
    public function getAllOrders(array $filters, int $page, int $perPage): array
    {
        if (!empty($filters['status_code'])) {
            $filters['status_code'] = strtoupper(trim($filters['status_code']));
        }

        if (!empty($filters['start_date'])) {
            $filters['start_date'] = trim($filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $filters['end_date'] = trim($filters['end_date']);
        }

        if (!empty($filters['search'])) {
            $filters['search'] = trim($filters['search']);
        }

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $total = $this->orderDAO->countAllOrders($filters);

        $orders = [];
        if ($total > 0) {
            $orders = $this->orderDAO->getAllOrders($filters, $perPage, $offset);
        }

        return [
            'orders' => $orders,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Get full order detail for admin (no user restriction).
     *
     * @param int $orderId
     * @return array|null
     */
    public function getOrderDetailForAdmin(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        $header = $this->orderDAO->getOrderHeaderForAdmin($orderId);
        if (!$header) {
            return null;
        }

        $items = $this->orderDAO->getOrderItems($orderId);

        $order = [
            'order_id' => (int) $header['order_id'],
            'pay_ref_no' => $header['pay_ref_no'],
            'status_code' => $header['status_code'],
            'status_label' => $header['status_label'],
            'order_date' => $header['order_date'],
            'deliver_date' => $header['deliver_date'],
            'expires_at' => $header['expires_at'],
            'before_price' => (float) $header['before_price'],
            'discount_amount' => (float) $header['discount_amount'],
            'delivery_charge' => (float) $header['delivery_charge'],
            'final_price' => (float) $header['final_price'],

            'promo_code_id' => $header['promo_code_id'] !== null
                ? (int) $header['promo_code_id']
                : null,
            'promo_code' => $header['promo_code'] ?? null,
            'promo_name' => $header['promo_name'] ?? null,
            'promo_desc' => $header['promo_desc'] ?? null,
            'promo_discount_rate' => $header['promo_discount_rate'] !== null
                ? (float) $header['promo_discount_rate']
                : null,

            'user_id' => $header['user_id'] ?? null,
            'username' => $header['username'] ?? null,
            'email' => $header['email'] ?? null,
        ];

        $address = [
            'address_id' => (int) $header['address_id'],
            'recipient_name' => $header['recipient_name'],
            'phone' => $header['phone'],
            'address1' => $header['address1'],
            'address2' => $header['address2'],
            'address3' => $header['address3'],
            'postcode' => $header['postcode'],
            'state' => $header['state'],
            'country' => $header['country'],
        ];

        $paymentInfo = null;
        $paymentRow = $this->paymentDAO->getLatestSucceededPaymentForOrder((int) $header['order_id']);

        if ($paymentRow) {
            $paymentInfo = [
                'payment_id' => (int) $paymentRow['PaymentID'],
                'gateway_payment_id' => $paymentRow['GatewayPaymentID'] ?? null,
                'payment_intent_id' => $paymentRow['PaymentIntentID'] ?? null,
                'amount' => isset($paymentRow['Amount']) ? (float) $paymentRow['Amount'] : null,
                'currency' => $paymentRow['Currency'] ?? null,
                'status' => $paymentRow['Status'] ?? null,
                'card_brand' => $paymentRow['CardBrand'] ?? null,
                'card_last4' => $paymentRow['CardLast4'] ?? null,
                'paid_at' => $paymentRow['CreatedAt'] ?? null,
            ];
        }

        return [
            'order' => $order,
            'address' => $address,
            'items' => $items,
            'payment' => $paymentInfo,
            // plus any admin-only fields you want to add later (user info, etc.)
        ];
    }

    #endregion

    /* ================
    #region Payment SUCCESS
    ================ */


    /**
     * Build info for payment success callback page (JSON).
     *
     * @param int         $userId
     * @param int         $orderId
     * @param string|null $sessionId
     *
     * @return array{
     *   success: bool,
     *   code: int,
     *   message: string,
     *   data?: array
     * }
     */
    public function getPaymentSuccessInfo(int $userId, int $orderId, ?string $sessionId = null): array
    {
        if ($orderId <= 0) {
            return [
                'success' => false,
                'code' => 400,
                'message' => 'Invalid order ID.',
            ];
        }

        $detail = $this->getOrderDetailForUser($userId, $orderId);

        if ($detail === null || $detail === false) {
            return [
                'success' => false,
                'code' => 404,
                'message' => 'Order not found.',
            ];
        }

        $order = $detail['order'] ?? null;
        $address = $detail['address'] ?? null;
        $items = $detail['items'] ?? [];

        if (empty($order)) {
            return [
                'success' => false,
                'code' => 500,
                'message' => 'Order header not found.',
            ];
        }

        $statusCode = strtoupper($order['status_code'] ?? '');
        $isPaid = ($statusCode === 'PAID');

        $message = $isPaid
            ? 'Payment confirmed. Order has been marked as PAID.'
            : 'Payment completed on Stripe, but order is not yet marked as PAID. Please refresh later.';

        // --- NEW: load latest succeeded payment info for this order ---
        $paymentInfo = null;

        if ($isPaid) {
            $paymentRow = $this->paymentDAO->getLatestSucceededPaymentForOrder((int) $order['order_id']);

            if ($paymentRow) {
                $paymentInfo = [
                    'payment_id' => (int) $paymentRow['PaymentID'],
                    'gateway_payment_id' => $paymentRow['GatewayPaymentID'] ?? null,
                    'payment_intent_id' => $paymentRow['PaymentIntentID'] ?? null,
                    'amount' => isset($paymentRow['Amount']) ? (float) $paymentRow['Amount'] : null,
                    'currency' => $paymentRow['Currency'] ?? null,
                    'status' => $paymentRow['Status'] ?? null,
                    'card_brand' => $paymentRow['CardBrand'] ?? null,
                    'card_last4' => $paymentRow['CardLast4'] ?? null,
                    'paid_at' => $paymentRow['CreatedAt'] ?? null,
                ];
            }
        }

        return [
            'success' => true,
            'code' => 200,
            'message' => $message,
            'data' => [
                'order' => $order,
                'address' => $address,
                'items' => $items,
                'session_id' => $sessionId,
                'status_code' => $statusCode,
                'is_paid' => $isPaid,
                'message' => $message,   // duplicated on purpose for frontend convenience
                'payment' => $paymentInfo, // <-- card brand + last4 live here (or null)
            ],
        ];
    }

    /**
     * Build info for payment cancel/fail callback page (JSON).
     *
     * @param int         $userId
     * @param int         $orderId
     * @param string|null $sessionId
     *
     * @return array{
     *   success: bool,
     *   code: int,
     *   message: string,
     *   data?: array
     * }
     */
    public function getPaymentCancelInfo(int $userId, int $orderId, ?string $sessionId = null): array
    {
        if ($orderId <= 0) {
            return [
                'success' => false,
                'code' => 400,
                'message' => 'Invalid order ID.',
            ];
        }

        $detail = $this->getOrderDetailForUser($userId, $orderId);

        if ($detail === null || $detail === false) {
            return [
                'success' => false,
                'code' => 404,
                'message' => 'Order not found.',
            ];
        }

        $order = $detail['order'] ?? null;
        $address = $detail['address'] ?? null;
        $items = $detail['items'] ?? [];

        if (empty($order)) {
            return [
                'success' => false,
                'code' => 500,
                'message' => 'Order header not found.',
            ];
        }

        $statusCode = strtoupper($order['status_code'] ?? '');

        $canRetry = false;
        $reason = '';
        $message = '';

        if ($statusCode === 'PENDING_PAYMENT') {
            $canRetry = true;
            $message = 'Payment was cancelled. You can retry payment for this order.';

            if (!empty($order['expires_at'])) {
                $expiresTs = strtotime($order['expires_at']);
                if ($expiresTs !== false && $expiresTs < time()) {
                    $canRetry = false;
                    $reason = 'Order has expired. Please create a new order.';
                    $message = 'Order expired. Payment cannot be retried.';
                }
            }
        } elseif ($statusCode === 'PAID') {
            $message = 'Payment has already been completed for this order.';
            $reason = 'Order already PAID.';
        } elseif ($statusCode === 'CANCELLED') {
            $message = 'This order has been cancelled.';
            $reason = 'Order cancelled.';
        } elseif ($statusCode === 'EXPIRED') {
            $message = 'This order has expired.';
            $reason = 'Order expired.';
        } else {
            $message = 'Payment was cancelled or failed.';
        }

        return [
            'success' => true,
            'code' => 200,
            'message' => $message,
            'data' => [
                'order' => $order,
                'address' => $address,
                'items' => $items,
                'session_id' => $sessionId,
                'status_code' => $statusCode,
                'can_retry' => $canRetry,
                'reason' => $reason,
                'message' => $message,
            ],
        ];
    }

    #endregion

    /**
     * Resolve an order detail by PayRefNo for a specific user.
     *
     * @param int    $userId
     * @param string $payRefNo
     * @return array|null  Same structure as getOrderDetailForUser(), or null if not found.
     */
    public function getOrderDetailForUserByPayRefNo(int $userId, string $payRefNo): ?array
    {
        $orderId = $this->orderDAO->getOrderIdByPayRefNoForUser($userId, $payRefNo);
        if (!$orderId) {
            return null;
        }

        return $this->getOrderDetailForUser($userId, (int) $orderId);
    }

    /**
     * Build data for /order/pay resume flow.
     *
     * Rules:
     * - Must exist and belong to user
     * - Must be PENDING_PAYMENT
     * - Must not be expired
     *
     * @param int    $userId
     * @param string $payRefNo
     * @return array{
     *   success: bool,
     *   message: string,
     *   data?: array{
     *     order: array,
     *     countdownSeconds: int
     *   },
     *   code?: int
     * }
     */
    public function buildResumePayPageData(int $userId, string $payRefNo): array
    {
        $payRefNo = trim($payRefNo);

        if ($userId <= 0 || $payRefNo === '') {
            return [
                'success' => false,
                'message' => 'orderRefNo is required.',
                'code' => 400,
            ];
        }

        $detail = $this->getOrderDetailForUserByPayRefNo($userId, $payRefNo);

        if ($detail === null) {
            return [
                'success' => false,
                'message' => 'Order not found for this reference number.',
                'code' => 404,
            ];
        }

        $order = $detail['order'] ?? null;
        if (empty($order)) {
            return [
                'success' => false,
                'message' => 'Order header not found.',
                'code' => 500,
            ];
        }

        $statusCode = strtoupper((string) ($order['status_code'] ?? ''));

        // Your system code uses PENDING_PAYMENT (not "PENDING")
        if ($statusCode !== 'PENDING_PAYMENT') {
            return [
                'success' => false,
                'message' => "Order is not payable (current status: {$statusCode}).",
                'code' => 200,
            ];
        }

        // Expiry check
        $expiresAt = $order['expires_at'] ?? null;
        $expiresTs = $expiresAt ? strtotime($expiresAt) : null;

        if ($expiresTs !== null && $expiresTs !== false && $expiresTs < time()) {
            return [
                'success' => false,
                'message' => 'Order has expired. Please create a new order.',
                'code' => 200,
            ];
        }

        $countdownSeconds = ($expiresTs && $expiresTs !== false)
            ? max(0, $expiresTs - time())
            : 0;

        return [
            'success' => true,
            'message' => 'Resume payment.',
            'data' => [
                'order' => $order,
                'countdownSeconds' => $countdownSeconds,
            ],
        ];
    }
}