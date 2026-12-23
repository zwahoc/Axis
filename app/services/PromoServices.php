<?php

namespace App\Services;

use App\Classes\Promo;


/**
 * Service layer for managing promo codes.
 *
 * This class encapsulates business logic for creating, updating,
 * listing and validating promo codes, and delegates persistence
 * operations to the Promo DAO.
 */
class PromoServices
{
    private Promo $promoDAO;

    /**
     * PromoServices constructor.
     *
     * Initialises the underlying Promo DAO instance.
     */
    public function __construct()
    {
        $this->promoDAO = new Promo();
    }

    /**
     * Validate and create a new promo.
     *
     * Expected input keys in $data:
     * - code              (string, required, <= 10 chars)
     * - promo_name        (string, required)
     * - promo_desc        (string|null, optional)
     * - discount_rate     (float, required, > 0 and <= 1, e.g. 0.1 = 10%)
     * - min_order_amount  (float, optional, >= 0, default 0)
     * - availability      (bool, optional, default true)
     *
     * Return shape:
     * - success (bool)
     * - message (string)
     * - promo   (array|null) Newly created promo row from DB when success
     *
     * @param array $data Associative array of promo fields.
     * @return array Result of create operation with status and optional promo data.
     */
    public function createPromo(array $data): array
    {
        $code = strtoupper(trim($data['code'] ?? ''));
        $promoName = trim($data['promo_name'] ?? '');
        $promoDesc = $data['promo_desc'] ?? null;
        $discountRate = isset($data['discount_rate']) ? (float) $data['discount_rate'] : -1;
        $minOrderAmount = isset($data['min_order_amount']) ? (float) $data['min_order_amount'] : 0;
        $availability = isset($data['availability']) ? (bool) $data['availability'] : true;

        if ($code === '' || strlen($code) > 10) {
            return [
                'success' => false,
                'message' => 'Promo code is required and must be <= 10 characters.',
            ];
        }

        if ($promoName === '') {
            return [
                'success' => false,
                'message' => 'Promo name is required.',
            ];
        }

        if ($discountRate <= 0 || $discountRate > 1) {
            return [
                'success' => false,
                'message' => 'Discount rate must be > 0 and <= 1 (e.g. 0.1 for 10%).',
            ];
        }

        if ($minOrderAmount < 0) {
            return [
                'success' => false,
                'message' => 'Minimum order amount must be >= 0.',
            ];
        }

        // Optional: prevent duplicate Code
        $existingCode = $this->promoDAO->getPromoByCode($code);
        if ($existingCode) {
            return [
                'success' => false,
                'message' => 'Promo code already exists.',
            ];
        }

        $payload = [
            'code' => $code,
            'promo_name' => $promoName,
            'promo_desc' => $promoDesc,
            'discount_rate' => $discountRate,
            'min_order_amount' => $minOrderAmount,
            'availability' => $availability,
        ];

        $id = $this->promoDAO->createPromo($payload);
        if ($id <= 0) {
            return [
                'success' => false,
                'message' => 'Failed to create promo.',
            ];
        }

        $created = $this->promoDAO->getPromoById($id);

        return [
            'success' => true,
            'message' => 'Promo created successfully.',
            'promo' => $created,
        ];
    }

    /**
     * Validate and update an existing promo.
     *
     * Behaviour:
     * - Loads the existing promo by ID.
     * - Merges incoming fields with existing values.
     * - Validates code length, name, discount range, and min order amount.
     * - Ensures promo code uniqueness when changed.
     *
     * Expected keys in $data (all optional; falls back to existing values):
     * - code
     * - promo_name
     * - promo_desc
     * - discount_rate
     * - min_order_amount
     * - availability
     *
     * Return shape:
     * - success (bool)
     * - message (string)
     * - promo   (array|null) Updated promo row when success
     *
     * @param int   $id   Promo primary key (PromoCode).
     * @param array $data Associative array of updated fields.
     * @return array Result of update operation with status and optional promo data.
     */
    public function updatePromo(int $id, array $data): array
    {
        if ($id <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid promo ID.',
            ];
        }

