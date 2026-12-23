<?php
namespace App\Classes;

use PDO;
use PDOException;
use App\Classes\Cart;

class Order
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Look up OrderStatus.StatusID by its Code (e.g. 'PENDING_PAYMENT').
     */
    public function getStatusIdByCode(string $code): ?int
    {
        try {
            $sql = "SELECT StatusID FROM OrderStatus WHERE Code = :code";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':code' => $code]);
            $id = $stmt->fetchColumn();
            return $id !== false ? (int) $id : null;
        } catch (PDOException $e) {
            error_log('getStatusIdByCode error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Insert a new Sales_Order header (no items, no stock changes).
     *
     * @return array ['success' => bool, 'order_id' => int, 'pay_ref_no' => string, 'expires_at' => string]
     */
    public function createSalesOrderHeader(
        int $userId,
        int $addressId,
        float $beforePrice,
        float $discountAmount,
        float $deliveryCharge,
        float $finalPrice,
        ?int $promoCodeId,
        string $expiresAt
    ): array {
        try {
            $statusId = $this->getStatusIdByCode('PENDING_PAYMENT');
            if ($statusId <= 0) {
                return [
                    'success' => false,
                    'message' => 'Order status PENDING_PAYMENT not configured.',
                    'code' => 500,
                ];
            }

            $orderDate = date('Y-m-d H:i:s');

            $sql = "INSERT INTO Sales_Order (
                        AddressID,
                        UserID,
                        PromoCode,
                        DeliveryCharge,
                        FinalPrice,
                        BeforePrice,
                        DiscountAmount,
                        StatusID,
                        OrderDate,
                        ExpiresAt
                    ) VALUES (
                        :address_id,
                        :user_id,
                        :promo_code,
                        :delivery_charge,
                        :final_price,
                        :before_price,
                        :discount_amount,
                        :status_id,
                        :order_date,
                        :expires_at
                    )";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':address_id', $addressId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':promo_code', $promoCodeId, $promoCodeId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':delivery_charge', $deliveryCharge);
            $stmt->bindValue(':final_price', $finalPrice);
            $stmt->bindValue(':before_price', $beforePrice);
            $stmt->bindValue(':discount_amount', $discountAmount);
            $stmt->bindValue(':status_id', $statusId, PDO::PARAM_INT);
            $stmt->bindValue(':order_date', $orderDate);
            $stmt->bindValue(':expires_at', $expiresAt);

            $stmt->execute();

            $orderId = (int) $this->db->lastInsertId();

            // Generate a human-readable payment reference like ORD-000012
            $payRefNo = sprintf('ORD-%06d', $orderId);

            $stmtRef = $this->db->prepare(
                "UPDATE Sales_Order SET PayRefNo = :ref WHERE OrderID = :order_id"
            );
            $stmtRef->execute([
                ':ref' => $payRefNo,
                ':order_id' => $orderId,
            ]);

            return [
                'success' => true,
                'order_id' => $orderId,
                'pay_ref_no' => $payRefNo,
                'expires_at' => $expiresAt,
            ];
        } catch (PDOException $e) {
            error_log('Order::createSalesOrderHeader error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to create order header.',
                'code' => 500,
            ];
        }
    }

    /**
     * Insert Order_Product rows for a given order based on validated cart items.
     *
     * $items expected shape (from OrderService validateCartForCheckout):
     * [
     *   [
     *     'sku_id'        => int,
     *     'cart_quantity' => int,
     *     'unit_price'    => float,
     *     ...
     *   ],
     *   ...
     * ]
     */
    public function insertOrderProducts(int $orderId, array $items): bool
    {
        if (empty($items)) {
            return true; // nothing to insert, but not an error
        }

        try {
            $sql = "INSERT INTO Order_Product (SKU, OrderID, Quantity, UnitPrice)
                    VALUES (:sku_id, :order_id, :qty, :unit_price)";
            $stmt = $this->db->prepare($sql);

            foreach ($items as $item) {
                $skuId = (int) ($item['sku_id'] ?? 0);
                $qty = (int) ($item['cart_quantity'] ?? 0);
                $price = (float) ($item['unit_price'] ?? 0.0);

                if ($skuId <= 0 || $qty <= 0) {
                    continue; // skip invalid line; validation should already have caught this
                }

                $stmt->bindValue(':sku_id', $skuId, PDO::PARAM_INT);
                $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
                $stmt->bindValue(':qty', $qty, PDO::PARAM_INT);
                $stmt->bindValue(':unit_price', $price);
                $stmt->execute();
            }

            return true;
        } catch (PDOException $e) {
            error_log('Order::insertOrderProducts error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get pending orders for a user
     * Returns orders that are not yet delivered or cancelled
     * 
     * @param int $userID - The user ID
     * @return array - Array of pending orders
     */
    public function getPendingOrdersByUser(int $userID): array
    {
        try {
            // Only allow account deletion if ALL orders are:
            // - DELIVERED (StatusID: 4)
            // - CANCELLED (StatusID: 5)
            // - EXPIRED (StatusID: 6)
            //
            // Block deletion if ANY order has:
            // - PENDING_PAYMENT (StatusID: 1)
            // - PAID (StatusID: 2)
            // - SHIPPED (StatusID: 3)
            $sql = "SELECT so.OrderID, so.OrderDate, so.FinalPrice, so.StatusID, so.DeliverDate, os.Label as StatusLabel
                    FROM Sales_Order so
                    LEFT JOIN OrderStatus os ON so.StatusID = os.StatusID
                    WHERE so.UserID = :userID
                    AND so.StatusID NOT IN (4, 5, 6)
                    ORDER BY so.OrderDate DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();

            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            error_log('🔍 getPendingOrdersByUser - UserID: ' . $userID . ', Found: ' . count($orders) . ' pending/active orders');
            if (!empty($orders)) {
                error_log('🔍 Pending/active orders: ' . print_r($orders, true));
            }

            return $orders;

        } catch (PDOException $e) {
            error_log('Error fetching pending orders: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Count total orders for a user (optionally filtered by status code and date range).
     *
     * @param int   $userId
     * @param array $filters ['status_code', 'start_date', 'end_date']
     * @return int
     */
    public function countOrdersForUser(int $userId, array $filters = []): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total
                FROM Sales_Order so
                LEFT JOIN OrderStatus os ON so.StatusID = os.StatusID
                WHERE so.UserID = :user_id";

            $params = [
                ':user_id' => $userId,
            ];

            if (!empty($filters['status_code'])) {
                $sql .= " AND os.Code = :status_code";
                $params[':status_code'] = $filters['status_code'];
            }

            // Date range: compare DATE(so.OrderDate) with YYYY-MM-DD
            if (!empty($filters['start_date'])) {
                $sql .= " AND DATE(so.OrderDate) >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }

            if (!empty($filters['end_date'])) {
                $sql .= " AND DATE(so.OrderDate) <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (int) $row['total'] : 0;
        } catch (PDOException $e) {
            error_log('Order::countOrdersForUser error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get paginated orders for a user with status, item count, and date range filters.
     *
     * @param int   $userId
     * @param array $filters ['status_code', 'start_date', 'end_date']
     * @param int   $limit
     * @param int   $offset
     *
     * @return array
     */
    public function getOrdersForUser(int $userId, array $filters, int $limit, int $offset): array
    {
        try {
            $sql = "SELECT
                    so.OrderID        AS order_id,
                    so.PayRefNo       AS pay_ref_no,
                    so.FinalPrice     AS final_price,
                    so.OrderDate      AS order_date,
                    so.DeliverDate    AS deliver_date,
                    os.Code           AS status_code,
                    os.Label          AS status_label,
                    COALESCE(SUM(op.Quantity), 0) AS item_count
                FROM Sales_Order so
                LEFT JOIN OrderStatus  os ON so.StatusID = os.StatusID
                LEFT JOIN Order_Product op ON op.OrderID = so.OrderID
                WHERE so.UserID = :user_id";

            $params = [
                ':user_id' => $userId,
            ];

            if (!empty($filters['status_code'])) {
                $sql .= " AND os.Code = :status_code";
                $params[':status_code'] = $filters['status_code'];
            }

            // Date range
            if (!empty($filters['start_date'])) {
                $sql .= " AND DATE(so.OrderDate) >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }

            if (!empty($filters['end_date'])) {
                $sql .= " AND DATE(so.OrderDate) <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }

            $sql .= " GROUP BY
                    so.OrderID,
                    so.PayRefNo,
                    so.FinalPrice,
                    so.OrderDate,
                    so.DeliverDate,
                    os.Code,
                    os.Label
                  ORDER BY so.OrderDate DESC
                  LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);

            // Bind scalar params
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            // Bind pagination
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Order::getOrdersForUser error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get a single order header (with status + address) for a specific user.
     *
     * Ensures the order belongs to the given user.
     *
     * @return array|null
     */
    public function getOrderHeaderForUser(int $userId, int $orderId): ?array
    {
        try {
            $sql = "
            SELECT
                so.OrderID        AS order_id,
                so.PayRefNo       AS pay_ref_no,
                so.BeforePrice    AS before_price,
                so.DiscountAmount AS discount_amount,
                so.DeliveryCharge AS delivery_charge,
                so.FinalPrice     AS final_price,
                so.OrderDate      AS order_date,
                so.DeliverDate    AS deliver_date,
                so.ExpiresAt      AS expires_at,
                so.PromoCode      AS promo_code_id,
                os.Code           AS status_code,
                os.Label          AS status_label,

                a.AddressID       AS address_id,
                a.Name            AS recipient_name,
                a.ContactNo       AS phone,
                a.Address1        AS address1,
                a.Address2        AS address2,
                a.Address3        AS address3,
                a.Postcode        AS postcode,
                a.State           AS state,
                a.Country         AS country,

                pc.Code           AS promo_code,
                pc.PromoName      AS promo_name,
                pc.PromoDesc      AS promo_desc,
                pc.DiscountRate   AS promo_discount_rate
            FROM Sales_Order so
            LEFT JOIN OrderStatus os ON so.StatusID = os.StatusID
            LEFT JOIN Address     a  ON so.AddressID = a.AddressID
            LEFT JOIN PromoCode   pc ON so.PromoCode = pc.PromoCode
            WHERE so.OrderID = :order_id
              AND so.UserID  = :user_id
            LIMIT 1
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':order_id' => $orderId,
                ':user_id' => $userId,
            ]);

            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\PDOException $e) {
            error_log('Order::getOrderHeaderForUser error: ' . $e->getMessage());
            return null;
        }
    }
    /**
     * Get all items (SKUs) for a given order.
     *
     * @return array
     */
    public function getOrderItems(int $orderId): array
    {
        try {
            $sql = "SELECT
                        op.SKU                 AS sku_id,
                        op.Quantity           AS quantity,
                        op.UnitPrice          AS unit_price,
                        (op.Quantity * op.UnitPrice) AS line_total,
                        s.ProductID           AS product_id,
                        s.VariantName         AS variant_name,
                        p.Name                AS product_name,
                        b.Name                AS brand_name,
                        (SELECT i.ImageID FROM `Image` i WHERE i.ProductID = p.ProductID AND i.`Primary` = TRUE LIMIT 1) AS primary_image_id
                    FROM Order_Product op
                    JOIN SKU     s ON op.SKU      = s.SKU
                    JOIN Product p ON s.ProductID = p.ProductID
                    LEFT JOIN Brand b ON p.BrandID = b.BrandID
                    WHERE op.OrderID = :order_id
                    ORDER BY op.SKU ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':order_id' => $orderId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Order::getOrderItems error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get a single order by ID with its current status.
     *
     * @return array|null
     */
    public function getOrderById(int $orderId): ?array
    {
        try {
            $sql = "SELECT
                        so.OrderID     AS order_id,
                        so.UserID      AS user_id,
                        so.StatusID    AS status_id,
                        os.Code        AS status_code,
                        os.Label       AS status_label,
                        so.PayRefNo    AS pay_ref_no
                    FROM Sales_Order so
                    LEFT JOIN OrderStatus os ON so.StatusID = os.StatusID
                    WHERE so.OrderID = :order_id
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':order_id' => $orderId]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('Order::getOrderById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find an order ID by PayRefNo for a specific user.
     *
     * Used for "resume payment" flow: /order/pay?orderRefNo=ORD-000011
     *
     * @param int    $userId
     * @param string $payRefNo
     * @return int|null
     */
    public function getOrderIdByPayRefNoForUser(int $userId, string $payRefNo): ?int
    {
        $payRefNo = trim($payRefNo);
        if ($userId <= 0 || $payRefNo === '') {
            return null;
        }

        try {
            $sql = "SELECT so.OrderID
                FROM Sales_Order so
                WHERE so.UserID = :user_id
                  AND so.PayRefNo = :pay_ref_no
                ORDER BY so.OrderID DESC
                LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':pay_ref_no' => $payRefNo,
            ]);

            $id = $stmt->fetchColumn();
            return $id !== false ? (int) $id : null;
        } catch (PDOException $e) {
            error_log('Order::getOrderIdByPayRefNoForUser error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update order status.
     *
     * This DAO now accepts only the numeric StatusID. It does not perform
     * any status-transition validation; that logic should live in the
     * service layer.
     *
     * Special rule:
     * - If $newStatusId === 4 (DELIVERED), DeliverDate will be set to NOW().
     * - For all other statuses, DeliverDate is left unchanged.
     *
     * @param int $orderId
     * @param int $newStatusId
     * @return bool
     */
    public function updateOrderStatus(int $orderId, int $newStatusId): bool
    {
        try {
            // If delivered (StatusID = 4), set DeliverDate to current timestamp
            if ($newStatusId === 4) {
                $sql = "UPDATE Sales_Order
                        SET StatusID = :status_id,
                            DeliverDate = NOW()
                        WHERE OrderID = :order_id";
            } else if ($newStatusId === 2) {
                $sql = "UPDATE Sales_Order
                        SET StatusID = :status_id,
                            PaidAt = NOW()
                        WHERE OrderID = :order_id";
            } else {
                // Otherwise, only update the StatusID
                $sql = "UPDATE Sales_Order
                        SET StatusID = :status_id
                        WHERE OrderID = :order_id";
            }

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':status_id' => $newStatusId,
                ':order_id' => $orderId,
            ]);
        } catch (PDOException $e) {
            error_log('Order::updateOrderStatus error: ' . $e->getMessage());
            return false;
        }
    }

    public function countAllOrders(array $filters = []): int
    {
        try {
            $sql = "SELECT COUNT(DISTINCT so.OrderID) AS total
                FROM Sales_Order so
                LEFT JOIN OrderStatus os ON so.StatusID = os.StatusID
                LEFT JOIN User u        ON so.UserID   = u.UserID
                LEFT JOIN Address a     ON so.AddressID = a.AddressID
                WHERE 1 = 1";

            $params = [];

            if (!empty($filters['status_code'])) {
                $sql .= " AND os.Code = :status_code";
                $params[':status_code'] = $filters['status_code'];
            }

            if (!empty($filters['start_date'])) {
                $sql .= " AND DATE(so.OrderDate) >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }

            if (!empty($filters['end_date'])) {
                $sql .= " AND DATE(so.OrderDate) <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }

            if (!empty($filters['search'])) {
                $term = '%' . $filters['search'] . '%';
                $sql .= " AND (
                            u.Username LIKE :search_user
                            OR u.Email LIKE :search_email
                            OR so.PayRefNo LIKE :search_ref
                            OR EXISTS (
                                SELECT 1
                                FROM Order_Product op2
                                JOIN SKU s2      ON op2.SKU      = s2.SKU
                                JOIN Product p2  ON s2.ProductID = p2.ProductID
                                WHERE op2.OrderID = so.OrderID
                                  AND p2.Name LIKE :search_prod
                            )
                          )";
                $params[':search_user'] = $term;
                $params[':search_email'] = $term;
                $params[':search_ref'] = $term;
                $params[':search_prod'] = $term;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ? (int) $row['total'] : 0;
        } catch (PDOException $e) {
            error_log('Order::countAllOrders error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getAllOrders(array $filters, int $limit, int $offset): array
    {
        try {
            $sql = "SELECT
                    so.OrderID        AS order_id,
                    so.PayRefNo       AS pay_ref_no,
                    so.FinalPrice     AS final_price,
                    so.OrderDate      AS order_date,
                    so.DeliverDate    AS deliver_date,
                    os.Code           AS status_code,
                    os.Label          AS status_label,
                    COALESCE(SUM(op.Quantity), 0) AS item_count,
                    u.UserID          AS user_id,
                    u.Username        AS username,
                    u.Email           AS email
                FROM Sales_Order so
                LEFT JOIN OrderStatus  os ON so.StatusID = os.StatusID
                LEFT JOIN Order_Product op ON op.OrderID = so.OrderID
                LEFT JOIN User          u  ON so.UserID = u.UserID
                LEFT JOIN Address       a  ON so.AddressID = a.AddressID
                WHERE 1 = 1";

            $params = [];

            if (!empty($filters['status_code'])) {
                $sql .= " AND os.Code = :status_code";
                $params[':status_code'] = $filters['status_code'];
            }

            if (!empty($filters['start_date'])) {
                $sql .= " AND DATE(so.OrderDate) >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }

            if (!empty($filters['end_date'])) {
                $sql .= " AND DATE(so.OrderDate) <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }

            if (!empty($filters['search'])) {
                $term = '%' . $filters['search'] . '%';
                $sql .= " AND (
                            u.Username LIKE :search_user
                            OR u.Email LIKE :search_email
                            OR so.PayRefNo LIKE :search_ref
                            OR EXISTS (
                                SELECT 1
                                FROM Order_Product op2
                                JOIN SKU s2      ON op2.SKU      = s2.SKU
                                JOIN Product p2  ON s2.ProductID = p2.ProductID
                                WHERE op2.OrderID = so.OrderID
                                  AND p2.Name LIKE :search_prod
                            )
                          )";
                $params[':search_user'] = $term;
                $params[':search_email'] = $term;
                $params[':search_ref'] = $term;
                $params[':search_prod'] = $term;
            }

            $sql .= " GROUP BY
                    so.OrderID,
                    so.PayRefNo,
                    so.FinalPrice,
                    so.OrderDate,
                    so.DeliverDate,
                    os.Code,
                    os.Label,
                    u.UserID,
                    u.Username,
                    u.Email
                  ORDER BY so.OrderDate DESC
                  LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);

            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);

            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Order::getAllOrders error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get a full order header for admin (no user restriction).
     *
     * Includes user + address + promo + status and pricing summary.
     *
     * @param int $orderId
     * @return array|null
     */
    public function getOrderHeaderForAdmin(int $orderId): ?array
    {
        try {
            $sql = "
            SELECT
                so.OrderID        AS order_id,
                so.PayRefNo       AS pay_ref_no,
                so.BeforePrice    AS before_price,
                so.DiscountAmount AS discount_amount,
                so.DeliveryCharge AS delivery_charge,
                so.FinalPrice     AS final_price,
                so.OrderDate      AS order_date,
                so.DeliverDate    AS deliver_date,
                so.ExpiresAt      AS expires_at,
                so.PromoCode      AS promo_code_id,
                os.Code           AS status_code,
                os.Label          AS status_label,

                a.AddressID       AS address_id,
                a.Name            AS recipient_name,
                a.ContactNo       AS phone,
                a.Address1        AS address1,
                a.Address2        AS address2,
                a.Address3        AS address3,
                a.Postcode        AS postcode,
                a.State           AS state,
                a.Country         AS country,

                pc.Code           AS promo_code,
                pc.PromoName      AS promo_name,
                pc.PromoDesc      AS promo_desc,
                pc.DiscountRate   AS promo_discount_rate,

                u.UserID          AS user_id,
                u.Username        AS username,
                u.Email           AS email
            FROM Sales_Order so
            LEFT JOIN OrderStatus os ON so.StatusID = os.StatusID
            LEFT JOIN Address     a  ON so.AddressID = a.AddressID
            LEFT JOIN PromoCode   pc ON so.PromoCode = pc.PromoCode
            LEFT JOIN User        u  ON so.UserID = u.UserID
            WHERE so.OrderID = :order_id
            LIMIT 1
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':order_id' => $orderId]);

            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\PDOException $e) {
            error_log('Order::getOrderHeaderForAdmin error: ' . $e->getMessage());
            return null;
        }
    }
}
