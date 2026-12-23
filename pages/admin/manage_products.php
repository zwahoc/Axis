<?php
require_once __DIR__ . '/../../config/config.php';

// Set page variables
$current_page = 'products';
$page_title = 'Product Management';
$page_icon = 'fas fa-box';

// Include header
include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content" style="padding: 100px 40px 40px 40px; min-height: 100vh;">

    <!-- Page Header with Actions -->
    <div style="display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 30px;">
        <div>
            <h2 style="margin: 0 0 10px 0;
                       font-size: 28px;
                       font-weight: 800;
                       color: #000000;">
                Manage Products
            </h2>
            <p style="margin: 0;
                      color: #757575;
                      font-size: 14px;">
                View and manage all products and their variants
            </p>
        </div>

        <!-- Add Product Button -->
        <button onclick="openNewProductModal()" style="background: linear-gradient(135deg, #ff6b00 0%, #ff8534 100%);
                       color: #ffffff;
                       border: none;
                       padding: 14px 28px;
                       font-size: 15px;
                       font-weight: 700;
                       cursor: pointer;
                       transition: all 0.3s ease;
                       border-radius: 8px;
                       box-shadow: 0 4px 12px rgba(255, 107, 0, 0.25);
                       display: flex;
                       align-items: center;
                       gap: 10px;
                       white-space: nowrap;"
            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(255, 107, 0, 0.35)'"
            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(255, 107, 0, 0.25)'">
            <i class="fas fa-plus"></i>
            Add Product
        </button>
    </div>

    <!-- Filter Bar -->
    <div style="background: #ffffff;
                border: 2px solid #e5e5e5;
                padding: 16px 20px;
                margin-bottom: 20px;
                display: flex;
                align-items: center;
                gap: 12px;
                flex-wrap: nowrap;">

        <!-- Search Input with Icon -->
        <div style="flex: 1; position: relative; min-width: 200px;">
            <i class="fas fa-search"
                style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #9e9e9e; font-size: 14px;"></i>
            <input type="text" id="searchInput" placeholder="Search by name or description..." style="width: 100%;
                          padding: 10px 16px 10px 42px;
                          border: 2px solid #e5e5e5;
                          font-size: 14px;
                          transition: all 0.2s ease;
                          border-radius: 6px;
                          background: #fafafa;
                          box-sizing: border-box;"
                onfocus="this.style.borderColor='#ff6b00'; this.style.background='#ffffff'"
                onblur="this.style.borderColor='#e5e5e5'; this.style.background='#fafafa'">
        </div>

        <!-- Brand Filter -->
        <div style="position: relative; flex-shrink: 0;">
            <select id="brandFilter" style="padding: 10px 32px 10px 12px;
                           border: 2px solid #e5e5e5;
                           font-size: 13px;
                           cursor: pointer;
                           background: #ffffff;
                           border-radius: 6px;
                           font-weight: 500;
                           width: 140px;
                           transition: all 0.2s ease;
                           appearance: none;
                           -webkit-appearance: none;
                           -moz-appearance: none;" onfocus="this.style.borderColor='#ff6b00'"
                onblur="this.style.borderColor='#e5e5e5'">
                <option value="">All Brands</option>
            </select>
            <i class="fas fa-chevron-down"
                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #9e9e9e; font-size: 10px; pointer-events: none;"></i>
        </div>

        <!-- Category Filter -->
        <div style="position: relative; flex-shrink: 0;">
            <select id="categoryFilter" style="padding: 10px 32px 10px 12px;
                           border: 2px solid #e5e5e5;
                           font-size: 13px;
                           cursor: pointer;
                           background: #ffffff;
                           border-radius: 6px;
                           font-weight: 500;
                           width: 150px;
                           transition: all 0.2s ease;
                           appearance: none;
                           -webkit-appearance: none;
                           -moz-appearance: none;" onfocus="this.style.borderColor='#ff6b00'"
                onblur="this.style.borderColor='#e5e5e5'">
                <option value="">All Categories</option>
            </select>
            <i class="fas fa-chevron-down"
                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #9e9e9e; font-size: 10px; pointer-events: none;"></i>
        </div>

        <!-- Deleted Status Filter -->
        <div style="position: relative; flex-shrink: 0;">
            <select id="deletedFilter" style="padding: 10px 32px 10px 12px;
                           border: 2px solid #e5e5e5;
                           font-size: 13px;
                           cursor: pointer;
                           background: #ffffff;
                           border-radius: 6px;
                           font-weight: 500;
                           width: 140px;
                           transition: all 0.2s ease;
                           appearance: none;
                           -webkit-appearance: none;
                           -moz-appearance: none;" onfocus="this.style.borderColor='#ff6b00'"
                onblur="this.style.borderColor='#e5e5e5'">
                <option value="0">Active Only</option>
                <option value="1">Deleted Only</option>
                <option value="all" selected>All Products</option>
            </select>
            <i class="fas fa-chevron-down"
                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #9e9e9e; font-size: 10px; pointer-events: none;"></i>
        </div>

        <!-- Clear Filters Button -->
        <button onclick="clearFilters()" style="background: transparent;
                       color: #757575;
                       border: 2px solid #e5e5e5;
                       padding: 9px 14px;
                       font-size: 13px;
                       font-weight: 500;
                       cursor: pointer;
                       transition: all 0.2s ease;
                       border-radius: 6px;
                       display: flex;
                       align-items: center;
                       gap: 6px;
                       white-space: nowrap;
                       flex-shrink: 0;" onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
            onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#757575'" title="Clear all filters">
            <i class="fas fa-times"></i>
            Clear
        </button>

        <!-- Results count -->
        <div id="filterResultsCount" style="font-size: 12px; color: #9e9e9e; white-space: nowrap; flex-shrink: 0;">
        </div>
    </div>

    <!-- Products Table -->
    <div style="background: #ffffff;
                border: 2px solid #e5e5e5;
                overflow-x: auto;">
        <table style="width: 100%;
                     border-collapse: collapse;
                     table-layout: fixed;">
            <colgroup>
                <col style="width: 28%;">
                <col style="width: 12%;">
                <col style="width: 14%;">
                <col style="width: 15%;">
                <col style="width: 8%;">
                <col style="width: 10%;">
                <col style="width: 13%;">
            </colgroup>
            <thead style="background: #f5f5f5;">
                <tr>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Product
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Brand
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Category
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Price Range
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: center;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        SKUs
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: center;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Stock
                    </th>
                    <th style="padding: 15px 20px;
                              text-align: left;
                              font-size: 11px;
                              font-weight: 700;
                              text-transform: uppercase;
                              letter-spacing: 0.5px;
                              color: #000000;
                              border-bottom: 2px solid #e5e5e5;">
                        Status
                    </th>
                </tr>
            </thead>
            <tbody id="productsTableBody">
                <tr>
                    <td colspan="7" style="padding: 40px; text-align: center; color: #757575;">
                        <i class="fas fa-spinner fa-spin" style="font-size: 24px;"></i>
                        <p style="margin-top: 10px;">Loading products...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="paginationContainer" style="display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: 30px;">
        <div id="paginationInfo" style="font-size: 14px; color: #757575;">
            Loading...
        </div>
        <div id="paginationButtons" style="display: flex; gap: 8px;">
        </div>
    </div>

