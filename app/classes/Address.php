<?php
namespace App\Classes;

use PDO;
use PDOException;

/**
 * Address Class
 * 
 * Handles database operations for user delivery addresses.
 * Manages CRUD operations and default address logic.
 */
class Address {
    private PDO $db;
    
    /**
     * Constructor
     * @param PDO $db - PDO database instance
     */
    public function __construct(PDO $db) {
        $this->db = $db;
    }
    
    /**
     * Get all addresses for a user
     * Returns addresses sorted by default first, then by ID descending
     * 
     * @param int $userID - The user ID
     * @return array - Array of address records
     */
    public function getAddressesByUserID(int $userID): array {
        try {
            $sql = "SELECT AddressID, UserID, Name, ContactNo, Address1, Address2, Address3, 
                           Postcode, State, Country, IsDefault
                    FROM Address 
                    WHERE UserID = :userID
                    ORDER BY IsDefault DESC, AddressID DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error fetching addresses: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get a single address by ID
     * Includes ownership check to ensure address belongs to user
     * 
     * @param int $addressID - The address ID
     * @param int $userID - The user ID (for ownership verification)
     * @return array|null - Address data or null if not found
     */
    public function getAddressByID(int $addressID, int $userID): ?array {
        try {
            $sql = "SELECT AddressID, UserID, Name, ContactNo, Address1, Address2, Address3, 
                           Postcode, State, Country, IsDefault
                    FROM Address 
                    WHERE AddressID = :addressID AND UserID = :userID";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':addressID', $addressID, PDO::PARAM_INT);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log('Error fetching address: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get the default address for a user
     * Used for checkout flow
     * 
     * @param int $userID - The user ID
     * @return array|null - Default address data or null if none set
     */
    public function getDefaultAddress(int $userID): ?array {
        try {
            $sql = "SELECT AddressID, UserID, Name, ContactNo, Address1, Address2, Address3, 
                           Postcode, State, Country, IsDefault
                    FROM Address 
                    WHERE UserID = :userID AND IsDefault = TRUE
                    LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log('Error fetching default address: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Add a new address
     * Uses transaction to ensure atomic default address handling
     * 
     * Address structure:
     *   - Address1: House number, street, city (required)
     *   - Address2: Unit/floor/building (optional)
     *   - Address3: Landmarks/additional info (optional)
     * 
     * @param int $userID - The user ID
     * @param array $data - Address data
     * @return int|false - New AddressID on success, false on failure
     */
    public function addAddress(int $userID, array $data) {
        try {
            $this->db->beginTransaction();
            
            // If this is set as default, unset all other defaults first
            if (!empty($data['IsDefault'])) {
                $this->unsetAllDefaults($userID);
            }
            
            $sql = "INSERT INTO Address (UserID, Name, ContactNo, Address1, Address2, Address3, 
                                        Postcode, State, Country, IsDefault)
                    VALUES (:userID, :name, :contactNo, :address1, :address2, :address3, 
                            :postcode, :state, :country, :isDefault)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->bindParam(':name', $data['Name']);
            $stmt->bindParam(':contactNo', $data['ContactNo']);
            $stmt->bindParam(':address1', $data['Address1']);
            $stmt->bindParam(':address2', $data['Address2']);
            $stmt->bindParam(':address3', $data['Address3']);
            $stmt->bindParam(':postcode', $data['Postcode']);
            $stmt->bindParam(':state', $data['State']);
            $stmt->bindParam(':country', $data['Country']);
            $isDefault = !empty($data['IsDefault']) ? 1 : 0;
            $stmt->bindParam(':isDefault', $isDefault, PDO::PARAM_INT);
            
            $stmt->execute();
            $addressID = (int) $this->db->lastInsertId();
            
            $this->db->commit();
            return $addressID;
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log('Error adding address: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update an existing address
     * Uses transaction to ensure atomic default address handling
     * 
     * @param int $addressID - The address ID to update
     * @param int $userID - The user ID (for ownership verification)
     * @param array $data - Updated address data
     * @return bool - True on success, false on failure
     */
    public function updateAddress(int $addressID, int $userID, array $data): bool {
        try {
            $this->db->beginTransaction();
            
            // If this is set as default, unset all other defaults first
            if (!empty($data['IsDefault'])) {
                $this->unsetAllDefaults($userID);
            }
            
            $sql = "UPDATE Address 
                    SET Name = :name, 
                        ContactNo = :contactNo, 
                        Address1 = :address1, 
                        Address2 = :address2, 
                        Address3 = :address3, 
                        Postcode = :postcode, 
                        State = :state, 
                        Country = :country, 
                        IsDefault = :isDefault
                    WHERE AddressID = :addressID AND UserID = :userID";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':addressID', $addressID, PDO::PARAM_INT);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->bindParam(':name', $data['Name']);
            $stmt->bindParam(':contactNo', $data['ContactNo']);
            $stmt->bindParam(':address1', $data['Address1']);
            $stmt->bindParam(':address2', $data['Address2']);
            $stmt->bindParam(':address3', $data['Address3']);
            $stmt->bindParam(':postcode', $data['Postcode']);
            $stmt->bindParam(':state', $data['State']);
            $stmt->bindParam(':country', $data['Country']);
            $isDefault = !empty($data['IsDefault']) ? 1 : 0;
            $stmt->bindParam(':isDefault', $isDefault, PDO::PARAM_INT);
            
            $result = $stmt->execute();
            $this->db->commit();
            return $result;
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log('Error updating address: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete an address
     * 
     * @param int $addressID - The address ID to delete
     * @param int $userID - The user ID (for ownership verification)
     * @return bool - True on success, false on failure
     */
    public function deleteAddress(int $addressID, int $userID): bool {
        try {
            $sql = "DELETE FROM Address 
                    WHERE AddressID = :addressID AND UserID = :userID";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':addressID', $addressID, PDO::PARAM_INT);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Error deleting address: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Set an address as default
     * Atomically unsets all other defaults and sets the specified address
     * 
     * @param int $addressID - The address ID to set as default
     * @param int $userID - The user ID (for ownership verification)
     * @return bool - True on success, false on failure
     */
    public function setAsDefault(int $addressID, int $userID): bool {
        try {
            $this->db->beginTransaction();
            
            // Unset all defaults for this user
            $this->unsetAllDefaults($userID);
            
            // Set the specified address as default
            $sql = "UPDATE Address 
                    SET IsDefault = TRUE
                    WHERE AddressID = :addressID AND UserID = :userID";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':addressID', $addressID, PDO::PARAM_INT);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            
            $result = $stmt->execute();
            $this->db->commit();
            return $result;
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log('Error setting default address: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Unset all default addresses for a user
     * Private helper method used by setAsDefault and addAddress/updateAddress
     * 
     * @param int $userID - The user ID
     * @return bool - True on success, false on failure
     */
    private function unsetAllDefaults(int $userID): bool {
        try {
            $sql = "UPDATE Address 
                    SET IsDefault = FALSE
                    WHERE UserID = :userID";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Error unsetting defaults: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Count addresses for a user
     * Useful for checking if user has any addresses before checkout
     * 
     * @param int $userID - The user ID
     * @return int - Number of addresses
     */
    public function countAddresses(int $userID): int {
        try {
            $sql = "SELECT COUNT(*) as total 
                    FROM Address 
                    WHERE UserID = :userID";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) ($result['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('Error counting addresses: ' . $e->getMessage());
            return 0;
        }
    }
}
?>
