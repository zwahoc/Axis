<?php

namespace App\Classes;

use PDO;
use PDOException;

class Cart
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get a single cart item by user and SKU.
     *
     * @param int $userId
     * @param int $skuId
     * @return array|null
     */
    public function getCartItem(int $userId, int $skuId): ?array
    {
        try {
            $sql = "SELECT * FROM Cart_Products WHERE UserID = :user_id AND SKU = :sku_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':sku_id' => $skuId,
            ]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row !== false ? $row : null;
        } catch (PDOException $e) {
            error_log('Cart::getCartItem error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Insert a new cart item.
     *
     * @param int $userId
     * @param int $skuId
     * @param int $quantity
     * @return bool
     */
    public function insertCartItem(int $userId, int $skuId, int $quantity): bool
    {
        try {
            $sql = "INSERT INTO Cart_Products (SKU, UserID, Quantity)
                    VALUES (:sku_id, :user_id, :quantity)";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':sku_id' => $skuId,
                ':user_id' => $userId,
                ':quantity' => $quantity,
            ]);
        } catch (PDOException $e) {
            error_log('Cart::insertCartItem error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update cart item quantity (set to an exact value).
     *
     * @param int $userId
     * @param int $skuId
     * @param int $quantity
     * @return bool
     */
    public function updateCartItemQuantity(int $userId, int $skuId, int $quantity): bool
    {
        try {
            $sql = "UPDATE Cart_Products 
                    SET Quantity = :qty
                    WHERE UserID = :user_id AND SKU = :sku_id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':qty' => $quantity,
                ':user_id' => $userId,
                ':sku_id' => $skuId,
            ]);
        } catch (PDOException $e) {
            error_log('Cart::updateCartItemQuantity error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a cart item for a user and SKU.
     *
     * @param int $userId
     * @param int $skuId
     * @return bool
     */
    public function deleteCartItem(int $userId, int $skuId): bool
    {
        try {
            $sql = "DELETE FROM Cart_Products WHERE UserID = :user_id AND SKU = :sku_id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':user_id' => $userId,
                ':sku_id' => $skuId,
            ]);
        } catch (PDOException $e) {
            error_log('Cart::deleteCartItem error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all cart items for a user with product/SKU/brand details.
     *
     * @param int $userId
     * @return array
     */
    public function getCart(int $userId): array
    {
        try {
            $sql = "SELECT 
                    cp.SKU            AS sku_id,
                    cp.Quantity       AS cart_quantity,
                    s.Quantity        AS stock_quantity,
                    s.Price           AS unit_price,
                    s.Availability    AS availability,
                    s.VariantName     AS variant_name,
                    s.ProductID       AS product_id,
                    p.Name            AS product_name,
                    b.Name            AS brand_name,
                    (SELECT i.ImageID FROM `Image` i WHERE i.ProductID = p.ProductID AND i.`Primary` = TRUE LIMIT 1) AS primary_image_id
                FROM Cart_Products cp
                LEFT JOIN SKU     s ON cp.SKU = s.SKU
                LEFT JOIN Product p ON s.ProductID = p.ProductID
                LEFT JOIN Brand   b ON p.BrandID = b.BrandID
                WHERE cp.UserID = :user_id
                ORDER BY cp.SKU ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Cart::getCartItemsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Clear all cart items for the given user.
     */
    public function clearCart(int $userId): bool
    {
        try {
            $sql = "DELETE FROM Cart_Products WHERE UserID = :user_id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':user_id' => $userId]);
        } catch (PDOException $e) {
            error_log('Cart::clearCart error: ' . $e->getMessage());
            return false;
        }
    }
}