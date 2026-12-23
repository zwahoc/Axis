<?php

namespace App\Classes;

use PDO;
use PDOException;

/**
 * Product Class
 * Manages Product, SKU, Attribute, and Variant_Attribute tables
 * 
 * Flow: Product → Attributes → SKU → Variant_Attribute (links SKU with attribute values)
 * @author Jeremy Chin
 */
class Product
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // =============================
    #region GET PRODUCT
    // =============================

    /**
     * Count products matching filters
     * 
     * @param array $filters ['BrandID', 'CategoryID', 'Keyword', 'Attributes', 'MinPrice', 'MaxPrice']
     * @return int Number of products matching filters
     */

    public function countAvailableProducts(array $filters = [])
    {
        try {
            $sql = "SELECT COUNT(DISTINCT p.ProductID) AS total
                FROM Product p
                LEFT JOIN SKU s ON s.ProductID = p.ProductID
                LEFT JOIN Variant_Attribute va ON va.SKU = s.SKU
                LEFT JOIN Attribute a ON a.AttributeID = va.AttributeID
                WHERE p.Deleted = FALSE
                AND s.Availability = TRUE
                AND s.Quantity > 0";

            $params = [];

            // Brand filter
            if (isset($filters['brand_id']) && $filters['brand_id'] !== '' && $filters['brand_id'] !== null) {
                $sql .= " AND p.BrandID = :brand_id";
                $params[':brand_id'] = $filters['brand_id'];
            }

            // Category filter
            if (isset($filters['category_id']) && $filters['category_id'] !== '' && $filters['category_id'] !== null) {
                $sql .= " AND p.CategoryID = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }

            // Keyword search (safe, with TWO placeholders)
            if (isset($filters['keyword']) && is_string($filters['keyword']) && trim($filters['keyword']) !== '') {
                $keyword = '%' . trim($filters['keyword']) . '%';
                $sql .= " AND (p.Name LIKE :keyword_name OR p.`Desc` LIKE :keyword_desc)";
                $params[':keyword_name'] = $keyword;
                $params[':keyword_desc'] = $keyword;
            }

            // Price range filter
            if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
                $sql .= " AND s.Price >= :min_price";
                $params[':min_price'] = $filters['min_price'];
            }

            if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
                $sql .= " AND s.Price <= :max_price";
                $params[':max_price'] = $filters['max_price'];
            }

            // Attribute filtering (extra defensive)
            if (isset($filters['attributes']) && is_array($filters['attributes']) && count($filters['attributes']) > 0) {
                foreach ($filters['attributes'] as $index => $attr) {
                    if (!is_array($attr) || !isset($attr['name'], $attr['value'])) {
                        continue;
                    }

                    $attrNameParam = ":attr_name_$index";
                    $attrValueParam = ":attr_value_$index";

                    $sql .= " AND EXISTS (
                    SELECT 1
                    FROM Variant_Attribute va2
                    JOIN Attribute a2 ON a2.AttributeID = va2.AttributeID
                    WHERE va2.SKU = s.SKU
                    AND a2.Name = $attrNameParam
                    AND va2.Value = $attrValueParam
                )";

                    $params[$attrNameParam] = $attr['name'];
                    $params[$attrValueParam] = $attr['value'];
                }
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return intval($row['total']);

        } catch (PDOException $e) {
            error_log("Count products error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get all products with pagination
     * 
     * @param int $limit
     * @param int $offset
     * @param array $filters ['brand_id', 'category_id', 'keyword', 'attributes', 'min_price', 'max_price']
     * @return array Products list (not deleted)
     */
    public function getAllProducts(int $limit = 10, int $offset = 0, array $filters = [])
    {
        try {
            $sql = "SELECT DISTINCT p.*, b.Name as BrandName, c.Name as CategoryName
                    FROM Product p
                    LEFT JOIN Brand b ON p.BrandID = b.BrandID
                    LEFT JOIN Category c ON p.CategoryID = c.CategoryID
                    LEFT JOIN SKU s ON s.ProductID = p.ProductID
                    LEFT JOIN Variant_Attribute va ON va.SKU = s.SKU
                    LEFT JOIN Attribute a ON a.AttributeID = va.AttributeID
                    WHERE p.Deleted = FALSE";

            $params = [];

            if (!empty($filters['brand_id'])) {
                $sql .= " AND p.BrandID = :brand_id";
                $params[':brand_id'] = $filters['brand_id'];
            }
            if (!empty($filters['category_id'])) {
                $sql .= " AND p.CategoryID = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }

            // Keyword search
            if (isset($filters['keyword']) && is_string($filters['keyword']) && trim($filters['keyword']) !== '') {
                $sql .= " AND (p.Name LIKE :keyword OR p.`Desc` LIKE :keyword)";
                $params[':keyword'] = '%' . trim($filters['keyword']) . '%';
            }

            // Price range filter
            if (!empty($filters['min_price'])) {
                $sql .= " AND s.Price >= :min_price";
                $params[':min_price'] = $filters['min_price'];
            }
            if (!empty($filters['max_price'])) {
                $sql .= " AND s.Price <= :max_price";
                $params[':max_price'] = $filters['max_price'];
            }

            // Attribute filtering
            if (!empty($filters['attributes']) && is_array($filters['attributes'])) {
                foreach ($filters['attributes'] as $index => $attr) {
                    $attrNameParam = ":attr_name_$index";
                    $attrValueParam = ":attr_value_$index";
                    $sql .= " AND EXISTS (
                        SELECT 1 FROM Variant_Attribute va2
                        JOIN Attribute a2 ON a2.AttributeID = va2.AttributeID
                        WHERE va2.SKU = s.SKU
                        AND a2.Name = $attrNameParam 
                        AND va2.Value = $attrValueParam
                    )";
                    $params[$attrNameParam] = $attr['name'];
                    $params[$attrValueParam] = $attr['value'];
                }
            }

            $sql .= " ORDER BY p.ProductID DESC LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);

            // Bind pagination params separately (PDO requires int for LIMIT/OFFSET)
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get all products error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get available (non-deleted) products that have at least one available SKU
     * 
     * @param int   $limit
     * @param int   $offset
     * @param array $filters ['brand_id', 'category_id', 'keyword', 'attributes', 'min_price', 'max_price']
     * @return array Available products list
     */
    public function getAvailableProducts(int $limit = 10, int $offset = 0, array $filters = [])
    {
        try {
            $sql = "SELECT 
                        p.*, 
                        b.Name AS BrandName, 
                        c.Name AS CategoryName,
                        MIN(s.Price) AS MinPrice,
                        MAX(s.Price) AS MaxPrice,
                        (SELECT i.ImageID FROM `Image` i WHERE i.ProductID = p.ProductID AND i.`Primary` = TRUE LIMIT 1) AS PrimaryImageID
                    FROM Product p
                    LEFT JOIN Brand b ON p.BrandID = b.BrandID
                    LEFT JOIN Category c ON p.CategoryID = c.CategoryID
                    LEFT JOIN SKU s ON s.ProductID = p.ProductID
                    LEFT JOIN Variant_Attribute va ON va.SKU = s.SKU
                    LEFT JOIN Attribute a ON a.AttributeID = va.AttributeID
                    WHERE p.Deleted = FALSE
                    AND s.Availability = TRUE
                    AND s.Quantity > 0";

            $params = [];

            // Brand filter
            if (isset($filters['brand_id']) && $filters['brand_id'] !== '' && $filters['brand_id'] !== null) {
                $sql .= " AND p.BrandID = :brand_id";
                $params[':brand_id'] = $filters['brand_id'];
            }

            // Category filter
            if (isset($filters['category_id']) && $filters['category_id'] !== '' && $filters['category_id'] !== null) {
                $sql .= " AND p.CategoryID = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }

            // Keyword search (safe, with TWO placeholders)
            if (isset($filters['keyword']) && is_string($filters['keyword']) && trim($filters['keyword']) !== '') {
                $keyword = '%' . trim($filters['keyword']) . '%';
                $sql .= " AND (p.Name LIKE :keyword_name OR p.`Desc` LIKE :keyword_desc)";
                $params[':keyword_name'] = $keyword;
                $params[':keyword_desc'] = $keyword;
            }

            // Price range filter
            if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
                $sql .= " AND s.Price >= :min_price";
                $params[':min_price'] = $filters['min_price'];
            }

            if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
                $sql .= " AND s.Price <= :max_price";
                $params[':max_price'] = $filters['max_price'];
            }

            // Attribute filtering (extra defensive)
            if (isset($filters['attributes']) && is_array($filters['attributes']) && count($filters['attributes']) > 0) {
                foreach ($filters['attributes'] as $index => $attr) {
                    if (!is_array($attr) || !isset($attr['name'], $attr['value'])) {
                        continue;
                    }

                    $attrNameParam = ":attr_name_$index";
                    $attrValueParam = ":attr_value_$index";

                    $sql .= " AND EXISTS (
                        SELECT 1
                        FROM Variant_Attribute va2
                        JOIN Attribute a2 ON a2.AttributeID = va2.AttributeID
                        WHERE va2.SKU = s.SKU
                        AND a2.Name = $attrNameParam
                        AND va2.Value = $attrValueParam
                    )";

                    $params[$attrNameParam] = $attr['name'];
                    $params[$attrValueParam] = $attr['value'];
                }
            }

            // Sanitize limit & offset
            $limit = max(1, (int) $limit);
            $offset = max(0, (int) $offset);

            // Group by product so MIN/MAX prices work per product
            $sql .= " GROUP BY p.ProductID ORDER BY p.ProductID DESC LIMIT $limit OFFSET $offset";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Get available products error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get a single product by ID.
     *
     * @param int $productId
     * @return array|null
     */
    public function getProductById(int $productId): ?array
    {
        try {
            $sql = "SELECT * FROM Product WHERE ProductID = :id LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $productId]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row !== false ? $row : null;
        } catch (PDOException $e) {
            error_log('getProductById error: ' . $e->getMessage());
            return null;
        }
    }


    // =============================
    #region PRODUCT IMAGES
    // =============================

    /**
     * Check whether a product already has a PRIMARY image.
     */
    public function productHasPrimaryImage(int $productId): bool
    {
        try {
            $sql = "SELECT 1 FROM `Image` WHERE ProductID = :pid AND `Primary` = TRUE LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':pid' => $productId]);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('productHasPrimaryImage error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Insert a product image row.
     * Returns newly created ImageID.
     */
    public function insertProductImage(int $productId, string $imageData, bool $isPrimary): int
    {
        try {
            $sql = "INSERT INTO `Image` (ProductID, ImageData, `Primary`) VALUES (:pid, :data, :is_primary)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':pid', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':data', $imageData, PDO::PARAM_LOB);
            $stmt->bindValue(':is_primary', $isPrimary, PDO::PARAM_BOOL);
            $stmt->execute();
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log('insertProductImage error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get a single image row by ImageID (includes the blob).
     */
    public function getProductImageById(int $imageId): ?array
    {
        try {
            $sql = "SELECT ImageID, ProductID, ImageData, `Primary` FROM `Image` WHERE ImageID = :id LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $imageId]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row !== false ? $row : null;
        } catch (PDOException $e) {
            error_log('getProductImageById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * List image metadata for a product (no blob).
     */
    public function getProductImagesByProductId(int $productId): array
    {
        try {
            $sql = "SELECT ImageID, ProductID, `Primary` FROM `Image` WHERE ProductID = :pid ORDER BY `Primary` DESC, ImageID ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':pid' => $productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getProductImagesByProductId error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Delete a product image by ImageID.
     *
     * @param int $imageId
     * @return bool
     */
    public function deleteProductImage(int $imageId): bool
    {
        try {
            $sql = "DELETE FROM `Image` WHERE ImageID = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $imageId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('deleteProductImage error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Set an image as primary for a product.
     * Unsets any existing primary image first.
     *
     * @param int $imageId
     * @param int $productId
     * @return bool
     */
    public function setPrimaryImage(int $imageId, int $productId): bool
    {
        try {
            $this->db->beginTransaction();

            // Unset current primary image(s) for this product
            $sql = "UPDATE `Image` SET `Primary` = FALSE WHERE ProductID = :pid";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':pid' => $productId]);

            // Set new primary image
            $sql = "UPDATE `Image` SET `Primary` = TRUE WHERE ImageID = :id AND ProductID = :pid";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $imageId, ':pid' => $productId]);

            $this->db->commit();
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('setPrimaryImage error: ' . $e->getMessage());
            return false;
        }
    }

    #endregion

    // =============================
    #region CREATE PRODUCT
    // =============================

    /**
     * Create a new product.
     *
     * @param int    $brandId
     * @param int    $categoryId
     * @param string $name
     * @param string $desc
     * @return int ProductID
     * @throws \PDOException
     */
    public function createProduct(int $brandId, int $categoryId, string $name, string $desc): int
    {
        try {
            $sql = "INSERT INTO Product (Name, BrandID, CategoryID, `Desc`, Deleted)
                VALUES (:name, :brand_id, :category_id, :desc, FALSE)";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':name', $name, PDO::PARAM_STR);
            $stmt->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(':desc', $desc, PDO::PARAM_STR);

            $stmt->execute();

            return (int) $this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('createProduct error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Find existing brand by name or create a new one.
     *
     * @param string $name
     * @return int BrandID
     * @throws \InvalidArgumentException|\PDOException
     */
    public function findOrCreateBrand(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Brand name cannot be empty.');
        }

        try {
            // Try to find existing brand
            $sql = "SELECT BrandID FROM Brand WHERE Name = :name LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':name' => $name]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return (int) $row['BrandID'];
            }

            // Not found → create new
            $sql = "INSERT INTO Brand (Name) VALUES (:name)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':name' => $name]);

            return (int) $this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('findOrCreateBrand error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Find existing category by name or create a new one.
     *
     * @param string $name
     * @return int CategoryID
     * @throws \InvalidArgumentException|\PDOException
     */
    public function findOrCreateCategory(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Category name cannot be empty.');
        }

        try {
            $sql = "SELECT CategoryID FROM Category WHERE Name = :name LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':name' => $name]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return (int) $row['CategoryID'];
            }

            $sql = "INSERT INTO Category (Name) VALUES (:name)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':name' => $name]);

            return (int) $this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('findOrCreateCategory error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Find existing attribute by name or create a new one.
     *
     * @param string $name
     * @return int AttributeID
     * @throws \InvalidArgumentException|\PDOException
     */
    public function findOrCreateAttribute(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Attribute name cannot be empty.');
        }

        try {
            $sql = "SELECT AttributeID FROM Attribute WHERE Name = :name LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':name' => $name]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return (int) $row['AttributeID'];
            }

            $sql = "INSERT INTO Attribute (Name) VALUES (:name)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':name' => $name]);

            return (int) $this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('findOrCreateAttribute error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a new SKU (variant) for a product.
     *
     * @param int    $productId
     * @param string $variantName
     * @param float  $price
     * @param int    $quantity
     * @param bool   $availability
     * @return int SKU ID
     * @throws \PDOException
     */
    public function createSku(int $productId, string $variantName, float $price, int $quantity, bool $availability): int
    {
        try {
            $sql = "INSERT INTO SKU (ProductID, VariantName, Quantity, Price, Availability)
                VALUES (:product_id, :variant_name, :quantity, :price, :availability)";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':variant_name', $variantName, PDO::PARAM_STR);
            $stmt->bindValue(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindValue(':price', $price); // PDO will handle float/double
            $stmt->bindValue(':availability', $availability, PDO::PARAM_BOOL);

            $stmt->execute();

            return (int) $this->db->lastInsertId();

        } catch (PDOException $e) {
            error_log('createSku error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Add a variant attribute to a SKU.
     *
     * @param int    $skuId
     * @param int    $attributeId
     * @param string $value
     * @return bool
     * @throws \PDOException
     */
    public function addVariantAttribute(int $skuId, int $attributeId, string $value): bool
    {
        try {
            $sql = "INSERT INTO Variant_Attribute (SKU, AttributeID, Value)
                VALUES (:sku, :attribute_id, :value)";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':sku', $skuId, PDO::PARAM_INT);
            $stmt->bindValue(':attribute_id', $attributeId, PDO::PARAM_INT);
            $stmt->bindValue(':value', $value, PDO::PARAM_STR);

            $stmt->execute();

            return true;
        } catch (PDOException $e) {
            error_log('addVariantAttribute error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get all brands.
     *
     * @return array List of brands [ [BrandID, Name], ... ]
     */
    public function getAllAvailableBrands(): array
    {
        try {
            // Only return brands that have at least one *available* product
            // (Product not deleted, with at least one available SKU that has stock > 0)
            $sql = "SELECT DISTINCT b.BrandID, b.Name
                    FROM Brand b
                    INNER JOIN Product p ON p.BrandID = b.BrandID
                    INNER JOIN SKU s ON s.ProductID = p.ProductID
                    WHERE p.Deleted = FALSE
                      AND s.Availability = TRUE
                      AND s.Quantity > 0
                    ORDER BY b.Name ASC";

            $stmt = $this->db->query($sql);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllBrands error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all categories.
     *
     * @return array List of categories [ [CategoryID, Name], ... ]
     */
    public function getAllAvailableCategories(): array
    {
        try {
            // Only return categories that have at least one *available* product
            // (Product not deleted, with at least one available SKU that has stock > 0)
            $sql = "SELECT DISTINCT c.CategoryID, c.Name
                    FROM Category c
                    INNER JOIN Product p ON p.CategoryID = c.CategoryID
                    INNER JOIN SKU s ON s.ProductID = p.ProductID
                    WHERE p.Deleted = FALSE
                      AND s.Availability = TRUE
                      AND s.Quantity > 0
                    ORDER BY c.Name ASC";

            $stmt = $this->db->query($sql);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all brands.
     *
     * @return array List of brands [ [BrandID, Name], ... ]
     */
    public function getAllBrands(): array
    {
        try {
            $sql = "SELECT BrandID, Name FROM Brand ORDER BY Name ASC";
            $stmt = $this->db->query($sql);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllBrands error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all categories.
     *
     * @return array List of categories [ [CategoryID, Name], ... ]
     */
    public function getAllCategories(): array
    {
        try {
            $sql = "SELECT CategoryID, Name FROM Category ORDER BY Name ASC";
            $stmt = $this->db->query($sql);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all attributes.
     *
     * @return array List of attributes [ [AttributeID, Name], ... ]
     */
    public function getAllAttributes(): array
    {
        try {
            $sql = "SELECT AttributeID, Name FROM Attribute ORDER BY Name ASC";
            $stmt = $this->db->query($sql);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllAttributes error: ' . $e->getMessage());
            return [];
        }
    }

    // #endregion



    // =============================
    #region UPDATE PRODUCT
    // ============================

    /**
     * Update core product fields (no SKU/variant changes).
     *
     * @param int   $productId
     * @param array $fields   // keys are column names: Name, Desc, BrandID, CategoryID
     * @return bool
     */
    public function updateProduct(int $productId, array $fields): bool
    {
        if (empty($fields)) {
            return false;
        }

        try {
            $setParts = [];
            $params = [':id' => $productId];

            // Build dynamic SET clause
            foreach ($fields as $column => $value) {
                // Always escape column name with backticks to avoid reserved word issues
                $escapedColumn = "`$column`";           // e.g. `Name`, `Desc`, `BrandID`
                $paramName = ':' . strtolower($column); // e.g. :name, :desc, :brandid

                $setParts[] = "$escapedColumn = $paramName";
                $params[$paramName] = $value;
            }

            $sql = "UPDATE Product SET " . implode(', ', $setParts) . " WHERE ProductID = :id";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return true;
        } catch (PDOException $e) {
            error_log('updateProduct error: ' . $e->getMessage());
            return false;
        }
    }



    /**
     * Get a single SKU (variant) by ID.
     *
     * @param int $skuId
     * @return array|null
     */
    public function getSkuById(int $skuId): ?array
    {
        try {
            $sql = "SELECT * FROM SKU WHERE SKU = :id LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $skuId]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row !== false ? $row : null;
        } catch (PDOException $e) {
            error_log('getSkuById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update SKU (variant) core fields: VariantName, Price, Quantity.
     *
     * @param int   $skuId
     * @param array $fields   // keys are column names: VariantName, Price, Quantity
     * @return bool
     */
    public function updateSku(int $skuId, array $fields): bool
    {
        if (empty($fields)) {
            return false;
        }

        try {
            $setParts = [];
            $params = [':id' => $skuId];

            foreach ($fields as $column => $value) {
                // Escape column name with backticks
                $escapedColumn = "`$column`";                 // `VariantName`, `Price`, `Quantity`
                $paramName = ':' . strtolower($column);   // :variantname, :price, :quantity

                $setParts[] = "$escapedColumn = $paramName";
                $params[$paramName] = $value;
            }

            $sql = "UPDATE SKU SET " . implode(', ', $setParts) . " WHERE SKU = :id";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return true;
        } catch (PDOException $e) {
            error_log('updateSku error: ' . $e->getMessage());
            return false;
        }
    }

    #endregion

    // =============================
    #region DELETE PRODUCT
    // ============================

    /**
     * Soft delete a single SKU by setting Availability to FALSE.
     *
     * @param int $skuId
     * @return bool
     */
    public function deleteSku(int $skuId): bool
    {
        try {
            $sql = "UPDATE SKU SET Availability = FALSE WHERE SKU = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $skuId]);

            return true;
        } catch (PDOException $e) {
            error_log('deleteSku error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Restore a soft-deleted SKU by setting Availability to TRUE.
     *
     * @param int $skuId
     * @return bool
     */
    public function restoreSku(int $skuId): bool
    {
        try {
            $sql = "UPDATE SKU SET Availability = TRUE WHERE SKU = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $skuId]);

            return true;
        } catch (PDOException $e) {
            error_log('restoreSku error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Soft delete a product and all its SKUs.
     * Sets all SKUs Availability = FALSE, then sets Product Deleted = TRUE.
     *
     * @param int $productId
     * @return bool
     */
    public function deleteProduct(int $productId): bool
    {
        try {
            // 1. Set all SKUs for this product to unavailable
            $sql = "UPDATE SKU SET Availability = FALSE WHERE ProductID = :product_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);

            // 2. Set product as deleted
            $sql = "UPDATE Product SET Deleted = TRUE WHERE ProductID = :product_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);

            return true;
        } catch (PDOException $e) {
            error_log('deleteProduct error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Restore a soft-deleted product and reactivate all its SKUs.
     * Sets Product Deleted = FALSE, then sets all SKUs Availability = TRUE.
     *
     * @param int $productId
     * @return bool
     */
    public function restoreProduct(int $productId): bool
    {
        try {
            // 1. Set product as not deleted
            $sql = "UPDATE Product SET Deleted = FALSE WHERE ProductID = :product_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);

            // 2. Set all SKUs for this product to available
            $sql = "UPDATE SKU SET Availability = TRUE WHERE ProductID = :product_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);

            return true;
        } catch (PDOException $e) {
            error_log('restoreProduct error: ' . $e->getMessage());
            return false;
        }
    }

    #endregion

    // =============================
    #region PRODUCT DETAILS
    // ============================

    /**
     * Get a single product (with brand, category) and all active SKUs + attributes.
     *
     * @param int $productId
     * @return array Rows of joined data
     */
    public function getProductDetailWithSkus(int $productId): array
    {
        try {
            $sql = "SELECT 
                    p.ProductID,
                    p.Name AS ProductName,
                    p.`Desc` AS ProductDesc,
                    p.BrandID,
                    b.Name AS BrandName,
                    p.CategoryID,
                    c.Name AS CategoryName,
                    s.SKU AS SkuID,
                    s.VariantName,
                    s.Price,
                    s.Quantity,
                    a.AttributeID,
                    a.Name AS AttributeName,
                    va.Value AS AttributeValue
                FROM Product p
                LEFT JOIN Brand b ON p.BrandID = b.BrandID
                LEFT JOIN Category c ON p.CategoryID = c.CategoryID
                LEFT JOIN SKU s 
                    ON s.ProductID = p.ProductID 
                    AND s.Availability = TRUE
                LEFT JOIN Variant_Attribute va ON va.SKU = s.SKU
                LEFT JOIN Attribute a ON a.AttributeID = va.AttributeID
                WHERE p.ProductID = :product_id
                  AND p.Deleted = FALSE
                ORDER BY s.SKU, a.AttributeID";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getProductDetailWithSkus error: ' . $e->getMessage());
            return [];
        }
    }

    #endregion

    // =============================
    #region DECREASE STOCK
    // ============================

    /**
     * Decrease stock levels for each SKU based on order items.
     *
     * $items expected shape:
     * [
     *   [
     *     'sku_id'        => int,
     *     'cart_quantity' => int,
     *     ...
     *   ],
     *   ...
     * ]
     *
     * Returns false if any update fails (e.g. row not updated), so caller can rollback.
     */
    public function decreaseStockForItems(array $items): bool
    {
        if (empty($items)) {
            return true;
        }

        try {
            $sql = "UPDATE SKU
                SET Quantity = Quantity - :qty
                WHERE SKU = :sku_id AND Quantity >= :qty_check";
            $stmt = $this->db->prepare($sql);

            foreach ($items as $item) {
                $skuId = (int) ($item['sku_id'] ?? 0);
                $qty = (int) ($item['cart_quantity'] ?? 0);

                if ($skuId <= 0 || $qty <= 0) {
                    continue;
                }

                // Bind all placeholders explicitly
                $stmt->bindValue(':sku_id', $skuId, PDO::PARAM_INT);
                $stmt->bindValue(':qty', $qty, PDO::PARAM_INT);
                $stmt->bindValue(':qty_check', $qty, PDO::PARAM_INT);

                $stmt->execute();

                // If no row updated, treat as failure (race condition or bad data)
                if ($stmt->rowCount() === 0) {
                    return false;
                }
            }

            return true;
        } catch (PDOException $e) {
            error_log('Product::decreaseStockForItems error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Restore (increase) stock for a list of order items.
     *
     * Used when an order is cancelled or expires to return stock to SKUs.
     *
     * @param array $items Each item must have:
     *   - 'sku_id'   => int
     *   - 'quantity' => int (amount to restore)
     *
     * @return bool true if all updates succeeded
     */
    public function restoreStockForItems(array $items): bool
    {
        if (empty($items)) {
            return true;
        }

        try {
            $sql = "UPDATE SKU
                SET Quantity = Quantity + :qty
                WHERE SKU = :sku_id";
            $stmt = $this->db->prepare($sql);

            foreach ($items as $item) {
                $skuId = (int) ($item['sku_id'] ?? 0);
                $qty = (int) ($item['quantity'] ?? 0);

                if ($skuId <= 0 || $qty <= 0) {
                    continue;
                }

                $stmt->bindValue(':sku_id', $skuId, PDO::PARAM_INT);
                $stmt->bindValue(':qty', $qty, PDO::PARAM_INT);

                $stmt->execute();
            }

            return true;
        } catch (PDOException $e) {
            error_log('Product::restoreStockForItems error: ' . $e->getMessage());
            return false;
        }
    }

    #endregion

    // =============================
// #region ADMIN PRODUCTS
// =============================

    /**
     * Admin: Count products matching filters (can include deleted).
     *
     * Supported filters:
     * - brand_id, category_id, keyword, min_price, max_price
     * - deleted: '0' | '1' | 'all' (default '0')
     *
     * Semantics:
     * - min_price/max_price: product matches if EXISTS any SKU within bounds.
     * - deleted: controls Product.Deleted visibility.
     */
    public function countProductsAdmin(array $filters = []): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total
                FROM Product p
                WHERE 1=1";

            $params = [];

            // Deleted filter: default hide deleted
            $deleted = $filters['deleted'] ?? '0';
            if ($deleted !== 'all') {
                $sql .= " AND p.Deleted = :deleted";
                $params[':deleted'] = ($deleted === '1' || $deleted === 1) ? 1 : 0;
            }

            // Brand filter
            if (isset($filters['brand_id']) && $filters['brand_id'] !== '' && $filters['brand_id'] !== null) {
                $sql .= " AND p.BrandID = :brand_id";
                $params[':brand_id'] = (int) $filters['brand_id'];
            }

            // Category filter
            if (isset($filters['category_id']) && $filters['category_id'] !== '' && $filters['category_id'] !== null) {
                $sql .= " AND p.CategoryID = :category_id";
                $params[':category_id'] = (int) $filters['category_id'];
            }

            // Keyword search
            if (isset($filters['keyword']) && is_string($filters['keyword']) && trim($filters['keyword']) !== '') {
                $kw = '%' . trim($filters['keyword']) . '%';
                $sql .= " AND (p.Name LIKE :kw_name OR p.`Desc` LIKE :kw_desc)";
                $params[':kw_name'] = $kw;
                $params[':kw_desc'] = $kw;
            }

            // Price filters (EXISTS any SKU within bounds)
            if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
                $sql .= " AND EXISTS (
                SELECT 1 FROM SKU s
                WHERE s.ProductID = p.ProductID
                  AND s.Price >= :min_price
            )";
                $params[':min_price'] = (float) $filters['min_price'];
            }

            if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
                $sql .= " AND EXISTS (
                SELECT 1 FROM SKU s
                WHERE s.ProductID = p.ProductID
                  AND s.Price <= :max_price
            )";
                $params[':max_price'] = (float) $filters['max_price'];
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) ($row['total'] ?? 0);

        } catch (PDOException $e) {
            error_log("Product::countProductsAdmin error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Admin: List products with pagination + MIN/MAX price across ALL SKUs.
     *
     * Returns rows shaped like your customer listing:
     * - BrandName, CategoryName, MinPrice, MaxPrice
     *
     * NOTE:
     * - Min/Max are computed over ALL SKUs (no Availability/Quantity filter).
     * - deleted filter supports: '0'|'1'|'all' (default '0').
     */
    public function listProductsAdmin(int $limit = 20, int $offset = 0, array $filters = []): array
    {
        try {
            $sql = "SELECT
                    p.ProductID,
                    p.Name,
                    p.BrandID,
                    p.CategoryID,
                    p.`Desc`,
                    p.Deleted,
                    b.Name AS BrandName,
                    c.Name AS CategoryName,
                    MIN(s.Price) AS MinPrice,
                    MAX(s.Price) AS MaxPrice,
                    COUNT(s.SKU) AS TotalSkus,
                    COALESCE(SUM(s.Quantity), 0) AS TotalStock,
                    (SELECT i.ImageID FROM `Image` i WHERE i.ProductID = p.ProductID AND i.`Primary` = TRUE LIMIT 1) AS PrimaryImageID
                FROM Product p
                LEFT JOIN Brand b ON b.BrandID = p.BrandID
                LEFT JOIN Category c ON c.CategoryID = p.CategoryID
                LEFT JOIN SKU s ON s.ProductID = p.ProductID
                WHERE 1=1";

            $params = [];

            // Deleted filter: default hide deleted
            $deleted = $filters['deleted'] ?? '0';
            if ($deleted !== 'all') {
                $sql .= " AND p.Deleted = :deleted";
                $params[':deleted'] = ($deleted === '1' || $deleted === 1) ? 1 : 0;
            }

            // Brand filter
            if (isset($filters['brand_id']) && $filters['brand_id'] !== '' && $filters['brand_id'] !== null) {
                $sql .= " AND p.BrandID = :brand_id";
                $params[':brand_id'] = (int) $filters['brand_id'];
            }

            // Category filter
            if (isset($filters['category_id']) && $filters['category_id'] !== '' && $filters['category_id'] !== null) {
                $sql .= " AND p.CategoryID = :category_id";
                $params[':category_id'] = (int) $filters['category_id'];
            }

            // Keyword search
            if (isset($filters['keyword']) && is_string($filters['keyword']) && trim($filters['keyword']) !== '') {
                $kw = '%' . trim($filters['keyword']) . '%';
                $sql .= " AND (p.Name LIKE :kw_name OR p.`Desc` LIKE :kw_desc)";
                $params[':kw_name'] = $kw;
                $params[':kw_desc'] = $kw;
            }

            // Price filters via EXISTS (do not affect Min/Max aggregation)
            if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
                $sql .= " AND EXISTS (
                SELECT 1 FROM SKU s2
                WHERE s2.ProductID = p.ProductID
                  AND s2.Price >= :min_price
            )";
                $params[':min_price'] = (float) $filters['min_price'];
            }

            if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
                $sql .= " AND EXISTS (
                SELECT 1 FROM SKU s3
                WHERE s3.ProductID = p.ProductID
                  AND s3.Price <= :max_price
            )";
                $params[':max_price'] = (float) $filters['max_price'];
            }

            // Aggregate per product
            $sql .= " GROUP BY p.ProductID
                  ORDER BY p.ProductID DESC
                  LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);

            foreach ($params as $k => $v) {
                // numeric min/max can be float, PDO will handle
                $stmt->bindValue($k, $v);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Product::listProductsAdmin error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Admin: Product detail with ALL SKUs (even Availability=0) and attributes.
     *
     * @param int  $productId
     * @param bool $includeDeleted  If true, allow Deleted products; else block them.
     * @return array Joined rows (similar to getProductDetailWithSkus but admin-mode)
     */
    public function getProductDetailWithSkusAdmin(int $productId, bool $includeDeleted = true): array
    {
        try {
            $sql = "SELECT
                    p.ProductID,
                    p.Name AS ProductName,
                    p.`Desc` AS ProductDesc,
                    p.BrandID,
                    b.Name AS BrandName,
                    p.CategoryID,
                    c.Name AS CategoryName,
                    p.Deleted,
                    s.SKU AS SkuID,
                    s.VariantName,
                    s.Price,
                    s.Quantity,
                    s.Availability,
                    a.AttributeID,
                    a.Name AS AttributeName,
                    va.Value AS AttributeValue
                FROM Product p
                LEFT JOIN Brand b ON p.BrandID = b.BrandID
                LEFT JOIN Category c ON p.CategoryID = c.CategoryID
                LEFT JOIN SKU s ON s.ProductID = p.ProductID
                LEFT JOIN Variant_Attribute va ON va.SKU = s.SKU
                LEFT JOIN Attribute a ON a.AttributeID = va.AttributeID
                WHERE p.ProductID = :product_id";

            if (!$includeDeleted) {
                $sql .= " AND p.Deleted = FALSE";
            }

            $sql .= " ORDER BY s.SKU, a.AttributeID";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log('Product::getProductDetailWithSkusAdmin error: ' . $e->getMessage());
            return [];
        }


    }


    /**
     * Check if a SKU attribute combination already exists for a product.
     *
     * IMPORTANT:
     * - This checks ALL SKUs (Availability=0 included).
     * - Combination is treated as an EXACT match of pairs (AttributeID + Value) for the provided set.
     * - Values are compared case-insensitively.
     *
     * @param int   $productId
     * @param array $pairs Array of ['attribute_id' => int, 'value' => string]
     * @return int|null Returns existing SKU id if found; otherwise null
     */
    public function findSkuByAttributeCombo(int $productId, array $pairs): ?int
    {
        if ($productId <= 0 || empty($pairs)) {
            return null;
        }

        $toLower = function (string $s): string {
            return function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
        };

        // Filter/normalize input
        $clean = [];
        foreach ($pairs as $p) {
            if (!is_array($p) || empty($p['attribute_id']) || !array_key_exists('value', $p)) {
                continue;
            }
            $aid = (int) $p['attribute_id'];
            $val = trim((string) $p['value']);
            if ($aid <= 0 || $val === '') {
                continue;
            }
            $clean[] = ['attribute_id' => $aid, 'value' => $toLower($val)];
        }

        if (empty($clean)) {
            return null;
        }

        $expectedCount = count($clean);

        $sql = "SELECT s.SKU
            FROM SKU s
            JOIN Variant_Attribute va ON va.SKU = s.SKU
            WHERE s.ProductID = :pid
            GROUP BY s.SKU
            HAVING SUM(CASE";

        $params = [':pid' => $productId];

        foreach ($clean as $idx => $p) {
            $aParam = ':a' . $idx;
            $vParam = ':v' . $idx;
            $sql .= " WHEN (va.AttributeID = {$aParam} AND LOWER(va.Value) = {$vParam}) THEN 1";
            $params[$aParam] = $p['attribute_id'];
            $params[$vParam] = $p['value'];
        }

        $sql .= " ELSE 0 END) = :match_count
            AND COUNT(*) = :exact_count
            LIMIT 1";

        $params[':match_count'] = $expectedCount;
        $params[':exact_count'] = $expectedCount;

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && isset($row['SKU'])) {
                return (int) $row['SKU'];
            }
            return null;
        } catch (PDOException $e) {
            error_log('findSkuByAttributeCombo error: ' . $e->getMessage());
            return null;
        }
    }
    // #endregion

    // =============================
    // #region HOME PAGE QUERIES
    // =============================

    public function getTopSellingCategories(int $limit = 3): array
    {
        try {
            $limit = max(1, (int) $limit);

            $sql = "
            SELECT
                c.CategoryID,
                c.Name AS CategoryName,
                COALESCE(SUM(op.Quantity), 0) AS SoldQty
            FROM Sales_Order so
            JOIN OrderStatus os ON os.StatusID = so.StatusID
            JOIN Order_Product op ON op.OrderID = so.OrderID
            JOIN SKU s ON s.SKU = op.SKU
            JOIN Product p ON p.ProductID = s.ProductID
            JOIN Category c ON c.CategoryID = p.CategoryID
            WHERE p.Deleted = FALSE
              AND os.Code = 'PAID'
              AND so.PaidAt IS NOT NULL
            GROUP BY c.CategoryID, c.Name
            ORDER BY SoldQty DESC
            LIMIT :limit
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getTopSellingCategories error: ' . $e->getMessage());
            return [];
        }
    }

    public function getTopSellingProducts(int $limit = 4): array
    {
        try {
            $limit = max(1, (int) $limit);

            $sql = "
            SELECT
                p.ProductID,
                p.Name,
                p.BrandID,
                b.Name AS BrandName,
                p.CategoryID,
                c.Name AS CategoryName,
                (SELECT i.ImageID FROM `Image` i WHERE i.ProductID = p.ProductID AND i.`Primary` = TRUE LIMIT 1) AS PrimaryImageID,
                MIN(CASE WHEN s2.Availability = TRUE AND s2.Quantity > 0 THEN s2.Price ELSE NULL END) AS MinPrice,
                MAX(CASE WHEN s2.Availability = TRUE AND s2.Quantity > 0 THEN s2.Price ELSE NULL END) AS MaxPrice,
                COALESCE(SUM(op.Quantity), 0) AS SoldQty
            FROM Sales_Order so
            JOIN OrderStatus os ON os.StatusID = so.StatusID
            JOIN Order_Product op ON op.OrderID = so.OrderID
            JOIN SKU s ON s.SKU = op.SKU
            JOIN Product p ON p.ProductID = s.ProductID
            LEFT JOIN SKU s2 ON s2.ProductID = p.ProductID
            LEFT JOIN Brand b ON b.BrandID = p.BrandID
            LEFT JOIN Category c ON c.CategoryID = p.CategoryID
            WHERE p.Deleted = FALSE
              AND os.Code = 'PAID'
              AND so.PaidAt IS NOT NULL
            GROUP BY p.ProductID, p.Name, p.BrandID, b.Name, p.CategoryID, c.Name
            ORDER BY SoldQty DESC, p.ProductID DESC
            LIMIT :limit
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getTopSellingProducts error: ' . $e->getMessage());
            return [];
        }
    }

    public function getTopSellingBrands(int $limit = 8): array
    {
        try {
            $limit = max(1, (int) $limit);

            $sql = "
            SELECT
                b.BrandID,
                b.Name AS BrandName,
                COALESCE(SUM(op.Quantity), 0) AS SoldQty
            FROM Sales_Order so
            JOIN OrderStatus os ON os.StatusID = so.StatusID
            JOIN Order_Product op ON op.OrderID = so.OrderID
            JOIN SKU s ON s.SKU = op.SKU
            JOIN Product p ON p.ProductID = s.ProductID
            JOIN Brand b ON b.BrandID = p.BrandID
            WHERE p.Deleted = FALSE
              AND os.Code = 'PAID'
              AND so.PaidAt IS NOT NULL
            GROUP BY b.BrandID, b.Name
            ORDER BY SoldQty DESC
            LIMIT :limit
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getTopSellingBrands error: ' . $e->getMessage());
            return [];
        }
    }

    public function getFallbackBrands(int $limit = 8): array
    {
        try {
            $limit = max(1, (int) $limit);

            // Brands that have at least one available+in-stock SKU
            $sql = "
            SELECT DISTINCT b.BrandID, b.Name AS BrandName, 0 AS SoldQty
            FROM Brand b
            JOIN Product p ON p.BrandID = b.BrandID
            JOIN SKU s ON s.ProductID = p.ProductID
            WHERE p.Deleted = FALSE
              AND s.Availability = TRUE
              AND s.Quantity > 0
            ORDER BY b.Name ASC
            LIMIT :limit
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getFallbackBrands error: ' . $e->getMessage());
            return [];
        }
    }

    public function getFallbackCategories(int $limit = 3): array
    {
        try {
            $limit = max(1, (int) $limit);

            // Use categories that have at least one available+in-stock SKU
            $sql = "
            SELECT DISTINCT c.CategoryID, c.Name AS CategoryName, 0 AS SoldQty
            FROM Category c
            JOIN Product p ON p.CategoryID = c.CategoryID
            JOIN SKU s ON s.ProductID = p.ProductID
            WHERE p.Deleted = FALSE
              AND s.Availability = TRUE
              AND s.Quantity > 0
            ORDER BY RAND()
            LIMIT :limit
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getFallbackCategories error: ' . $e->getMessage());
            return [];
        }
    }

    

    public function getFallbackTrendingProducts(int $limit = 4): array
    {
        try {
            $limit = max(1, (int) $limit);

            // Newest products that currently have available+in-stock SKUs
            $sql = "
            SELECT
                p.ProductID,
                p.Name,
                p.BrandID,
                b.Name AS BrandName,
                p.CategoryID,
                c.Name AS CategoryName,
                (SELECT i.ImageID FROM `Image` i WHERE i.ProductID = p.ProductID AND i.`Primary` = TRUE LIMIT 1) AS PrimaryImageID,
                MIN(s.Price) AS MinPrice,
                MAX(s.Price) AS MaxPrice,
                0 AS SoldQty
            FROM Product p
            JOIN SKU s ON s.ProductID = p.ProductID
            LEFT JOIN Brand b ON b.BrandID = p.BrandID
            LEFT JOIN Category c ON c.CategoryID = p.CategoryID
            WHERE p.Deleted = FALSE
              AND s.Availability = TRUE
              AND s.Quantity > 0
            GROUP BY p.ProductID, p.Name, p.BrandID, b.Name, p.CategoryID, c.Name
            ORDER BY p.ProductID DESC
            LIMIT :limit
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getFallbackTrendingProducts error: ' . $e->getMessage());
            return [];
        }
    }


    public function getRandomPrimaryImageIdForCategory(int $categoryId): ?int
    {
        try {
            $sql = "
            SELECT i.ImageID
            FROM Product p
            JOIN SKU s ON s.ProductID = p.ProductID
            JOIN `Image` i ON i.ProductID = p.ProductID AND i.`Primary` = TRUE
            WHERE p.Deleted = FALSE
              AND p.CategoryID = :cid
              AND s.Availability = TRUE
              AND s.Quantity > 0
            ORDER BY RAND()
            LIMIT 1
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':cid' => $categoryId]);

            $val = $stmt->fetchColumn();
            return $val !== false ? (int) $val : null;
        } catch (PDOException $e) {
            error_log('getRandomPrimaryImageIdForCategory error: ' . $e->getMessage());
            return null;
        }
    }

    public function getRandomPrimaryImageIdForBrand(int $brandId): ?int
    {
        try {
            $sql = "
            SELECT i.ImageID
            FROM Product p
            JOIN SKU s ON s.ProductID = p.ProductID
            JOIN `Image` i ON i.ProductID = p.ProductID AND i.`Primary` = TRUE
            WHERE p.Deleted = FALSE
              AND p.BrandID = :bid
              AND s.Availability = TRUE
              AND s.Quantity > 0
            ORDER BY RAND()
            LIMIT 1
        ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':bid' => $brandId]);

            $val = $stmt->fetchColumn();
            return $val !== false ? (int) $val : null;
        } catch (PDOException $e) {
            error_log('getRandomPrimaryImageIdForBrand error: ' . $e->getMessage());
            return null;
        }
    }
    // #endregion
}