        $existing = $this->promoDAO->getPromoById($id);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Promo not found.',
            ];
        }

        $code = strtoupper(trim($data['code'] ?? $existing['Code']));
        $promoName = trim($data['promo_name'] ?? $existing['PromoName']);
        $promoDesc = $data['promo_desc'] ?? $existing['PromoDesc'];
        $discountRate = isset($data['discount_rate'])
            ? (float) $data['discount_rate']
            : (float) $existing['DiscountRate'];
        $minOrderAmount = isset($data['min_order_amount'])
            ? (float) $data['min_order_amount']
            : (float) $existing['MinOrderAmount'];
        $availability = isset($data['availability'])
            ? (bool) $data['availability']
            : (bool) $existing['Availability'];

        if ($code === '' || strlen($code) > 10) {
            return [
                'success' => false,
                'message' => 'Promo code is required and must be <= 10 characters.',
            ];
        }

        if ($promoName === '') {
            return [
                'success' => false,
                'message' => 'Promo name is required.',
            ];
        }

        if ($discountRate <= 0 || $discountRate > 1) {
            return [
                'success' => false,
                'message' => 'Discount rate must be > 0 and <= 1.',
            ];
        }

        if ($minOrderAmount < 0) {
            return [
                'success' => false,
                'message' => 'Minimum order amount must be >= 0.',
            ];
        }

        // Optional: if code changed, ensure unique
        if (strcasecmp($code, $existing['Code']) !== 0) {
            $existingCode = $this->promoDAO->getPromoByCode($code);
            if ($existingCode && (int) $existingCode['PromoCode'] !== $id) {
                return [
                    'success' => false,
                    'message' => 'Another promo with this code already exists.',
                ];
            }
        }

        $payload = [
            'code' => $code,
            'promo_name' => $promoName,
            'promo_desc' => $promoDesc,
            'discount_rate' => $discountRate,
            'min_order_amount' => $minOrderAmount,
            'availability' => $availability,
        ];

        $ok = $this->promoDAO->updatePromo($id, $payload);
        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update promo.',
            ];
        }

        $updated = $this->promoDAO->getPromoById($id);

        return [
            'success' => true,
            'message' => 'Promo updated successfully.',
            'promo' => $updated,
        ];
    }

    /**
     * Toggle promo availability (enable/disable) without changing other fields.
     *
     * Behaviour:
     * - Ensures promo exists.
     * - Updates Availability flag only.
     *
     * Return shape:
     * - success (bool)
     * - message (string)
     * - promo   (array|null) Updated promo row when success
     *
     * @param int  $id       Promo primary key (PromoCode).
     * @param bool $isActive New availability status (true = active).
     * @return array Result with status and optional updated promo data.
     */
    public function toggleAvailability(int $id, bool $isActive): array
    {
        if ($id <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid promo ID.',
            ];
        }

        $existing = $this->promoDAO->getPromoById($id);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Promo not found.',
            ];
        }

        $ok = $this->promoDAO->toggleAvailability($id, $isActive);
        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update availability.',
            ];
        }

        $updated = $this->promoDAO->getPromoById($id);

        return [
            'success' => true,
            'message' => 'Promo availability updated.',
            'promo' => $updated,
        ];
    }

    /**
     * Get a paginated list of promos (for admin usage).
     *
     * Supported filters in $filters:
     * - availability (null|bool)   Filter by active/inactive; null = no filter
     * - search       (string|null) Search by code or promo_name (LIKE %term%)
     *
     * Return shape:
     * - items    (array)  List of promos for current page
     * - total    (int)    Total number of matching promos
     * - page     (int)    Current page
     * - per_page (int)    Page size
     *
     * @param array $filters  Filter conditions for the list.
     * @param int   $page     Page number (1-based).
     * @param int   $perPage  Items per page.
     * @return array Paginated result including items and meta data.
     */
    public function listPromos(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $total = $this->promoDAO->countPromos($filters);
        $promos = $total > 0
            ? $this->promoDAO->listPromos($filters, $perPage, $offset)
            : [];

        return [
            'promos' => $promos,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Validate a promo code against a given order amount.
     *
     * Behaviour:
     * - Ensures code is provided and order amount > 0.
     * - Looks up promo by code.
     * - Checks Availability flag.
     * - Checks that order amount meets MinOrderAmount.
     * - Calculates discount_amount and final_amount if valid.
     *
     * Return shape:
     * - success         (bool)
     * - message         (string)
     * - promo_id        (int|null)
     * - code            (string|null)
     * - discount_rate   (float|null)
     * - discount_amount (float|null)
     * - final_amount    (float|null)
     *
     * @param string $code        Promo code entered by user.
     * @param float  $orderAmount Order subtotal before discount.
     * @return array Validation result and discount calculation if applicable.
     */
    public function validatePromoForAmount(string $code, float $orderAmount): array
    {
        $code = strtoupper(trim($code));

        if ($code === '') {
            return [
                'success' => false,
                'message' => 'Promo code is required.',
                'promo_id' => null,
            ];
        }

        if ($orderAmount <= 0) {
            return [
                'success' => false,
                'message' => 'Order amount must be greater than 0.',
                'promo_id' => null,
            ];
        }

        $promo = $this->promoDAO->getPromoByCode($code);
        if (!$promo) {
            return [
                'success' => false,
                'message' => 'Promo code not found.',
                'promo_id' => null,
            ];
        }

        if (!(bool) $promo['Availability']) {
            return [
                'success' => false,
                'message' => 'Promo code is not available.',
                'promo_id' => (int) $promo['PromoCode'],
            ];
        }

        $minOrder = (float) $promo['MinOrderAmount'];
        if ($orderAmount < $minOrder) {
            return [
                'success' => false,
                'message' => 'Order amount does not meet the minimum required for this promo.',
                'promo_id' => (int) $promo['PromoCode'],
            ];
        }

        $rate = (float) $promo['DiscountRate'];
        $discountAmount = round($orderAmount * $rate, 2);
        $finalAmount = round($orderAmount - $discountAmount, 2);

        return [
            'success' => true,
            'message' => 'Promo applied.',
            'promo_id' => (int) $promo['PromoCode'],
            'code' => $promo['Code'],
            'min_order_amount'=> $minOrder,  
            'discount_rate' => $rate,
            'discount_amount' => $discountAmount,
            'final_amount' => $finalAmount,
        ];
    }

    

    /**
     * List all ACTIVE promos that are eligible for a given order amount.
     *
     * Intended for checkout UI where the user can pick from a list of
     * currently valid promo codes for their cart subtotal.
     *
     * Behaviour:
     * - If orderAmount <= 0, returns an empty list with total = 0.
     * - Filters by Availability = 1 and MinOrderAmount <= orderAmount.
     * - Returns:
     *     [
     *       'promos' => [...],   // flat list of promo rows
     *       'total'  => int,     // count(promos)
     *     ]
     *
     * @param float $orderAmount Cart/order subtotal used to check eligibility.
     * @return array
     */
    public function getEligiblePromosForAmount(float $orderAmount): array
    {
        if ($orderAmount <= 0) {
            return [
                'promos' => [],
                'total'  => 0,
            ];
        }

        try {
            $promos = $this->promoDAO->listEligibleForAmount($orderAmount);

            return [
                'promos' => $promos,
                'total'  => count($promos),
            ];
        } catch (\Throwable $e) {
            error_log('PromoServices::getEligiblePromosForAmount error: ' . $e->getMessage());

            return [
                'promos' => [],
                'total'  => 0,
            ];
        }
    }

    /**
     * Get usage history for a specific promo code.
     *
     * Returns paginated list of orders that used this promo,
     * along with user details and discount amounts.
     *
     * @param int $promoId PromoCode (PK)
     * @param int $page    Page number (1-based)
     * @param int $perPage Items per page
     * @return array Paginated usage history
     */
    public function getPromoUsageHistory(int $promoId, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage)); // Cap at 50
        $offset = ($page - 1) * $perPage;

        $total = $this->promoDAO->countPromoUsage($promoId);
        $usages = $total > 0
            ? $this->promoDAO->getPromoUsageHistory($promoId, $perPage, $offset)
            : [];

        return [
            'usages' => $usages,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    
}