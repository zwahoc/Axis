<?php
require_once __DIR__ . '/../../config/config.php';

// Set page variables
$current_page = 'orders';
$page_title = 'Order Management';
$page_icon = 'fas fa-shopping-cart';

include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<!-- Include Confirm Modal -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<style>
    /* Modal Styles */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }

    .modal-content {
        background: white;
        padding: 30px;
        border-radius: 8px;
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        border-bottom: 1px solid #eee;
        padding-bottom: 15px;
    }

    .modal-title {
        font-size: 20px;
        font-weight: 700;
        color: #333;
    }

    .close-modal {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #666;
    }

    .order-detail-section {
        margin-bottom: 25px;
    }

    .order-detail-title {
        font-size: 14px;
        font-weight: 700;
        color: #666;
        text-transform: uppercase;
        margin-bottom: 10px;
        border-bottom: 2px solid #ff6b00;
        display: inline-block;
        padding-bottom: 3px;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }

    .detail-item label {
        display: block;
        font-size: 11px;
        color: #999;
        margin-bottom: 2px;
    }

    .detail-item span {
        font-size: 14px;
        color: #333;
        font-weight: 500;
    }

    .item-list {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    .item-list th {
        text-align: left;
        font-size: 12px;
        color: #666;
        padding: 5px;
        border-bottom: 1px solid #eee;
    }

    .item-list td {
        padding: 8px 5px;
        font-size: 13px;
        border-bottom: 1px solid #f9f9f9;
        vertical-align: top;
    }

    /* Update Status Section */
    .status-update-box {
        background: #f9f9f9;
        border: 1px solid #e5e5e5;
        border-radius: 6px;
        padding: 15px;
        margin-top: 20px;
    }

    .status-update-header {
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 10px;
        color: #333;
    }

    .status-controls {
        display: flex;
        gap: 10px;
    }
</style>

<!-- Main Content -->
<div id="mainContent" class="main-content" style="padding: 100px 40px 40px 40px; min-height: 100vh;">

    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h2 style="margin: 0 0 10px 0; font-size: 28px; font-weight: 800; color: #000;">Manage Orders</h2>
            <p style="margin: 0; color: #757575; font-size: 14px;">View and manage customer orders</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div style="background: #ffffff; border: 2px solid #e5e5e5; padding: 25px; margin-bottom: 30px;">
        <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">

            <!-- Generic Search -->
            <div style="flex: 1; min-width: 200px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 8px;">
                    Search Orders
                </label>
                <input type="text" id="filterSearch" placeholder="Name, Product, or Order Ref..."
                    oninput="debouncedLoadOrders()"
                    style="width: 100%; padding: 12px 18px; border: 2px solid #e5e5e5; font-size: 14px; box-sizing: border-box;">
            </div>

            <!-- Custom Date Picker Trigger -->
            <div style="min-width: 220px; position: relative;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 8px;">
                    Date Range
                </label>
                <button id="datePickerBtn" onclick="toggleDatePicker()"
                    style="width: 100%; padding: 12px 18px; border: 2px solid #e5e5e5; background: #fff; text-align: left; font-size: 14px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                    <span id="dateLabel">All Time</span>
                    <i class="fas fa-calendar-alt" style="color: #757575;"></i>
                </button>

                <!-- Date Picker Popover -->
                <div id="datePopover"
                    style="display: none; position: absolute; top: 100%; left: 0; width: 300px; background: white; border: 1px solid #ddd; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 15px; z-index: 1000; margin-top: 5px; border-radius: 4px; box-sizing: border-box;">
                    <div style="margin-bottom: 10px;">
                        <label style="font-size: 12px; color: #666; display: block; margin-bottom: 4px;">Start
                            Date</label>
                        <input type="date" id="dateStart" onchange="validateAndLoadDate()"
                            style="width: 100%; padding: 8px; border: 1px solid #eee; box-sizing: border-box; font-size: 13px;">
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label style="font-size: 12px; color: #666; display: block; margin-bottom: 4px;">End
                            Date</label>
                        <input type="date" id="dateEnd" onchange="validateAndLoadDate()"
                            style="width: 100%; padding: 8px; border: 1px solid #eee; box-sizing: border-box; font-size: 13px;">
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <button onclick="clearDateFilter()"
                            style="padding: 5px 10px; font-size: 12px; background: none; border: none; color: #666; cursor: pointer; text-decoration: underline;">Clear</button>
                        <button onclick="toggleDatePicker()"
                            style="padding: 6px 15px; font-size: 12px; background: #000; color: white; border: none; border-radius: 3px; cursor: pointer;">Done</button>
                    </div>
                </div>
            </div>

            <!-- Status -->
            <div style="min-width: 180px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 8px;">
                    Status
                </label>
                <select id="filterStatus" onchange="loadOrders(1)"
                    style="width: 100%; padding: 12px 18px; border: 2px solid #e5e5e5; font-size: 14px; cursor: pointer; box-sizing: border-box;">
                    <option value="">All Status</option>
                    <option value="PENDING_PAYMENT">Pending Payment</option>
                    <option value="PAID">Paid</option>
                    <option value="SHIPPED">Shipped</option>
                    <option value="DELIVERED">Delivered</option>
                    <option value="CANCELLED">Cancelled</option>
                    <option value="EXPIRED">Expired</option>
                </select>
            </div>

        </div>
    </div>

    <!-- Orders Table -->
    <div style="background: #ffffff; border: 2px solid #e5e5e5; overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead style="background: #f5f5f5;">
                <tr>
                    <th
                        style="padding: 20px 25px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #e5e5e5;">
                        Order ID</th>
                    <th
                        style="padding: 20px 25px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #e5e5e5;">
                        Customer/User</th>
                    <th
                        style="padding: 20px 25px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #e5e5e5;">
                        Email</th>
                    <th
                        style="padding: 20px 25px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #e5e5e5;">
                        Items</th>
                    <th
                        style="padding: 20px 25px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #e5e5e5;">
                        Total</th>
                    <th
                        style="padding: 20px 25px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #e5e5e5;">
                        Date</th>
                    <th
                        style="padding: 20px 25px; text-align: center; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #e5e5e5;">
                        Status</th>
                </tr>
            </thead>
            <tbody id="ordersTableBody">
                <!-- Content loaded via AJAX -->
                <tr>
                    <td colspan="6" style="padding: 40px; text-align: center; color: #757575;">Loading orders...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="paginationContainer"
        style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px;">
        <!-- Pagination controls loaded via JS -->
    </div>

</div>

<!-- Include Order Status Modal -->
<?php include __DIR__ . '/modals/orderStatus_modal.php'; ?>

<script>
    // Add admin-theme class to body for confirm modal styling
    document.body.classList.add('admin-theme');

    // Initial Load
    document.addEventListener('DOMContentLoaded', () => {
        loadOrders(1);

        // Close date popover if clicking outside
        document.addEventListener('click', function (event) {
            const popover = document.getElementById('datePopover');
            const btn = document.getElementById('datePickerBtn');
            // If click is outside popover AND outside button
            if (popover && popover.style.display === 'block' && !popover.contains(event.target) && !btn.contains(event.target)) {
                popover.style.display = 'none';
            }
        });
    });

    const API_BASE = '/Axis';
    let searchTimeout;

    // --- 1. FETCH ORDERS ---
    function loadOrders(page) {
        const searchVal = document.getElementById('filterSearch').value;
        const statusVal = document.getElementById('filterStatus').value;
        const startVal = document.getElementById('dateStart').value;
        const endVal = document.getElementById('dateEnd').value;

        const tbody = document.getElementById('ordersTableBody');

        // Show loading
        tbody.innerHTML = '<tr><td colspan="6" style="padding: 40px; text-align: center; color: #757575;">Loading...</td></tr>';

        // Build URL
        let url = `${API_BASE}/order/admin/list?page=${page}&per_page=7`;
        if (searchVal) url += `&search=${encodeURIComponent(searchVal)}`;
        if (statusVal) url += `&status=${encodeURIComponent(statusVal)}`;
        if (startVal) url += `&start_date=${encodeURIComponent(startVal)}`;
        if (endVal) url += `&end_date=${encodeURIComponent(endVal)}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                // Add 400ms delay so user can see loading state
                setTimeout(() => {
                    if (data.data) {
                        renderTable(data.data, data.meta || data.pagination || {});
                    } else {
                        renderTable(data.orders || [], data);
                    }
                }, 400);
            })
            .catch(err => {
                console.error(err);
                tbody.innerHTML = '<tr><td colspan="6" style="padding: 40px; text-align: center; color: red;">Error loading orders.</td></tr>';
            });
    }

    // --- 2. FILTERS & SEARCH UI ---

    function debouncedLoadOrders() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            loadOrders(1);
        }, 400); // 400ms debounce
    }

    function toggleDatePicker() {
        const popover = document.getElementById('datePopover');
        popover.style.display = popover.style.display === 'none' ? 'block' : 'none';
    }

    function validateAndLoadDate() {
        const start = document.getElementById('dateStart').value;
        const end = document.getElementById('dateEnd').value;

        // Update label
        const label = document.getElementById('dateLabel');
        if (start && end) {
            label.innerText = `${start} to ${end}`;
            loadOrders(1);
        } else if (start) {
            label.innerText = `${start} - ...`;
            loadOrders(1);
        } else if (end) {
            label.innerText = `... - ${end}`;
        } else {
            label.innerText = 'All Time';
            loadOrders(1);
        }
    }

    function clearDateFilter() {
        document.getElementById('dateStart').value = '';
        document.getElementById('dateEnd').value = '';
        document.getElementById('dateLabel').innerText = 'All Time';
        loadOrders(1);
        toggleDatePicker(); // Close
    }


    function renderTable(orders, meta) {
        const tbody = document.getElementById('ordersTableBody');
        tbody.innerHTML = '';

        if (!orders || orders.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="padding: 40px; text-align: center; color: #757575;">No orders found.</td></tr>';
            document.getElementById('paginationContainer').innerHTML = '';
            return;
        }

        orders.forEach(order => {
            const tr = document.createElement('tr');
            tr.style.cssText = 'border-bottom: 1px solid #e5e5e5; transition: background 0.2s ease; cursor: pointer;';
            tr.onmouseover = () => tr.style.background = '#fafafa';
            tr.onmouseout = () => tr.style.background = '#ffffff';

            // Interaction: Open details on row click
            tr.onclick = (e) => {
                // Ignore clicks on buttons inside the row if any (though we removed actions col)
                if (e.target.tagName !== 'BUTTON' && e.target.tagName !== 'A') {
                    openViewModal(order.order_id);
                }
            };

            // Status Styling
            const st = getStatusStyle(order.status_code);
            const statusBadge = `<span style="padding: 6px 16px; background: ${st.bg}; color: ${st.text}; font-size: 11px; font-weight: 700; text-transform: uppercase; border-radius: 20px;">${order.status_label || order.status_code}</span>`;

            // Date Format
            const dateObj = new Date(order.order_date);
            const dateStr = dateObj.toLocaleDateString();
            const timeStr = dateObj.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            tr.innerHTML = `
                <td style="padding: 20px 25px; font-size: 14px; font-weight: 700; color: #ff6b00;">${order.pay_ref_no || order.order_id}</td>
                <td style="padding: 20px 25px; font-size: 14px; color: #000; font-weight: 600;">
                    ${escapeHtml(order.username || 'Guest')}<br>
                </td>
                <td style="padding: 20px 25px; font-size: 14px; color: #757575;">${order.email}</td>
                <td style="padding: 20px 25px; font-size: 14px; color: #757575;">${order.item_count} items</td>
                <td style="padding: 20px 25px; font-size: 14px; font-weight: 700; color: #000;">RM${parseFloat(order.final_price).toFixed(2)}</td>
                <td style="padding: 20px 25px; font-size: 13px; color: #757575;">${dateStr}<br><span style="font-size: 11px; color: #999;">${timeStr}</span></td>
                <td style="padding: 20px 25px; text-align: center;">${statusBadge}</td>
            `;
            tbody.appendChild(tr);
        });

        renderPagination(meta);
    }

    function renderPagination(meta) {
        const container = document.getElementById('paginationContainer');
        const totalPages = meta.total_pages || meta.last_page || 1;
        const currentPage = meta.page || meta.current_page || 1;
        const totalRecords = meta.total || 0;
        const perPage = meta.per_page || 7;

        // Calculate showing range
        const start = (currentPage - 1) * perPage + 1;
        const end = Math.min(currentPage * perPage, totalRecords);

        // Info text
        let infoHtml = `
            <div style="font-size: 14px; color: #757575;">
                Showing ${start} to ${end} of ${totalRecords} orders
            </div>
        `;

        // Build pagination buttons
        let buttonsHtml = '';

        // Previous button
        if (currentPage > 1) {
            buttonsHtml += `
                <button onclick="loadOrders(${currentPage - 1})"
                        style="background: #ffffff; border: 2px solid #e5e5e5; color: #000000; padding: 10px 18px; font-weight: 700; cursor: pointer; font-size: 14px; transition: all 0.2s ease;"
                        onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                        onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'">
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
            `;
        }

        // Page numbers (show 7 at a time: current ± 3)
        const startPage = Math.max(1, currentPage - 3);
        const endPage = Math.min(totalPages, currentPage + 3);

        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === currentPage;
            const bg = isActive ? '#ff6b00' : '#ffffff';
            const border = isActive ? '#ff6b00' : '#e5e5e5';
            const color = isActive ? '#ffffff' : '#000000';
            const hover = isActive ? '' : `onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'" onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'"`;

            buttonsHtml += `
                <button onclick="loadOrders(${i})"
                        style="background: ${bg}; border: 2px solid ${border}; color: ${color}; padding: 10px 16px; font-weight: 700; cursor: pointer; font-size: 14px; min-width: 45px; text-align: center; transition: all 0.2s ease; margin-left: 8px;"
                        ${hover}>
                    ${i}
                </button>
            `;
        }

        // Next button
        if (currentPage < totalPages) {
            buttonsHtml += `
                <button onclick="loadOrders(${currentPage + 1})"
                        style="background: #ffffff; border: 2px solid #e5e5e5; color: #000000; padding: 10px 18px; font-weight: 700; cursor: pointer; font-size: 14px; transition: all 0.2s ease; margin-left: 8px;"
                        onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                        onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#000000'">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            `;
        }

        container.innerHTML = `
            ${infoHtml}
            <div style="display: flex; gap: 8px;">
                ${buttonsHtml}
            </div>
        `;
    }

    function getStatusStyle(status) {
        const colors = {
            'PAID': { bg: '#e6f7ed', text: '#00a859' },
            'PENDING_PAYMENT': { bg: '#fff9e6', text: '#ffc107' },
            'PROCESSING': { bg: '#fff5e6', text: '#ff9800' },
            'SHIPPED': { bg: '#e3f2fd', text: '#2196f3' },
            'DELIVERED': { bg: '#e8eaf6', text: '#3f51b5' },
            'CANCELLED': { bg: '#ffebee', text: '#f44336' },
            'EXPIRED': { bg: '#eeeeee', text: '#9e9e9e' }
        };
        return colors[status] || { bg: '#f5f5f5', text: '#757575' };
    }

    function escapeHtml(text) {
        if (!text) return '';
        text = String(text);
        return text.replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>

</body>

</html>