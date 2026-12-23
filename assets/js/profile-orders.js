/**
 * Profile Orders Section - AJAX-based order listing with pagination and detail modal
 * 
 * This script handles all functionality for the "My Orders" section in /Axis/user/profile#orders
 * 
 * Dependencies:
 * - jQuery
 * - confirm-modal.js (for error alerts)
 * - view-order-modal.php (modal template)
 */

(function (window, $) {
    'use strict';

    // =====================================================================
    // Configuration
    // =====================================================================
    var CONFIG = {
        API_LIST: '/Axis/order/api/list',
        API_DETAIL: '/Axis/order/api/detail',
        RECEIPT_URL: '/Axis/order/receipt',
        EMAIL_RECEIPT_URL: '/Axis/order/email-receipt',
        PAY_URL: '/Axis/order/pay',
        PRODUCTS_URL: '/Axis/products',
        PER_PAGE: 3
    };

    // =====================================================================
    // State Management
    // =====================================================================
    window.ordersState = {
        page: 1,
        perPage: CONFIG.PER_PAGE,
        totalPages: 1,
        loadedOnce: false,
        isLoading: false
    };

    // =====================================================================
    // Utility Functions
    // =====================================================================
    function escapeHtml(text) {
        if (!text) return '';
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    function formatMoney(amount) {
        var num = parseFloat(amount) || 0;
        return 'RM ' + num.toFixed(2);
    }

    function formatDate(dateStr) {
        if (!dateStr) return '-';
        var d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;

        var day = String(d.getDate()).padStart(2, '0');
        var month = String(d.getMonth() + 1).padStart(2, '0');
        var year = d.getFullYear();
        var hours = d.getHours();
        var mins = String(d.getMinutes()).padStart(2, '0');
        var ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12 || 12;

        return day + '/' + month + '/' + year + ' ' + hours + ':' + mins + ' ' + ampm;
    }

    function isExpired(expiresAt) {
        if (!expiresAt) return false;
        var expiry = new Date(expiresAt);
        return expiry.getTime() < Date.now();
    }

    function getStatusBadgeHtml(statusCode, statusLabel) {
        var colors = {
            'PENDING_PAYMENT': { bg: '#fff3e0', color: '#ff9800', border: '#ff9800' },
            'PAID': { bg: '#e8f5e9', color: '#4caf50', border: '#4caf50' },
            'PROCESSING': { bg: '#e3f2fd', color: '#2196f3', border: '#2196f3' },
            'SHIPPED': { bg: '#e3f2fd', color: '#2196f3', border: '#2196f3' },
            'DELIVERED': { bg: '#e8f5e9', color: '#00a859', border: '#00a859' },
            'CANCELLED': { bg: '#ffebee', color: '#f44336', border: '#f44336' },
            'EXPIRED': { bg: '#fafafa', color: '#757575', border: '#757575' },
            'REFUNDED': { bg: '#fce4ec', color: '#e91e63', border: '#e91e63' }
        };

        var style = colors[statusCode] || { bg: '#f5f5f5', color: '#757575', border: '#e5e5e5' };
        var label = statusCode || 'Unknown';

        return '<span style="display: inline-block; padding: 4px 12px; font-size: 11px; font-weight: 700; ' +
            'letter-spacing: 0.5px; text-transform: uppercase; ' +
            'background: ' + style.bg + '; color: ' + style.color + '; ' +
            'border: 1px solid ' + style.border + ';">' + escapeHtml(label) + '</span>';
    }

    // =====================================================================
    // UI State Functions
    // =====================================================================
    function showLoading() {
        $('#ordersLoading').show();
        $('#ordersCards').hide();
        $('#ordersEmpty').hide();
        $('#ordersError').hide();
        $('#ordersPagination').hide();
    }

    function showError(message) {
        $('#ordersLoading').hide();
        $('#ordersCards').hide();
        $('#ordersEmpty').hide();
        $('#ordersError').show().find('.error-message').text(message || 'Failed to load orders.');
        $('#ordersPagination').hide();
    }

    function showEmpty() {
        $('#ordersLoading').hide();
        $('#ordersCards').hide();
        $('#ordersEmpty').show();
        $('#ordersError').hide();
        $('#ordersPagination').hide();
    }

    function showContent() {
        $('#ordersLoading').hide();
        $('#ordersCards').show();
        $('#ordersEmpty').hide();
        $('#ordersError').hide();
        $('#ordersPagination').show();
    }

    // =====================================================================
    // Load Orders (AJAX)
    // =====================================================================
    var LOADING_DELAY = 400; // Additional loading delay after API response in ms

    window.loadOrders = function (page) {
        if (ordersState.isLoading) return;

        page = parseInt(page, 10) || 1;
        ordersState.page = page;
        ordersState.isLoading = true;

        showLoading();

        $.ajax({
            url: CONFIG.API_LIST,
            method: 'GET',
            data: {
                page: page,
                per_page: ordersState.perPage
            },
            dataType: 'json',
            timeout: 15000
        })
            .done(function (resp) {
                // Always delay 800ms after API completes
                setTimeout(function () {
                    ordersState.isLoading = false;
                    ordersState.loadedOnce = true;

                    console.log('Orders API response:', resp);

                    // Handle response - check for success and data
                    var orders = resp.data || resp.orders || [];
                    var pagination = resp.pagination || {};

                    if (!orders || orders.length === 0) {
                        showEmpty();
                        return;
                    }

                    ordersState.totalPages = pagination.total_pages || 1;

                    renderOrderCards(orders);
                    renderPagination(pagination);
                    showContent();
                }, LOADING_DELAY);
            })
            .fail(function (xhr) {
                // Always delay 800ms after API fails
                setTimeout(function () {
                    ordersState.isLoading = false;
                    var msg = 'Failed to load orders.';
                    try {
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                    } catch (e) { }
                    showError(msg);
                }, LOADING_DELAY);
            });
    };

    // =====================================================================
    // Render Order Cards
    // =====================================================================
    function renderOrderCards(orders) {
        var html = '';

        for (var i = 0; i < orders.length; i++) {
            var order = orders[i];
            var orderId = order.order_id || order.OrderID || 0;
            var payRefNo = order.pay_ref_no || order.PayRefNo || 'N/A';
            var statusCode = order.status_code || order.StatusCode || '';
            var statusLabel = order.status_label || order.StatusLabel || statusCode;
            var orderDate = order.order_date || order.OrderDate || '';
            var finalPrice = order.final_price || order.FinalPrice || 0;
            var expiresAt = order.expires_at || order.ExpiresAt || null;

            var isPending = statusCode === 'PENDING_PAYMENT';
            var expired = isExpired(expiresAt);
            var canPay = isPending && !expired;

            html += '<div class="order-card" data-order-id="' + orderId + '" data-order-ref="' + escapeHtml(payRefNo) + '" ';
            html += 'data-status-code="' + escapeHtml(statusCode) + '" data-expires-at="' + escapeHtml(expiresAt || '') + '" ';
            html += 'style="background: #ffffff; border: 1px solid #e5e5e5; padding: 24px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: flex-start; gap: 20px;">';

            // Left side - Order Info
            html += '<div class="order-card-info" style="flex: 1; min-width: 0;">';
            html += '  <div style="font-size: 16px; font-weight: 700; color: #000000; margin-bottom: 8px;">';
            html += '    Order: ' + escapeHtml(payRefNo);
            html += '  </div>';
            html += '  <div style="font-size: 13px; color: #757575; margin-bottom: 6px;">';
            html += '    Date: ' + formatDate(orderDate);
            html += '  </div>';
            html += '  <div style="font-size: 15px; font-weight: 600; color: #000000; margin-bottom: 10px;">';
            html += '    Total: ' + formatMoney(finalPrice);
            html += '  </div>';
            html += '  <div style="margin-bottom: 6px;">';
            html += '    ' + getStatusBadgeHtml(statusCode, statusLabel);
            html += '  </div>';

            // Conditional lines
            if (isPending && expiresAt && !expired) {
                html += '  <div style="font-size: 12px; color: #ff9800; margin-top: 8px;">';
                html += '    <i class="fas fa-clock" style="margin-right: 6px;"></i>Pay before: ' + formatDate(expiresAt);
                html += '  </div>';
            }
            if (isPending && expired) {
                html += '  <div style="font-size: 12px; color: #f44336; margin-top: 8px;">';
                html += '    <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i>Payment expired';
                html += '  </div>';
            }

            html += '</div>';

            // Right side - Actions
            html += '<div class="order-card-actions" style="display: flex; flex-direction: column; gap: 10px; flex-shrink: 0;">';
            html += '  <button type="button" class="js-order-details" data-order-id="' + orderId + '" ';
            html += '    style="background: #000000; color: #ffffff; border: none; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.2s ease;" ';
            html += '    onmouseover="this.style.background=\'#333333\'" onmouseout="this.style.background=\'#000000\'">';
            html += '    <i class="fas fa-eye" style="margin-right: 6px;"></i>Details';
            html += '  </button>';

            if (canPay) {
                html += '  <button type="button" class="js-order-pay" data-order-ref="' + escapeHtml(payRefNo) + '" ';
                html += '    style="background: #00a859; color: #ffffff; border: none; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.2s ease;" ';
                html += '    onmouseover="this.style.background=\'#008c4a\'" onmouseout="this.style.background=\'#00a859\'">';
                html += '    <i class="fas fa-credit-card" style="margin-right: 6px;"></i>Pay Now';
                html += '  </button>';
            }

            html += '</div>';
            html += '</div>';
        }

        $('#ordersCards').html(html);
    }

    // =====================================================================
    // Render Pagination
    // =====================================================================
    function renderPagination(pagination) {
        var currentPage = pagination.current_page || ordersState.page;
        var totalPages = pagination.total_pages || 1;
        var total = pagination.total || 0;

        if (totalPages <= 1) {
            $('#ordersPagination').hide();
            return;
        }

        var html = '<div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 24px;">';

        // Start button (hidden on first page)
        if (currentPage > 1) {
            html += '<button type="button" class="js-orders-page" data-page="1" ';
            html += 'style="background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 10px 16px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s ease;" ';
            html += 'onmouseover="this.style.borderColor=\'#000000\'" onmouseout="this.style.borderColor=\'#e5e5e5\'">';
            html += '<i class="fas fa-angle-double-left"></i></button>';
        }

        // Previous button
        if (currentPage > 1) {
            html += '<button type="button" class="js-orders-page" data-page="' + (currentPage - 1) + '" ';
            html += 'style="background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 10px 16px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s ease;" ';
            html += 'onmouseover="this.style.borderColor=\'#000000\'" onmouseout="this.style.borderColor=\'#e5e5e5\'">';
            html += '<i class="fas fa-chevron-left"></i></button>';
        }

        // Page numbers
        var startPage = Math.max(1, currentPage - 2);
        var endPage = Math.min(totalPages, currentPage + 2);

        for (var p = startPage; p <= endPage; p++) {
            var isActive = p === currentPage;
            var bg = isActive ? '#000000' : '#ffffff';
            var color = isActive ? '#ffffff' : '#000000';
            var border = isActive ? '#000000' : '#e5e5e5';

            html += '<button type="button" class="js-orders-page" data-page="' + p + '" ';
            html += 'style="background: ' + bg + '; color: ' + color + '; border: 1px solid ' + border + '; ';
            html += 'padding: 10px 16px; font-size: 12px; font-weight: 600; cursor: pointer; min-width: 40px;"';
            if (!isActive) {
                html += ' onmouseover="this.style.borderColor=\'#000000\'" onmouseout="this.style.borderColor=\'#e5e5e5\'"';
            }
            html += '>' + p + '</button>';
        }

        // Next button
        if (currentPage < totalPages) {
            html += '<button type="button" class="js-orders-page" data-page="' + (currentPage + 1) + '" ';
            html += 'style="background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 10px 16px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s ease;" ';
            html += 'onmouseover="this.style.borderColor=\'#000000\'" onmouseout="this.style.borderColor=\'#e5e5e5\'">';
            html += '<i class="fas fa-chevron-right"></i></button>';
        }

        // End button (hidden on last page)
        if (currentPage < totalPages) {
            html += '<button type="button" class="js-orders-page" data-page="' + totalPages + '" ';
            html += 'style="background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 10px 16px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s ease;" ';
            html += 'onmouseover="this.style.borderColor=\'#000000\'" onmouseout="this.style.borderColor=\'#e5e5e5\'">';
            html += '<i class="fas fa-angle-double-right"></i></button>';
        }

        html += '</div>';
        html += '<div style="text-align: center; margin-top: 12px; font-size: 12px; color: #757575;">';
        html += 'Showing page ' + currentPage + ' of ' + totalPages + ' (' + total + ' orders)';
        html += '</div>';

        $('#ordersPagination').html(html).show();
    }

    // =====================================================================
    // Order Detail Modal
    // =====================================================================
    function showOrderDetail(orderId) {
        // Show modal with loading state
        $('#viewOrderModal').show();
        $('body').addClass('modal-open');
        $('#orderDetailLoading').show();
        $('#orderDetailContent').hide();
        $('#orderDetailError').hide();

        $.ajax({
            url: CONFIG.API_DETAIL,
            method: 'GET',
            data: { order_id: orderId },
            dataType: 'json',
            timeout: 15000
        })
            .done(function (resp) {
                console.log('Order detail response:', resp);

                var order = resp.data || resp.payload || resp;
                if (!order || !order.order) {
                    showOrderDetailError('Order not found.');
                    return;
                }

                renderOrderDetailModal(order);
            })
            .fail(function (xhr) {
                var msg = 'Failed to load order details.';
                try {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                } catch (e) { }
                showOrderDetailError(msg);
            });
    }

    function showOrderDetailError(message) {
        $('#orderDetailLoading').hide();
        $('#orderDetailContent').hide();
        $('#orderDetailError').show().find('.error-message').text(message);
    }

    function renderOrderDetailModal(data) {
        var order = data.order || {};
        var items = data.items || [];
        var address = data.address || {};
        var payment = data.payment || null;

        var orderId = order.OrderID || order.order_id || 0;
        var payRefNo = order.PayRefNo || order.pay_ref_no || 'N/A';
        var statusCode = order.StatusCode || order.status_code || '';
        var statusLabel = order.StatusLabel || order.status_label || statusCode;
        var orderDate = order.OrderDate || order.order_date || '';
        var expiresAt = order.ExpiresAt || order.expires_at || null;
        var beforePrice = parseFloat(order.BeforePrice || order.before_price || 0);
        var discountAmount = parseFloat(order.DiscountAmount || order.discount_amount || 0);
        var deliveryCharge = parseFloat(order.DeliveryCharge || order.delivery_charge || 0);
        var finalPrice = parseFloat(order.FinalPrice || order.final_price || 0);
        var promoName = order.PromoName || order.promo_name || null;
        var promoCode = order.PromoCodeValue || order.promo_code || null;

        var isPending = statusCode === 'PENDING_PAYMENT';
        var expired = isExpired(expiresAt);

        // Header
        var headerHtml = '<div style="margin-bottom: 24px; padding-bottom: 20px; border-bottom: 1px solid #e5e5e5;">';
        headerHtml += '<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">';
        headerHtml += '  <div>';
        headerHtml += '    <h3 style="margin: 0 0 8px 0; font-size: 20px; font-weight: 700; color: #000000;">Order ' + escapeHtml(payRefNo) + '</h3>';
        headerHtml += '    <div style="font-size: 13px; color: #757575;">Placed on ' + formatDate(orderDate) + '</div>';
        if (isPending && expiresAt && !expired) {
            headerHtml += '    <div style="font-size: 12px; color: #ff9800; margin-top: 6px;"><i class="fas fa-clock"></i> Pay before: ' + formatDate(expiresAt) + '</div>';
        }
        headerHtml += '  </div>';
        headerHtml += '  <div>' + getStatusBadgeHtml(statusCode, statusLabel) + '</div>';
        headerHtml += '</div>';
        headerHtml += '</div>';

        // Items table
        var itemsHtml = '<div style="margin-bottom: 24px;">';
        itemsHtml += '<h4 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 700; color: #000000; text-transform: uppercase; letter-spacing: 0.5px;">Order Items</h4>';
        itemsHtml += '<table style="width: 100%; border-collapse: collapse; font-size: 13px;">';
        itemsHtml += '<thead><tr style="background: #f5f5f5;">';
        itemsHtml += '<th style="text-align: left; padding: 12px; font-weight: 600; color: #000000;">Product</th>';
        itemsHtml += '<th style="text-align: center; padding: 12px; font-weight: 600; color: #000000;">Qty</th>';
        itemsHtml += '<th style="text-align: right; padding: 12px; font-weight: 600; color: #000000;">Unit Price</th>';
        itemsHtml += '<th style="text-align: right; padding: 12px; font-weight: 600; color: #000000;">Total</th>';
        itemsHtml += '</tr></thead><tbody>';

        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            var productName = item.ProductName || item.product_name || 'Product';
            var variantName = item.VariantName || item.variant_name || '';
            var qty = parseInt(item.Quantity || item.quantity || 1, 10);
            var unitPrice = parseFloat(item.UnitPrice || item.unit_price || 0);
            var lineTotal = parseFloat(item.LineTotal || item.line_total || (qty * unitPrice));

            itemsHtml += '<tr style="border-bottom: 1px solid #e5e5e5;">';
            itemsHtml += '<td style="padding: 12px;">';
            itemsHtml += escapeHtml(productName);
            if (variantName) {
                itemsHtml += '<div style="font-size: 12px; color: #757575; margin-top: 2px;">' + escapeHtml(variantName) + '</div>';
            }
            itemsHtml += '</td>';
            itemsHtml += '<td style="text-align: center; padding: 12px;">' + qty + '</td>';
            itemsHtml += '<td style="text-align: right; padding: 12px;">' + formatMoney(unitPrice) + '</td>';
            itemsHtml += '<td style="text-align: right; padding: 12px; font-weight: 600;">' + formatMoney(lineTotal) + '</td>';
            itemsHtml += '</tr>';
        }

        itemsHtml += '</tbody></table>';
        itemsHtml += '</div>';

        // Summary - title separate from content container
        var summaryHtml = '<div style="margin-bottom: 24px;">';
        summaryHtml += '<h4 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 700; color: #000000; text-transform: uppercase; letter-spacing: 0.5px;">Order Summary</h4>';
        summaryHtml += '<div style="background: #f5f5f5; padding: 20px;">';

        summaryHtml += '<div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px;">';
        summaryHtml += '<span style="color: #757575;">Subtotal</span>';
        summaryHtml += '<span style="color: #000000;">' + formatMoney(beforePrice) + '</span>';
        summaryHtml += '</div>';

        if (discountAmount > 0) {
            summaryHtml += '<div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px;">';
            summaryHtml += '<span style="color: #00a859;">Discount';
            if (promoCode) {
                summaryHtml += ' (' + escapeHtml(promoCode) + ')';
            }
            summaryHtml += '</span>';
            summaryHtml += '<span style="color: #00a859;">- ' + formatMoney(discountAmount) + '</span>';
            summaryHtml += '</div>';
        }

        summaryHtml += '<div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 13px;">';
        summaryHtml += '<span style="color: #757575;">Delivery</span>';
        if (deliveryCharge === 0) {
            summaryHtml += '<span style="color: #00a859; font-weight: 600;">FREE</span>';
        } else {
            summaryHtml += '<span style="color: #000000;">' + formatMoney(deliveryCharge) + '</span>';
        }
        summaryHtml += '</div>';

        summaryHtml += '<div style="display: flex; justify-content: space-between; padding-top: 12px; border-top: 1px solid #e5e5e5; font-size: 16px; font-weight: 700;">';
        summaryHtml += '<span style="color: #000000;">Total</span>';
        summaryHtml += '<span style="color: #000000;">' + formatMoney(finalPrice) + '</span>';
        summaryHtml += '</div>';

        summaryHtml += '</div>'; // close content container
        summaryHtml += '</div>'; // close section

        // Delivery Address - title separate from content container
        var addressHtml = '<div style="margin-bottom: 24px;">';
        addressHtml += '<h4 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 700; color: #000000; text-transform: uppercase; letter-spacing: 0.5px;">Delivery Address</h4>';

        // API returns: recipient_name, phone, address1, address2, address3, postcode, state, country
        var recipientName = address.recipient_name || address.Name || address.name || '';
        var phone = address.phone || address.ContactNo || address.contact_no || '';
        var addr1 = address.address1 || address.Address1 || '';
        var addr2 = address.address2 || address.Address2 || '';
        var postcode = address.postcode || address.Postcode || '';
        var state = address.state || address.State || '';
        var country = address.country || address.Country || 'Malaysia';

        addressHtml += '<div style="background: #f5f5f5; padding: 20px;">';
        if (recipientName) {
            addressHtml += '<div style="font-size: 13px; line-height: 1.6; color: #000000;">';
            addressHtml += '<div style="font-weight: 600;">' + escapeHtml(recipientName) + '</div>';
            if (phone) {
                addressHtml += '<div>' + escapeHtml(phone) + '</div>';
            }
            if (addr1) {
                addressHtml += '<div>' + escapeHtml(addr1) + '</div>';
            }
            if (addr2) {
                addressHtml += '<div>' + escapeHtml(addr2) + '</div>';
            }
            addressHtml += '<div>' + escapeHtml(postcode) + ' ' + escapeHtml(state) + '</div>';
            addressHtml += '<div>' + escapeHtml(country) + '</div>';
            addressHtml += '</div>';
        } else {
            addressHtml += '<div style="font-size: 13px; color: #757575;">Address not available</div>';
        }
        addressHtml += '</div>'; // close content container

        addressHtml += '</div>'; // close section

        // Payment Info - title separate from content container
        var paymentHtml = '<div>';
        paymentHtml += '<h4 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 700; color: #000000; text-transform: uppercase; letter-spacing: 0.5px;">Payment Information</h4>';

        // API returns: card_brand, card_last4, paid_at (lowercase)
        var paidAt = payment ? (payment.paid_at || payment.PaidAt || null) : null;

        paymentHtml += '<div style="background: #f5f5f5; padding: 20px;">';
        if (payment && paidAt) {
            var cardBrand = payment.card_brand || payment.CardBrand || 'Card';
            var cardLast4 = payment.card_last4 || payment.CardLast4 || '****';

            paymentHtml += '<div style="font-size: 13px; color: #000000;">';
            paymentHtml += '<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">';
            paymentHtml += '<i class="fas fa-credit-card" style="color: #000000;"></i>';
            paymentHtml += '<span>Paid with ' + escapeHtml(cardBrand) + ' •••• ' + escapeHtml(cardLast4) + '</span>';
            paymentHtml += '</div>';
            paymentHtml += '<div style="color: #757575; font-size: 12px;">Paid on ' + formatDate(paidAt) + '</div>';
            paymentHtml += '</div>';
        } else {
            paymentHtml += '<div style="font-size: 13px; color: #757575;">';
            paymentHtml += '<i class="fas fa-clock" style="margin-right: 6px;"></i>Not paid yet';
            paymentHtml += '</div>';
        }
        paymentHtml += '</div>'; // close content container

        paymentHtml += '</div>'; // close section

        // Combine and render
        $('#orderDetailContent').html(headerHtml + itemsHtml + summaryHtml + addressHtml + paymentHtml);
        $('#orderDetailLoading').hide();
        $('#orderDetailContent').show();
        $('#orderDetailError').hide();

        // Show/hide receipt buttons based on payment status
        var $receiptBtn = $('#generateReceiptBtn');
        var $emailBtn = $('#emailReceiptBtn');
        if (statusCode !== 'PENDING_PAYMENT' && statusCode !== 'EXPIRED' && statusCode !== 'CANCELLED') {
            $receiptBtn.data('order-id', orderId).show();
            $emailBtn.data('order-id', orderId).show();
        } else {
            $receiptBtn.hide();
            $emailBtn.hide();
        }
    }

    function closeOrderModal() {
        $('#viewOrderModal').hide();
        $('body').removeClass('modal-open');
        $('#generateReceiptBtn').hide().removeData('order-id');
        $('#emailReceiptBtn').hide().removeData('order-id');
    }

    // =====================================================================
    // Event Handlers
    // =====================================================================
    $(document).ready(function () {
        // Details button click
        $(document).on('click', '.js-order-details', function () {
            var orderId = $(this).data('order-id');
            if (orderId) {
                showOrderDetail(orderId);
            }
        });

        // Pay Now button click
        $(document).on('click', '.js-order-pay', function () {
            var orderRef = $(this).data('order-ref');
            if (orderRef) {
                window.location.href = CONFIG.PAY_URL + '?orderRefNo=' + encodeURIComponent(orderRef);
            }
        });

        // Pagination click
        $(document).on('click', '.js-orders-page', function () {
            var page = parseInt($(this).data('page'), 10);
            if (page && page !== ordersState.page) {
                // Smooth slide up - position orders section at 20% from top of viewport
                var $section = $('#orders-section');
                if ($section.length) {
                    var targetScroll = $section.offset().top - ($(window).height() * 0.2);
                    $('html, body').animate({ scrollTop: Math.max(0, targetScroll) }, 500, 'swing');
                }
                loadOrders(page);
            }
        });

        // Retry button
        $(document).on('click', '#ordersRetryBtn', function () {
            loadOrders(ordersState.page);
        });

        // Generate Receipt button click
        $(document).on('click', '#generateReceiptBtn', function () {
            var orderId = $(this).data('order-id');
            if (orderId) {
                window.open(CONFIG.RECEIPT_URL + '?order_id=' + orderId, '_blank');
            }
        });

        // Email Receipt button click
        $(document).on('click', '#emailReceiptBtn', function () {
            var $btn = $(this);
            var orderId = $btn.data('order-id');
            if (!orderId) return;

            // Show loading state
            var originalText = $btn.html();
            $btn.html('<i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i>Sending...');
            $btn.prop('disabled', true);

            $.ajax({
                url: CONFIG.EMAIL_RECEIPT_URL,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ order_id: orderId }),
                dataType: 'json'
            })
                .done(function (resp) {
                    var email = resp.data?.email || 'your email';
                    showAlertModal('Email Sent', 'Receipt sent to ' + email + '!', null, { type: 'success' });
                })
                .fail(function (xhr) {
                    var msg = 'Failed to send email.';
                    try {
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                    } catch (e) { }
                    showAlertModal('Error', msg, null, { type: 'error' });
                })
                .always(function () {
                    // Restore button
                    $btn.html(originalText);
                    $btn.prop('disabled', false);
                });
        });

        // Modal close
        $(document).on('click', '.js-close-order-modal', function () {
            closeOrderModal();
        });

        // Close modal on backdrop click
        $(document).on('click', '#viewOrderModal', function (e) {
            if (e.target === this) {
                closeOrderModal();
            }
        });

        // Close modal on Escape key
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $('#viewOrderModal').is(':visible')) {
                closeOrderModal();
            }
        });
    });

})(window, jQuery);
