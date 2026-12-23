<?php

namespace App\Classes;

use PDO;
use PDOException;

class Payment
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new payment row for an order.
     *
     * Typically called when you create a Stripe Checkout Session.
     *
     * @param int        $orderId           Related Sales_Order ID
     * @param string     $gateway           e.g. 'stripe'
     * @param string     $gatewayPaymentId  Stripe session ID or payment_intent ID
     * @param float      $amount            Final price to be paid
     * @param string     $currency          e.g. 'MYR'
     * @param string     $status            'PENDING' | 'SUCCEEDED' | 'FAILED' | 'REFUNDED'
     * @param array|null $rawPayload        Optional initial payload from Stripe (session object)
     *
     * @return int  Inserted PaymentID (0 on failure)
     */
    public function createPayment(
        int $orderId,
        string $gateway,
        string $gatewayPaymentId,
        float $amount,
        string $currency = 'MYR',
        string $status = 'PENDING',
        ?array $rawPayload = null
    ): int {
        try {
            $sql = "INSERT INTO Payment (
                        OrderID,
                        Gateway,
                        GatewayPaymentID,
                        Amount,
                        Currency,
                        Status,
                        RawPayload,
                        CreatedAt,
                        UpdatedAt
                    ) VALUES (
                        :order_id,
                        :gateway,
                        :gateway_payment_id,
                        :amount,
                        :currency,
                        :status,
                        :raw_payload,
                        NOW(),
                        NULL
                    )";

            $stmt = $this->db->prepare($sql);

            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindValue(':gateway', $gateway);
            $stmt->bindValue(':gateway_payment_id', $gatewayPaymentId);
            $stmt->bindValue(':amount', $amount);
            $stmt->bindValue(':currency', $currency);
            $stmt->bindValue(':status', $status);

            // Store JSON payload or NULL
            if ($rawPayload === null) {
                $stmt->bindValue(':raw_payload', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':raw_payload', json_encode($rawPayload), PDO::PARAM_STR);
            }

            $stmt->execute();

            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log('Payment::createPayment error: ' . $e->getMessage());
            return 0;
        }
    }


    /**
     * Find a payment row by gateway payment ID (e.g. Stripe session ID).
     *
     * @param string $gatewayPaymentId
     * @return array|null
     */
    public function findByGatewayPaymentId(string $gatewayPaymentId): ?array
    {
        try {
            $sql = "SELECT *
                    FROM Payment
                    WHERE GatewayPaymentID = :gateway_payment_id
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':gateway_payment_id', $gatewayPaymentId);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row !== false ? $row : null;
        } catch (PDOException $e) {
            error_log('Payment::findByGatewayPaymentId error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update payment status (and optionally amount/currency/payload) by gateway payment ID.
     *
     * Typically used by Stripe webhooks.
     *
     * @param string     $gatewayPaymentId
     * @param string     $status        'PENDING' | 'SUCCEEDED' | 'FAILED' | 'REFUNDED'
     * @param array|null $rawPayload    Optional payload to store/append
     * @param float|null $amount        Optional override of amount
     * @param string|null $currency     Optional override of currency
     *
     * @return bool true if at least one row was updated
     */
    public function updateStatusByGatewayId(
        string $gatewayPaymentId,
        string $status,
        ?array $rawPayload = null,
        ?float $amount = null,
        ?string $currency = null
    ): bool {
        try {
            $sql = "UPDATE Payment
                SET Status = :status,
                    UpdatedAt = NOW()";

            $params = [
                ':status' => $status,
                ':gateway_payment_id' => $gatewayPaymentId,
            ];

            if ($rawPayload !== null) {
                $sql .= ", RawPayload = :raw_payload";
                $params[':raw_payload'] = json_encode($rawPayload);
            }

            if ($amount !== null) {
                $sql .= ", Amount = :amount";
                $params[':amount'] = $amount;
            }

            if ($currency !== null) {
                $sql .= ", Currency = :currency";
                $params[':currency'] = $currency;
            }


            $sql .= " WHERE GatewayPaymentID = :gateway_payment_id";

            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Payment::updateStatusByGatewayId error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark all other PENDING payments for the same order as FAILED,
     * except the one with the given gateway payment ID.
     *
     * @param int    $orderId
     * @param string $keepGatewayPaymentId  The successful session ID to keep
     * @return bool
     */
    public function failOtherPendingPaymentsForOrder(int $orderId, string $keepGatewayPaymentId): bool
    {
        try {
            $sql = "UPDATE Payment
                    SET Status = 'FAILED',
                        UpdatedAt = NOW()
                    WHERE OrderID = :order_id
                      AND Status = 'PENDING'
                      AND GatewayPaymentID <> :keep_gateway_payment_id";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindValue(':keep_gateway_payment_id', $keepGatewayPaymentId);

            $stmt->execute();

            // We don't really care how many rows changed; just return true on success.
            return true;
        } catch (PDOException $e) {
            error_log('Payment::failOtherPendingPaymentsForOrder error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update card info + payment_intent_id for a given gateway_payment_id (Stripe session id).
     *
     * @param string      $gatewayPaymentId
     * @param string|null $cardBrand
     * @param string|null $cardLast4
     * @param string|null $paymentIntentId
     * @return bool
     */
    public function updateCardInfoByGatewayPaymentId(
        string $gatewayPaymentId,
        ?string $cardBrand,
        ?string $cardLast4,
        ?string $paymentIntentId
    ): bool {
        try {
            $sql = "UPDATE Payment
                SET
                    CardBrand       = COALESCE(:card_brand, CardBrand),
                    CardLast4       = COALESCE(:card_last4, CardLast4),
                    PaymentIntentID = COALESCE(:payment_intent_id, PaymentIntentID),
                    UpdatedAt       = NOW()
                WHERE GatewayPaymentID = :gateway_payment_id";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':card_brand', $cardBrand);
            $stmt->bindValue(':card_last4', $cardLast4);
            $stmt->bindValue(':payment_intent_id', $paymentIntentId);
            $stmt->bindValue(':gateway_payment_id', $gatewayPaymentId);

            return $stmt->execute();
        } catch (\PDOException $e) {
            error_log('Payment::updateCardInfoByGatewayPaymentId error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get the latest SUCCEEDED payment for an order.
     *
     * @param int $orderId
     * @return array|null
     */
    public function getLatestSucceededPaymentForOrder(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        try {
            $sql = "SELECT
                    PaymentID,
                    OrderID,
                    GatewayPaymentID,
                    PaymentIntentID,
                    CardBrand,
                    CardLast4,
                    Amount,
                    Currency,
                    Status,
                    CreatedAt
                FROM Payment
                WHERE OrderID = :order_id
                  AND Status = 'SUCCEEDED'
                ORDER BY PaymentID DESC
                LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':order_id' => $orderId]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('Payment::getLatestSucceededPaymentForOrder error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get the latest payment row for an order (any status).
     *
     * Latest = highest PaymentID (AUTO_INCREMENT).
     *
     * @param int $orderId
     * @return array|null
     */
    public function getLatestPaymentForOrder(int $orderId): ?array
    {
        try {
            $sql = "SELECT
                        PaymentID,
                        OrderID,
                        Gateway,
                        GatewayPaymentID,
                        PaymentIntentID,
                        RawPayload, 
                        Amount,
                        Currency,
                        CardBrand,
                        CardLast4,
                        Status,
                        CreatedAt,
                        UpdatedAt
                    FROM Payment
                    WHERE OrderID = :order_id
                    ORDER BY PaymentID DESC
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':order_id' => $orderId]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('Payment::getLatestPaymentForOrder error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find the latest PENDING payment row for a given order.
     *
     * Used when handling payment_intent.payment_failed where we only
     * know the order_id (from PaymentIntent metadata), not the session id.
     *
     * @param int $orderId
     * @return array|null
     */
    public function findPendingByOrderId(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        try {
            $sql = "SELECT *
                FROM Payment
                WHERE OrderID = :order_id
                  AND Status = 'PENDING'
                ORDER BY PaymentID DESC
                LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':order_id', $orderId, \PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\PDOException $e) {
            error_log('Payment::findPendingByOrderId error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Count total payments (admin view) with optional filters.
     *
     * Supported filters:
     *  - status      => 'SUCCEEDED' | 'PENDING' | 'FAILED' | 'REFUNDED'
     *  - gateway     => 'stripe'
     *  - start_date  => 'YYYY-MM-DD' (based on CreatedAt)
     *  - end_date    => 'YYYY-MM-DD' (based on CreatedAt)
     *  - order_id    => int
     *  - pay_ref_no  => string (partial match)
     *  - min_amount  => float
     *  - max_amount  => float
     */
    public function countPayments(array $filters = []): int
    {
        $sql = "
            SELECT COUNT(*) AS cnt
            FROM Payment p
            LEFT JOIN Sales_Order so ON p.OrderID = so.OrderID
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND p.Status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['gateway'])) {
            $sql .= " AND p.Gateway = :gateway";
            $params[':gateway'] = $filters['gateway'];
        }

        if (!empty($filters['start_date'])) {
            // assume 'YYYY-MM-DD'
            $sql .= " AND p.CreatedAt >= :start_date";
            $params[':start_date'] = $filters['start_date'] . ' 00:00:00';
        }

        if (!empty($filters['end_date'])) {
            $sql .= " AND p.CreatedAt <= :end_date";
            $params[':end_date'] = $filters['end_date'] . ' 23:59:59';
        }

        if (!empty($filters['order_id'])) {
            $sql .= " AND p.OrderID = :order_id";
            $params[':order_id'] = (int) $filters['order_id'];
        }

        if (!empty($filters['pay_ref_no'])) {
            $sql .= " AND so.PayRefNo LIKE :pay_ref_no";
            $params[':pay_ref_no'] = '%' . $filters['pay_ref_no'] . '%';
        }

        if (isset($filters['min_amount']) && $filters['min_amount'] !== null && $filters['min_amount'] !== '') {
            $sql .= " AND p.Amount >= :min_amount";
            $params[':min_amount'] = (float) $filters['min_amount'];
        }

        if (isset($filters['max_amount']) && $filters['max_amount'] !== null && $filters['max_amount'] !== '') {
            $sql .= " AND p.Amount <= :max_amount";
            $params[':max_amount'] = (float) $filters['max_amount'];
        }

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Get paginated list of payments (admin view).
     *
     * @param array $filters See countPayments() for supported keys.
     * @param int   $limit
     * @param int   $offset
     *
     * @return array
     */
    public function getPayments(array $filters, int $limit, int $offset): array
    {
        $sql = "
            SELECT 
                p.PaymentID,
                p.OrderID,
                p.Gateway,
                p.GatewayPaymentID,
                p.PaymentIntentID,
                p.Amount,
                p.Currency,
                p.CardBrand,
                p.CardLast4,
                p.Status,
                p.CreatedAt,
                p.UpdatedAt,
                so.PayRefNo
            FROM Payment p
            LEFT JOIN Sales_Order so ON p.OrderID = so.OrderID
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND p.Status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['gateway'])) {
            $sql .= " AND p.Gateway = :gateway";
            $params[':gateway'] = $filters['gateway'];
        }

        if (!empty($filters['start_date'])) {
            $sql .= " AND p.CreatedAt >= :start_date";
            $params[':start_date'] = $filters['start_date'] . ' 00:00:00';
        }

        if (!empty($filters['end_date'])) {
            $sql .= " AND p.CreatedAt <= :end_date";
            $params[':end_date'] = $filters['end_date'] . ' 23:59:59';
        }

        if (!empty($filters['order_id'])) {
            $sql .= " AND p.OrderID = :order_id";
            $params[':order_id'] = (int) $filters['order_id'];
        }

        if (!empty($filters['pay_ref_no'])) {
            $sql .= " AND so.PayRefNo LIKE :pay_ref_no";
            $params[':pay_ref_no'] = '%' . $filters['pay_ref_no'] . '%';
        }

        if (isset($filters['min_amount']) && $filters['min_amount'] !== null && $filters['min_amount'] !== '') {
            $sql .= " AND p.Amount >= :min_amount";
            $params[':min_amount'] = (float) $filters['min_amount'];
        }

        if (isset($filters['max_amount']) && $filters['max_amount'] !== null && $filters['max_amount'] !== '') {
            $sql .= " AND p.Amount <= :max_amount";
            $params[':max_amount'] = (float) $filters['max_amount'];
        }

        $sql .= " ORDER BY p.CreatedAt DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get a single payment row with joined order info (admin).
     *
     * @param int $paymentId
     * @return array|null
     */
    public function getPaymentById(int $paymentId): ?array
    {
        $sql = "
            SELECT 
                p.PaymentID,
                p.OrderID,
                p.Gateway,
                p.GatewayPaymentID,
                p.PaymentIntentID,
                p.Amount,
                p.Currency,
                p.CardBrand,
                p.CardLast4,
                p.Status,
                p.RawPayload,
                p.CreatedAt,
                p.UpdatedAt,
                so.PayRefNo,
                so.UserID,
                so.FinalPrice,
                so.BeforePrice,
                so.DiscountAmount,
                so.DeliveryCharge
            FROM Payment p
            LEFT JOIN Sales_Order so ON p.OrderID = so.OrderID
            WHERE p.PaymentID = :payment_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':payment_id', $paymentId, \PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Get ALL PENDING payment attempts for a given order (most recent first).
     *
     * @param int $orderId
     * @return array<int, array<string,mixed>>
     */
    public function findAllPendingByOrderId(int $orderId): array
    {
        if ($orderId <= 0) {
            return [];
        }

        try {
            $stm = $this->db->prepare(
                "SELECT * FROM Payment WHERE OrderID = ? AND Status = 'PENDING' ORDER BY CreatedAt DESC"
            );
            $stm->execute([$orderId]);
            $rows = $stm->fetchAll();
            return is_array($rows) ? $rows : [];
        } catch (\Exception $e) {
            error_log('Payment::findAllPendingByOrderId error: ' . $e->getMessage());
            return [];
        }
    }
}
