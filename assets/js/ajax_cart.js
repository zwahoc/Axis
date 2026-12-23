/**
 * AJAX Cart Dropdown Handler
 * 
 * Manages the header cart dropdown functionality:
 * - Toggle open/close
 * - Badge refresh on cart:updated event
 * - Dropdown content loading with skeleton UI
 * - Quantity +/- controls
 * - Remove with confirmation
 * - Request locking to prevent spam
 */
(function ($) {
    'use strict';

    // =====================================================================
    // Configuration
    // =====================================================================
    var CONFIG = {
        API_BASE: '/Axis/cart/api',
        MIN_LOADING_TIME: 600,  // Minimum ms to show loading state
        CART_PAGE_URL: '/Axis/cart',
        PRODUCTS_URL: '/Axis/products',
        LOGIN_URL: '/Axis/auth/login',
        MOBILE_BREAKPOINT: 992  // lg breakpoint - below this is mobile
    };

    // =====================================================================
    // State
    // =====================================================================
    var STATE = {
        isOpen: false,
        isLoading: false,
        isUpdating: false,
        cartData: null,       // Last fetched cart data
        lastFetchTime: 0
    };

    // =====================================================================
    // DOM References (cached on init)
    // =====================================================================
    var $wrapper, $toggle, $badge, $dropdown, $itemsContainer, $footer;
    var $loadingState, $emptyState, $errorState, $contentState, $guestState;
    var $itemCount, $subtotal;

    // =====================================================================
    // Utility Functions
    // =====================================================================
    function formatMoney(amount) {
        var n = parseFloat(amount);
        if (isNaN(n)) return 'RM 0.00';
        return 'RM ' + n.toFixed(2);
    }

    function fireCartUpdatedEvent(detail) {
        try {
            window.dispatchEvent(new CustomEvent('cart:updated', { detail: detail || {} }));
        } catch (e) {
            // Fallback for older browsers
            var evt = document.createEvent('CustomEvent');
            evt.initCustomEvent('cart:updated', true, true, detail || {});
            window.dispatchEvent(evt);
        }
    }

    function fireCartDropdownChangedEvent(detail) {
        try {
            window.dispatchEvent(new CustomEvent('cart:dropdown-changed', { detail: detail || {} }));
        } catch (e) {
            // Fallback for older browsers
            var evt = document.createEvent('CustomEvent');
            evt.initCustomEvent('cart:dropdown-changed', true, true, detail || {});
            window.dispatchEvent(evt);
        }
    }

    function isMobileView() {
        return window.innerWidth < CONFIG.MOBILE_BREAKPOINT;
    }

    function isUserLoggedIn() {
        if (!$wrapper || !$wrapper.length) return false;
        return $wrapper.data('logged-in') === true;
    }

    // =====================================================================
    // API Functions
    // =====================================================================
    function fetchCart(callback) {
        // Can't fetch if not logged in
        if (!isUserLoggedIn()) {
            if (callback) callback('User not logged in', null);
            return;
        }

        if (STATE.isLoading) return;
        STATE.isLoading = true;
        var startTime = Date.now();

        $.ajax({
            url: CONFIG.API_BASE,
            method: 'GET',
            dataType: 'json',
            timeout: 15000
        })
            .done(function (resp) {
                var elapsed = Date.now() - startTime;
                var remaining = Math.max(0, CONFIG.MIN_LOADING_TIME - elapsed);

                setTimeout(function () {
                    STATE.isLoading = false;
                    STATE.lastFetchTime = Date.now();

                    // Defensive unwrap: resp.payload or resp.data or resp itself
                    var data = resp.payload || resp.data || resp;
                    STATE.cartData = data;

                    if (callback) callback(null, data);
                }, remaining);
            })
            .fail(function (xhr) {
                STATE.isLoading = false;
                var msg = 'Failed to load cart.';
                try {
                    if (xhr.status === 401 || xhr.status === 403) {
                        msg = 'Please login to view cart.';
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                } catch (e) { }
                if (callback) callback(msg, null);
            });
    }

    function updateCartItem(skuId, quantity, callback) {
        if (!isUserLoggedIn()) return;
        if (STATE.isUpdating) return;
        STATE.isUpdating = true;

        $.ajax({
            url: CONFIG.API_BASE + '/update',
            method: 'POST',
            contentType: 'application/json; charset=utf-8',
            data: JSON.stringify({ sku_id: skuId, quantity: quantity }),
            dataType: 'json',
            timeout: 15000
        })
            .done(function (resp) {
                STATE.isUpdating = false;
                fireCartUpdatedEvent({ action: 'update', sku_id: skuId, quantity: quantity });
                fireCartDropdownChangedEvent({ action: 'update', sku_id: skuId, quantity: quantity });
                if (callback) callback(null, resp);
            })
            .fail(function (xhr) {
                STATE.isUpdating = false;
                var msg = 'Failed to update item.';
                try {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                } catch (e) { }
                if (callback) callback(msg, null);
            });
    }

    function deleteCartItem(skuId, callback) {
        if (!isUserLoggedIn()) return;
        if (STATE.isUpdating) return;
        STATE.isUpdating = true;

        $.ajax({
            url: CONFIG.API_BASE + '/delete',
            method: 'POST',
            contentType: 'application/json; charset=utf-8',
            data: JSON.stringify({ sku_id: skuId }),
            dataType: 'json',
            timeout: 15000
        })
            .done(function (resp) {
                STATE.isUpdating = false;
                fireCartUpdatedEvent({ action: 'delete', sku_id: skuId });
                fireCartDropdownChangedEvent({ action: 'delete', sku_id: skuId });
                if (callback) callback(null, resp);
            })
            .fail(function (xhr) {
                STATE.isUpdating = false;
                var msg = 'Failed to remove item.';
                try {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                } catch (e) { }
                if (callback) callback(msg, null);
            });
    }

    // =====================================================================
    // UI Rendering
    // =====================================================================
    function showLoading() {
        $loadingState.removeClass('hidden');
        $emptyState.addClass('hidden');
        $errorState.addClass('hidden');
        $contentState.addClass('hidden');
        $guestState.addClass('hidden');
        $footer.addClass('hidden');
    }

    function showEmpty() {
        $loadingState.addClass('hidden');
        $emptyState.removeClass('hidden');
        $errorState.addClass('hidden');
        $contentState.addClass('hidden');
        $guestState.addClass('hidden');
        $footer.addClass('hidden');
    }

    function showGuest() {
        $loadingState.addClass('hidden');
        $emptyState.addClass('hidden');
        $errorState.addClass('hidden');
        $contentState.addClass('hidden');
        $guestState.removeClass('hidden');
        $footer.addClass('hidden');
    }

    function showError(message) {
        $loadingState.addClass('hidden');
        $emptyState.addClass('hidden');
        $guestState.addClass('hidden');
        $errorState.removeClass('hidden').find('.error-message').text(message || 'Failed to load cart.');
        $contentState.addClass('hidden');
        $footer.addClass('hidden');
    }

    function showContent() {
        $loadingState.addClass('hidden');
        $emptyState.addClass('hidden');
        $errorState.addClass('hidden');
        $guestState.addClass('hidden');
        $contentState.removeClass('hidden');
        $footer.removeClass('hidden');
    }

    function updateBadge(count) {
        var c = parseInt(count, 10) || 0;
        if (c > 0) {
            $badge.text(c > 99 ? '99+' : c).removeClass('hidden');
        } else {
            $badge.text('0').addClass('hidden');
        }
    }

    function renderItems(items) {
        if (!items || items.length === 0) {
            showEmpty();
            return;
        }

        var html = '';
        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            var skuId = item.sku_id;
            var productName = item.product_name || 'Product';
            var variantName = item.variant_name || '';
            var unitPrice = parseFloat(item.unit_price) || 0;
            var qty = parseInt(item.cart_quantity, 10) || 1;
            var stock = parseInt(item.stock_quantity, 10) || 0;
            var outOfStock = item.out_of_stock === true;
            var exceedsStock = item.exceeds_stock === true;

            var warningHtml = '';
            if (outOfStock) {
                warningHtml = '<span class="cart-item-warning out-of-stock">Out of stock</span>';
            } else if (exceedsStock) {
                warningHtml = '<span class="cart-item-warning exceeds-stock">Only ' + stock + ' available</span>';
            }

            var minusDisabled = qty <= 1 ? '' : '';  // Always allow minus (will trigger remove at 1)
            var plusDisabled = (stock > 0 && qty >= stock) || outOfStock ? 'disabled' : '';

            var primaryImageId = item.primary_image_id || null;
            var imageHtml = primaryImageId
                ? '<img src="/Axis/product/image?id=' + primaryImageId + '" alt="' + escapeHtml(productName) + '" style="width: 100%; height: 100%; object-fit: cover;">'
                : '<img src="/Axis/assets/images/Axis_Default_Img.png" alt="' + escapeHtml(productName) + '" style="width: 100%; height: 100%; object-fit: cover;">';

            html += '<div class="cart-dropdown-item" data-sku-id="' + skuId + '" data-stock="' + stock + '">';
            html += '  <div class="cart-item-image">' + imageHtml + '</div>';
            html += '  <div class="cart-item-body">';
            html += '    <div class="cart-item-info">';
            html += '      <div class="cart-item-name">' + escapeHtml(productName) + '</div>';
            if (variantName) {
                html += '      <div class="cart-item-variant">' + escapeHtml(variantName) + '</div>';
            }
            html += '      <div class="cart-item-price">' + formatMoney(unitPrice) + '</div>';
            html += warningHtml;
            html += '    </div>';
            html += '    <div class="cart-item-actions">';
            html += '      <div class="cart-qty-controls">';
            html += '        <button type="button" class="cart-qty-btn cart-qty-minus" data-sku-id="' + skuId + '" ' + minusDisabled + '>-</button>';
            html += '        <span class="cart-qty-value">' + qty + '</span>';
            html += '        <button type="button" class="cart-qty-btn cart-qty-plus" data-sku-id="' + skuId + '" ' + plusDisabled + '>+</button>';
            html += '      </div>';
            html += '      <button type="button" class="cart-remove-btn" data-sku-id="' + skuId + '" title="Remove">';
            html += '        <i class="fas fa-trash-alt"></i>';
            html += '      </button>';
            html += '    </div>';
            html += '  </div>';
            html += '</div>';
        }

        $itemsContainer.html(html);
        showContent();
    }

    function renderFooter(totals) {
        var itemsCount = parseInt(totals.items_count, 10) || 0;
        var subtotal = parseFloat(totals.subtotal) || 0;

        $itemCount.text(itemsCount + ' item' + (itemsCount !== 1 ? 's' : ''));
        $subtotal.text(formatMoney(subtotal));
    }

    function renderCart(data) {
        if (!data) {
            showError('No data received.');
            return;
        }

        var items = data.items || [];
        var totals = data.totals || {};

        updateBadge(totals.items_count || items.length);
        renderFooter(totals);
        renderItems(items);
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // =====================================================================
    // Dropdown Open/Close
    // =====================================================================
    function openDropdown() {
        if (STATE.isOpen) return;
        STATE.isOpen = true;
        $dropdown.removeClass('hidden');

        // Check if logged in first
        if (!isUserLoggedIn()) {
            showGuest();
            return;
        }

        // Always fetch fresh on open
        showLoading();
        fetchCart(function (err, data) {
            if (err) {
                showError(err);
            } else {
                renderCart(data);
            }
        });
    }

    function closeDropdown() {
        if (!STATE.isOpen) return;
        STATE.isOpen = false;
        $dropdown.addClass('hidden');
    }

    function toggleDropdown() {
        if (STATE.isOpen) {
            closeDropdown();
        } else {
            openDropdown();
        }
    }

    // =====================================================================
    // Refresh Logic
    // =====================================================================
    function refreshBadgeOnly() {
        if (!isUserLoggedIn()) return;

        fetchCart(function (err, data) {
            if (!err && data && data.totals) {
                updateBadge(data.totals.items_count);
            }
        });
    }

    function refreshDropdown() {
        if (!STATE.isOpen) return;

        // If they logged out while it was open? rare but possible
        if (!isUserLoggedIn()) {
            showGuest();
            return;
        }

        showLoading();
        fetchCart(function (err, data) {
            if (err) {
                showError(err);
            } else {
                renderCart(data);
            }
        });
    }

    // =====================================================================
    // Event Handlers
    // =====================================================================
    function handleQuantityChange(skuId, delta) {
        if (STATE.isUpdating) return;

        var $item = $itemsContainer.find('[data-sku-id="' + skuId + '"]');
        var $qtyValue = $item.find('.cart-qty-value');
        var currentQty = parseInt($qtyValue.text(), 10) || 1;
        var stock = parseInt($item.data('stock'), 10) || 0;
        var newQty = currentQty + delta;

        // Minus at 1 = remove
        if (delta < 0 && currentQty <= 1) {
            handleRemove(skuId);
            return;
        }

        // Cannot exceed stock
        if (delta > 0 && stock > 0 && newQty > stock) {
            return;
        }

        // Cannot go below 1
        if (newQty < 1) newQty = 1;

        // Disable controls during update
        $item.find('.cart-qty-btn, .cart-remove-btn').prop('disabled', true);

        updateCartItem(skuId, newQty, function (err) {
            if (err) {
                showAlertModal('Error', err, null, { type: 'error' });
                $item.find('.cart-qty-btn, .cart-remove-btn').prop('disabled', false);
            } else {
                // Refresh dropdown to get accurate server data
                refreshDropdown();
            }
        });
    }

    function handleRemove(skuId) {
        if (STATE.isUpdating) return;

        // Find item name for confirmation
        var $item = $itemsContainer.find('[data-sku-id="' + skuId + '"]');
        var itemName = $item.find('.cart-item-name').text() || 'this item';

        showConfirmModal(
            'Remove Item',
            'Are you sure you want to remove "' + itemName + '" from your cart?',
            {
                confirmText: 'Remove',
                cancelText: 'Cancel',
                onConfirm: function () {
                    $item.find('.cart-qty-btn, .cart-remove-btn').prop('disabled', true);

                    deleteCartItem(skuId, function (err) {
                        if (err) {
                            showAlertModal('Error', err, null, { type: 'error' });
                            $item.find('.cart-qty-btn, .cart-remove-btn').prop('disabled', false);
                        } else {
                            // Refresh dropdown
                            refreshDropdown();
                        }
                    });
                }
            }
        );
    }

    // =====================================================================
    // Initialization
    // =====================================================================
    function init() {
        // Cache DOM references
        $wrapper = $('#headerCartWrapper');
        $toggle = $('#headerCartToggle');
        $badge = $('#headerCartBadge');
        $dropdown = $('#headerCartDropdown');
        $itemsContainer = $('#headerCartItems');
        $footer = $('#headerCartFooter');
        $loadingState = $('#headerCartLoading');
        $emptyState = $('#headerCartEmpty');
        $guestState = $('#headerCartGuest');
        $errorState = $('#headerCartError');
        $contentState = $('#headerCartContent');
        $itemCount = $('#headerCartItemCount');
        $subtotal = $('#headerCartSubtotal');

        if (!$toggle.length || !$dropdown.length) {
            console.warn('Cart dropdown elements not found.');
            return;
        }

        // Toggle click - redirect on mobile, toggle dropdown on desktop
        $toggle.on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            // Close profile dropdown if open
            var profileDropdown = document.getElementById('profileDropdownMenu');
            if (profileDropdown) {
                profileDropdown.style.display = 'none';
            }

            // On mobile, redirect to cart page instead of dropdown
            if (isMobileView()) {
                window.location.href = CONFIG.CART_PAGE_URL;
                return;
            }

            toggleDropdown();
        });

        // Outside click to close (but not when modal is open)
        $(document).on('click', function (e) {
            if (!STATE.isOpen) return;
            var $target = $(e.target);

            // Don't close if clicking inside dropdown, toggle, or any modal
            // Alert modal uses .am-backdrop, .am-panel
            // Confirm modal uses .cm-backdrop, .cm-panel
            if ($target.closest('#headerCartDropdown').length ||
                $target.closest('#headerCartToggle').length ||
                $target.closest('.am-backdrop').length ||
                $target.closest('.am-panel').length ||
                $target.closest('.cm-backdrop').length ||
                $target.closest('.cm-panel').length ||
                $target.closest('.modal').length ||
                $target.closest('[class*="modal"]').length) {
                return;
            }

            closeDropdown();
        });

        // Close dropdown when resizing to mobile view
        $(window).on('resize', function () {
            if (isMobileView() && STATE.isOpen) {
                closeDropdown();
            }
        });

        // Retry button
        $dropdown.on('click', '.cart-retry-btn', function () {
            showLoading();
            fetchCart(function (err, data) {
                if (err) {
                    showError(err);
                } else {
                    renderCart(data);
                }
            });
        });

        // Quantity minus
        $dropdown.on('click', '.cart-qty-minus', function () {
            var skuId = $(this).data('sku-id');
            handleQuantityChange(skuId, -1);
        });

        // Quantity plus
        $dropdown.on('click', '.cart-qty-plus', function () {
            var skuId = $(this).data('sku-id');
            handleQuantityChange(skuId, 1);
        });

        // Remove button
        $dropdown.on('click', '.cart-remove-btn', function () {
            var skuId = $(this).data('sku-id');
            handleRemove(skuId);
        });

        // Listen for cart:updated event (from product detail, cart page, etc.)
        window.addEventListener('cart:updated', function () {
            // Always refresh badge
            if (STATE.isOpen) {
                refreshDropdown();
            } else {
                refreshBadgeOnly();
            }
        });

        // Initial badge load
        if (isUserLoggedIn()) {
            fetchCart(function (err, data) {
                if (!err && data && data.totals) {
                    updateBadge(data.totals.items_count);
                }
            });
        }
    }

    // Run on DOM ready
    $(function () {
        init();
    });

})(jQuery);
