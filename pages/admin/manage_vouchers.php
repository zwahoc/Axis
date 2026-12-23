<?php
require_once __DIR__ . '/../../config/config.php';

// Set page variables
$current_page = 'vouchers';
$page_title = 'Promo Management';
$page_icon = 'fas fa-ticket-alt';

include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<!-- Include Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<style>
    /* Usage History Styles */
    .usage-history-section {
        margin-top: 24px;
        padding-top: 24px;
        border-top: 2px solid #e5e5e5;
    }

    .usage-history-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
    }

    .usage-history-title {
        font-size: 16px;
        font-weight: 700;
        color: #000;
        margin: 0;
    }

    .usage-count-badge {
        background: #fff3e0;
        color: #ff6b00;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .usage-list {
        max-height: 200px;
        overflow-y: auto;
    }

    .usage-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 14px;
        background: #f9f9f9;
        border-radius: 8px;
        margin-bottom: 8px;
    }

    .usage-item:last-child {
        margin-bottom: 0;
    }

    .usage-user {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .usage-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, #ff6b00 0%, #ff8534 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 14px;
    }

    .usage-user-info {
        display: flex;
        flex-direction: column;
    }

    .usage-user-name {
        font-weight: 600;
        color: #000;
        font-size: 14px;
    }

    .usage-order-id {
        font-size: 12px;
        color: #757575;
    }

    .usage-details {
        text-align: right;
    }

    .usage-amount {
        font-weight: 600;
        color: #2e7d32;
        font-size: 14px;
    }

    .usage-date {
        font-size: 12px;
        color: #757575;
    }

    .usage-empty {
        text-align: center;
        padding: 20px;
        color: #999;
        font-size: 14px;
    }

    .usage-loading {
        text-align: center;
        padding: 20px;
        color: #757575;
    }

    /* Animations */
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }

        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }

    /* Promo Card Styles */
    .promo-cards-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
        gap: 24px;
    }

    .promo-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        border: 2px solid #e5e5e5;
        overflow: hidden;
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
    }

    .promo-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        border-color: #ff6b00;
    }

    .promo-card-header {
        background: linear-gradient(135deg, #ff6b00 0%, #ff8534 100%);
        padding: 20px;
        position: relative;
    }

    .promo-card-header.unavailable {
        background: linear-gradient(135deg, #9e9e9e 0%, #bdbdbd 100%);
    }

    .promo-code-badge {
        display: inline-block;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 16px;
        letter-spacing: 1px;
        border: 2px dashed rgba(255, 255, 255, 0.5);
    }

    .promo-discount-badge {
        position: absolute;
        top: 16px;
        right: 16px;
        background: white;
        color: #ff6b00;
        padding: 8px 14px;
        border-radius: 20px;
        font-weight: 800;
        font-size: 18px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    .promo-card-header.unavailable .promo-discount-badge {
        color: #757575;
    }

    .promo-card-body {
        padding: 20px;
    }

    .promo-name {
        font-size: 16px;
        font-weight: 700;
        color: #000;
        margin: 0 0 8px 0;
        line-height: 1.4;
    }

    .promo-desc {
        font-size: 14px;
        color: #757575;
        margin: 0 0 16px 0;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .promo-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #e5e5e5;
    }

    .promo-min-order {
        font-size: 13px;
        color: #757575;
    }

    .promo-min-order span {
        font-weight: 600;
        color: #000;
    }

    .promo-status-toggle {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .status-badge {
        padding: 6px 12px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-badge.available {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .status-badge.unavailable {
        background: #ffebee;
        color: #c62828;
    }

    .toggle-btn {
        background: none;
        border: none;
        cursor: pointer;
        font-size: 22px;
        padding: 4px;
        transition: transform 0.2s;
    }

    .toggle-btn:hover {
        transform: scale(1.2);
    }

    .toggle-btn.on {
        color: #2e7d32;
    }

    .toggle-btn.off {
        color: #999;
    }

    /* Loading & Empty States */
    .promo-loading,
    .promo-empty {
        text-align: center;
        padding: 60px 20px;
        color: #757575;
        grid-column: 1 / -1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 300px;
    }

    .promo-loading i,
    .promo-empty i {
        font-size: 48px;
        margin-bottom: 16px;
        color: #e5e5e5;
    }

    .promo-loading i {
        color: #ff6b00;
    }
</style>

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
                Manage Promos
            </h2>
            <p style="margin: 0;
                      color: #757575;
                      font-size: 14px;">
                Create and manage promotional discount codes
            </p>
        </div>

        <!-- Add Promo Button -->
        <button onclick="openCreateModal()" style="background: linear-gradient(135deg, #ff6b00 0%, #ff8534 100%);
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
            Create Promo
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
            <input type="text" id="searchInput" placeholder="Search by code or name..." style="width: 100%;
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

        <!-- Status Filter -->
        <div style="position: relative; flex-shrink: 0;">
            <select id="availabilityFilter" style="padding: 10px 32px 10px 12px;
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
                <option value="">All Status</option>
                <option value="1">Available</option>
                <option value="0">Unavailable</option>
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

        <!-- Results count (updated dynamically) -->
        <div id="filterResultsCount" style="font-size: 12px; color: #9e9e9e; white-space: nowrap; flex-shrink: 0;">
        </div>
    </div>

    <!-- Promos Cards Grid -->
    <div id="promosContainer" class="promo-cards-container"
        style="background: #ffffff; border: 2px solid #e5e5e5; padding: 24px;">
        <div class="promo-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p style="font-size: 16px; font-weight: 600;">Loading promos...</p>
        </div>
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
<?php include __DIR__ . '/modals/voucherCreate_modal.php'; ?>
<?php include __DIR__ . '/modals/voucherEdit_modal.php'; ?>

<!-- Toast Container -->
<div id="toastContainer"
    style="position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px;">
</div>

<script>
    // Add admin-theme class to body for confirm modal styling
    document.body.classList.add('admin-theme');

    const API_BASE = '/Axis';
    let currentPage = 1;
    let currentSearch = '';
    let currentAvailability = '';

    // Initial Load
    document.addEventListener('DOMContentLoaded', () => {
        loadPromos(1);
        setupDynamicFilters();
    });

    // Setup Dynamic Filters
    function setupDynamicFilters() {
        // Search with debounce
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 500);
        });

        // Availability filter (immediate)
        document.getElementById('availabilityFilter').addEventListener('change', () => {
            applyFilters();
        });
    }

    // Apply Filters
    function applyFilters() {
        currentSearch = document.getElementById('searchInput').value.trim();
        currentAvailability = document.getElementById('availabilityFilter').value;
        loadPromos(1);
    }

    // Clear Filters
    function clearFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('availabilityFilter').value = '';
        currentSearch = '';
        currentAvailability = '';
        loadPromos(1);
    }

    // Load Promos
    function loadPromos(page = 1) {
        currentPage = page;
        const container = document.getElementById('promosContainer');

        // Show loading
        container.innerHTML = '<div class="promo-loading"><i class="fas fa-spinner fa-spin"></i><p style="font-size: 16px; font-weight: 600;">Loading promos...</p></div>';

        // Build URL
        let url = `${API_BASE}/promo/admin/list?page=${page}&per_page=9`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentAvailability !== '') url += `&availability=${encodeURIComponent(currentAvailability)}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                console.log('API Response:', data); // Debug log

                // Add 400ms delay so user can see loading state
                setTimeout(() => {
                    if (!data.success) {
                        container.innerHTML = `<div class="promo-empty"><i class="fas fa-exclamation-circle"></i><p style="font-size: 16px; font-weight: 600; color: #c62828;">${escapeHtml(data.message || 'Failed to load promos')}</p></div>`;
                        return;
                    }

                    // Handle paginated response: { success, data: [...], pagination: {...} }
                    const promos = data.data || data.payload?.promos || [];
                    const pagination = data.pagination || {};
                    const meta = {
                        total: pagination.total || 0,
                        page: pagination.page || page,
                        per_page: pagination.per_page || 9,
                        total_pages: pagination.total_pages || Math.ceil((pagination.total || 0) / (pagination.per_page || 9))
                    };

                    renderPromoCards(promos, meta);
                    renderPagination(meta);
                }, 400);
            })
            .catch(err => {
                console.error('Error loading promos:', err);
                container.innerHTML = '<div class="promo-empty"><i class="fas fa-exclamation-triangle"></i><p style="font-size: 16px; font-weight: 600; color: #c62828;">Error loading promos. Please try again.</p></div>';
            });
    }

    // Render Promo Cards
    function renderPromoCards(promos, meta) {
        const container = document.getElementById('promosContainer');

        if (promos.length === 0) {
            container.innerHTML = '<div class="promo-empty"><i class="fas fa-percent"></i><p style="font-size: 16px; font-weight: 600;">No promos found</p><p style="font-size: 14px;">Create a new promo to get started</p></div>';
            return;
        }

        container.innerHTML = '';
        promos.forEach(promo => {
            const availability = parseInt(promo.Availability || 0);
            const discountPercent = (parseFloat(promo.DiscountRate || 0) * 100).toFixed(0);
            const minAmount = parseFloat(promo.MinOrderAmount || 0);
            const minAmountDisplay = minAmount > 0 ? 'RM' + minAmount.toFixed(2) : 'No minimum';

            const card = document.createElement('div');
            card.className = 'promo-card';
            card.onclick = () => editPromo(promo);

            card.innerHTML = `
                <div class="promo-card-header ${availability === 0 ? 'unavailable' : ''}">
                    <div class="promo-code-badge">${escapeHtml(promo.Code || '')}</div>
                    <div class="promo-discount-badge">${discountPercent}% OFF</div>
                </div>
                <div class="promo-card-body">
                    <h3 class="promo-name">${escapeHtml(promo.PromoName || '')}</h3>
                    <p class="promo-desc">${escapeHtml(promo.PromoDesc || '')}</p>
                    <div class="promo-meta">
                        <div class="promo-min-order">
                            <i class="fas fa-shopping-cart" style="margin-right: 6px; color: #999;"></i>
                            Min: <span>${minAmountDisplay}</span>
                        </div>
                        <div class="promo-status-toggle">
                            <span class="status-badge ${availability === 1 ? 'available' : 'unavailable'}">
                                ${availability === 1 ? 'Available' : 'Unavailable'}
                            </span>
                            <button class="toggle-btn ${availability === 1 ? 'on' : 'off'}"
                                onclick="event.stopPropagation(); togglePromoStatus(${promo.PromoCode || 0}, ${availability}, '${escapeHtml(promo.Code)}');"
                                title="Toggle availability">
                                <i class="fas ${availability === 1 ? 'fa-toggle-on' : 'fa-toggle-off'}"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;

            container.appendChild(card);
        });
    }

    // Render Pagination
    function renderPagination(meta) {
        const info = document.getElementById('paginationInfo');
        const buttons = document.getElementById('paginationButtons');
        const resultsCount = document.getElementById('filterResultsCount');

        const totalPages = meta.total_pages || 1;
        const currentPage = meta.page || 1;
        const totalRecords = meta.total || 0;
        const perPage = meta.per_page || 9;

        // Calculate showing range
        const start = (currentPage - 1) * perPage + 1;
        const end = Math.min(currentPage * perPage, totalRecords);

        // Update info
        info.textContent = `Showing ${start} to ${end} of ${totalRecords} promos`;

        // Update filter results count
        if (resultsCount) {
            if (currentSearch || currentAvailability) {
                resultsCount.textContent = `${totalRecords} result${totalRecords !== 1 ? 's' : ''} found`;
            } else {
                resultsCount.textContent = '';
            }
        }

        // Build pagination buttons
        let html = '';

        // Previous button
        if (currentPage > 1) {
            html += `
                <button onclick="loadPromos(${currentPage - 1})"
                        style="background: #ffffff; border: 2px solid #e5e5e5; color: #000000; padding: 10px 18px; font-weight: 700; cursor: pointer; font-size: 14px; transition: all 0.2s ease;"
                        onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                        onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'">
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
            `;
        }

        // Page numbers (show 5 at a time: current ± 2)
        const startPage = Math.max(1, currentPage - 2);
        const endPage = Math.min(totalPages, currentPage + 2);

        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === currentPage;
            const bg = isActive ? '#ff6b00' : '#ffffff';
            const border = isActive ? '#ff6b00' : '#e5e5e5';
            const color = isActive ? '#ffffff' : '#000000';
            const hover = isActive ? '' : `onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'" onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'"`;

            html += `
                <button onclick="loadPromos(${i})"
                        style="background: ${bg}; border: 2px solid ${border}; color: ${color}; padding: 10px 16px; font-weight: 700; cursor: pointer; font-size: 14px; min-width: 45px; text-align: center; transition: all 0.2s ease;"
                        ${hover}>
                    ${i}
                </button>
            `;
        }

        // Next button
        if (currentPage < totalPages) {
            html += `
                <button onclick="loadPromos(${currentPage + 1})"
                        style="background: #ffffff; border: 2px solid #e5e5e5; color: #000000; padding: 10px 18px; font-weight: 700; cursor: pointer; font-size: 14px; transition: all 0.2s ease;"
                        onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                        onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            `;
        }

        buttons.innerHTML = html;
    }

    // Create Modal Functions
    function openCreateModal() {
        document.getElementById('createCode').value = '';
        document.getElementById('createPromoName').value = '';
        document.getElementById('createPromoDesc').value = '';
        document.getElementById('createDiscountRate').value = '';
        document.getElementById('createMinOrderAmount').value = '';
        document.getElementById('createAvailability').value = '1';
        document.getElementById('createModalError').style.display = 'none';
        document.getElementById('createPromoModal').style.display = 'flex';
    }

    function closeCreateModal() {
        document.getElementById('createPromoModal').style.display = 'none';
    }

    function createPromo() {
        const errorDiv = document.getElementById('createModalError');
        const btn = document.getElementById('createPromoBtn');
        errorDiv.style.display = 'none';

        // Get values
        const code = document.getElementById('createCode').value.trim();
        const promoName = document.getElementById('createPromoName').value.trim();
        const promoDesc = document.getElementById('createPromoDesc').value.trim();
        const discountRate = parseFloat(document.getElementById('createDiscountRate').value);
        const minOrderAmount = parseFloat(document.getElementById('createMinOrderAmount').value);
        const availability = parseInt(document.getElementById('createAvailability').value);

        // Validate
        if (!code) {
            errorDiv.textContent = 'Code is required';
            errorDiv.style.display = 'block';
            return;
        }
        if (code.length > 10) {
            errorDiv.textContent = 'Code must be 10 characters or less';
            errorDiv.style.display = 'block';
            return;
        }
        if (!/^[A-Z0-9]+$/.test(code)) {
            errorDiv.textContent = 'Code can only contain letters and numbers';
            errorDiv.style.display = 'block';
            return;
        }
        if (!promoName) {
            errorDiv.textContent = 'Promo name is required';
            errorDiv.style.display = 'block';
            return;
        }
        if (!promoDesc) {
            errorDiv.textContent = 'Description is required';
            errorDiv.style.display = 'block';
            return;
        }
        if (isNaN(discountRate) || discountRate <= 0 || discountRate > 100) {
            errorDiv.textContent = 'Discount rate must be between 0 and 100';
            errorDiv.style.display = 'block';
            return;
        }
        if (isNaN(minOrderAmount) || minOrderAmount < 0) {
            errorDiv.textContent = 'Minimum order amount cannot be negative';
            errorDiv.style.display = 'block';
            return;
        }

        // Build request
        const data = {
            code: code,
            promo_name: promoName,
            promo_desc: promoDesc,
            discount_rate: discountRate / 100,  // Convert % to decimal
            min_order_amount: minOrderAmount,
            availability: availability
        };

        // Disable button
        btn.disabled = true;
        btn.textContent = 'Creating...';

        fetch(`${API_BASE}/promo/admin/create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.textContent = 'Create';

                if (res.success) {
                    closeCreateModal();
                    loadPromos(currentPage);
                    showToast('Promo created successfully!', 'success');
                } else {
                    errorDiv.textContent = res.message || 'Failed to create promo';
                    errorDiv.style.display = 'block';
                }
            })
            .catch(err => {
                console.error('Error creating promo:', err);
                btn.disabled = false;
                btn.textContent = 'Create';
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.style.display = 'block';
            });
    }

    // Edit Modal Functions
    function editPromo(promo) {
        document.getElementById('editPromoCode').value = promo.PromoCode || promo.Code;  // Store the ID
        document.getElementById('editCodeDisplay').value = promo.Code;
        document.getElementById('editPromoName').value = promo.PromoName || '';
        document.getElementById('editPromoDesc').value = promo.PromoDesc || '';
        document.getElementById('editDiscountRate').value = (parseFloat(promo.DiscountRate || 0) * 100).toFixed(2);
        document.getElementById('editMinOrderAmount').value = parseFloat(promo.MinOrderAmount || 0).toFixed(2);
        document.getElementById('editAvailability').value = promo.Availability || '1';
        document.getElementById('editModalError').style.display = 'none';
        document.getElementById('editPromoModal').style.display = 'flex';

        // Load usage history
        loadPromoUsageHistory(promo.PromoCode || promo.Code);
    }

    // Load Promo Usage History
    function loadPromoUsageHistory(promoId) {
        const listContainer = document.getElementById('usageHistoryList');
        const countBadge = document.getElementById('usageCountBadge');

        listContainer.innerHTML = '<div class="usage-loading"><i class="fas fa-spinner fa-spin"></i> Loading usage history...</div>';
        countBadge.textContent = '... uses';

        // Fetch usage history from API
        fetch(`${API_BASE}/promo/admin/usage?promo_id=${promoId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    listContainer.innerHTML = '<div class="usage-empty"><i class="fas fa-info-circle" style="margin-right: 6px;"></i>Could not load usage history</div>';
                    countBadge.textContent = '0 uses';
                    return;
                }

                const usages = data.data || data.payload?.usages || [];
                const totalUses = data.pagination?.total || usages.length || 0;

                countBadge.textContent = `${totalUses} use${totalUses !== 1 ? 's' : ''}`;

                if (usages.length === 0) {
                    listContainer.innerHTML = '<div class="usage-empty"><i class="fas fa-inbox" style="margin-right: 6px;"></i>No one has used this promo yet</div>';
                    return;
                }

                let html = '';
                usages.forEach(usage => {
                    const userName = usage.UserName || usage.user_name || 'Unknown User';
                    const userInitial = userName.charAt(0).toUpperCase();
                    const orderId = usage.OrderID || usage.order_id || '-';
                    const discount = parseFloat(usage.DiscountAmount || usage.discount_amount || 0).toFixed(2);
                    const date = usage.UsedAt || usage.used_at || usage.created_at || '';
                    const formattedDate = date ? new Date(date).toLocaleDateString('en-MY', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';

                    html += `
                        <div class="usage-item">
                            <div class="usage-user">
                                <div class="usage-avatar">${escapeHtml(userInitial)}</div>
                                <div class="usage-user-info">
                                    <span class="usage-user-name">${escapeHtml(userName)}</span>
                                    <span class="usage-order-id">Order #${escapeHtml(orderId)}</span>
                                </div>
                            </div>
                            <div class="usage-details">
                                <div class="usage-amount">-RM${discount}</div>
                                <div class="usage-date">${escapeHtml(formattedDate)}</div>
                            </div>
                        </div>
                    `;
                });

                listContainer.innerHTML = html;
            })
            .catch(err => {
                console.error('Error loading usage history:', err);
                listContainer.innerHTML = '<div class="usage-empty"><i class="fas fa-exclamation-triangle" style="margin-right: 6px;"></i>Error loading usage history</div>';
                countBadge.textContent = '0 uses';
            });
    }

    function closeEditModal() {
        document.getElementById('editPromoModal').style.display = 'none';
    }

    function updatePromo() {
        const errorDiv = document.getElementById('editModalError');
        const btn = document.getElementById('updatePromoBtn');
        errorDiv.style.display = 'none';

        // Get values
        const promoId = document.getElementById('editPromoCode').value;  // This is the PromoCode ID
        const promoName = document.getElementById('editPromoName').value.trim();
        const promoDesc = document.getElementById('editPromoDesc').value.trim();
        const discountRate = parseFloat(document.getElementById('editDiscountRate').value);
        const minOrderAmount = parseFloat(document.getElementById('editMinOrderAmount').value);
        const availability = parseInt(document.getElementById('editAvailability').value);

        // Validate
        if (!promoName) {
            errorDiv.textContent = 'Promo name is required';
            errorDiv.style.display = 'block';
            return;
        }
        if (!promoDesc) {
            errorDiv.textContent = 'Description is required';
            errorDiv.style.display = 'block';
            return;
        }
        if (isNaN(discountRate) || discountRate <= 0 || discountRate > 100) {
            errorDiv.textContent = 'Discount rate must be between 0 and 100';
            errorDiv.style.display = 'block';
            return;
        }
        if (isNaN(minOrderAmount) || minOrderAmount < 0) {
            errorDiv.textContent = 'Minimum order amount cannot be negative';
            errorDiv.style.display = 'block';
            return;
        }

        // Build request
        const data = {
            promo_id: parseInt(promoId),  // Use the PromoCode ID
            promo_name: promoName,
            promo_desc: promoDesc,
            discount_rate: discountRate / 100,  // Convert % to decimal
            min_order_amount: minOrderAmount,
            availability: availability
        };

        // Disable button
        btn.disabled = true;
        btn.textContent = 'Updating...';

        fetch(`${API_BASE}/promo/admin/update`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.textContent = 'Update';

                if (res.success) {
                    closeEditModal();
                    loadPromos(currentPage);
                    showToast('Promo updated successfully!', 'success');
                } else {
                    errorDiv.textContent = res.message || 'Failed to update promo';
                    errorDiv.style.display = 'block';
                }
            })
            .catch(err => {
                console.error('Error updating promo:', err);
                btn.disabled = false;
                btn.textContent = 'Update';
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.style.display = 'block';
            });
    }

    // Toggle Promo Status
    function togglePromoStatus(promoId, currentStatus, code) {
        const newStatus = currentStatus === 1 ? 0 : 1;
        const statusText = newStatus === 1 ? 'Available' : 'Unavailable';

        showConfirmModal(
            'Toggle Promo Status',
            `Change promo "${code}" status to ${statusText}?`,
            {
                confirmText: 'Confirm',
                cancelText: 'Cancel',
                isDanger: newStatus === 0,
                onConfirm: function () {
                    fetch(`${API_BASE}/promo/admin/toggle`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            promo_id: parseInt(promoId),
                            availability: newStatus === 1
                        })
                    })
                        .then(res => res.json())
                        .then(res => {
                            if (res.success) {
                                loadPromos(currentPage);
                                showToast('Promo status updated!', 'success');
                            } else {
                                showToast(res.message || 'Failed to update status', 'error');
                            }
                        })
                        .catch(err => {
                            console.error('Error toggling status:', err);
                            showToast('Error updating status', 'error');
                        });
                }
            }
        );
    }

    // Toast Notification System
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');

        const bgColor = type === 'success' ? '#2e7d32' : type === 'error' ? '#c62828' : '#ff6b00';
        const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';

        const toast = document.createElement('div');
        toast.style.cssText = `
            background: ${bgColor};
            color: white;
            padding: 14px 20px;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
            min-width: 300px;
            animation: slideIn 0.3s ease;
        `;

        toast.innerHTML = `<i class="fas ${icon}" style="font-size: 18px;"></i><span>${escapeHtml(message)}</span>`;

        container.appendChild(toast);

        // Auto-remove after 4 seconds
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    // Utility: Escape HTML
    function escapeHtml(text) {
        if (!text) return '';
        text = String(text);
        return text.replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Keyboard Shortcuts
    document.addEventListener('keyup', function (e) {
        if (e.key === 'Escape') {
            closeCreateModal();
            closeEditModal();
        }
    });

    // Click Outside to Close
    document.getElementById('createPromoModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeCreateModal();
        }
    });

    document.getElementById('editPromoModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeEditModal();
        }
    });
</script>

</body>

</html>