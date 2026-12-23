<?php
// Config and Autoloader are already loaded by index.php
use App\Classes\Reports;

// Set page variables
$current_page = 'reports';
$page_title = 'Analytics Dashboard';
$page_icon = 'fas fa-chart-pie';

// Load categories for filter
$categoryObj = new \App\Classes\Category();
$categories = $categoryObj->getAll();

// Include header
include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<style>
    /* Reset & Base Styles */
    * {
        box-sizing: border-box;
    }

    body {
        font-family: 'Helvetica Neue', Arial, sans-serif;
        background-color: #f5f5f5;
        margin: 0;
        padding: 0;
        color: #333;
    }

    /* Layout Container */
    .main-content {
        margin-left: 280px;
        padding: 110px 40px 40px 40px;
        transition: margin-left 0.3s ease;
        min-height: 100vh;
        position: relative;
        z-index: 1;
    }

    .main-content-expanded {
        margin-left: 0;
    }

    /* Grid System */
    .dashboard-grid {
        display: grid;
        gap: 30px;
        margin-bottom: 30px;
    }

    .grid-4-cols {
        grid-template-columns: repeat(4, 1fr);
    }

    .grid-2-1-cols {
        grid-template-columns: 2fr 1fr;
    }

    .grid-2-cols {
        grid-template-columns: 1fr 1fr;
    }

    /* Cards */
    .card {
        background: #ffffff;
        padding: 30px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
        border: 1px solid #e5e5e5;
        height: 100%;
        display: flex;
        flex-direction: column;
        position: relative;
    }

    /* Typography */
    .section-title {
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #000;
        margin: 0 0 25px 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    /* KPI Cards */
    .kpi-card {
        display: flex;
        align-items: center;
        gap: 20px;
        border-left: 4px solid transparent;
        transition: all 0.2s;
    }

    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .kpi-icon {
        width: 60px;
        height: 60px;
        background: #fff5f0;
        color: #ff6b00;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        border-radius: 8px;
    }

    .kpi-value {
        font-size: 28px;
        font-weight: 900;
        color: #000;
        line-height: 1.1;
        margin-bottom: 5px;
        text-align: center;
    }

    .kpi-label {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #757575;
        font-weight: 600;
    }

    /* Tables */
    .custom-table {
        width: 100%;
        border-collapse: collapse;
    }

    .custom-table th {
        text-align: left;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #999;
        font-weight: 700;
        padding-bottom: 15px;
        border-bottom: 2px solid #ff6b00;
    }

    .custom-table td {
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
        font-size: 14px;
        font-weight: 500;
    }

    .custom-table tr:last-child td {
        border-bottom: none;
    }

    .text-right {
        text-align: right;
    }

    /* Controls */
    .select-control {
        padding: 8px 12px;
        border: 1px solid #ddd;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        color: #333;
        background: #fff;
        cursor: pointer;
        outline: none;
    }

    .select-control:focus {
        border-color: #ff6b00;
    }

    .btn-outline {
        background: transparent;
        border: 1px solid #ff6b00;
        color: #ff6b00;
        padding: 6px 15px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-outline:hover {
        background: #ff6b00;
        color: #fff;
    }

    /* Category Filters */
    .cat-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
    }

    .cat-btn {
        padding: 8px 16px;
        background: #fff;
        border: 1px solid #e5e5e5;
        font-size: 12px;
        font-weight: 600;
        color: #757575;
        cursor: pointer;
        transition: all 0.2s;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .cat-btn:hover,
    .cat-btn.active {
        background: #ff6b00;
        color: #fff;
        border-color: #ff6b00;
    }

    /* Responsive */
    @media (max-width: 1400px) {
        .grid-4-cols {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 992px) {
        .main-content {
            margin-left: 0;
            padding: 100px 20px 20px 20px;
        }

        .grid-2-1-cols,
        .grid-2-cols {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 576px) {
        .grid-4-cols {
            grid-template-columns: 1fr;
        }
    }

    @media print {

        /* Hide non-printable elements */
        #sidebar,
        #topnav,
        .no-print,
        .select-control,
        .cat-filters {
            display: none !important;
        }

        /* Reset layout for print */
        body {
            background: #fff !important;
        }

        .main-content {
            margin: 0 !important;
            padding: 20px !important;
            width: 100% !important;
        }

        /* Card styling for print */
        .card {
            border: 1px solid #ddd !important;
            box-shadow: none !important;
            break-inside: avoid;
            margin-bottom: 20px !important;
        }

        /* Show print header */
        .print-header {
            display: block !important;
        }

        /* Chart images for print */
        .print-chart-img {
            display: block !important;
            max-width: 100%;
            height: auto;
        }

        canvas {
            display: none !important;
        }

        /* Grid adjustments for print */
        .dashboard-grid {
            display: block !important;
        }

        .dashboard-grid>* {
            margin-bottom: 20px;
        }

        /* Page breaks */
        .page-break {
            page-break-before: always;
        }
    }

    /* Print header (hidden on screen) */
    .print-header {
        display: none;
        text-align: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #ff6b00;
    }

    .print-header h1 {
        margin: 0 0 10px 0;
        font-size: 24px;
        color: #000;
    }

    .print-header p {
        margin: 0;
        color: #757575;
        font-size: 14px;
    }

    /* Print button */
    .print-btn {
        background: #ff6b00;
        color: #fff;
        border: none;
        padding: 12px 24px;
        font-weight: 700;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }

    .print-btn:hover {
        background: #e55a00;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(255, 107, 0, 0.3);
    }

    /* Chart image placeholder (hidden on screen) */
    .print-chart-img {
        display: none;
    }
</style>

<div id="mainContent" class="main-content">

    <!-- Print Header (only visible when printing) -->
    <div class="print-header">
        <h1 id="report-print-title">AXIS Analytics Report</h1>
        <p>Generated on <span id="print-date"></span></p>
    </div>

    <!-- Print Dropdown Menu -->
    <div class="no-print" style="margin-bottom: 20px; text-align: right; position: relative;">
        <div style="display: inline-block; position: relative;">
            <button class="print-btn" onclick="togglePrintMenu()" id="printMenuBtn">
                <i class="fas fa-print"></i> Print Report <i class="fas fa-caret-down" style="margin-left: 5px;"></i>
            </button>
            <div id="printDropdown"
                style="display: none; position: absolute; top: 100%; right: 0; background: #fff; border: 1px solid #e5e5e5; box-shadow: 0 4px 15px rgba(0,0,0,0.1); min-width: 220px; z-index: 100;">
                <div
                    style="padding: 10px 15px; border-bottom: 1px solid #e5e5e5; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #757575; letter-spacing: 1px;">
                    Select Report</div>
                <a href="javascript:void(0)" onclick="openReportModal('revenue')"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #333; text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.2s;"
                    onmouseover="this.style.background='#fff5f0'; this.style.color='#ff6b00';"
                    onmouseout="this.style.background='transparent'; this.style.color='#333';">
                    <i class="fas fa-chart-bar" style="width: 20px; color: #ff6b00;"></i> Revenue Report
                </a>
                <a href="javascript:void(0)" onclick="openReportModal('sales')"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #333; text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.2s;"
                    onmouseover="this.style.background='#fff5f0'; this.style.color='#ff6b00';"
                    onmouseout="this.style.background='transparent'; this.style.color='#333';">
                    <i class="fas fa-shopping-cart" style="width: 20px; color: #ff6b00;"></i> Sales Report
                </a>
                <a href="javascript:void(0)" onclick="openReportModal('inventory')"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #333; text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.2s;"
                    onmouseover="this.style.background='#fff5f0'; this.style.color='#ff6b00';"
                    onmouseout="this.style.background='transparent'; this.style.color='#333';">
                    <i class="fas fa-boxes" style="width: 20px; color: #ff6b00;"></i> Inventory Report
                </a>
                <a href="javascript:void(0)" onclick="openReportModal('users')"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #333; text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.2s;"
                    onmouseover="this.style.background='#fff5f0'; this.style.color='#ff6b00';"
                    onmouseout="this.style.background='transparent'; this.style.color='#333';">
                    <i class="fas fa-users" style="width: 20px; color: #ff6b00;"></i> User Report
                </a>
                <div style="border-top: 1px solid #e5e5e5;">
                    <a href="javascript:void(0)" onclick="printReport()"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #333; text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.2s;"
                        onmouseover="this.style.background='#fff5f0'; this.style.color='#ff6b00';"
                        onmouseout="this.style.background='transparent'; this.style.color='#333';">
                        <i class="fas fa-file-alt" style="width: 20px; color: #757575;"></i> Full Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="dashboard-grid grid-4-cols">
        <!-- Revenue -->
        <div class="card kpi-card" style="border-left-color: #ff6b00;">
            <div class="kpi-icon"><i class="fas fa-dollar-sign"></i></div>
            <div>
                <div id="kpi-revenue" class="kpi-value">RM 0</div>
                <div class="kpi-label">Total Revenue</div>
            </div>
        </div>
        <!-- Users -->
        <div class="card kpi-card" style="border-left-color: #000;">
            <div class="kpi-icon" style="background: #f0f0f0; color: #000;"><i class="fas fa-users"></i></div>
            <div>
                <div id="kpi-users" class="kpi-value">0</div>
                <div class="kpi-label">New Users</div>
            </div>
        </div>
        <!-- Orders -->
        <div class="card kpi-card" style="border-left-color: #000;">
            <div class="kpi-icon" style="background: #f0f0f0; color: #000;"><i class="fas fa-shopping-bag"></i></div>
            <div>
                <div id="kpi-orders" class="kpi-value">-</div>
                <div class="kpi-label">Total Orders</div>
            </div>
        </div>
        <!-- Low Stock -->
        <div class="card kpi-card" style="border-left-color: #ff0000;">
            <div class="kpi-icon" style="background: #fff0f0; color: #ff0000;"><i
                    class="fas fa-exclamation-triangle"></i></div>
            <div>
                <div id="kpi-lowstock" class="kpi-value" style="color: #ff0000;">0</div>
                <div class="kpi-label">Low Stock</div>
            </div>
        </div>
    </div>

    <!-- Main Charts Row -->
    <div class="dashboard-grid grid-2-1-cols">
        <!-- Revenue Chart -->
        <div class="card">
            <div class="section-title">
                <span>Revenue Analytics</span>
                <select id="year-filter-revenue" class="select-control">
                    <?php for ($year = date('Y'); $year >= 2023; $year--): ?>
                        <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div style="height: 300px; width: 100%; position: relative;">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        <!-- Order Status -->
        <div class="card">
            <div class="section-title">Order Status</div>
            <div style="height: 250px; width: 100%; position: relative;">
                <canvas id="orderStatusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Secondary Row -->
    <div class="dashboard-grid grid-2-cols">
        <!-- User Growth -->
        <div class="card">
            <div class="section-title">
                <span>User Growth</span>
                <select id="year-filter-users" class="select-control">
                    <?php for ($year = date('Y'); $year >= 2023; $year--): ?>
                        <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div style="height: 250px; width: 100%; position: relative;">
                <canvas id="userGrowthChart"></canvas>
            </div>
        </div>
        <!-- Top Products -->
        <div class="card">
            <div class="section-title">
                <span>Top Selling Products</span>

            </div>
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-right">Sales</th>
                        <th class="text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody id="topProductsTable"></tbody>
            </table>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="dashboard-grid grid-2-1-cols">
        <!-- Categories -->
        <div class="card">
            <div class="section-title">Category Performance</div>
            <div id="category-filters" class="cat-filters">
                <button class="cat-btn active" data-cat="">All</button>
                <?php foreach (($categories ?? []) as $cat): ?>
                    <button class="cat-btn" data-cat="<?php echo htmlspecialchars($cat['Name']); ?>">
                        <?php echo htmlspecialchars($cat['Name']); ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <div id="category-container"
                style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
                <!-- Content -->
            </div>
        </div>
        <!-- Low Stock -->
        <div class="card" style="border-top: 4px solid #ff0000;">
            <div class="section-title" style="color: #ff0000;">Low Stock Alerts</div>
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Variant</th>
                        <th class="text-right">Qty</th>
                    </tr>
                </thead>
                <tbody id="lowStockTable"></tbody>
            </table>
        </div>
    </div>

</div>

<!-- Report Modal (Full Screen) -->
<div id="reportModal"
    style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 10000; overflow-y: auto;">
    <div style="background: #fff; max-width: 900px; margin: 40px auto; position: relative;">
        <!-- Modal Header -->
        <div
            style="background: #ff6b00; color: #fff; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center;">
            <h2 id="modalReportTitle"
                style="margin: 0; font-size: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
            </h2>
            <button onclick="closeReportModal()"
                style="background: none; border: none; color: #fff; font-size: 28px; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <!-- Modal Body -->
        <div id="modalReportBody" style="padding: 30px;">
            <!-- Content will be injected by JS -->
        </div>

        <!-- Modal Footer -->
        <div
            style="padding: 20px 30px; border-top: 1px solid #e5e5e5; display: flex; justify-content: flex-end; gap: 15px;">
            <button onclick="closeReportModal()"
                style="background: #fff; color: #757575; border: 2px solid #e5e5e5; padding: 12px 24px; font-weight: 600; font-size: 14px; cursor: pointer;">Cancel</button>
            <button onclick="printCurrentModal()"
                style="background: #ff6b00; color: #fff; border: none; padding: 12px 24px; font-weight: 700; font-size: 14px; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-print"></i> Print This Report
            </button>
        </div>
    </div>
</div>

<!-- Print-Only Report Container (hidden on screen, shown when printing modal) -->
<div id="printableReport" style="display: none;">
    <div style="text-align: center; margin-bottom: 30px; border-bottom: 3px solid #ff6b00; padding-bottom: 20px;">
        <h1 id="printReportTitle" style="margin: 0 0 10px 0; font-size: 24px; color: #000;">AXIS Report</h1>
        <p id="printReportDate" style="margin: 0; color: #757575; font-size: 14px;"></p>
    </div>
    <div id="printReportContent"></div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo rtrim(BASE_URL, "/"); ?>/assets/js/report-templates.js"></script>

<script>
    // Global baseUrl for all AJAX calls
    const baseUrl = '<?php echo rtrim(BASE_URL, "/"); ?>';

    $(document).ready(function () {

        // Chart Config
        Chart.defaults.font.family = "'Helvetica Neue', Arial, sans-serif";
        Chart.defaults.color = '#757575';

        // 1. Revenue
        function loadRevenue() {
            $.ajax({
                url: baseUrl + '/reports/monthly-revenue',
                data: { year: $('#year-filter-revenue').val() },
                success: function (res) {
                    if (res.success) {
                        const labels = res.data.map(d => d.monthName);
                        const data = res.data.map(d => d.revenue);
                        const total = data.reduce((a, b) => a + b, 0);
                        $('#kpi-revenue').text('RM ' + total.toLocaleString());

                        const ctx = document.getElementById('revenueChart').getContext('2d');
                        if (window.revChart) window.revChart.destroy();

                        window.revChart = new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'Revenue',
                                    data: data,
                                    backgroundColor: '#ff6b00',
                                    barThickness: 20
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
                                    x: { grid: { display: false } }
                                }
                            }
                        });
                    }
                }
            });
        }

        // 2. Users
        function loadUsers() {
            $.ajax({
                url: baseUrl + '/reports/user-growth',
                data: { year: $('#year-filter-users').val() },
                success: function (res) {
                    if (res.success) {
                        const data = new Array(12).fill(0);
                        (res.data || []).forEach(r => data[parseInt(r.month) - 1] = parseInt(r.count));
                        const total = data.reduce((a, b) => a + b, 0);
                        $('#kpi-users').text(total.toLocaleString());

                        const ctx = document.getElementById('userGrowthChart').getContext('2d');
                        if (window.userChart) window.userChart.destroy();

                        window.userChart = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                                datasets: [{
                                    data: data,
                                    borderColor: '#000000',
                                    backgroundColor: 'rgba(0,0,0,0.05)',
                                    fill: true,
                                    tension: 0,
                                    pointRadius: 4,
                                    pointBackgroundColor: '#fff',
                                    pointBorderColor: '#000',
                                    pointBorderWidth: 2
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
                                    x: { grid: { display: false } }
                                }
                            }
                        });
                    }
                }
            });
        }

        // 3. Order Status
        function loadOrderStatus() {
            $.ajax({
                url: baseUrl + '/reports/order-status',
                success: function (res) {
                    if (res.success) {
                        const total = res.data.reduce((a, b) => a + parseInt(b.count), 0);
                        $('#kpi-orders').text(total);

                        const ctx = document.getElementById('orderStatusChart').getContext('2d');
                        new Chart(ctx, {
                            type: 'doughnut',
                            data: {
                                labels: res.data.map(d => d.Label),
                                datasets: [{
                                    data: res.data.map(d => d.count),
                                    borderWidth: 0
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '70%',
                                plugins: {
                                    legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8, padding: 15 } }
                                }
                            }
                        });
                    }
                }
            });
        }

        // 4. Low Stock
        function loadLowStock() {
            $.ajax({
                url: baseUrl + '/reports/low-stock',
                data: { threshold: 10 },
                success: function (res) {
                    if (res.success) {
                        const items = res.data || [];
                        $('#kpi-lowstock').text(items.length);

                        const html = items.map(i => `
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="${i.image || '/Axis/assets/images/Axis_Default_Img.png'}" style="width:30px;height:30px;object-fit:cover;border:1px solid #eee;">
                                    <span style="color: #333;">${i.name}</span>
                                </div>
                            </td>
                            <td style="color: #757575;">${i.variant}</td>
                            <td class="text-right" style="font-weight: 700; color: #ff0000;">${i.quantity}</td>
                        </tr>
                    `).join('');
                        $('#lowStockTable').html(html || '<tr><td colspan="3" style="text-align:center; padding: 20px; color: #999;">Stock levels healthy</td></tr>');
                    }
                }
            });
        }

        // 5. Top Products
        function loadTopProducts() {
            $.ajax({
                url: baseUrl + '/reports/sales-item',
                success: function (res) {
                    if (res.success) {
                        const html = res.data.slice(0, 5).map(i => `
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="${i.image || '/Axis/assets/images/Axis_Default_Img.png'}" style="width:30px;height:30px;object-fit:cover;border:1px solid #eee;">
                                    <span style="color: #333;">${i.name}</span>
                                </div>
                            </td>
                            <td class="text-right" style="color: #757575;">${i.total_quantity}</td>
                            <td class="text-right" style="font-weight: 700; color: #000;">RM ${i.total_sales.toLocaleString()}</td>
                        </tr>
                    `).join('');
                        $('#topProductsTable').html(html);
                    }
                }
            });
        }

        // 6. Categories
        function loadCategories() {
            const cat = $('#category-filters .active').data('cat');
            $.ajax({
                url: baseUrl + '/reports/bestsellers-by-category',
                data: { category: cat, limit: 3 },
                success: function (res) {
                    if (res.success) {
                        const html = res.data.map(c => `
                        <div style="border: 1px solid #eee; padding: 15px; background: #fafafa; border-left: 3px solid #ff6b00;">
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #999; margin-bottom: 10px;">${c.category_name}</div>
                            ${c.products.map((p, idx) => `
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px;">
                                    <div style="display: flex; gap: 8px; align-items: center;">
                                        <span style="background: #000; color: #fff; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700;">${idx + 1}</span>
                                        <span style="color: #333;">${p.name}</span>
                                    </div>
                                    <span style="font-weight: 700;">RM ${p.total_sales.toLocaleString()}</span>
                                </div>
                            `).join('')}
                        </div>
                    `).join('');
                        $('#category-container').html(html || '<div style="grid-column: 1/-1; text-align: center; color: #999;">No data available</div>');
                    }
                }
            });
        }

        // Listeners
        $('#year-filter-revenue').change(loadRevenue);
        $('#year-filter-users').change(loadUsers);
        $('#category-filters').on('click', '.cat-btn', function () {
            $('.cat-btn').removeClass('active');
            $(this).addClass('active');
            loadCategories();
        });


        // Init
        loadRevenue();
        loadUsers();
        loadOrderStatus();
        loadLowStock();
        loadTopProducts();
        loadCategories();
    });

    // Print Report Function
    function printReport() {
        // Set print date
        const now = new Date();
        const dateStr = now.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        document.getElementById('print-date').textContent = dateStr;

        // Convert charts to images for printing
        const chartConfigs = [
            { canvasId: 'revenueChart', containerId: 'revenueChart' },
            { canvasId: 'orderStatusChart', containerId: 'orderStatusChart' },
            { canvasId: 'userGrowthChart', containerId: 'userGrowthChart' }
        ];

        // Remove any existing print images
        document.querySelectorAll('.print-chart-img').forEach(img => img.remove());

        // Create image for each chart
        chartConfigs.forEach(config => {
            const canvas = document.getElementById(config.canvasId);
            if (canvas) {
                try {
                    const imgData = canvas.toDataURL('image/png');
                    const img = document.createElement('img');
                    img.src = imgData;
                    img.className = 'print-chart-img';
                    img.style.width = '100%';
                    img.style.maxHeight = '300px';
                    img.style.objectFit = 'contain';
                    canvas.parentNode.insertBefore(img, canvas.nextSibling);
                } catch (e) {
                    console.log('Could not convert chart:', config.canvasId, e);
                }
            }
        });

        // Small delay to ensure images are rendered, then print
        setTimeout(function () {
            window.print();
        }, 300);
    }

    // Toggle print dropdown menu
    function togglePrintMenu() {
        const dropdown = document.getElementById('printDropdown');
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function (e) {
        const dropdown = document.getElementById('printDropdown');
        const btn = document.getElementById('printMenuBtn');
        if (dropdown && !dropdown.contains(e.target) && !btn.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    // Current report data for printing
    let currentReportData = null;
    let modalChart = null;

    // Open report modal
    function openReportModal(reportType) {
        document.getElementById('printDropdown').style.display = 'none';
        const modal = document.getElementById('reportModal');
        const title = document.getElementById('modalReportTitle');
        const body = document.getElementById('modalReportBody');

        body.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #ff6b00;"></i><p style="margin-top: 15px; color: #757575;">Loading report data...</p></div>';
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';

        currentReportData = { type: reportType };

        switch (reportType) {
            case 'revenue':
                title.textContent = 'Revenue Report';
                loadRevenueReport();
                break;
            case 'sales':
                title.textContent = 'Sales Report';
                loadSalesReport();
                break;
            case 'inventory':
                title.textContent = 'Inventory Report';
                loadInventoryReport();
                break;
            case 'users':
                title.textContent = 'User Growth Report';
                loadUsersReport();
                break;
        }
    }

    function closeReportModal() {
        document.getElementById('reportModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        if (modalChart) { modalChart.destroy(); modalChart = null; }
    }

    // Revenue Report
    function loadRevenueReport() {
        const currentYear = new Date().getFullYear();
        const years = [currentYear, currentYear - 1, currentYear - 2];
        const promises = years.map(y => $.ajax({ url: baseUrl + '/reports/monthly-revenue', data: { year: y } }));

        Promise.all(promises).then(results => {
            const html = ReportTemplates.getRevenueHTML(results, years);
            document.getElementById('modalReportBody').innerHTML = html;
            currentReportData.html = html;

            // Draw chart
            const ctx = document.getElementById('modalRevenueChart').getContext('2d');
            modalChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: results[0].data.map(d => d.monthName),
                    datasets: years.map((y, i) => ({
                        label: y.toString(),
                        data: results[i].data ? results[i].data.map(d => d.revenue) : [],
                        backgroundColor: i === 0 ? '#ff6b00' : i === 1 ? '#333' : '#999'
                    }))
                },
                options: { responsive: true, plugins: { legend: { position: 'top' } } }
            });
        });
    }

    // Sales Report
    function loadSalesReport() {
        Promise.all([
            $.ajax({ url: baseUrl + '/reports/order-status' }),
            $.ajax({ url: baseUrl + '/reports/sales-item' })
        ]).then(([statusRes, productsRes]) => {
            const html = ReportTemplates.getSalesHTML(statusRes.data, productsRes.data);
            document.getElementById('modalReportBody').innerHTML = html;
            currentReportData.html = html;

            if (statusRes.data) {
                const ctx = document.getElementById('modalOrderChart').getContext('2d');
                modalChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: statusRes.data.map(s => s.Label),
                        datasets: [{ data: statusRes.data.map(s => s.count), backgroundColor: ['#ff6b00', '#333', '#666', '#999', '#ccc'] }]
                    },
                    options: { responsive: true, plugins: { legend: { position: 'right' } } }
                });
            }
        });
    }

    // Inventory Report
    function loadInventoryReport() {
        Promise.all([
            $.ajax({ url: baseUrl + '/reports/low-stock' }),
            $.ajax({ url: baseUrl + '/reports/bestsellers-by-category' })
        ]).then(([lowStockRes, categoryRes]) => {
            const html = ReportTemplates.getInventoryHTML(lowStockRes.data, categoryRes.data);
            document.getElementById('modalReportBody').innerHTML = html;
            currentReportData.html = html;
        });
    }

    // Users Report
    function loadUsersReport() {
        const currentYear = new Date().getFullYear();
        const years = [currentYear, currentYear - 1, currentYear - 2];
        const promises = years.map(y => $.ajax({ url: baseUrl + '/reports/user-growth', data: { year: y } }));

        Promise.all(promises).then(results => {
            const html = ReportTemplates.getUsersHTML(results, years);
            document.getElementById('modalReportBody').innerHTML = html;
            currentReportData.html = html;

            const ctx = document.getElementById('modalUserChart').getContext('2d');
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            modalChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: months,
                    datasets: years.map((y, i) => ({
                        label: y.toString(),
                        data: results[i].data ? results[i].data.map(d => d.count) : [],
                        borderColor: i === 0 ? '#ff6b00' : i === 1 ? '#333' : '#999',
                        backgroundColor: i === 0 ? 'rgba(255,107,0,0.1)' : 'transparent',
                        fill: i === 0,
                        tension: 0.3
                    }))
                },
                options: { responsive: true, plugins: { legend: { position: 'top' } } }
            });
        });
    }

    // Print current modal
    function printCurrentModal() {
        if (!currentReportData) return;

        const titles = { revenue: 'Revenue Report', sales: 'Sales Report', inventory: 'Inventory Report', users: 'User Growth Report' };
        const now = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' });

        // Convert modal chart to image
        let chartImg = '';
        const modalCanvas = document.querySelector('#modalReportBody canvas');
        if (modalCanvas) {
            try {
                chartImg = `<img src="${modalCanvas.toDataURL('image/png')}" style="max-width: 100%; height: auto; margin-bottom: 20px;">`;
            } catch (e) { }
        }

        // Clone content without canvas
        const content = document.getElementById('modalReportBody').cloneNode(true);
        const canvases = content.querySelectorAll('canvas');
        canvases.forEach(c => c.parentNode.replaceChild(document.createRange().createContextualFragment(chartImg), c));

        // Setup print container
        document.getElementById('printReportTitle').textContent = 'AXIS - ' + titles[currentReportData.type];
        document.getElementById('printReportDate').textContent = 'Generated on ' + now;
        document.getElementById('printReportContent').innerHTML = content.innerHTML;

        // Show print container, print, then hide
        const printDiv = document.getElementById('printableReport');
        const mainContent = document.getElementById('mainContent');
        const reportModal = document.getElementById('reportModal');

        mainContent.style.display = 'none';
        reportModal.style.display = 'none';
        printDiv.style.display = 'block';

        setTimeout(() => {
            window.print();
            printDiv.style.display = 'none';
            mainContent.style.display = 'block';
            reportModal.style.display = 'block';
        }, 300);
    }
</script>