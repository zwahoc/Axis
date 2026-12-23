<?php
/**
 * Product Listing Page (User-Side)
 * 
 * This view receives a `$productList` associative array from the controller.
 *
 * Top-level keys commonly available:
 * - `page`: current page number
 * - `per_page`: items per page (if provided)
 * - `total`: total number of products
 * - `total_pages`: total number of pages
 * - `products`: array of product rows for this page
 *
 * Access examples in PHP:
 * - `$productList['page']` → current page
 * - `$productList['total']` → total number of products
 * - `$productList['products'][0]['Name']` → name of the first product
 * - Loop:
 *     foreach ($productList['products'] as $product) {
 *         // $product['Name'], $product['BrandName'], $product['MinPrice'], $product['MaxPrice'], ...
 *     }
 */

require_once __DIR__ . '/../../config/config.php';

// Include header
require_once __DIR__ . '/../includes/header.php';

// Get pagination info from result (with defaults)
$currentPage = $productList['page'] ?? 1;
$totalProducts = $productList['total'] ?? 0;
$totalPages = $productList['total_pages'] ?? 1;
$perPage = $productList['per_page'] ?? 12;
$products = $productList['products'] ?? [];

// Current filters from query string (for keeping UI in sync)
$selectedCategoryId = isset($_GET['category_id']) ? (string) $_GET['category_id'] : '';
$selectedBrandId = isset($_GET['brand_id']) ? (string) $_GET['brand_id'] : '';
$searchTerm = isset($_GET['search']) ? (string) $_GET['search'] : '';
$sortBy = isset($_GET['sort']) ? (string) $_GET['sort'] : 'newest';

// Ensure categories/brands are arrays to avoid undefined variable notices
$categories = $categories ?? [];
$brands = $brands ?? [];

// Calculate showing range
$startItem = (($currentPage - 1) * $perPage) + 1;
$endItem = min($currentPage * $perPage, $totalProducts);
?>