</div>

<!-- Include Modals -->
<?php include __DIR__ . '/modals/view_product_modal.php'; ?>
<?php include __DIR__ . '/modals/edit_product_modal.php'; ?>
<?php include __DIR__ . '/modals/new_product_modal.php'; ?>

<!-- Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>
<script src="/Axis/assets/js/alert-modal.js"></script>

<script>
    // Current state
    let currentPage = 1;
    let currentSearch = '';
    let currentBrand = '';
    let currentCategory = '';
    let currentDeleted = 'all';
    let brandsData = [];
    let categoriesData = [];

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function () {
        loadFilterData();
        loadProducts();
        setupDynamicFilters();
    });

    // Load brands and categories for filters
    function loadFilterData() {
        // Load brands
        fetch('/Axis/product/api/brands')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    brandsData = data.payload.brands || [];
                    const brandSelect = document.getElementById('brandFilter');
                    brandSelect.innerHTML = '<option value="">All Brands</option>';
                    brandsData.forEach(brand => {
                        brandSelect.innerHTML += `<option value="${brand.BrandID}">${escapeHtml(brand.Name)}</option>`;
                    });
                }
            })
            .catch(error => console.error('Error loading brands:', error));

        // Load categories
        fetch('/Axis/product/api/categories')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    categoriesData = data.payload.categories || [];
                    const categorySelect = document.getElementById('categoryFilter');
                    categorySelect.innerHTML = '<option value="">All Categories</option>';
                    categoriesData.forEach(cat => {
                        categorySelect.innerHTML += `<option value="${cat.CategoryID}">${escapeHtml(cat.Name)}</option>`;
                    });
                }
            })
            .catch(error => console.error('Error loading categories:', error));
    }

    // Setup dynamic filtering
    function setupDynamicFilters() {
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function () {
                applyFilters();
            }, 500);
        });

        document.getElementById('brandFilter').addEventListener('change', applyFilters);
        document.getElementById('categoryFilter').addEventListener('change', applyFilters);
        document.getElementById('deletedFilter').addEventListener('change', applyFilters);
    }

    // Apply filters
    function applyFilters() {
        currentSearch = document.getElementById('searchInput').value.trim();
        currentBrand = document.getElementById('brandFilter').value;
        currentCategory = document.getElementById('categoryFilter').value;
        currentDeleted = document.getElementById('deletedFilter').value;
        currentPage = 1;
        loadProducts();
    }

    // Clear filters
    function clearFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('brandFilter').value = '';
        document.getElementById('categoryFilter').value = '';
        document.getElementById('deletedFilter').value = 'all';
        currentSearch = '';
        currentBrand = '';
        currentCategory = '';
        currentDeleted = 'all';
        currentPage = 1;
        loadProducts();
    }

    // Load products via AJAX
    function loadProducts(page = 1) {
        currentPage = page;

        const filters = {};
        if (currentSearch) filters.keyword = currentSearch;
        if (currentBrand && currentBrand !== '') filters.brand_id = parseInt(currentBrand);
        if (currentCategory && currentCategory !== '') filters.category_id = parseInt(currentCategory);
        filters.deleted = currentDeleted;

        showLoading();

        fetch('/Axis/admin/product/api/list', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                filters: filters,
                page: page,
                per_page: 10
            })
        })
            .then(response => response.json())
            .then(data => {
                // Add 400ms delay so user can see loading state
                setTimeout(() => {
                    if (data.success) {
                        renderProducts(data.data);
                        renderPagination(data.pagination);
                    } else {
                        showError(data.message || 'Failed to load products');
                    }
                }, 400);
            })
            .catch(error => {
                console.error('Error loading products:', error);
                showError('An error occurred while loading products');
            });
    }

    // Show loading state
    function showLoading() {
        document.getElementById('productsTableBody').innerHTML = `
        <tr>
            <td colspan="7" style="padding: 40px; text-align: center; color: #757575;">
                <i class="fas fa-spinner fa-spin" style="font-size: 24px;"></i>
                <p style="margin-top: 10px;">Loading products...</p>
            </td>
        </tr>
    `;
    }

    // Show error state
    function showError(message) {
        document.getElementById('productsTableBody').innerHTML = `
        <tr>
            <td colspan="7" style="padding: 40px; text-align: center; color: #c62828;">
                <i class="fas fa-exclamation-circle" style="font-size: 24px;"></i>
                <p style="margin-top: 10px;">${escapeHtml(message)}</p>
            </td>
        </tr>
    `;
    }

    // Render products table
    function renderProducts(products) {
        const tbody = document.getElementById('productsTableBody');

        if (!products || products.length === 0) {
            tbody.innerHTML = `
            <tr>
                <td colspan="7" style="padding: 40px; text-align: center; color: #757575;">
                    <i class="fas fa-box-open" style="font-size: 24px;"></i>
                    <p style="margin-top: 10px;">No products found</p>
                </td>
            </tr>
        `;
            document.getElementById('filterResultsCount').textContent = '0 products';
            return;
        }

        document.getElementById('filterResultsCount').textContent = products.length + ' product' + (products.length !== 1 ? 's' : '');

        tbody.innerHTML = products.map(product => {
            const minPrice = parseFloat(product.MinPrice || 0);
            const maxPrice = parseFloat(product.MaxPrice || 0);
            const priceRange = minPrice === maxPrice
                ? `RM ${minPrice.toFixed(2)}`
                : `RM ${minPrice.toFixed(2)} - ${maxPrice.toFixed(2)}`;

            const totalSkus = product.TotalSkus || 0;
            const totalStock = product.TotalStock || 0;
            const isDeleted = product.Deleted == 1;

            const statusBg = isDeleted ? 'background: #ffebee; color: #c62828;' : 'background: #e8f5e9; color: #2e7d32;';
            const statusText = isDeleted ? 'Deleted' : 'Active';

            const stockStyle = totalStock === 0
                ? 'color: #c62828; font-weight: 700;'
                : (totalStock < 10 ? 'color: #ef6c00; font-weight: 700;' : 'color: #000;');

            return `
            <tr style="border-bottom: 1px solid #e5e5e5; transition: background 0.2s ease; cursor: pointer;"
                onclick="openViewProductModal(${product.ProductID})"
                onmouseover="this.style.background='#fafafa'"
                onmouseout="this.style.background='#ffffff'">
                <td style="padding: 15px 20px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 45px; height: 45px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; border: 2px solid #e5e5e5; overflow: hidden;">
                            ${product.PrimaryImageID
                    ? `<img src="/Axis/product/image?id=${product.PrimaryImageID}" alt="${escapeHtml(product.Name)}" style="width: 100%; height: 100%; object-fit: cover;">`
                    : `<img src="/Axis/assets/images/Axis_Default_Img.png" alt="${escapeHtml(product.Name)}" style="width: 100%; height: 100%; object-fit: cover;">`
                }
                        </div>
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-weight: 700; color: #000000; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                ${escapeHtml(product.Name)}
                            </div>
                            <div style="font-size: 11px; color: #757575; margin-top: 2px;">
                                ID: #${product.ProductID}
                            </div>
                        </div>
                    </div>
                </td>
                <td style="padding: 15px 20px; color: #ff6b00; font-weight: 600; font-size: 13px;">
                    ${escapeHtml(product.BrandName || '-')}
                </td>
                <td style="padding: 15px 20px; color: #555; font-size: 13px;">
                    ${escapeHtml(product.CategoryName || '-')}
                </td>
                <td style="padding: 15px 20px; font-weight: 700; color: #000; font-size: 13px;">
                    ${priceRange}
                </td>
                <td style="padding: 15px 20px; text-align: center; font-size: 13px; color: #555;">
                    ${totalSkus}
                </td>
                <td style="padding: 15px 20px; text-align: center; font-size: 13px; ${stockStyle}">
                    ${totalStock}
                </td>
                <td style="padding: 15px 20px;">
                    <span style="display: inline-block; padding: 5px 12px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px; ${statusBg}">
                        ${statusText}
                    </span>
                </td>
            </tr>
        `;
        }).join('');
    }

    // Render pagination
    function renderPagination(pagination) {
        if (!pagination) return;

        const { page, per_page, total, total_pages } = pagination;
        const startItem = ((page - 1) * per_page) + 1;
        const endItem = Math.min(page * per_page, total);

        document.getElementById('paginationInfo').innerHTML = `
        Showing <strong>${startItem}-${endItem}</strong> of <strong>${total}</strong> products
    `;

        if (total_pages <= 1) {
            document.getElementById('paginationButtons').innerHTML = '';
            return;
        }

        let buttonsHtml = '';

        // First page button
        if (page > 1) {
            buttonsHtml += `<button onclick="loadProducts(1)" style="background: #fff; border: 2px solid #e5e5e5; padding: 8px 12px; cursor: pointer; border-radius: 4px;"><i class="fas fa-angle-double-left"></i></button>`;
        }

        // Previous
        if (page > 1) {
            buttonsHtml += `<button onclick="loadProducts(${page - 1})" style="background: #fff; border: 2px solid #e5e5e5; padding: 8px 12px; cursor: pointer; border-radius: 4px;"><i class="fas fa-chevron-left"></i></button>`;
        }

        // Page numbers
        const startPage = Math.max(1, page - 2);
        const endPage = Math.min(total_pages, page + 2);

        if (startPage > 1) {
            buttonsHtml += `<button onclick="loadProducts(1)" style="background: #fff; border: 2px solid #e5e5e5; padding: 8px 12px; cursor: pointer; border-radius: 4px;">1</button>`;
            if (startPage > 2) {
                buttonsHtml += `<span style="padding: 8px 4px; color: #757575;">...</span>`;
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === page;
            buttonsHtml += `<button onclick="loadProducts(${i})" style="background: ${isActive ? '#ff6b00' : '#fff'}; color: ${isActive ? '#fff' : '#000'}; border: 2px solid ${isActive ? '#ff6b00' : '#e5e5e5'}; padding: 8px 12px; cursor: pointer; border-radius: 4px; font-weight: ${isActive ? '700' : '500'};">${i}</button>`;
        }

        if (endPage < total_pages) {
            if (endPage < total_pages - 1) {
                buttonsHtml += `<span style="padding: 8px 4px; color: #757575;">...</span>`;
            }
            buttonsHtml += `<button onclick="loadProducts(${total_pages})" style="background: #fff; border: 2px solid #e5e5e5; padding: 8px 12px; cursor: pointer; border-radius: 4px;">${total_pages}</button>`;
        }

        // Next
        if (page < total_pages) {
            buttonsHtml += `<button onclick="loadProducts(${page + 1})" style="background: #fff; border: 2px solid #e5e5e5; padding: 8px 12px; cursor: pointer; border-radius: 4px;"><i class="fas fa-chevron-right"></i></button>`;
        }

        // Last page button
        if (page < total_pages) {
            buttonsHtml += `<button onclick="loadProducts(${total_pages})" style="background: #fff; border: 2px solid #e5e5e5; padding: 8px 12px; cursor: pointer; border-radius: 4px;"><i class="fas fa-angle-double-right"></i></button>`;
        }

        document.getElementById('paginationButtons').innerHTML = buttonsHtml;
    }

    // Escape HTML
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
</script>

</body>

</html>