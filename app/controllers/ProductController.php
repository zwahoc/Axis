<?php

namespace App\Controllers;

use App\Services\ProductServices;
use App\Helpers\JsonResponse;
use App\Helpers\Attributes\Route;

class ProductController
{
    private $productService;

    public function __construct()
    {
        $this->productService = new ProductServices();
    }

    #region RENDER LIST
    /**
     * Get a paginated list of products with optional filters via GET request
     * 
     * @param array $data The GET data containing filters and pagination info (optional)
     * @redirect user to list.php page with product list
     */

    #[Route('/products', method: 'GET')]
    public function list(array $data)
    {
        try {
            // Build filters from query string (GET params)
            $filters = [
                'brand_id' => $data['brand_id'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'keyword' => $data['keyword'] ?? null,
                'min_price' => $data['min_price'] ?? null,
                'max_price' => $data['max_price'] ?? null,
                // For GET you can ignore attributes, or later support something like attributes[]=...
                // 'attributes'  => $data['attributes'] ?? [],
            ];

            // Pagination from query string, fallback to first page
            $page = intval($data['page'] ?? 1);
            $perPage = intval($data['per_page'] ?? 12);

            // $productList is an associative array
            $productList = $this->productService->getProducts($filters, $page, $perPage);
            // $categories
            $categories = $this->productService->getAllAvailableCategories();
            // $brands
            $brands = $this->productService->getAllAvailableBrands();


            render('/product/products', compact('productList', 'categories', 'brands'));

        } catch (\Throwable $e) {
            error_log('ProductController::list error: ' . $e->getMessage());
            // Since this is a GET request rendering a view, you might want to show an error page or message instead of JSON
            render('/error/internalError');
        }
    }
    #endregion

    #region RENDER DETAIL
    /**
     * Get detailed product info:
     * - product core (id, name, desc, brand, category)
     * - all active SKUs
     * - each SKU's attributes
     *
     * GET /product/detail?product_id=1
     */
    #[Route('/product/detail', method: 'GET')]
    public function detail(array $data)
    {
        try {
            $productId = isset($data['product_id']) ? (int) $data['product_id'] : 0;

            if ($productId <= 0) {
                render('/error/400');
            }

            $result = $this->productService->getProductDetail($productId);

            if (empty($result['success'])) {
                render('/error/404');
            }

            render('/product/product_detail', compact('result'));
        } catch (\Throwable $e) {
            error_log('ProductController::detail error: ' . $e->getMessage());
            render('/error/internalError');
        }
    }
    #endregion


    #region API METHODS

    /**
     * Get a paginated JSON list of products with optional filters via POST request
     * 
     * @param array $data The POST data containing filters and pagination info (optional)
     * @return JsonResponse A JSON response with paginated product data
     */

    #[Route('/product/api/list', method: 'POST')]
    public function filteredList(array $data)
    {
        try {
            $filters = $data['filters'] ?? [];

            $page = intval($data['page'] ?? 1);
            $perPage = intval($data['per_page'] ?? 12);

            $result = $this->productService->getProducts($filters, $page, $perPage);

            return JsonResponse::paginated(
                $result['products'],
                $result['total'],
                $result['page'],
                $result['per_page']
            );
        } catch (\Throwable $e) {
            error_log('ProductController::filteredList error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch products.', 500);
        }
    }

    /**
     * Create a new product via POST request
     * 
     * @param array $data The POST data containing new product information
     * @return JsonResponse A JSON response indicating success or failure
     */

    #[Route('/product/api/create', method: 'POST')]
    public function create(array $data)
    {
        try {
            // Call productService to handle full create flow (brand, category, product, SKUs, attributes)
            $result = $this->productService->createProduct($data);

            if (empty($result['success'])) {
                // Failed: return JSON error
                $message = $result['message'] ?? 'Failed to create product.';
                return JsonResponse::error($message, 400);
            }

            // Success: return created product id (or any extra info you want)
            return JsonResponse::created([
                'product_id' => $result['product_id'] ?? null
            ], "Product {$result['product_id']} created successfully.");
        } catch (\Throwable $e) {
            error_log('ProductController::create error: ' . $e->getMessage());
            return JsonResponse::error('Failed to create product.', 500);
        }
    }

    /**
     * Get all brands.
     *
     * GET /product/brands
     */
    #[Route('/product/api/brands', method: 'GET')]
    public function brands()
    {
        try {
            $brands = $this->productService->getBrands();

            return JsonResponse::data([
                'brands' => $brands,
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::brands error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch brands.', 500);
        }
    }

    /**
     * Get all brands.
     *
     * GET /product/brands
     */
    #[Route('/product/api/available-brands', method: 'GET')]
    public function allAvailableBrands()
    {
        try {
            $brands = $this->productService->getAllAvailableBrands();

            return JsonResponse::data([
                'brands' => $brands,
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::brands error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch brands.', 500);
        }
    }

    /**
     * Get all categories.
     *
     * GET /product/categories
     */
    #[Route('/product/api/categories', method: 'GET')]
    public function categories()
    {
        try {
            $categories = $this->productService->getCategories();

            return JsonResponse::data([
                'categories' => $categories,
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::categories error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch categories.', 500);
        }
    }

    /**
     * Get all categories.
     *
     * GET /product/categories
     */
    #[Route('/product/api/available-categories', method: 'GET')]
    public function allAvailableCategories()
    {
        try {
            $categories = $this->productService->getAllAvailableCategories();

            return JsonResponse::data([
                'categories' => $categories,
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::categories error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch categories.', 500);
        }
    }

    /**
     * Get all attributes.
     *
     * GET /product/attributes
     */
    #[Route('/product/api/attributes', method: 'GET')]
    public function attributes()
    {
        try {
            $attributes = $this->productService->getAttributes();

            return JsonResponse::data([
                'attributes' => $attributes,
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::attributes error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch attributes.', 500);
        }
    }

    /**
     * Update an existing product (core info only, no SKUs) via POST request.
     *
     * POST /product/update
     *
     * @param array $data The POST data containing updated product information.
     */
    #[Route('/product/api/update', method: 'POST')]
    public function update(array $data)
    {
        try {
            $result = $this->productService->updateProduct($data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to update product.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'product_id' => $result['product_id'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::update error: ' . $e->getMessage());
            return JsonResponse::error('Failed to update product.', 500);
        }
    }

    /**
     * Update an existing SKU (variant) fields: variant_name, price, quantity.
     *
     * POST /product/sku/update
     *
     * JSON body:
     * {
     *   "sku_id": 1,
     *   "variant_name": "Black / Size 44",
     *   "price": 399.90,
     *   "quantity": 10
     * }
     */
    #[Route('/product/api/sku/update', method: 'POST')]
    public function updateSku(array $data)
    {
        try {
            $result = $this->productService->updateSku($data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to update SKU.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'sku_id' => $result['sku_id'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::updateSku error: ' . $e->getMessage());
            return JsonResponse::error('Failed to update SKU.', 500);
        }
    }

    /**
     * Soft delete a single SKU by setting Availability to FALSE.
     *
     * POST /product/sku/delete
     *
     * JSON body:
     * {
     *   "sku_id": 1
     * }
     */
    #[Route('/product/api/sku/delete', method: 'POST')]
    public function deleteSku(array $data)
    {
        try {
            $result = $this->productService->deleteSku($data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to delete SKU.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'sku_id' => $result['sku_id'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::deleteSku error: ' . $e->getMessage());
            return JsonResponse::error('Failed to delete SKU.', 500);
        }
    }

    /**
     * Restore (activate) a soft-deleted SKU.
     *
     * POST /product/api/sku/restore
     *
     * JSON body:
     * {
     *   "sku_id": 1
     * }
     */
    #[Route('/product/api/sku/restore', method: 'POST')]
    public function restoreSku(array $data)
    {
        try {
            $result = $this->productService->restoreSku($data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to restore SKU.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'sku_id' => $result['sku_id'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::restoreSku error: ' . $e->getMessage());
            return JsonResponse::error('Failed to restore SKU.', 500);
        }
    }

    /**
     * Create a new SKU (variant) for an existing product.
     *
     * POST /product/api/sku/create
     *
     * JSON body:
     * {
     *   "product_id": 1,
     *   "variant_name": "Red / 42",
     *   "price": 199.90,
     *   "quantity": 10,
     *   "attributes": [
     *     {"name": "Color", "value": "Red"},
     *     {"name": "Size", "value": "42"}
     *   ]
     * }
     */
    #[Route('/product/api/sku/create', method: 'POST')]
    public function createSku(array $data)
    {
        try {
            $result = $this->productService->createSkuForProduct($data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to create SKU.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::created([
                'sku_id' => $result['sku_id'],
            ], $result['message'] ?? 'SKU created successfully.');
        } catch (\Throwable $e) {
            error_log('ProductController::createSku error: ' . $e->getMessage());
            return JsonResponse::error('Failed to create SKU.', 500);
        }
    }

    /**
     * Soft delete a product and all its SKUs.
     * Sets all SKUs Availability = FALSE, then sets Product Deleted = TRUE.
     *
     * POST /product/delete
     *
     * JSON body:
     * {
     *   "product_id": 1
     * }
     */
    #[Route('/product/api/delete', method: 'POST')]
    public function delete(array $data)
    {
        try {
            $result = $this->productService->deleteProduct($data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to delete product.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'product_id' => $result['product_id'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::delete error: ' . $e->getMessage());
            return JsonResponse::error('Failed to delete product.', 500);
        }
    }

    /**
     * Restore (activate) a soft-deleted product and all its SKUs.
     *
     * POST /product/api/restore
     *
     * JSON body:
     * {
     *   "product_id": 1
     * }
     */
    #[Route('/product/api/restore', method: 'POST')]
    public function restore(array $data)
    {
        try {
            $result = $this->productService->restoreProduct($data);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to restore product.';
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'product_id' => $result['product_id'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::restore error: ' . $e->getMessage());
            return JsonResponse::error('Failed to restore product.', 500);
        }
    }



    /**
     * Get detailed product info:
     * - product core (id, name, desc, brand, category)
     * - all active SKUs
     * - each SKU's attributes
     *
     * GET /product/detail?product_id=1
     */
    #[Route('/product/api/detail', method: 'GET')]
    public function api_detail(array $data)
    {
        try {
            $productId = isset($data['product_id']) ? (int) $data['product_id'] : 0;

            if ($productId <= 0) {
                return JsonResponse::error('Product ID is required.', 400);
            }

            $result = $this->productService->getProductDetail($productId);

            if (empty($result['success'])) {
                $message = $result['message'] ?? 'Failed to fetch product detail.';
                // If specifically "Product not found", you *could* use 404 instead
                return JsonResponse::error($message, 400);
            }

            return JsonResponse::data([
                'product' => $result['product'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::detail error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch product detail.', 500);
        }
    }

    #[Route('admin/manage_products', method: 'GET')]
    public function manageProducts()
    {
        render("admin/manage_products");
    }

    /**
     * Admin: Get paginated product list (can include deleted).
     *
     * POST /admin/product/api/list
     *
     * Body:
     * {
     *   "filters": {
     *     "brand_id": 1,
     *     "category_id": 2,
     *     "keyword": "shoe",
     *     "min_price": 10,
     *     "max_price": 999,
     *     "deleted": "all" // "0" (default), "1", or "all"
     *   },
     *   "page": 1,
     *   "per_page": 20
     * }
     */
    #[Route('admin/product/api/list', method: 'POST')]
    public function adminList(array $data)
    {
        try {
            $filters = $data['filters'] ?? [];

            $page = intval($data['page'] ?? 1);
            $perPage = intval($data['per_page'] ?? 20);

            $result = $this->productService->getAdminProducts($filters, $page, $perPage);

            return JsonResponse::paginated(
                $result['products'],
                $result['total'],
                $result['page'],
                $result['per_page']
            );
        } catch (\Throwable $e) {
            error_log('ProductController::adminList error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch admin products.', 500);
        }
    }

    /**
     * Admin: Get product detail including ALL SKUs.
     *
     * GET /admin/product/api/detail?product_id=123&include_deleted=1
     */
    #[Route('admin/product/api/detail', method: 'GET')]
    public function adminDetail(array $data)
    {
        try {
            $productId = isset($data['product_id']) ? (int) $data['product_id'] : 0;
            $includeDeleted = true;

            // optional toggle
            if (isset($data['include_deleted'])) {
                $includeDeleted = ((string) $data['include_deleted'] === '1');
            }

            $result = $this->productService->getAdminProductDetail($productId, $includeDeleted);

            if (empty($result['success'])) {
                return JsonResponse::error($result['message'] ?? 'Failed to fetch product.', 404);
            }

            return JsonResponse::data([
                'product' => $result['product'],
            ]);
        } catch (\Throwable $e) {
            error_log('ProductController::adminDetail error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch admin product detail.', 500);
        }
    }

    /**
     * Admin: Upload product images (strict multi-upload).
     *
     * POST /product/admin/api/images/upload
     * multipart/form-data:
     * - product_id: int
     * - images[]: multiple jpeg files
     */
    #[Route('/product/admin/api/images/upload', method: 'POST')]
    public function adminUploadImages()
    {
        try {
            $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
            $files = $_FILES['images'] ?? null;

            if ($productId <= 0) {
                return JsonResponse::error('product_id is required.', 400);
            }

            if ($files === null || !is_array($files)) {
                return JsonResponse::error('images[] is required.', 400);
            }

            $result = $this->productService->uploadProductImagesStrict($productId, $files);

            if (empty($result['success'])) {
                return JsonResponse::error($result['message'] ?? 'Failed to upload images.', 400);
            }

            return JsonResponse::data($result['payload'] ?? []);
        } catch (\Throwable $e) {
            error_log('ProductController::adminUploadImages error: ' . $e->getMessage());
            return JsonResponse::error('Failed to upload images.', 500);
        }
    }

    /**
     * Admin: List images for a product.
     *
     * GET /product/admin/api/images/list?product_id=123
     */
    #[Route('/product/admin/api/images/list', method: 'GET')]
    public function adminListImages(array $data)
    {
        try {
            $productId = isset($data['product_id']) ? (int) $data['product_id'] : 0;

            $result = $this->productService->listProductImages($productId);

            if (empty($result['success'])) {
                return JsonResponse::error($result['message'] ?? 'Failed to fetch images.', 400);
            }

            return JsonResponse::data($result['payload'] ?? []);
        } catch (\Throwable $e) {
            error_log('ProductController::adminListImages error: ' . $e->getMessage());
            return JsonResponse::error('Failed to fetch images.', 500);
        }
    }

    /**
     * Admin: Delete a product image.
     *
     * POST /product/admin/api/images/delete
     *
     * JSON body:
     * {
     *   "image_id": 123
     * }
     */
    #[Route('/product/admin/api/images/delete', method: 'POST')]
    public function adminDeleteImage(array $data)
    {
        try {
            $imageId = isset($data['image_id']) ? (int) $data['image_id'] : 0;

            if ($imageId <= 0) {
                return JsonResponse::error('image_id is required.', 400);
            }

            $result = $this->productService->deleteImage($imageId);

            if (empty($result['success'])) {
                return JsonResponse::error($result['message'] ?? 'Failed to delete image.', 400);
            }

            return JsonResponse::data(['image_id' => $imageId]);
        } catch (\Throwable $e) {
            error_log('ProductController::adminDeleteImage error: ' . $e->getMessage());
            return JsonResponse::error('Failed to delete image.', 500);
        }
    }

    /**
     * Admin: Set an image as the primary image for a product.
     *
     * POST /product/admin/api/images/primary
     *
     * JSON body:
     * {
     *   "image_id": 123,
     *   "product_id": 456
     * }
     */
    #[Route('/product/admin/api/images/primary', method: 'POST')]
    public function adminSetPrimaryImage(array $data)
    {
        try {
            $imageId = isset($data['image_id']) ? (int) $data['image_id'] : 0;
            $productId = isset($data['product_id']) ? (int) $data['product_id'] : 0;

            if ($imageId <= 0) {
                return JsonResponse::error('image_id is required.', 400);
            }

            if ($productId <= 0) {
                return JsonResponse::error('product_id is required.', 400);
            }

            $result = $this->productService->setPrimaryImage($imageId, $productId);

            if (empty($result['success'])) {
                return JsonResponse::error($result['message'] ?? 'Failed to set primary image.', 400);
            }

            return JsonResponse::data(['image_id' => $imageId, 'product_id' => $productId]);
        } catch (\Throwable $e) {
            error_log('ProductController::adminSetPrimaryImage error: ' . $e->getMessage());
            return JsonResponse::error('Failed to set primary image.', 500);
        }
    }

    /**
     * Serve product image by ImageID.
     * Always sets Content-Type: image/jpeg.
     *
     * GET /product/image?id=999
     */
    #[Route('/product/image', method: 'GET')]
    public function productImage(array $data)
    {
        try {
            $imageId = isset($data['id']) ? (int) $data['id'] : 0;
            if ($imageId <= 0) {
                http_response_code(400);
                exit;
            }

            $result = $this->productService->getProductImage($imageId);
            if (empty($result['success'])) {
                http_response_code(404);
                exit;
            }

            $blob = $result['payload']['data'] ?? null;
            if ($blob === null) {
                http_response_code(404);
                exit;
            }

            header('Content-Type: image/jpeg');
            header('Cache-Control: public, max-age=86400');
            echo $blob;
            exit;
        } catch (\Throwable $e) {
            error_log('ProductController::productImage error: ' . $e->getMessage());
            http_response_code(500);
            exit;
        }
    }
}