<style>
    body {
        background: #f5f5f5;
        font-family: 'Helvetica Neue', Arial, sans-serif;
    }

    .view-toggle-btn {
        background: #ffffff;
        border: 2px solid #e5e5e5;
        color: #757575;
        padding: 10px 16px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .view-toggle-btn:hover {
        border-color: #ff0000;
        color: #ff0000;
    }

    .view-toggle-btn.active {
        background: #000000;
        border-color: #000000;
        color: #ffffff;
    }

    .product-card {
        background: #ffffff;
        border: 2px solid #e5e5e5;
        transition: all 0.3s ease;
        overflow: hidden;
    }

    .product-card:hover {
        border-color: #000000;
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .product-card-image {
        width: 100%;
        padding-top: 100%; /* 1:1 Aspect Ratio */
        position: relative;
        background: #f5f5f5;
        overflow: hidden;
    }

    .product-card-image img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-card-content {
        padding: 20px;
    }

    .product-card-brand {
        font-size: 11px;
        color: #ff0000;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .product-card-name {
        font-size: 16px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 8px;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-card-category {
        font-size: 12px;
        color: #757575;
        margin-bottom: 12px;
    }

    .product-card-price {
        font-size: 18px;
        font-weight: 800;
        color: #000000;
    }

    .product-card-price-range {
        font-size: 14px;
        color: #757575;
        font-weight: 600;
    }

    /* Table view styles */
    .products-table {
        width: 100%;
        border-collapse: collapse;
    }

    .products-table thead {
        background: #f5f5f5;
    }

    .products-table th {
        padding: 20px 25px;
        text-align: left;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #000000;
        border-bottom: 2px solid #e5e5e5;
    }

    .products-table tbody tr {
        border-bottom: 1px solid #e5e5e5;
        transition: background 0.2s ease;
    }

    .products-table tbody tr:hover {
        background: #fafafa;
    }

    .products-table td {
        padding: 20px 25px;
        font-size: 14px;
    }

    /* Pagination */
    .pagination-btn {
        background: #ffffff;
        border: 2px solid #e5e5e5;
        color: #000000;
        padding: 10px 16px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-block;
    }

    .pagination-btn:hover {
        border-color: #ff0000;
        color: #ff0000;
    }

    .pagination-btn.active {
        background: #ff0000;
        border-color: #ff0000;
        color: #ffffff;
    }

    .pagination-btn.disabled {
        color: #757575;
        cursor: not-allowed;
    }
</style>

<div style="max-width: 1400px; margin: 0 auto; padding: 40px 20px;">
    <!-- Page Header -->
    <div class="animate-fade-in" style="display: flex; 
                justify-content: space-between; 
                align-items: center; 
                margin-bottom: 30px;
                flex-wrap: wrap;
                gap: 20px;
                opacity: 0;">
        <div>
            <h1 style="margin: 0 0 10px 0; 
                       font-size: 32px; 
                       font-weight: 900; 
                       color: #000000;
                       text-transform: uppercase;
                       letter-spacing: 1px;">
                All Products
            </h1>
            <p style="margin: 0; 
                      color: #757575; 
                      font-size: 14px;">
                Discover our premium collection of gym equipments designed to elevate your fitness journey.
            </p>
        </div>

        <!-- View Toggle -->
        <div style="display: flex; gap: 0;">
            <button id="cardViewBtn" class="view-toggle-btn active" onclick="setView('card')" style="border-radius: 0;"
                title="Card View">
                <i class="fas fa-th-large"></i>
            </button>
            <button id="tableViewBtn" class="view-toggle-btn" onclick="setView('table')"
                style="border-radius: 0; border-left: none;" title="Table View">
                <i class="fas fa-list"></i>
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="animate-fade-in" style="background: #ffffff; 
                border: 2px solid #e5e5e5; 
                padding: 25px; 
                margin-bottom: 30px;
                animation-delay: 0.1s;
                opacity: 0;">
        <div style="display: flex; 
                    gap: 15px; 
                    align-items: flex-end;
                    flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; 
                             font-size: 12px; 
                             font-weight: 700; 
                             text-transform: uppercase; 
                             letter-spacing: 0.5px; 
                             color: #757575; 
                             margin-bottom: 8px;">
                    Search Products
                </label>
                <input type="text" id="searchInput" placeholder="Search by name, brand..."
                    value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES); ?>" style="width: 100%; 
                           padding: 12px 10px; 
                           border: 2px solid #e5e5e5; 
                           font-size: 14px; 
                           transition: all 0.3s ease;
                           box-sizing: border-box;" onfocus="this.style.borderColor='#ff0000'"
                    onblur="this.style.borderColor='#e5e5e5'">
            </div>

            <div style="min-width: 180px;">
                <label style="display: block; 
                             font-size: 12px; 
                             font-weight: 700; 
                             text-transform: uppercase; 
                             letter-spacing: 0.5px; 
                             color: #757575; 
                             margin-bottom: 8px;">
                    Category
                </label>
                <select id="categoryFilter" style="width: 100%; 
                           padding: 12px 10px; 
                           border: 2px solid #e5e5e5; 
                           font-size: 14px; 
                           transition: all 0.3s ease; 
                           cursor: pointer;
                           box-sizing: border-box;" onfocus="this.style.borderColor='#ff0000'"
                    onblur="this.style.borderColor='#e5e5e5'">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat):
                        $catId = (string) ($cat['CategoryID'] ?? '');
                        $catName = $cat['Name'] ?? '';
                        ?>
                        <option value="<?php echo htmlspecialchars($catId, ENT_QUOTES); ?>" <?php echo ($selectedCategoryId !== '' && $selectedCategoryId === $catId) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($catName); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="min-width: 180px;">
                <label style="display: block; 
                             font-size: 12px; 
                             font-weight: 700; 
                             text-transform: uppercase; 
                             letter-spacing: 0.5px; 
                             color: #757575; 
                             margin-bottom: 8px;">
                    Brand
                </label>
                <select id="brandFilter" style="width: 100%; 
                           padding: 12px 10px; 
                           border: 2px solid #e5e5e5; 
                           font-size: 14px; 
                           transition: all 0.3s ease; 
                           cursor: pointer;
                           box-sizing: border-box;" onfocus="this.style.borderColor='#ff0000'"
                    onblur="this.style.borderColor='#e5e5e5'">
                    <option value="">All Brands</option>
                    <?php foreach ($brands as $brand):
                        $brandId = (string) ($brand['BrandID'] ?? '');
                        $brandName = $brand['Name'] ?? '';
                        ?>
                        <option value="<?php echo htmlspecialchars($brandId, ENT_QUOTES); ?>" <?php echo ($selectedBrandId !== '' && $selectedBrandId === $brandId) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brandName); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="min-width: 180px;">
                <label style="display: block; 
                             font-size: 12px; 
                             font-weight: 700; 
                             text-transform: uppercase; 
                             letter-spacing: 0.5px; 
                             color: #757575; 
                             margin-bottom: 8px;">
                    Sort By
                </label>
                <select id="sortFilter" style="width: 100%; 
                           padding: 12px 10px; 
                           border: 2px solid #e5e5e5; 
                           font-size: 14px; 
                           transition: all 0.3s ease; 
                           cursor: pointer;
                           box-sizing: border-box;" onfocus="this.style.borderColor='#ff0000'"
                    onblur="this.style.borderColor='#e5e5e5'">
                    <option value="newest" <?php echo $sortBy === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="price_low" <?php echo $sortBy === 'price_low' ? 'selected' : ''; ?>>Price: Low to High
                    </option>
                    <option value="price_high" <?php echo $sortBy === 'price_high' ? 'selected' : ''; ?>>Price: High to
                        Low</option>
                    <option value="name_asc" <?php echo $sortBy === 'name_asc' ? 'selected' : ''; ?>>Name: A-Z</option>
                    <option value="name_desc" <?php echo $sortBy === 'name_desc' ? 'selected' : ''; ?>>Name: Z-A</option>
                </select>
            </div>

        </div>
    </div>

    <!-- Card View -->
    <div id="cardView">
        <?php if (empty($products)): ?>
            <div style="background: #ffffff; 
                        border: 2px solid #e5e5e5; 
                        padding: 80px 40px; 
                        text-align: center;">
                <i class="fas fa-box-open" style="font-size: 64px; color: #e5e5e5; margin-bottom: 20px;"></i>
                <h3 style="font-size: 24px; 
                           font-weight: 700; 
                           color: #000000; 
                           margin-bottom: 12px;">
                    No Products Found
                </h3>
                <p style="font-size: 14px; color: #757575;">
                    We couldn't find any products matching your criteria. Try adjusting your filters.
                </p>
            </div>
        <?php else: ?>
            <div id="cardViewGrid" style="display: grid; 
                        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
                        gap: 25px;">
                <?php foreach ($products as $index => $product):
                    $minPrice = $product['MinPrice'] ?? 0;
                    $maxPrice = $product['MaxPrice'] ?? 0;
                    $productId = $product['ProductID'] ?? $product['product_id'] ?? 0;
                    $productName = $product['Name'] ?? $product['name'] ?? 'Product';
                    $brandName = $product['BrandName'] ?? $product['brand_name'] ?? '';
                    $categoryName = $product['CategoryName'] ?? $product['category_name'] ?? '';
                    $animationDelay = min($index * 0.05, 0.5); // Cap at 0.5s for performance
                    ?>
                    <a href="/Axis/product/detail?product_id=<?php echo $productId; ?>" class="product-card animate-fade-in"
                        data-product-id="<?php echo (int) $productId; ?>"
                        data-name="<?php echo htmlspecialchars($productName, ENT_QUOTES); ?>"
                        data-brand="<?php echo htmlspecialchars($brandName, ENT_QUOTES); ?>"
                        data-category="<?php echo htmlspecialchars($categoryName, ENT_QUOTES); ?>"
                        data-min-price="<?php echo htmlspecialchars((string) $minPrice, ENT_QUOTES); ?>"
                        data-max-price="<?php echo htmlspecialchars((string) $maxPrice, ENT_QUOTES); ?>"
                        style="text-decoration: none; color: inherit; display: block; animation-delay: <?= $animationDelay ?>s; opacity: 0;">
                        <div class="product-card-image">
                            <?php
                            $primaryImageId = $product['PrimaryImageID'] ?? null;
                            $imageUrl = $primaryImageId ? "/Axis/product/image?id={$primaryImageId}" : "/Axis/assets/images/Axis_Default_Img.png";
                            ?>
                            <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                                alt="<?php echo htmlspecialchars($productName); ?>"
                                style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div class="product-card-content">
                            <?php if ($brandName): ?>
                                <div class="product-card-brand"><?php echo htmlspecialchars($brandName); ?></div>
                            <?php endif; ?>
                            <div class="product-card-name"><?php echo htmlspecialchars($productName); ?></div>
                            <?php if ($categoryName): ?>
                                <div class="product-card-category"><?php echo htmlspecialchars($categoryName); ?></div>
                            <?php endif; ?>
                            <div class="product-card-price">
                                <?php if ($minPrice == $maxPrice): ?>
                                    RM <?php echo number_format($minPrice, 2); ?>
                                <?php else: ?>
                                    RM <?php echo number_format($minPrice, 2); ?>
                                    <span class="product-card-price-range">- RM <?php echo number_format($maxPrice, 2); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Table View -->
    <div id="tableView" style="display: none;">
        <?php if (empty($products)): ?>
            <div style="background: #ffffff; 
                        border: 2px solid #e5e5e5; 
                        padding: 80px 40px; 
                        text-align: center;">
                <i class="fas fa-box-open" style="font-size: 64px; color: #e5e5e5; margin-bottom: 20px;"></i>
                <h3 style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 12px;">
                    No Products Found
                </h3>
                <p style="font-size: 14px; color: #757575;">
                    We couldn't find any products matching your criteria. Try adjusting your filters.
                </p>
            </div>
        <?php else: ?>
            <div style="background: #ffffff; border: 2px solid #e5e5e5; overflow: hidden;">
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th style="text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        <?php foreach ($products as $index => $product):
                            $minPrice = $product['MinPrice'] ?? 0;
                            $maxPrice = $product['MaxPrice'] ?? 0;
                            $productId = $product['ProductID'] ?? $product['product_id'] ?? 0;
                            $productName = $product['Name'] ?? $product['name'] ?? 'Product';
                            $brandName = $product['BrandName'] ?? $product['brand_name'] ?? '';
                            $categoryName = $product['CategoryName'] ?? $product['category_name'] ?? '';
                            $animationDelay = min($index * 0.05, 0.5);
                            ?>
                            <tr class="product-row animate-fade-in" data-product-id="<?php echo (int) $productId; ?>"
                                data-name="<?php echo htmlspecialchars($productName, ENT_QUOTES); ?>"
                                data-brand="<?php echo htmlspecialchars($brandName, ENT_QUOTES); ?>"
                                data-category="<?php echo htmlspecialchars($categoryName, ENT_QUOTES); ?>"
                                data-min-price="<?php echo htmlspecialchars((string) $minPrice, ENT_QUOTES); ?>"
                                data-max-price="<?php echo htmlspecialchars((string) $maxPrice, ENT_QUOTES); ?>"
                                style="animation-delay: <?= $animationDelay ?>s; opacity: 0;">
                                <td>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <div style="width: 60px; 
                                                height: 60px; 
                                                background: #f5f5f5; 
                                                border: 2px solid #e5e5e5; 
                                                display: flex; 
                                                align-items: center; 
                                                justify-content: center;">
                                            <?php
                                            $primaryImageId = $product['PrimaryImageID'] ?? null;
                                            $imageUrl = $primaryImageId ? "/Axis/product/image?id={$primaryImageId}" : "/Axis/assets/images/Axis_Default_Img.png";
                                            ?>
                                            <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                                                alt="<?php echo htmlspecialchars($productName); ?>"
                                                style="width: 100%; height: 100%; object-fit: cover;">
                                        </div>
                                        <div>
                                            <div style="font-size: 14px; 
                                                    font-weight: 700; 
                                                    color: #000000; 
                                                    margin-bottom: 4px;">
                                                <?php echo htmlspecialchars($productName); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color: #ff0000; font-weight: 600;">
                                    <?php echo htmlspecialchars($brandName ?: '-'); ?>
                                </td>
                                <td style="color: #757575;">
                                    <?php echo htmlspecialchars($categoryName ?: '-'); ?>
                                </td>
                                <td style="font-weight: 700; color: #000000;">
                                    <?php if ($minPrice == $maxPrice): ?>
                                        RM <?php echo number_format($minPrice, 2); ?>
                                    <?php else: ?>
                                        RM <?php echo number_format($minPrice, 2); ?> - <?php echo number_format($maxPrice, 2); ?>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <a href="/Axis/product/detail?product_id=<?php echo $productId; ?>" style="background: #fff5f0; 
                                          border: none; 
                                          color: #ff0000; 
                                          padding: 10px 20px; 
                                          border-radius: 0; 
                                          cursor: pointer; 
                                          font-size: 13px;
                                          font-weight: 700;
                                          text-transform: uppercase;
                                          letter-spacing: 0.5px;
                                          text-decoration: none;
                                          display: inline-block;
                                          transition: all 0.2s ease;"
                                        onmouseover="this.style.background='#ff0000'; this.style.color='#ffffff'"
                                        onmouseout="this.style.background='#fff5f0'; this.style.color='#ff0000'">
                                        <i class="fas fa-shopping-cart" style="margin-right: 6px;"></i> Buy
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <div id="paginationWrapper">
        <?php if ($totalProducts > 0): ?>
            <div id="paginationBar" style="display: flex; 
                    justify-content: space-between; 
                    align-items: center; 
                    margin-top: 30px;
                    flex-wrap: wrap;
                    gap: 20px;">
                <div id="paginationInfoText" style="font-size: 14px; color: #757575;">
                    Showing <strong style="color: #000000;"><?php echo $startItem; ?>-<?php echo $endItem; ?></strong> of
                    <strong style="color: #000000;"><?php echo $totalProducts; ?></strong> products
                </div>
                <div id="paginationButtons" style="display: flex; gap: 8px;">
                    <?php // Start button (hidden on first page)
                        if ($currentPage > 1): ?>
                        <a href="?page=1" class="pagination-btn" data-page="1">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($currentPage > 1): ?>
                        <a href="?page=<?php echo $currentPage - 1; ?>" class="pagination-btn"
                            data-page="<?php echo $currentPage - 1; ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php else: ?>
                        <span class="pagination-btn disabled">
                            <i class="fas fa-chevron-left"></i>
                        </span>
                    <?php endif; ?>

                    <?php
                    // Show page numbers
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);

                    if ($startPage > 1): ?>
                        <a href="?page=1" class="pagination-btn" data-page="1">1</a>
                        <?php if ($startPage > 2): ?>
                            <span class="pagination-btn disabled">...</span>
                        <?php endif; ?>
                    <?php endif;

                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <a href="?page=<?php echo $i; ?>"
                            class="pagination-btn <?php echo $i == $currentPage ? 'active' : ''; ?>"
                            data-page="<?php echo $i; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor;

                    if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <span class="pagination-btn disabled">...</span>
                        <?php endif; ?>
                        <a href="?page=<?php echo $totalPages; ?>" class="pagination-btn"
                            data-page="<?php echo $totalPages; ?>"><?php echo $totalPages; ?></a>
                    <?php endif; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="?page=<?php echo $currentPage + 1; ?>" class="pagination-btn"
                            data-page="<?php echo $currentPage + 1; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="pagination-btn disabled">
                            <i class="fas fa-chevron-right"></i>
                        </span>
                    <?php endif; ?>
                    <?php // End button (hidden on last page)
                        if ($currentPage < $totalPages): ?>
                        <a href="?page=<?php echo $totalPages; ?>" class="pagination-btn"
                            data-page="<?php echo $totalPages; ?>">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>


