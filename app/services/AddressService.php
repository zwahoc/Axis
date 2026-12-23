<?php
namespace App\Services;

use App\Classes\Address;
use App\Classes\Database;

class AddressService {
    private Address $addressDAO;

    public function __construct() {
        $db = Database::getInstance();
        $this->addressDAO = new Address($db);
    }

    /**
     * Get all addresses for a user
     */
    public function getUserAddresses(int $userID): array {
        $addresses = $this->addressDAO->getAddressesByUserID($userID);
        
        return [
            'success' => true,
            'data' => $addresses,
            'count' => count($addresses)
        ];
    }

    /**
     * Get a single address
     */
    public function getAddress(int $addressID, int $userID): array {
        $address = $this->addressDAO->getAddressByID($addressID, $userID);
        
        if (!$address) {
            return [
                'success' => false,
                'message' => 'Address not found',
                'code' => 404
            ];
        }

        return [
            'success' => true,
            'data' => $address
        ];
    }

    /**
     * Add a new address
     * Note: Address1/2/3 are parts of a single address:
     *   - Address1: House number, street, city (required)
     *   - Address2: Unit/floor/building (optional)
     *   - Address3: Landmarks/additional info (optional)
     */
    public function addAddress(int $userID, array $data): array {
        // Validate required fields
        $required = ['Name', 'ContactNo', 'Address1', 'Postcode', 'State', 'Country'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return [
                    'success' => false,
                    'message' => "$field is required",
                    'code' => 400
                ];
            }
        }

        // Validate contact number format
        if (!preg_match('/^[0-9+\-() ]{8,20}$/', $data['ContactNo'])) {
            return [
                'success' => false,
                'message' => 'Invalid contact number format',
                'code' => 400
            ];
        }

        // Validate postcode
        if (!preg_match('/^[0-9]{5}$/', $data['Postcode'])) {
            return [
                'success' => false,
                'message' => 'Postcode must be 5 digits',
                'code' => 400
            ];
        }

        // Set optional fields to empty string if not provided
        $data['Address2'] = $data['Address2'] ?? '';
        $data['Address3'] = $data['Address3'] ?? '';

        $addressID = $this->addressDAO->addAddress($userID, $data);
        
        if (!$addressID) {
            return [
                'success' => false,
                'message' => 'Failed to add address',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Address added successfully',
            'data' => ['AddressID' => $addressID]
        ];
    }

    /**
     * Update an existing address
     * Note: Address1/2/3 are parts of a single address:
     *   - Address1: House number, street, city (required)
     *   - Address2: Unit/floor/building (optional)
     *   - Address3: Landmarks/additional info (optional)
     */
    public function updateAddress(int $addressID, int $userID, array $data): array {
        // Check if address exists and belongs to user
        $existing = $this->addressDAO->getAddressByID($addressID, $userID);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Address not found',
                'code' => 404
            ];
        }

        // Validate required fields
        $required = ['Name', 'ContactNo', 'Address1', 'Postcode', 'State', 'Country'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return [
                    'success' => false,
                    'message' => "$field is required",
                    'code' => 400
                ];
            }
        }

        // Validate contact number format
        if (!preg_match('/^[0-9+\-() ]{8,20}$/', $data['ContactNo'])) {
            return [
                'success' => false,
                'message' => 'Invalid contact number format',
                'code' => 400
            ];
        }

        // Validate postcode
        if (!preg_match('/^[0-9]{5}$/', $data['Postcode'])) {
            return [
                'success' => false,
                'message' => 'Postcode must be 5 digits',
                'code' => 400
            ];
        }

        // Set optional fields to empty string if not provided
        $data['Address2'] = $data['Address2'] ?? '';
        $data['Address3'] = $data['Address3'] ?? '';

        $result = $this->addressDAO->updateAddress($addressID, $userID, $data);
        
        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to update address',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Address updated successfully'
        ];
    }

    /**
     * Delete an address
     */
    public function deleteAddress(int $addressID, int $userID): array {
        // Check if address exists and belongs to user
        $existing = $this->addressDAO->getAddressByID($addressID, $userID);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Address not found',
                'code' => 404
            ];
        }

        $result = $this->addressDAO->deleteAddress($addressID, $userID);
        
        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to delete address',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'message' => 'Address deleted successfully'
        ];
    }

    /**
     * Set an address as default
     */
    public function setDefaultAddress(int $addressID, int $userID): array {
        // Check if address exists and belongs to user
        $existing = $this->addressDAO->getAddressByID($addressID, $userID);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Address not found',
                'code' => 404
            ];
        }

        $result = $this->addressDAO->setAsDefault($addressID, $userID);
        
        if (!$result) {
            return [
                'success' => false,
                'message' => 'Failed to set default address',
                'code' => 500
            ];
        }

        // NOTE: For checkout flow, we'll store the default address in session
        // This will be implemented in OrderController when user proceeds to checkout
        // Session key: $_SESSION['checkout_address_id'] = $addressID

        return [
            'success' => true,
            'message' => 'Default address updated successfully'
        ];
    }

    /**
     * Get default address (for checkout)
     */
    public function getDefaultAddress(int $userID): array {
        $address = $this->addressDAO->getDefaultAddress($userID);
        
        if (!$address) {
            return [
                'success' => false,
                'message' => 'No default address set',
                'code' => 404
            ];
        }

        return [
            'success' => true,
            'data' => $address
        ];
    }
}
?>
