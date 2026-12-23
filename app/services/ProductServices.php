<?php

namespace App\Services;

use App\Classes\Product;
use App\Classes\Database;

class ProductServices
{
    private Product $productDAO;
    private $db;

    public function __construct()
    {
        $this->productDAO = new Product();
        $this->db = Database::getInstance();
    }

    // =============================
    #region GET PRODUCTS
    // =============================

    public function getProducts(array $filters, int $page, int $limit)
    {
        $offset = ($page - 1) * $limit;

        // 1. Count products using SAME FILTERS
        $total = $this->productDAO->countAvailableProducts($filters);

        // 2. Fetch product list using SAME FILTERS
        $products = $this->productDAO->getAvailableProducts($limit, $offset, $filters);

        // 3. Return API-friendly structure
        return [
            'page' => $page,
            'per_page' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit),
            'products' => $products
        ];
    }

    #endregion

    // =============================
    #region PRODUCT IMAGES
    // =============================

    /**
     * Strict multi-upload: if ANY one file fails validation, nothing is inserted.
     * JPEG only.
     *
     * Primary rules:
     * - If product has NO existing primary image: the first uploaded file becomes primary.
     * - If product already has a primary image: keep it, all new uploads are non-primary.
     *
     * @param int   $productId
     * @param array $files      The $_FILES['images'] array (multiple).
     * @return array
     */
    public function uploadProductImagesStrict(int $productId, array $files): array
    {
        if ($productId <= 0) {
            return ['success' => false, 'message' => 'product_id is required.'];
        }

        $normalized = $this->normalizeFilesArray($files);
        if (empty($normalized)) {
            return ['success' => false, 'message' => 'No images uploaded.'];
        }

        // 1) Validate ALL files first (strict mode)
        $validated = []; // [ ['tmp_name'=>..., 'data'=>...], ... ]
        foreach ($normalized as $i => $f) {
            $err = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_OK) {
                return ['success' => false, 'message' => 'Upload failed for file #' . ($i + 1) . ': ' . $this->uploadErrorToMessage($err)];
            }

            $tmp = (string) ($f['tmp_name'] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                return ['success' => false, 'message' => 'Invalid upload for file #' . ($i + 1) . '.'];
            }

            $type = @exif_imagetype($tmp);
            if ($type !== IMAGETYPE_JPEG) {
                return ['success' => false, 'message' => 'Only JPEG images are allowed. (File #' . ($i + 1) . ')'];
            }

            $data = @file_get_contents($tmp);
            if ($data === false || $data === '') {
                return ['success' => false, 'message' => 'Failed to read uploaded image. (File #' . ($i + 1) . ')'];
            }

            $validated[] = [
                'data' => $data,
            ];
        }

        // 2) Insert in a transaction
        try {
            $this->db->beginTransaction();

            $hasPrimary = $this->productDAO->productHasPrimaryImage($productId);

            $created = [];
            foreach ($validated as $idx => $v) {
                $isPrimary = (!$hasPrimary && $idx === 0);
                $imageId = $this->productDAO->insertProductImage($productId, $v['data'], $isPrimary);

                $created[] = [
                    'image_id' => (int) $imageId,
                    'is_primary' => (bool) $isPrimary,
                    'url' => '/Axis/product/image?id=' . (int) $imageId,
                ];
            }

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Images uploaded successfully.',
                'payload' => [
                    'product_id' => $productId,
                    'images' => $created,
                ],
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ProductServices::uploadProductImagesStrict error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to upload images.'];
        }
    }

    /**
     * List image metadata for a product.
     */
    public function listProductImages(int $productId): array
    {
        if ($productId <= 0) {
            return ['success' => false, 'message' => 'product_id is required.'];
        }

        $rows = $this->productDAO->getProductImagesByProductId($productId);

        $images = [];
        foreach ($rows as $r) {
            $imageId = (int) ($r['ImageID'] ?? 0);
            $images[] = [
                'image_id' => $imageId,
                'product_id' => (int) ($r['ProductID'] ?? $productId),
                'is_primary' => (bool) ($r['Primary'] ?? false),
                'url' => '/Axis/product/image?id=' . $imageId,
            ];
        }

        return [
            'success' => true,
            'payload' => [
                'product_id' => $productId,
                'images' => $images,
            ],
        ];
    }

    /**
     * Get image blob for serving (always served as image/jpeg).
     */
    public function getProductImage(int $imageId): array
    {
        if ($imageId <= 0) {
            return ['success' => false, 'message' => 'id is required.'];
        }

        $row = $this->productDAO->getProductImageById($imageId);
        if (!$row) {
            return ['success' => false, 'message' => 'Image not found.'];
        }

        return [
            'success' => true,
            'payload' => [
                'image_id' => (int) ($row['ImageID'] ?? $imageId),
                'product_id' => (int) ($row['ProductID'] ?? 0),
                'is_primary' => (bool) ($row['Primary'] ?? false),
                'data' => $row['ImageData'] ?? null,
            ],
        ];
    }

    /**
     * Normalize $_FILES multi-upload array into a flat list.
     */
    private function normalizeFilesArray(array $files): array
    {
        // Expecting: ['name'=>[], 'type'=>[], 'tmp_name'=>[], 'error'=>[], 'size'=>[]]
        if (!isset($files['name']) || !is_array($files['name'])) {
            // single file fallback
            if (isset($files['tmp_name'])) {
                return [$files];
            }
            return [];
        }

        $out = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $out[] = [
                'name' => $files['name'][$i] ?? null,
                'type' => $files['type'][$i] ?? null,
                'tmp_name' => $files['tmp_name'][$i] ?? null,
                'error' => $files['error'][$i] ?? null,
                'size' => $files['size'][$i] ?? null,
            ];
        }
        return $out;
    }

    private function uploadErrorToMessage(int $code): string
    {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File too large.';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded.';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded.';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing a temporary folder.';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk.';
            case UPLOAD_ERR_EXTENSION:
                return 'A PHP extension stopped the file upload.';
            default:
                return 'Unknown upload error.';
        }
    }

    /**
     * Delete a product image by ImageID.
     *
     * @param int $imageId
     * @return array
     */
    public function deleteImage(int $imageId): array
    {
        if ($imageId <= 0) {
            return ['success' => false, 'message' => 'image_id is required.'];
        }

        try {
            $ok = $this->productDAO->deleteProductImage($imageId);
            if (!$ok) {
                return ['success' => false, 'message' => 'Image not found or already deleted.'];
            }

            return ['success' => true, 'message' => 'Image deleted successfully.'];
        } catch (\Throwable $e) {
            error_log('ProductServices::deleteImage error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete image.'];
        }
    }

    /**
     * Set an image as primary for a product.
     *
     * @param int $imageId
     * @param int $productId
     * @return array
     */
    public function setPrimaryImage(int $imageId, int $productId): array
    {
        if ($imageId <= 0) {
            return ['success' => false, 'message' => 'image_id is required.'];
        }

        if ($productId <= 0) {
            return ['success' => false, 'message' => 'product_id is required.'];
        }

        try {
            $ok = $this->productDAO->setPrimaryImage($imageId, $productId);
            if (!$ok) {
                return ['success' => false, 'message' => 'Image not found or does not belong to this product.'];
            }

            return ['success' => true, 'message' => 'Primary image updated successfully.'];
        } catch (\Throwable $e) {
            error_log('ProductServices::setPrimaryImage error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to set primary image.'];
        }
    }

    #endregion

    // =============================
    #region CREATE PRODUCT
    // =============================

    /**
     * Create a new product with variants (SKUs) and variant attributes.
     *
     * STRICT RULES (admin-create):
     * - Product cannot be created without at least 1 SKU.
     * - Each SKU must include an attributes array.
     * - Schema is defined by the FIRST SKU's attribute names.
     * - Every SKU must have EXACTLY the same attribute-name set (no missing / no extra).
     * - Duplicate SKU combinations are not allowed within the same create payload.
     *
     * NOTE:
     * - Attribute IDs are resolved/created by name.
     * - SKU attribute values can differ per SKU (e.g., Color=White, Size=9).
     */
    public function createProduct(array $payload): array
    {
        error_log("CREATE PRODUCT PAYLOAD: " . print_r($payload, true));

        // Helper: mb_strtolower fallback
        $toLower = function (string $s): string {
            return function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
        };

        // 0) Basic validation
        $name = isset($payload['name']) ? trim((string) $payload['name']) : '';
        if ($name === '') {
            return ['success' => false, 'message' => 'Product name is required.'];
        }

        if (empty($payload['variants']) || !is_array($payload['variants'])) {
            return ['success' => false, 'message' => 'At least one variant is required.'];
        }

        // 1) Build schema from first SKU (attribute-name set)
        $firstVariant = $payload['variants'][0] ?? null;
        if (!is_array($firstVariant)) {
            return ['success' => false, 'message' => 'Invalid variants payload.'];
        }

        $firstAttrs = $firstVariant['attributes'] ?? null;
        if (empty($firstAttrs) || !is_array($firstAttrs)) {
            return [
                'success' => false,
                'message' => 'Each variant must include attributes. The first variant is missing attributes.',
            ];
        }

        // Normalized schema key => display name
        $schemaMap = []; // [normalized_name => display_name]
        foreach ($firstAttrs as $j => $attr) {
            if (!is_array($attr)) {
                return [
                    'success' => false,
                    'message' => 'First variant attribute at index ' . $j . ' is invalid.',
                ];
            }

            if (!array_key_exists('name', $attr)) {
                return [
                    'success' => false,
                    'message' => 'First variant attribute at index ' . $j . ' is missing name.',
                ];
            }

            $display = trim((string) $attr['name']);
            if ($display === '') {
                return [
                    'success' => false,
                    'message' => 'First variant attribute name at index ' . $j . ' cannot be empty.',
                ];
            }

            $norm = $toLower($display);

            // Block duplicate attribute names in schema (case-insensitive)
            if (isset($schemaMap[$norm])) {
                return [
                    'success' => false,
                    'message' => 'First variant has duplicate attribute name: ' . $display . '. Remove duplicates (e.g., only one Color).',
                ];
            }

            $schemaMap[$norm] = $display;
        }

        if (empty($schemaMap)) {
            return ['success' => false, 'message' => 'First variant must contain at least 1 valid attribute name.'];
        }

        // Stable schema order (input order irrelevant)
        $schemaNormNames = array_keys($schemaMap);
        sort($schemaNormNames);

        // 2) Validate every variant matches schema exactly + block duplicates (within payload)
        $seenCombos = []; // comboKey => true

        foreach ($payload['variants'] as $i => $variant) {
            if (!is_array($variant)) {
                return ['success' => false, 'message' => 'Invalid variant at index ' . $i . '.'];
            }

            // Strict required fields
            if (!array_key_exists('price', $variant) || !array_key_exists('quantity', $variant)) {
                return ['success' => false, 'message' => 'Variant at index ' . $i . ' must include price and quantity.'];
            }

            if (!is_numeric($variant['price']) || $variant['price'] < 0) {
                return ['success' => false, 'message' => 'Variant at index ' . $i . ' has invalid price.'];
            }

            if (!is_numeric($variant['quantity']) || (int) $variant['quantity'] < 0) {
                return ['success' => false, 'message' => 'Variant at index ' . $i . ' has invalid quantity.'];
            }

            $attrs = $variant['attributes'] ?? null;
            if (empty($attrs) || !is_array($attrs)) {
                return ['success' => false, 'message' => 'Variant at index ' . $i . ' must include attributes.'];
            }

            // Build normalized attribute map for this SKU
            $varAttrMap = []; // [normalized_name => ['name'=>..., 'value'=>...]]
            foreach ($attrs as $j => $attr) {
                if (!is_array($attr)) {
                    return [
                        'success' => false,
                        'message' => 'Variant at index ' . $i . ' has invalid attribute at index ' . $j . '.',
                    ];
                }

                if (!array_key_exists('name', $attr)) {
                    return [
                        'success' => false,
                        'message' => 'Variant at index ' . $i . ' is missing attribute name at index ' . $j . '.',
                    ];
                }

                if (!array_key_exists('value', $attr)) {
                    return [
                        'success' => false,
                        'message' => 'Variant at index ' . $i . ' is missing attribute value for ' . trim((string) ($attr['name'] ?? '')) . '.',
                    ];
                }

                $displayName = trim((string) $attr['name']);
                $value = trim((string) $attr['value']);

                if ($displayName === '') {
                    return [
                        'success' => false,
                        'message' => 'Variant at index ' . $i . ' has an empty attribute name at index ' . $j . '.',
                    ];
                }

                if ($value === '') {
                    return [
                        'success' => false,
                        'message' => 'Variant at index ' . $i . ' is missing value for attribute ' . $displayName . '.',
                    ];
                }

                $normName = $toLower($displayName);

                // Block duplicate attribute names inside the same SKU (case-insensitive)
                if (isset($varAttrMap[$normName])) {
                    return [
                        'success' => false,
                        'message' => 'Variant at index ' . $i . ' has duplicate attribute name: ' . $displayName . '. Remove duplicates (e.g., only one Color).',
                    ];
                }

                $varAttrMap[$normName] = [
                    'name' => $displayName,
                    'value' => $value,
                ];
            }

            // Must have ALL schema attrs, no extra, no missing
            $missing = [];
            foreach ($schemaNormNames as $normName) {
                if (!isset($varAttrMap[$normName])) {
                    $missing[] = $schemaMap[$normName] ?? $normName;
                }
            }
            if (!empty($missing)) {
                return [
                    'success' => false,
                    'message' => 'Variant at index ' . $i . ' is missing attributes: ' . implode(', ', $missing) . '.',
                ];
            }

            $extra = [];
            foreach (array_keys($varAttrMap) as $normName) {
                if (!isset($schemaMap[$normName])) {
                    $extra[] = $varAttrMap[$normName]['name'] ?? $normName;
                }
            }
            if (!empty($extra)) {
                return [
                    'success' => false,
                    'message' => 'Variant at index ' . $i . ' has extra attributes not allowed for this product: ' . implode(', ', $extra) . '.',
                ];
            }

            // Duplicate combo guard (values compared case-insensitively for duplicate detection)
            $parts = [];
            foreach ($schemaNormNames as $normName) {
                $v = $varAttrMap[$normName]['value'] ?? '';
                $parts[] = $normName . '=' . $toLower($v);
            }
            $comboKey = implode('|', $parts);

            if (isset($seenCombos[$comboKey])) {
                return [
                    'success' => false,
                    'message' => 'Duplicate variant combination detected at index ' . $i . '. Please change attribute values (e.g., Color/Size).',
                ];
            }
            $seenCombos[$comboKey] = true;
        }

        // 3) Transactional insert (Product -> SKUs -> Variant_Attribute)
        try {
            $this->db->beginTransaction();

            // 3.1 Resolve Brand
            if (!empty($payload['brand_id'])) {
                $brandId = (int) $payload['brand_id'];
            } elseif (!empty($payload['brand_name'])) {
                $brandId = $this->productDAO->findOrCreateBrand(trim((string) $payload['brand_name']));
            } else {
                throw new \Exception('Brand is required (id or name).');
            }

            // 3.2 Resolve Category
            if (!empty($payload['category_id'])) {
                $categoryId = (int) $payload['category_id'];
            } elseif (!empty($payload['category_name'])) {
                $categoryId = $this->productDAO->findOrCreateCategory(trim((string) $payload['category_name']));
            } else {
                throw new \Exception('Category is required (id or name).');
            }

            // 3.3 Insert Product
            $desc = isset($payload['description']) ? trim((string) $payload['description']) : '';
            $productId = $this->productDAO->createProduct($brandId, $categoryId, $name, $desc);

            // 3.4 Resolve schema attribute IDs once
            $schemaAttrIds = []; // [normalized_name => attribute_id] ['color' => 5(attribute id), 'size' => 8(attribute id)]
            foreach ($schemaNormNames as $normName) {
                $displayName = $schemaMap[$normName];
                $schemaAttrIds[$normName] = $this->productDAO->findOrCreateAttribute($displayName);
            }

            // 3.5 Create SKUs + variant attributes
            foreach ($payload['variants'] as $variant) {
                $variantName = isset($variant['variant_name']) ? trim((string) $variant['variant_name']) : '';
                $price = (float) $variant['price'];
                $quantity = (int) $variant['quantity'];
                $availability = isset($variant['availability']) ? (bool) $variant['availability'] : true;

                $skuId = $this->productDAO->createSku($productId, $variantName, $price, $quantity, $availability);

                // Rebuild attr map for this variant (use original trimmed values)
                // B) Rebuild the attribute map for this SKU
                // It rebuilds $varAttrMap like:
                // •	key = normalized attribute name (lowercased, like color, size)
                // •	value = the attribute value string (like White, 9)

                // Example outcome:
                // •	$varAttrMap['color'] = 'White'
                // •	$varAttrMap['size']  = '9'

                $varAttrMap = [];
                foreach (($variant['attributes'] ?? []) as $j => $attr) {
                    if (!is_array($attr) || !array_key_exists('name', $attr) || !array_key_exists('value', $attr)) {
                        throw new \Exception('Variant attributes are invalid at index ' . $j . '.');
                    }

                    $displayName = trim((string) $attr['name']);
                    $value = trim((string) $attr['value']);

                    if ($displayName === '' || $value === '') {
                        throw new \Exception('Variant attributes cannot be empty (attr index ' . $j . ').');
                    }

                    $normName = $toLower($displayName);

                    if (isset($varAttrMap[$normName])) {
                        throw new \Exception('Duplicate attribute name detected in variant attributes: ' . $displayName . '.');
                    }

                    $varAttrMap[$normName] = $value;
                }

                // Safety check: ensure all schema keys exist before inserting Variant_Attribute rows
                foreach ($schemaNormNames as $normName) {
                    if (!array_key_exists($normName, $varAttrMap)) {
                        throw new \Exception('Variant is missing required attribute: ' . ($schemaMap[$normName] ?? $normName) . '.');
                    }
                }

                foreach ($schemaNormNames as $normName) {
                    /*
                        C) Insert Variant_Attribute rows (the important part)
                        Then it loops through $schemaNormNames (the schema set derived from the first SKU, sorted), 
                        and for each schema attribute:
                            •	gets the AttributeID from $schemaAttrIds[$normName] (created in Step 3.4)
                            •	gets the value from $varAttrMap[$normName]
                            •	inserts into Variant_Attribute:
                            •	(SKU = $skuId, AttributeID = $attributeId, Value = $attrValue)
                    */
                    $attributeId = (int) $schemaAttrIds[$normName];
                    $attrValue = (string) $varAttrMap[$normName];
                    $this->productDAO->addVariantAttribute($skuId, $attributeId, $attrValue);
                }
            }

            $this->db->commit();

            return ['success' => true, 'product_id' => $productId];

        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Failed to create product: ' . $e->getMessage()];
        }
    }

    #endregion

    // =============================
    #region REFERENCE DATA
    // =============================

    /**
     * Retrieve all brands for product creation/filtering.
     *
     * @return array
     */
    public function getBrands(): array
    {
        return $this->productDAO->getAllBrands();
    }

    /**
     * Retrieve all available brands for product creation/filtering.
     *
     * @return array
     */
    public function getAllAvailableBrands(): array
    {
        return $this->productDAO->getAllAvailableBrands();
    }

    /**
     * Retrieve all categories for product creation/filtering.
     *
     * @return array
     */
    public function getCategories(): array
    {
        return $this->productDAO->getAllCategories();
    }

    /**
     * Retrieve all available categories for product creation/filtering.
     *
     * @return array
     */
    public function getAllAvailableCategories(): array
    {
        return $this->productDAO->getAllAvailableCategories();
    }

    /**
     * Retrieve all attributes for variant configuration/filtering.
     *
     * @return array
     */
    public function getAttributes(): array
    {
        return $this->productDAO->getAllAttributes();
    }

    #endregion

    // =============================
    #region UPDATE PRODUCT
    // =============================

    /**
     * Update an existing product (core info only, no SKUs).
     *
     * Expected payload shape:
     * [
     *   'product_id'    => int,       // required
     *   'name'          => ?string,   // optional
     *   'description'   => ?string,   // optional
     *   'brand_id'      => ?int,      // optional (direct BrandID)
     *   'brand_name'    => ?string,   // optional (used if brand_id is empty)
     *   'category_id'   => ?int,      // optional (direct CategoryID)
     *   'category_name' => ?string,   // optional (used if category_id is empty)
     * ]
     */
    public function updateProduct(array $payload): array
    {
        // 1. Validate product_id
        if (empty($payload['product_id'])) {
            return [
                'success' => false,
                'message' => 'Product ID is required.',
            ];
        }

        $productId = (int) $payload['product_id'];

        // 2. Fetch existing product
        $existing = $this->productDAO->getProductById($productId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Product not found.',
            ];
        }

        $fieldsToUpdate = [];

        // 3. Name
        if (array_key_exists('name', $payload)) {
            $name = trim((string) $payload['name']);
            if ($name !== '' && $name !== $existing['Name']) {
                $fieldsToUpdate['Name'] = $name;
            }
        }

        // 4. Description
        if (array_key_exists('description', $payload)) {
            $desc = trim((string) $payload['description']);
            if ($desc !== $existing['Desc']) {
                $fieldsToUpdate['Desc'] = $desc;
            }
        }

        // 5. Brand
        $brandId = null;
        $brandChanged = false;

        if (!empty($payload['brand_id'])) {
            $brandId = (int) $payload['brand_id'];
            $brandChanged = true;
        } elseif (!empty($payload['brand_name'])) {
            $brandId = $this->productDAO->findOrCreateBrand(trim($payload['brand_name']));
            $brandChanged = true;
        }

        if ($brandChanged && $brandId !== (int) $existing['BrandID']) {
            $fieldsToUpdate['BrandID'] = $brandId;
        }

        // 6. Category
        $categoryId = null;
        $categoryChanged = false;

        if (!empty($payload['category_id'])) {
            $categoryId = (int) $payload['category_id'];
            $categoryChanged = true;
        } elseif (!empty($payload['category_name'])) {
            $categoryId = $this->productDAO->findOrCreateCategory(trim($payload['category_name']));
            $categoryChanged = true;
        }

        if ($categoryChanged && $categoryId !== (int) $existing['CategoryID']) {
            $fieldsToUpdate['CategoryID'] = $categoryId;
        }

        // 7. Nothing to update?
        if (empty($fieldsToUpdate)) {
            return [
                'success' => false,
                'message' => 'No fields to update.',
            ];
        }

        // 8. Persist updates
        try {
            $ok = $this->productDAO->updateProduct($productId, $fieldsToUpdate);

            if (!$ok) {
                return [
                    'success' => false,
                    'message' => 'Failed to update product.',
                ];
            }

            return [
                'success' => true,
                'product_id' => $productId,
            ];
        } catch (\Throwable $e) {
            error_log('ProductServices::updateProduct error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to update product.',
            ];
        }
    }

    /**
     * Update SKU (variant) core fields: variant_name, price, quantity.
     *
     * Expected payload:
     * [
     *   'sku_id'       => int,      // required
     *   'variant_name' => ?string,  // optional
     *   'price'        => ?float,   // optional
     *   'quantity'     => ?int,     // optional
     * ]
     */
    public function updateSku(array $payload): array
    {
        // 1. Validate sku_id
        if (empty($payload['sku_id'])) {
            return [
                'success' => false,
                'message' => 'SKU ID is required.',
            ];
        }

        $skuId = (int) $payload['sku_id'];

        // 2. Fetch existing SKU
        $existing = $this->productDAO->getSkuById($skuId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'SKU not found.',
            ];
        }

        $fieldsToUpdate = [];

        // 3. Variant name
        if (array_key_exists('variant_name', $payload)) {
            $variantName = trim((string) $payload['variant_name']);
            if ($variantName !== '' && $variantName !== $existing['VariantName']) {
                $fieldsToUpdate['VariantName'] = $variantName;
            }
        }

        // 4. Price
        if (array_key_exists('price', $payload)) {
            $priceRaw = $payload['price'];

            if ($priceRaw === null || $priceRaw === '') {
                return [
                    'success' => false,
                    'message' => 'Invalid price value.',
                ];
            }

            if (!is_numeric($priceRaw)) {
                return [
                    'success' => false,
                    'message' => 'Price must be numeric.',
                ];
            }

            $price = (float) $priceRaw;
            if ((float) $existing['Price'] !== $price) {
                $fieldsToUpdate['Price'] = $price;
            }
        }

        // 5. Quantity
        if (array_key_exists('quantity', $payload)) {
            $qtyRaw = $payload['quantity'];

            if ($qtyRaw === null || $qtyRaw === '' || !is_numeric($qtyRaw)) {
                return [
                    'success' => false,
                    'message' => 'Quantity must be a non-negative integer.',
                ];
            }

            $qty = (int) $qtyRaw;
            if ($qty < 0) {
                return [
                    'success' => false,
                    'message' => 'Quantity cannot be negative.',
                ];
            }

            if ((int) $existing['Quantity'] !== $qty) {
                $fieldsToUpdate['Quantity'] = $qty;
            }
        }

        // 6. Nothing to update
        if (empty($fieldsToUpdate)) {
            return [
                'success' => false,
                'message' => 'No fields to update.',
            ];
        }

        // 7. Persist updates
        try {
            $ok = $this->productDAO->updateSku($skuId, $fieldsToUpdate);

            if (!$ok) {
                return [
                    'success' => false,
                    'message' => 'Failed to update SKU.',
                ];
            }

            return [
                'success' => true,
                'sku_id' => $skuId,
            ];
        } catch (\Throwable $e) {
            error_log('ProductServices::updateSku error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to update SKU.',
            ];
        }
    }

    /**
     * Add a new SKU (variant) to an existing product.
     *
     * The new SKU must match the attribute schema of existing SKUs.
     * Checks for duplicate attribute combinations.
     *
     * Expected payload:
     * [
     *   'product_id'   => int,      // required
     *   'variant_name' => ?string,  // optional
     *   'price'        => float,    // required
     *   'quantity'     => int,      // required
     *   'attributes'   => [         // required - must match product's schema
     *     ['name' => 'Color', 'value' => 'Red'],
     *     ['name' => 'Size', 'value' => '42'],
     *   ]
     * ]
     */
    public function createSkuForProduct(array $payload): array
    {
        // Helper: mb_strtolower fallback
        $toLower = function (string $s): string {
            return function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
        };

        // 1. Validate product_id
        if (empty($payload['product_id'])) {
            return [
                'success' => false,
                'message' => 'Product ID is required.',
            ];
        }

        $productId = (int) $payload['product_id'];

        // 2. Validate required fields
        if (!array_key_exists('price', $payload) || !is_numeric($payload['price']) || $payload['price'] < 0) {
            return [
                'success' => false,
                'message' => 'Price is required and must be a non-negative number.',
            ];
        }

        if (!array_key_exists('quantity', $payload) || !is_numeric($payload['quantity']) || (int) $payload['quantity'] < 0) {
            return [
                'success' => false,
                'message' => 'Quantity is required and must be a non-negative integer.',
            ];
        }

        if (empty($payload['attributes']) || !is_array($payload['attributes'])) {
            return [
                'success' => false,
                'message' => 'Attributes are required.',
            ];
        }

        $price = (float) $payload['price'];
        $quantity = (int) $payload['quantity'];
        $variantName = isset($payload['variant_name']) ? trim((string) $payload['variant_name']) : '';

        // 3. Verify product exists
        $existing = $this->productDAO->getProductById($productId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Product not found.',
            ];
        }

        // 4. Get existing SKUs to determine schema
        $existingSkus = $this->productDAO->getProductDetailWithSkusAdmin($productId, true);
        if (empty($existingSkus)) {
            return [
                'success' => false,
                'message' => 'Cannot determine attribute schema. Product has no existing SKUs.',
            ];
        }

        // Build schema from existing SKUs (group attributes by SKU first, then take first)
        $skuGroups = [];
        foreach ($existingSkus as $row) {
            if (!isset($row['SkuID']) || $row['SkuID'] === null) {
                continue;
            }
            $skuId = (int) $row['SkuID'];
            if (!isset($skuGroups[$skuId])) {
                $skuGroups[$skuId] = [];
            }
            if (isset($row['AttributeName']) && $row['AttributeName'] !== null) {
                $skuGroups[$skuId][] = [
                    'AttributeID' => (int) $row['AttributeID'],
                    'AttributeName' => $row['AttributeName'],
                    'AttributeValue' => $row['AttributeValue'] ?? '',
                ];
            }
        }

        // Get schema from first SKU with attributes
        $schemaMap = []; // [normalized_name => ['id' => int, 'display' => string]]
        $firstSkuAttrs = reset($skuGroups);
        if (!empty($firstSkuAttrs)) {
            foreach ($firstSkuAttrs as $attr) {
                $normName = $toLower($attr['AttributeName']);
                $schemaMap[$normName] = [
                    'id' => $attr['AttributeID'],
                    'display' => $attr['AttributeName'],
                ];
            }
        }

        if (empty($schemaMap)) {
            return [
                'success' => false,
                'message' => 'Cannot determine attribute schema. Existing SKUs have no attributes.',
            ];
        }

        $schemaNormNames = array_keys($schemaMap);
        sort($schemaNormNames);

        // 5. Validate and normalize input attributes
        $inputAttrMap = []; // [normalized_name => value]
        foreach ($payload['attributes'] as $j => $attr) {
            if (!is_array($attr) || !array_key_exists('name', $attr) || !array_key_exists('value', $attr)) {
                return [
                    'success' => false,
                    'message' => 'Invalid attribute at index ' . $j . '. Must have name and value.',
                ];
            }

            $displayName = trim((string) $attr['name']);
            $value = trim((string) $attr['value']);

            if ($displayName === '' || $value === '') {
                return [
                    'success' => false,
                    'message' => 'Attribute name and value cannot be empty at index ' . $j . '.',
                ];
            }

            $normName = $toLower($displayName);

            if (isset($inputAttrMap[$normName])) {
                return [
                    'success' => false,
                    'message' => 'Duplicate attribute name: ' . $displayName . '.',
                ];
            }

            $inputAttrMap[$normName] = $value;
        }

        // 6. Validate schema match
        $missing = [];
        foreach ($schemaNormNames as $normName) {
            if (!isset($inputAttrMap[$normName])) {
                $missing[] = $schemaMap[$normName]['display'];
            }
        }
        if (!empty($missing)) {
            return [
                'success' => false,
                'message' => 'Missing required attributes: ' . implode(', ', $missing) . '.',
            ];
        }

        $extra = [];
        foreach (array_keys($inputAttrMap) as $normName) {
            if (!isset($schemaMap[$normName])) {
                $extra[] = $normName;
            }
        }
        if (!empty($extra)) {
            return [
                'success' => false,
                'message' => 'Extra attributes not allowed: ' . implode(', ', $extra) . '.',
            ];
        }

        // 7. Check for duplicate combination (using DAO method if available, otherwise build combo key)
        $pairs = [];
        foreach ($schemaNormNames as $normName) {
            $pairs[] = [
                'attribute_id' => $schemaMap[$normName]['id'],
                'value' => $inputAttrMap[$normName],
            ];
        }

        $existingSkuId = $this->productDAO->findSkuByAttributeCombo($productId, $pairs);
        if ($existingSkuId !== null) {
            return [
                'success' => false,
                'message' => 'A SKU with this attribute combination already exists (SKU ID: ' . $existingSkuId . ').',
            ];
        }

        // 8. Create SKU
        try {
            $this->db->beginTransaction();

            $skuId = $this->productDAO->createSku($productId, $variantName, $price, $quantity, true);

            // 9. Add variant attributes
            foreach ($schemaNormNames as $normName) {
                $attributeId = (int) $schemaMap[$normName]['id'];
                $attrValue = (string) $inputAttrMap[$normName];
                $this->productDAO->addVariantAttribute($skuId, $attributeId, $attrValue);
            }

            $this->db->commit();

            return [
                'success' => true,
                'sku_id' => $skuId,
                'message' => 'SKU created successfully.',
            ];

        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ProductServices::createSkuForProduct error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to create SKU: ' . $e->getMessage(),
            ];
        }
    }

    #endregion

    // =============================
    #region DELETE PRODUCT
    // =============================

    /**
     * Soft delete a single SKU by setting Availability to FALSE.
     *
     * Expected payload:
     * [
     *   'sku_id' => int,  // required
     * ]
     */
    public function deleteSku(array $payload): array
    {
        // 1. Validate sku_id
        if (empty($payload['sku_id'])) {
            return [
                'success' => false,
                'message' => 'SKU ID is required.',
            ];
        }

        $skuId = (int) $payload['sku_id'];

        // 2. Check if SKU exists
        $existing = $this->productDAO->getSkuById($skuId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'SKU not found.',
            ];
        }

        // 3. Check if already deleted (availability is false)
        if (!$existing['Availability']) {
            return [
                'success' => false,
                'message' => 'SKU is already deleted.',
            ];
        }

        // 4. Soft delete
        try {
            $ok = $this->productDAO->deleteSku($skuId);

            if (!$ok) {
                return [
                    'success' => false,
                    'message' => 'Failed to delete SKU.',
                ];
            }

            return [
                'success' => true,
                'sku_id' => $skuId,
            ];
        } catch (\Throwable $e) {
            error_log('ProductServices::deleteSku error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to delete SKU.',
            ];
        }
    }

    /**
     * Restore (activate) a soft-deleted SKU.
     *
     * Expected payload:
     * [
     *   'sku_id' => int,  // required
     * ]
     */
    public function restoreSku(array $payload): array
    {
        // 1. Validate
        if (empty($payload['sku_id'])) {
            return [
                'success' => false,
                'message' => 'SKU ID is required.',
            ];
        }

        $skuId = (int) $payload['sku_id'];

        // 2. Check if SKU exists
        $existing = $this->productDAO->getSkuById($skuId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'SKU not found.',
            ];
        }

        // 3. Check if already active
        if ($existing['Availability']) {
            return [
                'success' => false,
                'message' => 'SKU is already active.',
            ];
        }

        // 4. Restore
        try {
            $ok = $this->productDAO->restoreSku($skuId);

            if (!$ok) {
                return [
                    'success' => false,
                    'message' => 'Failed to restore SKU.',
                ];
            }

            return [
                'success' => true,
                'sku_id' => $skuId,
            ];
        } catch (\Throwable $e) {
            error_log('ProductServices::restoreSku error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to restore SKU.',
            ];
        }
    }

    /**
     * Soft delete a product and all its SKUs.
     * Sets all SKUs Availability = FALSE, then sets Product Deleted = TRUE.
     *
     * Expected payload:
     * [
     *   'product_id' => int,  // required
     * ]
     */
    public function deleteProduct(array $payload): array
    {
        // 1. Validate product_id
        if (empty($payload['product_id'])) {
            return [
                'success' => false,
                'message' => 'Product ID is required.',
            ];
        }

        $productId = (int) $payload['product_id'];

        // 2. Check if product exists
        $existing = $this->productDAO->getProductById($productId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Product not found.',
            ];
        }

        // 3. Check if already deleted
        if ($existing['Deleted']) {
            return [
                'success' => false,
                'message' => 'Product is already deleted.',
            ];
        }

        // 4. Soft delete (transaction)
        try {
            $this->db->beginTransaction();

            $ok = $this->productDAO->deleteProduct($productId);

            if (!$ok) {
                throw new \Exception('Failed to delete product.');
            }

            $this->db->commit();

            return [
                'success' => true,
                'product_id' => $productId,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('ProductServices::deleteProduct error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to delete product.',
            ];
        }
    }

    /**
     * Restore (activate) a soft-deleted product and all its SKUs.
     *
     * Expected payload:
     * [
     *   'product_id' => int,  // required
     * ]
     */
    public function restoreProduct(array $payload): array
    {
        // 1. Validate product_id
        if (empty($payload['product_id'])) {
            return [
                'success' => false,
                'message' => 'Product ID is required.',
            ];
        }

        $productId = (int) $payload['product_id'];

        // 2. Check if product exists
        $existing = $this->productDAO->getProductById($productId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Product not found.',
            ];
        }

        // 3. Check if already active
        if (!$existing['Deleted']) {
            return [
                'success' => false,
                'message' => 'Product is already active.',
            ];
        }

        // 4. Restore product
        try {
            $this->db->beginTransaction();

            $ok = $this->productDAO->restoreProduct($productId);

            if (!$ok) {
                throw new \Exception('Failed to restore product.');
            }

            $this->db->commit();

            return [
                'success' => true,
                'product_id' => $productId,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('ProductServices::restoreProduct error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to restore product.',
            ];
        }
    }

    #endregion

    // =============================
    #region PRODUCT DETAIL
    // =============================

    /**
     * Get detailed product info:
     * - product core (id, name, desc, brand, category)
     * - all active SKUs
     * - each SKU's attributes
     *
     * @param int $productId
     * @return array
     */
    public function getProductDetail(int $productId): array
    {
        if ($productId <= 0) {
            return [
                'success' => false,
                'message' => 'Product ID is required.',
            ];
        }

        try {
            $rows = $this->productDAO->getProductDetailWithSkus($productId);

            if (empty($rows)) {
                return [
                    'success' => false,
                    'message' => 'Product not found.',
                ];
            }

            $first = $rows[0];

            $product = [
                'product_id' => (int) $first['ProductID'],
                'name' => $first['ProductName'],
                'description' => $first['ProductDesc'],
                'brand' => [
                    'id' => isset($first['BrandID']) ? (int) $first['BrandID'] : null,
                    'name' => $first['BrandName'] ?? null,
                ],
                'category' => [
                    'id' => isset($first['CategoryID']) ? (int) $first['CategoryID'] : null,
                    'name' => $first['CategoryName'] ?? null,
                ],
                'skus' => [],
            ];

            $skus = [];

            foreach ($rows as $row) {
                $skuId = $row['SkuID'];

                // If no active SKU, skip SKU-level build (product still returned)
                if ($skuId === null) {
                    continue;
                }

                if (!isset($skus[$skuId])) {
                    $skus[$skuId] = [
                        'sku_id' => (int) $skuId,
                        'variant_name' => $row['VariantName'],
                        'price' => (float) $row['Price'],
                        'quantity' => (int) $row['Quantity'],
                        'attributes' => [],
                    ];
                }

                // Append attributes if present
                if ($row['AttributeID'] !== null) {
                    $skus[$skuId]['attributes'][] = [
                        'attribute_id' => (int) $row['AttributeID'],
                        'name' => $row['AttributeName'],
                        'value' => $row['AttributeValue'],
                    ];
                }
            }

            $product['skus'] = array_values($skus);

            return [
                'success' => true,
                'product' => $product,
            ];
        } catch (\Throwable $e) {
            error_log('ProductServices::getProductDetail error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to fetch product detail.',
            ];
        }
    }

    #endregion
    // =============================
    // #region ADMIN PRODUCTS
    // =============================

    /**
     * Admin list: includes deleted toggle + MIN/MAX across all SKUs.
     *
     * Expected filters (same as API):
     * - brand_id, category_id, keyword, min_price, max_price
     * - deleted: '0'|'1'|'all' (default '0')
     */
    public function getAdminProducts(array $filters, int $page, int $limit): array
    {
        $page = max(1, (int) $page);
        $limit = max(1, (int) $limit);
        $offset = ($page - 1) * $limit;

        $total = $this->productDAO->countProductsAdmin($filters);
        $products = $this->productDAO->listProductsAdmin($limit, $offset, $filters);

        return [
            'page' => $page,
            'per_page' => $limit,
            'total' => $total,
            'total_pages' => (int) ceil($total / $limit),
            'products' => $products,
        ];
    }

    /**
     * Admin detail: includes all SKUs (Availability=0 included).
     *
     * @param int  $productId
     * @param bool $includeDeleted
     */
    public function getAdminProductDetail(int $productId, bool $includeDeleted = true): array
    {
        if ($productId <= 0) {
            return [
                'success' => false,
                'message' => 'Product ID is required.',
            ];
        }

        try {
            $rows = $this->productDAO->getProductDetailWithSkusAdmin($productId, $includeDeleted);

            if (empty($rows)) {
                return [
                    'success' => false,
                    'message' => 'Product not found.',
                ];
            }

            $first = $rows[0];

            $product = [
                'product_id' => (int) $first['ProductID'],
                'name' => $first['ProductName'],
                'description' => $first['ProductDesc'],
                'deleted' => (int) ($first['Deleted'] ?? 0),
                'brand' => [
                    'id' => isset($first['BrandID']) ? (int) $first['BrandID'] : null,
                    'name' => $first['BrandName'] ?? null,
                ],
                'category' => [
                    'id' => isset($first['CategoryID']) ? (int) $first['CategoryID'] : null,
                    'name' => $first['CategoryName'] ?? null,
                ],
                'skus' => [],
            ];

            $skus = [];

            foreach ($rows as $row) {
                $skuId = $row['SkuID'];

                // product can exist with no SKU rows
                if ($skuId === null) {
                    continue;
                }

                if (!isset($skus[$skuId])) {
                    $skus[$skuId] = [
                        'sku_id' => (int) $skuId,
                        'variant_name' => $row['VariantName'],
                        'price' => (float) $row['Price'],
                        'quantity' => (int) $row['Quantity'],
                        'availability' => (int) ($row['Availability'] ?? 0),
                        'attributes' => [],
                    ];
                }

                if ($row['AttributeID'] !== null) {
                    $skus[$skuId]['attributes'][] = [
                        'attribute_id' => (int) $row['AttributeID'],
                        'name' => $row['AttributeName'],
                        'value' => $row['AttributeValue'],
                    ];
                }
            }

            $product['skus'] = array_values($skus);

            return [
                'success' => true,
                'product' => $product,
            ];

        } catch (\Throwable $e) {
            error_log('ProductServices::getAdminProductDetail error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch product detail.',
            ];
        }
    }

    // #endregion

    // =============================
    // #region HOME PAGE
    // =============================

    /**
     * Home: Featured categories (top selling) + random primary image per category.
     *
     * Returns:
     * [
     *   [
     *     'CategoryID' => int,
     *     'CategoryName' => string,
     *     'SoldQty' => int,
     *     'PrimaryImageID' => int|null,
     *     'image_url' => string|null,
     *     'link' => string, // /Axis/products?category_id=X
     *   ],
     *   ...
     * ]
     */
    public function getHomeFeaturedCategories(int $limit = 3): array
    {
        $limit = max(1, (int) $limit);

        // Try: top-selling categories (PAID orders)
        $rows = $this->productDAO->getTopSellingCategories($limit);

        // Fallback: if not enough sales data, fill with available categories
        if (count($rows) < $limit) {
            $fallback = $this->productDAO->getFallbackCategories($limit * 2);

            $existingIds = [];
            foreach ($rows as $r) {
                $existingIds[$r['CategoryID']] = true;
            }

            foreach ($fallback as $fb) {
                if (count($rows) >= $limit) {
                    break;
                }

                $cid = $fb['CategoryID'];
                if (!isset($existingIds[$cid])) {
                    $rows[] = $fb;
                    $existingIds[$cid] = true;
                }
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $categoryId = (int) ($r['CategoryID'] ?? 0);

            $imageId = null;
            if ($categoryId > 0) {
                $imageId = $this->productDAO->getRandomPrimaryImageIdForCategory($categoryId);
            }

            $out[] = [
                'CategoryID' => $categoryId,
                'CategoryName' => (string) ($r['CategoryName'] ?? ''),
                'SoldQty' => (int) ($r['SoldQty'] ?? 0),
                'PrimaryImageID' => $imageId ? (int) $imageId : null,
                'image_url' => $imageId ? ('/Axis/product/image?id=' . (int) $imageId) : null,
                'link' => '/Axis/products?category_id=' . $categoryId,
            ];
        }

        return $out;
    }


    /**
     * Home: Trending products (top selling products).
     *
     * Returns:
     * [
     *   [
     *     'ProductID' => int,
     *     'Name' => string,
     *     'BrandID' => int|null,
     *     'BrandName' => string|null,
     *     'CategoryID' => int|null,
     *     'CategoryName' => string|null,
     *     'MinPrice' => float|null,
     *     'MaxPrice' => float|null,
     *     'PrimaryImageID' => int|null,
     *     'image_url' => string|null,
     *     'SoldQty' => int,
     *     'link' => string, // /Axis/product/detail?product_id=X
     *   ],
     *   ...
     * ]
     */
    public function getHomeTrendingProducts(int $limit = 4): array
    {
        $limit = max(1, (int) $limit);

        // Try: top-selling products (PAID orders)
        $rows = $this->productDAO->getTopSellingProducts($limit);

        // Fallback: if not enough sales data, fill with newest products
        if (count($rows) < $limit) {
            $fallback = $this->productDAO->getFallbackTrendingProducts($limit * 2);

            $existingIds = [];
            foreach ($rows as $r) {
                $existingIds[$r['ProductID']] = true;
            }

            foreach ($fallback as $fb) {
                if (count($rows) >= $limit) {
                    break;
                }

                $pid = $fb['ProductID'];
                if (!isset($existingIds[$pid])) {
                    $rows[] = $fb;
                    $existingIds[$pid] = true;
                }
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $productId = (int) ($r['ProductID'] ?? 0);
            $imageId = isset($r['PrimaryImageID']) ? (int) $r['PrimaryImageID'] : null;

            $out[] = [
                'ProductID' => $productId,
                'Name' => (string) ($r['Name'] ?? ''),
                'BrandID' => isset($r['BrandID']) ? (int) $r['BrandID'] : null,
                'BrandName' => $r['BrandName'] ?? null,
                'CategoryID' => isset($r['CategoryID']) ? (int) $r['CategoryID'] : null,
                'CategoryName' => $r['CategoryName'] ?? null,
                'MinPrice' => isset($r['MinPrice']) ? (float) $r['MinPrice'] : null,
                'MaxPrice' => isset($r['MaxPrice']) ? (float) $r['MaxPrice'] : null,
                'PrimaryImageID' => $imageId ?: null,
                'image_url' => $imageId ? ('/Axis/product/image?id=' . (int) $imageId) : null,
                'SoldQty' => (int) ($r['SoldQty'] ?? 0),
                'link' => '/Axis/product/detail?product_id=' . $productId,
            ];
        }

        return $out;
    }

    /**
     * Home: Brands section (best selling brands).
     *
     * Returns:
     * [
     *   [
     *     'BrandID' => int,
     *     'BrandName' => string,
     *     'SoldQty' => int,
     *     'link' => string, // /Axis/products?brand_id=X
     *   ],
     *   ...
     * ]
     */
    public function getHomeBrands(int $limit = 8): array
    {
        $limit = max(1, (int) $limit);

        // Try: top-selling brands (PAID orders)
        $rows = $this->productDAO->getTopSellingBrands($limit);

        // Fallback: if not enough sales data, fill with available brands
        if (count($rows) < $limit) {
            $fallback = $this->productDAO->getFallbackBrands($limit * 2);

            $existingIds = [];
            foreach ($rows as $r) {
                $existingIds[$r['BrandID']] = true;
            }

            foreach ($fallback as $fb) {
                if (count($rows) >= $limit) {
                    break;
                }

                $bid = $fb['BrandID'];
                if (!isset($existingIds[$bid])) {
                    $rows[] = $fb;
                    $existingIds[$bid] = true;
                }
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $brandId = (int) ($r['BrandID'] ?? 0);

            $imageId = null;
            if ($brandId > 0) {
                $imageId = $this->productDAO->getRandomPrimaryImageIdForBrand($brandId);
            }

            $out[] = [
                'BrandID' => $brandId,
                'BrandName' => (string) ($r['BrandName'] ?? ''),
                'SoldQty' => (int) ($r['SoldQty'] ?? 0),
                'PrimaryImageID' => $imageId ? (int) $imageId : null,
                'image_url' => $imageId ? ('/Axis/product/image?id=' . (int) $imageId) : null,
                'link' => '/Axis/products?brand_id=' . $brandId,
            ];
        }

        return $out;
    }

    // #endregion
}

?>