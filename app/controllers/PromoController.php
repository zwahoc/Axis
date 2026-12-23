<?php

namespace App\Controllers;

use App\Services\PromoServices;
use App\Services\CartServices;
use App\Helpers\JsonResponse;
use App\Helpers\Attributes\Route;

class PromoController
{
    private PromoServices $promoServices;
    private CartServices $cartServices;

    public function __construct()
    {
        $this->promoServices = new PromoServices();
        $this->cartServices = new CartServices();
    }

    #[Route('admin/manage_vouchers', method: 'GET')]
    public function managePromos()
    {
        render("admin/manage_vouchers");
    }

    #[Route('/promo/admin/list', method: 'GET')]
    public function adminList()
    {

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 20;

        $filters = [
            'availability' => $_GET['availability'] ?? null,  // e.g. '1', '0', 'all'
            'search' => $_GET['search'] ?? null,        // <-- must be 'search'
        ];

        $result = $this->promoServices->listPromos($filters, $page, $perPage);

        return JsonResponse::paginated(
            $result['promos'],
            $result['total'],
            $result['page'],
            $result['per_page']
        );
    }

    /**
     * ADMIN: Create promo.
     * POST /admin/promo/create
     * Body (JSON):
     * {
     *   "code": "DISCOUNT10",
     *   "promo_name": "10% off",
     *   "promo_desc": "10% off orders over RM100",
     *   "discount_rate": 0.10,
     *   "min_order_amount": 100,
     *   "availability": true
     * }
     */
    #[Route('/promo/admin/create', method: 'POST')]
    public function adminCreate(array $data)
    {
        $result = $this->promoServices->createPromo($data);

        if (!($result['success'] ?? false)) {
            return JsonResponse::error($result['message'] ?? 'Failed to create promo.', 400);
        }

        return JsonResponse::created(
            $result['promo'] ?? null,
            $result['message'] ?? 'Promo created.'
        );
    }

    /**
     * ADMIN: Update promo.
     * POST /admin/promo/update
     * Body (JSON):
     * {
     *   "promo_id": 3,
     *   "code": "DISCOUNT10",
     *   "promo_name": "10% off",
     *   "promo_desc": "...",
     *   "discount_rate": 0.10,
     *   "min_order_amount": 100,
     *   "availability": true
     * }
     */
    #[Route('/promo/admin/update', method: 'POST')]
    public function adminUpdate(array $data)
    {
        $id = isset($data['promo_id']) ? (int) $data['promo_id'] : 0;

        $result = $this->promoServices->updatePromo($id, $data);

        if (!($result['success'] ?? false)) {
            return JsonResponse::error($result['message'] ?? 'Failed to update promo.', 400);
        }

        return JsonResponse::data([
            'message' => $result['message'],
            'promo' => $result['promo'] ?? null,
        ]);
    }

    /**
     * ADMIN: Toggle availability.
     * POST /admin/promo/toggle
     * Body (JSON):
     * {
     *   "promo_id": 3,
     *   "availability": false
     * }
     */
    #[Route('/promo/admin/toggle', method: 'POST')]
    public function adminToggle(array $data)
    {
        $id = isset($data['promo_id']) ? (int) $data['promo_id'] : 0;
        $availability = isset($data['availability']) ? (bool) $data['availability'] : null;

        if ($id <= 0 || $availability === null) {
            return JsonResponse::error('promo_id and availability are required.', 400);
        }

        $result = $this->promoServices->toggleAvailability($id, $availability);

        if (!($result['success'] ?? false)) {
            return JsonResponse::error($result['message'] ?? 'Failed to update availability.', 400);
        }

        return JsonResponse::data([
            'message' => $result['message'],
            'promo' => $result['promo'] ?? null,
        ]);
    }

    /**
     * ADMIN: Get promo usage history.
     * GET /promo/admin/usage?promo_id=3&page=1&per_page=10
     */
    #[Route('/promo/admin/usage', method: 'GET')]
    public function adminUsageHistory()
    {
        $promoId = isset($_GET['promo_id']) ? (int) $_GET['promo_id'] : 0;
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 10;

        if ($promoId <= 0) {
            return JsonResponse::error('promo_id is required.', 400);
        }

        $result = $this->promoServices->getPromoUsageHistory($promoId, $page, $perPage);

        return JsonResponse::paginated(
            $result['usages'],
            $result['total'],
            $result['page'],
            $result['per_page']
        );
    }

    /**
     * USER: Validate a single promo code against order amount.
     * POST /promo/validate
     * Body:
     * {
     *   "code": "DISCOUNT10",
     *   "order_amount": 150
     * }
     */
    #[Route('/promo/validate', method: 'POST')]
    public function validatePromo(array $data)
    {
        $userId = $_SESSION['user_id'] ?? null;
        $code = $data['code'] ?? '';
        $amount = isset($data['order_amount']) ? (float) $data['order_amount'] : 0;

        $result = $this->cartServices->validatePromoForCurrentCart($userId, $code);

        if (!($result['success'] ?? false)) {
            return JsonResponse::error($result['message'] ?? 'Promo not valid.', 400);
        }

        return JsonResponse::data($result);
    }

    /**
     * USER: List eligible promos for the current user's cart.
     *
     * GET /promo/eligible
     *
     * Uses the current cart subtotal for user_id = 1 (demo)
     * and returns the list of promos that can be applied.
     */
    #[Route('/promo/eligible', method: 'GET')]
    public function eligibleList()
    {
        $userId = $_SESSION['user_id'] ?? null;

        // Get full cart data (items + totals + eligible_promos already computed)
        $cart = $this->cartServices->getCart($userId);

        $totals = $cart['totals'] ?? [];
        $eligiblePromos = $cart['eligible_promos'] ?? [];
        $eligibleCount = $cart['eligible_promos_count'] ?? count($eligiblePromos);

        return JsonResponse::data([
            'subtotal' => $totals['subtotal'] ?? 0.0,
            'currency' => $totals['currency'] ?? 'MYR',
            'eligible_promos_count' => $eligibleCount,
            'eligible_promos' => $eligiblePromos,
        ]);
    }
}