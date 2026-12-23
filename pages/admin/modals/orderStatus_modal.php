<!-- ORDER STATUS MODAL -->
<div id="viewModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">Order Details <span id="viewOrderId" style="color: #ff6b00;"></span></div>
            <button class="close-modal" onclick="closeOrderModal()">&times;</button>
        </div>
        <div id="viewModalBody">
            <!-- Details loaded here -->
        </div>
        <div style="margin-top: 20px; text-align: right;">
            <button onclick="closeOrderModal()"
                style="padding: 10px 20px; border: 1px solid #ccc; background: white; border-radius: 4px; cursor: pointer;">Close</button>
        </div>
    </div>
</div>

<script>
    // Define allowed status transitions
    function getAllowedStatusTransitions(currentStatus) {
        var transitions = {
            'PENDING_PAYMENT': ['CANCELLED'],
            'PAID': ['SHIPPED', 'CANCELLED'],
            'SHIPPED': ['DELIVERED'],
            'DELIVERED': [],
            'CANCELLED': [],
            'EXPIRED': []
        };

        return transitions[currentStatus] || [];
    }

    // Get all possible statuses to show in dropdown (including disabled ones)
    function getAllStatusesForDropdown(currentStatus) {
        var allStatuses = ['PENDING_PAYMENT', 'PAID', 'SHIPPED', 'DELIVERED', 'CANCELLED', 'EXPIRED'];
        var allowedTransitions = getAllowedStatusTransitions(currentStatus);

        return $.map(allStatuses, function (status) {
            return {
                code: status,
                label: getStatusLabel(status),
                enabled: status === currentStatus || allowedTransitions.indexOf(status) !== -1,
                isCurrent: status === currentStatus
            };
        });
    }

    // Get status label for display
    function getStatusLabel(statusCode) {
        var labels = {
            'PENDING_PAYMENT': 'Pending Payment (System Only)',
            'PAID': 'Paid',
            'SHIPPED': 'Shipped',
            'DELIVERED': 'Delivered',
            'CANCELLED': 'Cancelled',
            'EXPIRED': 'Expired (System Only)'
        };
        return labels[statusCode] || statusCode;
    }

    // Open order details modal
    function openViewModal(orderId) {
        var $modalBody = $('#viewModalBody');
        $modalBody.html('<p style="text-align:center;"><i class="fas fa-spinner fa-spin" style="font-size: 24px; color: #ff6b00;"></i><br><small style="color: #757575;">Loading details...</small></p>');
        $('#viewOrderId').text('');
        $('#viewModal').css('display', 'flex');

        var API_BASE = '/Axis';
        var startTime = Date.now();
        var minDelay = 400; // minimum 400ms loading

        $.ajax({
            url: API_BASE + '/order/admin/detail?order_id=' + orderId,
            method: 'GET',
            dataType: 'json',
            success: function (res) {
                // Calculate remaining delay to ensure minimum 400ms
                var elapsed = Date.now() - startTime;
                var remainingDelay = Math.max(0, minDelay - elapsed);

                setTimeout(function () {
                    renderOrderDetails(res, $modalBody);
                }, remainingDelay);
            },
            error: function (err) {
                var elapsed = Date.now() - startTime;
                var remainingDelay = Math.max(0, minDelay - elapsed);

                setTimeout(function () {
                    $modalBody.html('<p style="color:red;">Error loading details. Please check console.</p>');
                    console.error(err);
                }, remainingDelay);
            }
        });
    }

    // Render order details (extracted from openViewModal for clean code)
    function renderOrderDetails(res, $modalBody) {
        if (!res.success) {
            $modalBody.html('<p style="color:red;">' + res.message + '</p>');
            return;
        }
        var d = res.payload;
        var order = d.order;
        var addr = d.address;
        var items = d.items || [];
        var payment = d.payment;

        $('#viewOrderId').text(order.pay_ref_no || '#' + order.order_id);

        var html = '';

        // SECTION: Customer Info
        html += '<div class="order-detail-section">' +
            '<div class="order-detail-title">Customer Information</div>' +
            '<div class="detail-grid">' +
            '<div class="detail-item"><label>Customer Name</label><span>' + escapeHtml(order.username || 'Guest') + '</span></div>' +
            (order.email ? '<div class="detail-item"><label>Email</label><span>' + escapeHtml(order.email) + '</span></div>' : '') +
            '</div></div>';

        // SECTION: Info & Status
        var st = getStatusStyle(order.status_code);
        html += '<div class="order-detail-section">' +
            '<div class="order-detail-title">Order Info</div>' +
            '<div class="detail-grid">' +
            '<div class="detail-item"><label>Order Date</label><span>' + order.order_date + '</span></div>' +
            '<div class="detail-item"><label>Status</label>' +
            '<span style="color:' + st.text + '; font-weight:700;">' + (order.status_label || order.status_code) + '</span></div>' +
            '<div class="detail-item"><label>Payment Ref</label><span>' + (order.pay_ref_no || '-') + '</span></div>' +
            '</div></div>';

        // SECTION: Customer Address
        html += '<div class="order-detail-section">' +
            '<div class="order-detail-title">Shipping Address</div>' +
            '<div style="font-size:14px; line-height:1.5; color:#333;">' +
            '<strong>' + escapeHtml(addr.recipient_name) + '</strong><br>' +
            escapeHtml(addr.address1) + '<br>' +
            (addr.address2 ? escapeHtml(addr.address2) + '<br>' : '') +
            escapeHtml(addr.postcode) + ', ' + escapeHtml(addr.state) + ', ' + escapeHtml(addr.country) + '<br>' +
            'Phone: ' + escapeHtml(addr.phone) +
            '</div></div>';

        // SECTION: Items
        var itemsHtml = '';
        $.each(items, function (i, item) {
            itemsHtml += '<tr>' +
                '<td><strong>' + escapeHtml(item.product_name) + '</strong>' +
                '<span style="color:#999; font-size:11px;">(' + escapeHtml(item.variant_name || '-') + ')</span></td>' +
                '<td style="text-align:center;">x' + item.quantity + '</td>' +
                '<td style="text-align:right;">RM' + parseFloat(item.unit_price).toFixed(2) + '</td>' +
                '<td style="text-align:right; font-weight:600;">RM' + parseFloat(item.line_total).toFixed(2) + '</td>' +
                '</tr>';
        });

        html += '<div class="order-detail-section">' +
            '<div class="order-detail-title">Order Items</div>' +
            '<table class="item-list">' +
            '<thead><tr><th>Item</th><th style="width:50px; text-align:center;">Qty</th><th style="width:80px; text-align:right;">Price</th><th style="width:80px; text-align:right;">Total</th></tr></thead>' +
            '<tbody>' + itemsHtml + '</tbody>' +
            '<tfoot style="border-top:2px solid #eee;">' +
            '<tr><td colspan="3" style="text-align:right; padding-top:10px; color:#666;">Subtotal</td><td style="text-align:right; padding-top:10px;">RM' + parseFloat(order.before_price).toFixed(2) + '</td></tr>' +
            '<tr><td colspan="3" style="text-align:right; color:#666;">Discount</td><td style="text-align:right;">-RM' + parseFloat(order.discount_amount).toFixed(2) + '</td></tr>' +
            '<tr><td colspan="3" style="text-align:right; color:#666;">Delivery</td><td style="text-align:right;">+RM' + parseFloat(order.delivery_charge).toFixed(2) + '</td></tr>' +
            '<tr><td colspan="3" style="text-align:right; font-weight:700; font-size:15px; color:#000;">Total</td><td style="text-align:right; font-weight:700; font-size:15px; color:#000;">RM' + parseFloat(order.final_price).toFixed(2) + '</td></tr>' +
            '</tfoot></table></div>';

        // SECTION: Payment (if exists)
        if (payment) {
            var brand = payment.card_brand ? payment.card_brand.toUpperCase() : 'Card';
            var last4 = payment.card_last4 || '????';
            var paidAt = payment.paid_at || '-';
            html += '<div class="order-detail-section">' +
                '<div class="order-detail-title">Payment Info</div>' +
                '<div class="detail-grid">' +
                '<div class="detail-item"><label>Method</label><span>' + brand + ' **** ' + last4 + '</span></div>' +
                '<div class="detail-item"><label>Paid At</label><span>' + paidAt + '</span></div>' +
                '</div></div>';
        }

        // SECTION: Admin Update Status
        var statusesForDropdown = getAllStatusesForDropdown(order.status_code);
        var isFinalState = ['DELIVERED', 'CANCELLED', 'EXPIRED'].indexOf(order.status_code) !== -1;
        var allowedTransitions = getAllowedStatusTransitions(order.status_code);

        var statusOptions = '';
        $.each(statusesForDropdown, function (i, status) {
            var selected = status.isCurrent ? 'selected' : '';
            var disabled = !status.enabled ? 'disabled' : '';
            var style = !status.enabled ? 'color: #999; font-style: italic;' : '';
            statusOptions += '<option value="' + status.code + '" ' + selected + ' ' + disabled + ' style="' + style + '">' + status.label + '</option>';
        });

        // Warning message based on current status
        var warningNote = '';
        if (isFinalState) {
            warningNote = '<strong>⚠️ This order is in a final state and cannot be modified.</strong>';
        } else if (order.status_code === 'PENDING_PAYMENT') {
            warningNote = '<strong>Note:</strong> Pending Payment → Paid transition happens automatically when payment is received. You can only cancel this order.';
        } else {
            warningNote = '<strong>Note:</strong> Grayed out statuses cannot be manually selected. Status changes are permanent.';
        }

        html += '<div class="status-update-box">' +
            '<div class="status-update-header">Manage Order Status</div>' +
            '<div class="status-controls">' +
            '<input type="hidden" id="modalOrderId" value="' + order.order_id + '">' +
            '<input type="hidden" id="modalCurrentStatus" value="' + order.status_code + '">' +
            '<select id="modalStatusSelect" style="flex:1; padding:10px; border:1px solid #ddd; border-radius:4px; font-size:14px;"' + (isFinalState ? ' disabled' : '') + '>' +
            statusOptions +
            '</select>' +
            '<button onclick="submitStatusUpdate()" id="updateStatusBtn" style="background:#ff6b00; color:white; border:none; padding:10px 20px; border-radius:4px; font-weight:700; cursor:pointer;"' + (isFinalState || allowedTransitions.length === 0 ? ' disabled' : '') + '>' +
            'Update</button></div>' +
            '<p style="font-size:12px; color:#999; margin-top:8px; margin-bottom:0;">' + warningNote + '</p></div>';

        $modalBody.html(html);
    }

    // Submit status update
    function submitStatusUpdate() {
        var orderId = $('#modalOrderId').val();
        var currentStatusCode = $('#modalCurrentStatus').val();
        var $select = $('#modalStatusSelect');
        var newStatus = $select.val();
        var newStatusLabel = $select.find('option:selected').text();
        var $btn = $('#updateStatusBtn');

        // Validate if status change is allowed
        var allowedStatuses = getAllowedStatusTransitions(currentStatusCode);
        if (allowedStatuses.indexOf(newStatus) === -1) {
            var errorMessage = 'Cannot change status from "' + getStatusLabel(currentStatusCode) + '" to "' + newStatusLabel + '". This transition is not allowed.';

            // Special message for PENDING_PAYMENT → PAID
            if (currentStatusCode === 'PENDING_PAYMENT' && newStatus === 'PAID') {
                errorMessage = '⚠️ Cannot manually change status to PAID. This status is automatically updated by the system when payment is received through the payment gateway.';
            }
            // Special message for PENDING_PAYMENT → EXPIRED
            else if (currentStatusCode === 'PENDING_PAYMENT' && newStatus === 'EXPIRED') {
                errorMessage = '⚠️ Cannot manually mark as EXPIRED. This status is automatically set by the system when the payment timer expires.';
            }

            showConfirmModal(
                'Invalid Status Change',
                errorMessage,
                {
                    confirmText: 'OK',
                    cancelText: null,
                    isDanger: true
                }
            );
            return;
        }

        // Check if no change
        if (currentStatusCode === newStatus) {
            showConfirmModal(
                'No Change',
                'The selected status is the same as the current status.',
                {
                    confirmText: 'OK',
                    cancelText: null,
                    isDanger: false
                }
            );
            return;
        }

        // Special warnings for certain transitions
        var warningMessage = 'Are you sure you want to change the order status to "' + newStatusLabel + '"?';
        var isDangerousChange = false;

        if (newStatus === 'CANCELLED') {
            warningMessage = '⚠️ Are you sure you want to CANCEL this order? This action is final and cannot be undone.';
            isDangerousChange = true;
        } else if (newStatus === 'DELIVERED') {
            warningMessage = 'Are you sure you want to mark this order as DELIVERED? This is a final state and cannot be changed later.';
        }

        // Show confirmation modal
        var API_BASE = '/Axis';
        showConfirmModal(
            'Confirm Status Change',
            warningMessage,
            {
                confirmText: 'Update Status',
                cancelText: 'Cancel',
                isDanger: isDangerousChange,
                onConfirm: function () {
                    // Loading state
                    var originalText = $btn.text();
                    $btn.text('Updating...').prop('disabled', true);

                    $.ajax({
                        url: API_BASE + '/order/admin/update-status',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ order_id: orderId, status_code: newStatus }),
                        dataType: 'json',
                        success: function (res) {
                            $btn.text(originalText).prop('disabled', false);

                            if (res.success) {
                                showConfirmModal(
                                    'Success',
                                    'Order status updated successfully!',
                                    {
                                        confirmText: 'OK',
                                        cancelText: null,
                                        onConfirm: function () {
                                            closeOrderModal();
                                            loadOrders(1);
                                        }
                                    }
                                );
                            } else {
                                showConfirmModal(
                                    'Error',
                                    res.message || 'Failed to update status.',
                                    {
                                        confirmText: 'OK',
                                        cancelText: null,
                                        isDanger: true
                                    }
                                );
                            }
                        },
                        error: function (err) {
                            console.error(err);
                            $btn.text(originalText).prop('disabled', false);
                            showConfirmModal(
                                'Error',
                                'Error updating status. Please try again.',
                                {
                                    confirmText: 'OK',
                                    cancelText: null,
                                    isDanger: true
                                }
                            );
                        }
                    });
                }
            }
        );
    }

    // Close order modal
    function closeOrderModal() {
        $('#viewModal').hide();
    }

    // Close modal on click outside
    $(document).on('click', '.modal-overlay', function (e) {
        if ($(e.target).hasClass('modal-overlay')) {
            $(this).hide();
        }
    });
</script>