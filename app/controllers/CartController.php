<?php

namespace App\Controllers;

use App\Services\CartServices;
use App\Services\OrderServices;
use App\Services\PromoServices;
use App\Services\AddressService;
use App\Helpers\JsonResponse;
use App\Helpers\Attributes\Route;

class CartController
{
    private CartServices $cartService;
    private OrderServices $orderServices;
    private PromoServices $promoServices;
    private AddressService $addressServices;

    public function __construct()
    {
        $this->cartService = new CartServices();
        $this->orderServices = new OrderServices();
        $this->promoServices = new PromoServices();
        $this->addressServices = new AddressService();
    }

    /**
     * Add an item to the current user's cart.
     *
     * POST /cart/add
     *
     * JSON body:
     * {
     *   "sku_id": 10,
     *   "quantity": 2
     * }
     */
    #[Route('/cart/api/add', method: 'POST')]
    public function add(array $data)
    {
        try {
            // Get user ID from session (adjust this to match your auth/session structure)
            // Example: $_SESSION['user']['UserID']
            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {
                return JsonResponse::error('Not authenticated.', 401);
            }

            $result = $this->cartService->addToCart((int) $userId, $data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to add item to cart.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'sku_id' => $result['item']['sku_id'],
                'quantity' => $result['item']['quantity'],
            ]);
        } catch (\Throwable $e) {
            error_log('CartController::add error: ' . $e->getMessage());
            return JsonResponse::error('Failed to add item to cart.', 500);
        }
    }

    /**
     * Update a cart item quantity using an absolute value.
     *
     * POST /cart/update
     *
     * JSON body:
     * {
     *   "sku_id": 10,
     *   "quantity": 5
     * }
     */
    #[Route('/cart/api/update', method: 'POST')]
    public function update(array $data)
    {
        try {
            // Get user ID from session (adjust this to match your auth/session structure)
            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {
                return JsonResponse::error('Not authenticated.', 401);
            }

            $result = $this->cartService->updateCartQuantity((int) $userId, $data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to update cart.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data($result['item']);
        } catch (\Throwable $e) {
            error_log('CartController::update error: ' . $e->getMessage());
            return JsonResponse::error('Failed to update cart.', 500);
        }
    }

    /**
     * Delete a cart item.
     *
     * POST /cart/delete
     *
     * JSON body:
     * {
     *   "sku_id": 10
     * }
     */
    #[Route('/cart/api/delete', method: 'POST')]
    public function delete(array $data)
    {
        try {
            // Get user ID from session (adjust this to match your auth/session structure)
            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {
                return JsonResponse::error('Not authenticated.', 401);
            }

            $result = $this->cartService->deleteCartItem((int) $userId, $data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to delete cart item.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'sku_id' => $result['sku_id'],
            ]);
        } catch (\Throwable $e) {
            error_log('CartController::delete error: ' . $e->getMessage());
            return JsonResponse::error('Failed to delete cart item.', 500);
        }
    }

    /**
     * Get current user's cart: items + totals + flags.
     *
     * GET /cart
     */
    #[Route('/cart', method: 'GET')]
    public function list(array $data)
    {
        try {
            // Get user ID from session (adjust this to match your auth/session structure)
            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {
                render('error/unauthorized');
                return;
            }

            $result = $this->cartService->getCart((int) $userId);
            render('/cart/cart', compact('result'));
        } catch (\Throwable $e) {
            error_log('CartController::list error: ' . $e->getMessage());
            render('error/internalError');
        }
    }

    /**
     * Get current user's cart: items + totals + flags.
     *
     * GET /cart
     */
    #[Route('/cart/api', method: 'GET')]
    public function api_list(array $data)
    {
        try {
            // Get user ID from session (adjust this to match your auth/session structure)
            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {
                return JsonResponse::error('Not authenticated.', 401);
            }

            $result = $this->cartService->getCart((int) $userId);

            return JsonResponse::data($result);
        } catch (\Throwable $e) {
            error_log('CartController::list error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch cart.', 500);
        }
    }

    /**
     * Get current user's cart: items, this page is to collect
     *
     * GET /cart/checkout
     */
    #[Route('/cart/checkout', method: 'GET')]
    public function prepareCheckout(array $data)
    {
        try {
            // Get user ID from session (adjust this to match your auth/session structure)
            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {
                render('error/unauthorized');
                return;
            }

            $addresses = $this->addressServices->getUserAddresses((int) $userId);
            $validationResult = $this->orderServices->validateCartForCheckout((int) $userId);
            $subtotal = $validationResult['totals']['validated_subtotal'] ?? 0;
            $eligiblePromo = $this->promoServices->getEligiblePromosForAmount($subtotal);



            render('/cart/checkout', compact('addresses', 'validationResult', 'subtotal', 'eligiblePromo'));
        } catch (\Throwable $e) {
            error_log('CartController::list error: ' . $e->getMessage());
            render('error/internalError');
        }
    }
}