<script>
    function compareProducts($a, $b, sortValue) {
        var aId = parseInt($a.data('product-id')) || 0;
        var bId = parseInt($b.data('product-id')) || 0;

        var aMin = parseFloat($a.data('min-price')) || 0;
        var bMin = parseFloat($b.data('min-price')) || 0;

        var aName = ($a.data('name') || '').toString().toLowerCase();
        var bName = ($b.data('name') || '').toString().toLowerCase();

        switch (sortValue) {
            case 'price_low':
                return aMin - bMin;
            case 'price_high':
                return bMin - aMin;
            case 'name_asc':
                if (aName < bName) return -1;
                if (aName > bName) return 1;
                return 0;
            case 'name_desc':
                if (aName < bName) return 1;
                if (aName > bName) return -1;
                return 0;
            case 'newest':
            default:
                // Assume higher ProductID means newer
                return bId - aId;
        }
    }

    function sortProducts(sortValue) {
        // Card view sorting
        var $cardContainer = $('#cardViewGrid');
        if ($cardContainer.length) {
            var $cards = $cardContainer.find('.product-card');
            if ($cards.length) {
                var sortedCards = $cards.get().sort(function (a, b) {
                    return compareProducts($(a), $(b), sortValue);
                });
                $cardContainer.empty().append(sortedCards);
            }
        }

        // Table view sorting
        var $tableBody = $('#productsTableBody');
        if ($tableBody.length) {
            var $rows = $tableBody.find('.product-row');
            if ($rows.length) {
                var sortedRows = $rows.get().sort(function (a, b) {
                    return compareProducts($(a), $(b), sortValue);
                });
                $tableBody.empty().append(sortedRows);
            }
        }
    }

    // View toggle functionality using jQuery
    let currentView = localStorage.getItem('productView') || 'card';

    function setView(view, save = true) {
        currentView = view;

        // Save preference
        if (save) {
            localStorage.setItem('productView', view);
        }

        // Toggle views
        $('#cardView').toggle(view === 'card');
        $('#tableView').toggle(view === 'table');

        // Toggle button states
        $('#cardViewBtn').toggleClass('active', view === 'card');
        $('#tableViewBtn').toggleClass('active', view === 'table');
    }

    // Initialize on DOM ready
    $(function () {
        // Initial view
        setView(currentView, false);

        // Bind view toggle buttons
        $('#cardViewBtn').on('click', function () {
            setView('card');
        });

        $('#tableViewBtn').on('click', function () {
            setView('table');
        });

        // Frontend-only sorting when user changes sort dropdown
        $('#sortFilter').on('change', function () {
            var sortValue = $(this).val();
            sortProducts(sortValue);
        });

        // AJAX filtering (Category/Brand/Search)
        // - First page render is server-side
        // - Subsequent filter changes/pagination/search are AJAX

        function escapeHtml(str) {
            return String(str || '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function readFiltersFromUI() {
            var categoryId = ($('#categoryFilter').val() || '').toString().trim();
            var brandId = ($('#brandFilter').val() || '').toString().trim();
            var keyword = ($('#searchInput').val() || '').toString().trim();

            var filters = {};

            if (categoryId !== '') {
                filters.category_id = parseInt(categoryId, 10);
            }

            if (brandId !== '') {
                filters.brand_id = parseInt(brandId, 10);
            }

            // Include keyword only when not empty
            if (keyword !== '') {
                filters.keyword = keyword;
            }

            return filters;
        }

        function renderEmptyState() {
            var emptyHtml = '' +
                '<div style="background: #ffffff; border: 2px solid #e5e5e5; padding: 80px 40px; text-align: center;">' +
                '  <i class="fas fa-box-open" style="font-size: 64px; color: #e5e5e5; margin-bottom: 20px;"></i>' +
                '  <h3 style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 12px;">No Products Found</h3>' +
                '  <p style="font-size: 14px; color: #757575;">We couldn\'t find any products matching your criteria. Try adjusting your filters.</p>' +
                '</div>';

            $('#cardView').html(emptyHtml);
            $('#tableView').html(emptyHtml);
        }

        function renderCardView(products) {
            if (!products || products.length === 0) {
                return renderEmptyState();
            }

            var gridHtml = '<div id="cardViewGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px;">';

            products.forEach(function (p) {
                var productId = p.ProductID || p.product_id || 0;
                var name = p.Name || p.name || 'Product';
                var brandName = p.BrandName || p.brand_name || '';
                var categoryName = p.CategoryName || p.category_name || '';
                var minPrice = (p.MinPrice != null) ? parseFloat(p.MinPrice) : 0;
                var maxPrice = (p.MaxPrice != null) ? parseFloat(p.MaxPrice) : 0;

                var priceHtml = '';
                if (minPrice === maxPrice) {
                    priceHtml = 'RM ' + (isNaN(minPrice) ? '0.00' : minPrice.toFixed(2));
                } else {
                    priceHtml = 'RM ' + (isNaN(minPrice) ? '0.00' : minPrice.toFixed(2)) +
                        ' <span class="product-card-price-range">- RM ' + (isNaN(maxPrice) ? '0.00' : maxPrice.toFixed(2)) + '</span>';
                }

                var primaryImageId = p.PrimaryImageID || null;
                var imageUrl = primaryImageId ? '/Axis/product/image?id=' + primaryImageId : '/Axis/assets/images/Axis_Default_Img.png';

                gridHtml += '' +
                    '<a href="/Axis/product/detail?product_id=' + encodeURIComponent(productId) + '" class="product-card" ' +
                    '   data-product-id="' + escapeHtml(productId) + '" ' +
                    '   data-name="' + escapeHtml(name) + '" ' +
                    '   data-brand="' + escapeHtml(brandName) + '" ' +
                    '   data-category="' + escapeHtml(categoryName) + '" ' +
                    '   data-min-price="' + escapeHtml(minPrice) + '" ' +
                    '   data-max-price="' + escapeHtml(maxPrice) + '" ' +
                    '   style="text-decoration: none; color: inherit; display: block;">' +
                    '  <div class="product-card-image">' +
                    '    <img src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(name) + '" style="width: 100%; height: 100%; object-fit: cover;">' +
                    '  </div>' +
                    '  <div class="product-card-content">' +
                    (brandName ? '    <div class="product-card-brand">' + escapeHtml(brandName) + '</div>' : '') +
                    '    <div class="product-card-name">' + escapeHtml(name) + '</div>' +
                    (categoryName ? '    <div class="product-card-category">' + escapeHtml(categoryName) + '</div>' : '') +
                    '    <div class="product-card-price">' + priceHtml + '</div>' +
                    '  </div>' +
                    '</a>';
            });

            gridHtml += '</div>';

            $('#cardView').html(gridHtml);
        }

        function renderTableView(products) {
            if (!products || products.length === 0) {
                return; // empty state already rendered by renderCardView
            }

            var tableHtml = '' +
                '<div style="background: #ffffff; border: 2px solid #e5e5e5; overflow: hidden;">' +
                '  <table class="products-table">' +
                '    <thead>' +
                '      <tr>' +
                '        <th>Product</th>' +
                '        <th>Brand</th>' +
                '        <th>Category</th>' +
                '        <th>Price</th>' +
                '        <th style="text-align: center;">Action</th>' +
                '      </tr>' +
                '    </thead>' +
                '    <tbody id="productsTableBody">';

            products.forEach(function (p) {
                var productId = p.ProductID || p.product_id || 0;
                var name = p.Name || p.name || 'Product';
                var brandName = p.BrandName || p.brand_name || '';
                var categoryName = p.CategoryName || p.category_name || '';
                var minPrice = (p.MinPrice != null) ? parseFloat(p.MinPrice) : 0;
                var maxPrice = (p.MaxPrice != null) ? parseFloat(p.MaxPrice) : 0;

                var priceText = '';
                if (minPrice === maxPrice) {
                    priceText = 'RM ' + (isNaN(minPrice) ? '0.00' : minPrice.toFixed(2));
                } else {
                    priceText = 'RM ' + (isNaN(minPrice) ? '0.00' : minPrice.toFixed(2)) + ' - ' + (isNaN(maxPrice) ? '0.00' : maxPrice.toFixed(2));
                }

                var primaryImageId = p.PrimaryImageID || null;
                var imageUrl = primaryImageId ? '/Axis/product/image?id=' + primaryImageId : '/Axis/assets/images/Axis_Default_Img.png';

                tableHtml += '' +
                    '<tr class="product-row" ' +
                    '    data-product-id="' + escapeHtml(productId) + '" ' +
                    '    data-name="' + escapeHtml(name) + '" ' +
                    '    data-brand="' + escapeHtml(brandName) + '" ' +
                    '    data-category="' + escapeHtml(categoryName) + '" ' +
                    '    data-min-price="' + escapeHtml(minPrice) + '" ' +
                    '    data-max-price="' + escapeHtml(maxPrice) + '">' +
                    '  <td>' +
                    '    <div style="display: flex; align-items: center; gap: 15px;">' +
                    '      <div style="width: 60px; height: 60px; border: 2px solid #e5e5e5; overflow: hidden;">' +
                    '        <img src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(name) + '" style="width: 100%; height: 100%; object-fit: cover;">' +
                    '      </div>' +
                    '      <div>' +
                    '        <div style="font-size: 14px; font-weight: 700; color: #000000; margin-bottom: 4px;">' + escapeHtml(name) + '</div>' +
                    '      </div>' +
                    '    </div>' +
                    '  </td>' +
                    '  <td style="color: #ff0000; font-weight: 600;">' + escapeHtml(brandName || '-') + '</td>' +
                    '  <td style="color: #757575;">' + escapeHtml(categoryName || '-') + '</td>' +
                    '  <td style="font-weight: 700; color: #000000;">' + escapeHtml(priceText) + '</td>' +
                    '  <td style="text-align: center;">' +
                    '    <a href="/Axis/product/detail?product_id=' + encodeURIComponent(productId) + '" style="background: #fff5f0; border: none; color: #ff0000; padding: 10px 20px; border-radius: 0; cursor: pointer; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; text-decoration: none; display: inline-block; transition: all 0.2s ease;"' +
                    '      onmouseover="this.style.background=\'#ff0000\'; this.style.color=\'#ffffff\'"' +
                    '      onmouseout="this.style.background=\'#fff5f0\'; this.style.color=\'#ff0000\'">' +
                    '      <i class="fas fa-eye" style="margin-right: 6px;"></i> View' +
                    '    </a>' +
                    '  </td>' +
                    '</tr>';
            });

            tableHtml += '' +
                '    </tbody>' +
                '  </table>' +
                '</div>';

            $('#tableView').html(tableHtml);
        }

        function renderPagination(pagination) {
            // If server returns no pagination object, hide
            if (!pagination || typeof pagination !== 'object') {
                $('#paginationWrapper').empty();
                return;
            }

            var total = parseInt(pagination.total || 0, 10);
            var page = parseInt(pagination.page || 1, 10);
            var perPage = parseInt(pagination.per_page || <?php echo (int) $perPage; ?>, 10);
            var totalPages = parseInt(pagination.total_pages || 0, 10);

            if (!total || total <= 0 || !totalPages || totalPages <= 0) {
                $('#paginationWrapper').empty();
                return;
            }

            var startItem = ((page - 1) * perPage) + 1;
            var endItem = Math.min(page * perPage, total);

            var infoHtml = 'Showing <strong style="color: #000000;">' + startItem + '-' + endItem + '</strong> of <strong style="color: #000000;">' + total + '</strong> products';

            // Build buttons with Start/End buttons like profile-orders.js
            var btnHtml = '';

            // Start button (hidden on first page)
            if (page > 1) {
                btnHtml += '<a href="#" class="pagination-btn" data-page="1"><i class="fas fa-angle-double-left"></i></a>';
            }

            // Prev
            if (page > 1) {
                btnHtml += '<a href="#" class="pagination-btn" data-page="' + (page - 1) + '"><i class="fas fa-chevron-left"></i></a>';
            } else {
                btnHtml += '<span class="pagination-btn disabled"><i class="fas fa-chevron-left"></i></span>';
            }

            var startPage = Math.max(1, page - 2);
            var endPage = Math.min(totalPages, page + 2);

            if (startPage > 1) {
                btnHtml += '<a href="#" class="pagination-btn" data-page="1">1</a>';
                if (startPage > 2) {
                    btnHtml += '<span class="pagination-btn disabled">...</span>';
                }
            }

            for (var i = startPage; i <= endPage; i++) {
                var activeClass = (i === page) ? ' active' : '';
                btnHtml += '<a href="#" class="pagination-btn' + activeClass + '" data-page="' + i + '">' + i + '</a>';
            }

            if (endPage < totalPages) {
                if (endPage < totalPages - 1) {
                    btnHtml += '<span class="pagination-btn disabled">...</span>';
                }
                btnHtml += '<a href="#" class="pagination-btn" data-page="' + totalPages + '">' + totalPages + '</a>';
            }

            // Next
            if (page < totalPages) {
                btnHtml += '<a href="#" class="pagination-btn" data-page="' + (page + 1) + '"><i class="fas fa-chevron-right"></i></a>';
            } else {
                btnHtml += '<span class="pagination-btn disabled"><i class="fas fa-chevron-right"></i></span>';
            }

            // End button (hidden on last page)
            if (page < totalPages) {
                btnHtml += '<a href="#" class="pagination-btn" data-page="' + totalPages + '"><i class="fas fa-angle-double-right"></i></a>';
            }

            var barHtml = '' +
                '<div id="paginationBar" style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px; flex-wrap: wrap; gap: 20px;">' +
                '  <div id="paginationInfoText" style="font-size: 14px; color: #757575;">' + infoHtml + '</div>' +
                '  <div id="paginationButtons" style="display: flex; gap: 8px;">' + btnHtml + '</div>' +
                '</div>';

            $('#paginationWrapper').html(barHtml);
        }

        function scrollToTop() {
            // Smooth scroll to top when changing pages
            $('html, body').animate({ scrollTop: 0 }, 100);
        }

        function fetchProducts(page, shouldScrollTop) {
            var perPage = <?php echo (int) $perPage; ?>;
            var filters = readFiltersFromUI();

            var payload = {
                filters: filters,
                page: page || 1,
                per_page: perPage
            };

            // NOTE: Your API expects JSON.
            $.ajax({
                url: '/Axis/product/api/list',
                method: 'POST',
                contentType: 'application/json;',
                dataType: 'json',
                data: JSON.stringify(payload),
                success: function (res) {
                    if (!res || res.success !== true) {
                        renderEmptyState();
                        $('#paginationWrapper').empty();
                        return;
                    }

                    var products = res.data || [];
                    if (shouldScrollTop) {
                        scrollToTop();
                    }
                    renderCardView(products);
                    renderTableView(products);
                    renderPagination(res.pagination || null);

                    // Apply the currently selected sort after re-render
                    sortProducts($('#sortFilter').val() || 'newest');


                },
                error: function () {
                    renderEmptyState();
                    $('#paginationWrapper').empty();
                }
            });
        }

        // Trigger AJAX fetch whenever filters change
        $('#categoryFilter').on('change', function () {
            fetchProducts(1, false);
        });

        $('#brandFilter').on('change', function () {
            fetchProducts(1, false);
        });

        // Debounced search (AJAX). Triggers fetch with current Category/Brand filters.
        var searchDebounceTimer = null;

        $('#searchInput').on('input', function () {
            if (searchDebounceTimer) {
                clearTimeout(searchDebounceTimer);
            }
            searchDebounceTimer = setTimeout(function () {
                fetchProducts(1, false);
            }, 400);
        });

        // Press Enter to search immediately
        $('#searchInput').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (searchDebounceTimer) {
                    clearTimeout(searchDebounceTimer);
                }
                fetchProducts(1, false);
            }
        });

        // Pagination clicks (works for both server-rendered and AJAX-rendered pagination)
        $(document).on('click', '.pagination-btn[data-page]', function (e) {
            e.preventDefault();
            var targetPage = parseInt($(this).data('page'), 10) || 1;
            fetchProducts(targetPage, true);
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>