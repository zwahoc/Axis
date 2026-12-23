<?php
namespace App\Controllers;

use App\Services\AddressService;
use App\Helpers\Attributes\Route;
use App\Helpers\JsonResponse;

/**
 * AddressController
 * 
 * API routing layer for address management endpoints.
 * Thin controller - delegates business logic to AddressService.
 */
class AddressController {
    private AddressService $addressService;
    
    public function __construct() {
        $this->addressService = new AddressService();
    }

    /**
     * GET /api/addresses
     * Get all addresses for the current user
     */
    #[Route('api/addresses', method: 'GET')]
    public function getAddresses() {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $result = $this->addressService->getUserAddresses($userId);
        JsonResponse::send($result, 200);
    }

    /**
     * GET /api/addresses/{id}
     * Get a specific address
     */
    #[Route('api/addresses/([0-9]+)', method: 'GET')]
    public function getAddress($addressId) {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $result = $this->addressService->getAddress((int)$addressId, $userId);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * POST /api/addresses
     * Add a new address
     */
    #[Route('api/addresses', method: 'POST')]
    public function addAddress() {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $result = $this->addressService->addAddress($userId, $payload);
        
        // If successful and marked as default, update session with ID only
        if (($result['success'] ?? false) && isset($payload['IsDefault']) && $payload['IsDefault'] == 1) {
            $newAddressId = $result['data']['AddressID'] ?? null;
            if ($newAddressId) {
                $_SESSION['default_address_id'] = (int)$newAddressId;
            }
        }

        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * PUT /api/addresses/{id}
     * Update an existing address
     */
    #[Route('api/addresses/([0-9]+)', method: 'PUT')]
    public function updateAddress($addressId) {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $result = $this->addressService->updateAddress((int)$addressId, $userId, $payload);

        // If successful and marked as default, update session with ID only
        if (($result['success'] ?? false) && isset($payload['IsDefault']) && $payload['IsDefault'] == 1) {
            $_SESSION['default_address_id'] = (int)$addressId;
        }
        
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * DELETE /api/addresses/{id}
     * Delete an address
     */
    #[Route('api/addresses/([0-9]+)', method: 'DELETE')]
    public function deleteAddress($addressId) {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $result = $this->addressService->deleteAddress((int)$addressId, $userId);
        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * PUT /api/addresses/{id}/default
     * Set an address as default
     */
    #[Route('api/addresses/([0-9]+)/default', method: 'PUT')]
    public function setDefaultAddress($addressId) {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $result = $this->addressService->setDefaultAddress((int)$addressId, $userId);

        // If successful, store the default address ID in session for cart/checkout
        if ($result['success'] ?? false) {
            $_SESSION['default_address_id'] = (int)$addressId;
        }

        JsonResponse::send($result, $result['code'] ?? 200);
    }

    /**
     * GET /api/addresses/default
     * Get the default address (for checkout)
     */
    #[Route('api/addresses/default', method: 'GET')]
    public function getDefaultAddress() {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            JsonResponse::error('Not authenticated', 401);
            return;
        }

        $result = $this->addressService->getDefaultAddress($userId);
        JsonResponse::send($result, $result['code'] ?? 200);
    }
}
?>
