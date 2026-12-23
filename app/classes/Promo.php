<?php

namespace App\Classes;

use PDO;
use PDOException;

/**
 * Data access layer for promotional codes.
 *
 * Handles CRUD operations, listing/filtering, eligibility checks,
 * and lookup helpers used by order creation and checkout flows.
 */
class Promo
{
    private PDO $db;

    /**
     * Promo constructor.
     *
     * Initializes the PDO database connection using the shared Database singleton.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Retrieve a promo record by its primary key (PromoCode).
     *
     * @param int $id PromoCode (PK)
     * @return array|null Associative array of promo fields, or null if not found
     */
    public function getPromoById(int $id): ?array
    {
        try {
            $sql = "SELECT 
                        PromoCode,
                        Code,
                        PromoName,
                        PromoDesc,
                        DiscountRate,
                        MinOrderAmount,
                        Availability
                    FROM PromoCode
                    WHERE PromoCode = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row ?: null;
        } catch (PDOException $e) {
            error_log('Promo::getPromoById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieve a promo record by its string code (e.g. "DISCOUNT10").
     *
     * @param string $code Case-sensitive promo code string
     * @return array|null Associative array of promo fields, or null if not found
     */
    public function getPromoByCode(string $code): ?array
    {
        try {
            $sql = "SELECT 
                        PromoCode,
                        Code,
                        PromoName,
                        PromoDesc,
                        DiscountRate,
                        MinOrderAmount,
                        Availability
                    FROM PromoCode
                    WHERE Code = :code";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':code' => $code]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row ?: null;
        } catch (PDOException $e) {
            error_log('Promo::getPromoByCode error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @param array $filters ['availability' => 0|1|null, 'search' => string|null]
     * @param int   $limit
     * @param int   $offset
     * @return array
     */
    public function listPromos(array $filters, int $limit, int $offset): array
    {
        try {
            $sql = "SELECT
                    PromoCode,
                    Code,
                    PromoName,
                    PromoDesc,
                    Availability,
                    DiscountRate,
                    MinOrderAmount
                FROM PromoCode
                WHERE 1 = 1";

            $params = [];

            // Optional availability filter
            if (
                array_key_exists('availability', $filters)
                && $filters['availability'] !== null
                && $filters['availability'] !== ''
            ) {
                $sql .= " AND Availability = :availability";
                $params[':availability'] = (int) $filters['availability'];
            }

            // Optional search filter (search by Code or PromoName)
            if (!empty($filters['search']) && is_string($filters['search'])) {
                $sql .= " AND (Code LIKE :search_code OR PromoName LIKE :search_name)";
                $params[':search_code'] = '%' . $filters['search'] . '%';
                $params[':search_name'] = '%' . $filters['search'] . '%';
            }

            $sql .= " ORDER BY PromoCode DESC
                  LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);

            // bind named params
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            // bind pagination params
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);

            $stmt->execute();
            error_log('PROMO SEARCH SQL: ' . $sql);
            error_log('PROMO SEARCH PARAMS: ' . print_r($params, true));

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Promo::listPromos error: ' . $e->getMessage());
            return [];
        }
    }

    public function countPromos(array $filters = []): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total
                FROM PromoCode
                WHERE 1 = 1";

            $params = [];

            // Optional availability filter (0/1)
            if (
                array_key_exists('availability', $filters)
                && $filters['availability'] !== null
                && $filters['availability'] !== ''
            ) {
                $sql .= " AND Availability = :availability";
                $params[':availability'] = (int) $filters['availability'];
            }

            // Optional search filter (Code or PromoName)
            if (!empty($filters['search']) && is_string($filters['search'])) {
                $sql .= " AND (Code LIKE :search_code OR PromoName LIKE :search_name)";
                $params[':search_code'] = '%' . $filters['search'] . '%';
                $params[':search_name'] = '%' . $filters['search'] . '%';
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ? (int) $row['total'] : 0;
        } catch (PDOException $e) {
            error_log('Promo::countPromos error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Insert a new promo row.
     *
     * Expected keys in $data:
     *  - code            (string)  Unique promo code, e.g. "DISCOUNT10"
     *  - promo_name      (string)  Display name for admin / UI
     *  - promo_desc      (string)  Optional longer description
     *  - discount_rate   (float)   Discount rate in 0–1 range (0.10 = 10%)
     *  - min_order_amount(float)   Minimum order total required
     *  - availability    (bool|int) Whether code is currently usable
     *
     * @param array $data
     * @return int New PromoCode ID (0 on failure)
     */
    public function createPromo(array $data): int
    {
        try {
            $sql = "INSERT INTO PromoCode
                    (Code, PromoName, PromoDesc, DiscountRate, MinOrderAmount, Availability)
                    VALUES (:code, :name, :desc, :rate, :min_amount, :availability)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':code' => $data['code'],
                ':name' => $data['promo_name'],
                ':desc' => $data['promo_desc'] ?? null,
                ':rate' => $data['discount_rate'],
                ':min_amount' => $data['min_order_amount'],
                ':availability' => (int) (bool) $data['availability'],
            ]);

            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log('Promo::createPromo error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Update an existing promo row by its ID.
     *
     * Expected keys in $data are the same as createPromo().
     *
     * @param int   $id   PromoCode (PK)
     * @param array $data Updated promo data
     * @return bool True on success, false on failure
     */
    public function updatePromo(int $id, array $data): bool
    {
        try {
            $sql = "UPDATE PromoCode
                    SET Code = :code,
                        PromoName = :name,
                        PromoDesc = :desc,
                        DiscountRate = :rate,
                        MinOrderAmount = :min_amount,
                        Availability = :availability
                    WHERE PromoCode = :id";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':code' => $data['code'],
                ':name' => $data['promo_name'],
                ':desc' => $data['promo_desc'] ?? null,
                ':rate' => $data['discount_rate'],
                ':min_amount' => $data['min_order_amount'],
                ':availability' => (int) (bool) $data['availability'],
                ':id' => $id,
            ]);
        } catch (PDOException $e) {
            error_log('Promo::updatePromo error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update only the Availability flag for a promo.
     *
     * @param int  $id       PromoCode (PK)
     * @param bool $isActive True to enable, false to disable
     * @return bool True on success, false on failure
     */
    public function toggleAvailability(int $id, bool $isActive): bool
    {
        try {
            $sql = "UPDATE PromoCode
                    SET Availability = :availability
                    WHERE PromoCode = :id";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':availability' => (int) $isActive,
                ':id' => $id,
            ]);
        } catch (PDOException $e) {
            error_log('Promo::toggleAvailability error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * List all active promos that are eligible for the given order amount.
     *
     * Used to show users which codes they can apply at checkout.
     *
     * @param float $orderAmount Current order total (before discount)
     * @return array List of eligible promos as associative arrays
     */
    public function listEligibleForAmount(float $orderAmount): array
    {
        try {
            $sql = "SELECT
                        PromoCode,
                        Code,
                        PromoName,
                        PromoDesc,
                        DiscountRate,
                        MinOrderAmount,
                        Availability
                    FROM PromoCode
                    WHERE Availability = 1
                      AND MinOrderAmount <= :amount
                    ORDER BY MinOrderAmount DESC, PromoCode DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':amount', $orderAmount);

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('Promo::listEligibleForAmount error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Count active promos that are eligible for the given order amount.
     *
     * @param float $orderAmount Current order total (before discount)
     * @return int Total number of eligible promos
     */
    public function countEligibleForAmount(float $orderAmount): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total
                    FROM PromoCode
                    WHERE Availability = 1
                      AND MinOrderAmount <= :amount";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':amount' => $orderAmount]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row ? (int) $row['total'] : 0;
        } catch (PDOException $e) {
            error_log('Promo::countEligibleForAmount error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get usage history for a specific promo code.
     * Returns list of orders that used this promo with user details.
     * Only includes delivered orders (StatusID = 4).
     *
     * @param int $promoId PromoCode (PK)
     * @param int $limit Maximum number of records to return
     * @param int $offset Offset for pagination
     * @return array List of usage records with user and order details
     */
    public function getPromoUsageHistory(int $promoId, int $limit = 10, int $offset = 0): array
    {
        try {
            $sql = "SELECT 
                        so.OrderID,
                        so.UserID,
                        u.Username AS UserName,
                        u.Email AS UserEmail,
                        so.DiscountAmount,
                        so.FinalPrice AS TotalAmount,
                        so.DeliverDate AS UsedAt
                    FROM Sales_Order so
                    INNER JOIN User u ON so.UserID = u.UserID
                    WHERE so.PromoCode = :promo_id
                      AND so.StatusID = 4
                    ORDER BY so.DeliverDate DESC
                    LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':promo_id', $promoId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('Promo::getPromoUsageHistory error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Count total usage for a specific promo code.
     * Only counts delivered orders (StatusID = 4).
     *
     * @param int $promoId PromoCode (PK)
     * @return int Total number of times this promo was used
     */
    public function countPromoUsage(int $promoId): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total
                    FROM Sales_Order
                    WHERE PromoCode = :promo_id
                      AND StatusID = 4";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':promo_id' => $promoId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row ? (int) $row['total'] : 0;
        } catch (PDOException $e) {
            error_log('Promo::countPromoUsage error: ' . $e->getMessage());
            return 0;
        }
    }

}