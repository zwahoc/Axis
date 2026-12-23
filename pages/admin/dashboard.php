<?php
require_once __DIR__ . '/../../config/config.php';

// Set page variables
$current_page = 'dashboard';
$page_title = 'Dashboard';
$page_icon = 'fas fa-chart-line';

// Simulated admin data - replace with actual session check
$admin = [
    'name' => 'Admin User',
    'role' => 'Administrator'
];

// Dashboard statistics: use real data from controller
$stats = [
    'total_orders' => isset($metrics['orders']['total']) ? (int) $metrics['orders']['total'] : 0,
    'orders_change' => isset($metrics['orders']['percent_change']) && $metrics['orders']['percent_change'] !== null ? round($metrics['orders']['percent_change'], 2) : '0',
    'total_revenue' => isset($metrics['revenue']['total']) ? (float) $metrics['revenue']['total'] : 0.0,
    'revenue_change' => isset($metrics['revenue']['percent_change']) && $metrics['revenue']['percent_change'] !== null ? round($metrics['revenue']['percent_change'], 2) : '0',
    'total_users' => isset($metrics['users']['total']) ? (int) $metrics['users']['total'] : 0,
    'users_change' => isset($metrics['users']['percent_change']) && $metrics['users']['percent_change'] !== null ? round($metrics['users']['percent_change'], 2) : '0',
    'total_products' => isset($metrics['products']['total']) ? (int) $metrics['products']['total'] : 0,
    'products_change' => isset($metrics['products']['percent_change']) && $metrics['products']['percent_change'] !== null ? round($metrics['products']['percent_change'], 2) : '0'
];

// Recent orders (use real data from controller)
$recent_orders = [];
if (isset($metrics['recent_orders']) && is_array($metrics['recent_orders'])) {
    $recent_orders = array_map(function ($o) {
        return [
            'id' => $o['pay_ref_no'] ?? ($o['order_id'] ?? null),
            'customer' => $o['username'] ?? '—',
            'total' => isset($o['final_price']) ? (float) $o['final_price'] : 0.0,
            // Prefer explicit status code (DELIVERED, PENDING, etc.). If missing, fall back to first word of status_label.
            'status' => isset($o['status_code']) && $o['status_code'] !== null
                ? strtoupper($o['status_code'])
                : (isset($o['status_label']) && $o['status_label'] ? strtoupper(explode(' ', trim($o['status_label']))[0]) : '—'),
            'date' => $o['order_date'] ?? null,
            'status_code' => $o['status_code'] ?? null,
        ];
    }, $metrics['recent_orders']);
}

// Top selling products (use real data from controller)
$top_products = [];
if (isset($metrics['top_products']) && is_array($metrics['top_products'])) {
    $top_products = array_map(function ($p) {
        return [
            'name' => $p['name'] ?? '—',
            'sales' => isset($p['total_quantity']) ? (int) $p['total_quantity'] : 0,
            'revenue' => isset($p['total_sales']) ? (float) $p['total_sales'] : 0.0,
            'stock' => $p['stock'] ?? null,
            'image' => $p['image'] ?? null,
        ];
    }, $metrics['top_products']);
}

// Include header
include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content" style="padding: 100px 40px 40px 40px; min-height: 100vh;">
    <!-- Statistics Cards -->
    <div style="display: grid; 
                       grid-template-columns: repeat(4, 1fr); 
                       gap: 25px; 
                       margin-bottom: 40px;">
        <div style="background: #ffffff; 
                           border: 2px solid #e5e5e5; 
                           padding: 30px; 
                           border-radius: 0; 
                           transition: all 0.3s ease; 
                           position: relative; 
                           overflow: hidden;"
            onmouseover="this.style.transform='translateY(-5px)'; this.style.borderColor='#ff6b00'; this.style.boxShadow='0 15px 40px rgba(255, 107, 0, 0.15)'"
            onmouseout="this.style.transform='translateY(0)'; this.style.borderColor='#e5e5e5'; this.style.boxShadow='none'">
            <div style="width: 50px; 
                               height: 50px; 
                               background: #fff5f0; 
                               border-radius: 50%; 
                               display: flex; 
                               align-items: center; 
                               justify-content: center; 
                               margin-bottom: 20px; 
                               color: #ff6b00; 
                               font-size: 22px;">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div style="font-size: 32px; 
                               font-weight: 900; 
                               color: #000000; 
                               margin-bottom: 8px; 
                               line-height: 1;">
                <span id="orders_value"><?php echo number_format($stats['total_orders']); ?></span>
            </div>
            <div style="font-size: 12px; 
                               color: #757575; 
                               text-transform: uppercase; 
                               letter-spacing: 1px; 
                               font-weight: 600; 
                               margin-bottom: 12px;">
                Total Orders
            </div>
            <div id="orders_percent" style="font-size: 13px; 
                               font-weight: 700; 
                               color: #00a859; 
                               display: inline-flex; 
                               align-items: center; 
                               gap: 5px;">
                <i class="fas fa-arrow-up" style="font-size: 11px;"></i>
                <span><?php echo $stats['orders_change']; ?></span>% vs last month
            </div>
        </div>

        <div style="background: #ffffff; 
                           border: 2px solid #e5e5e5; 
                           padding: 30px; 
                           border-radius: 0; 
                           transition: all 0.3s ease; 
                           position: relative; 
                           overflow: hidden;"
            onmouseover="this.style.transform='translateY(-5px)'; this.style.borderColor='#ff6b00'; this.style.boxShadow='0 15px 40px rgba(255, 107, 0, 0.15)'"
            onmouseout="this.style.transform='translateY(0)'; this.style.borderColor='#e5e5e5'; this.style.boxShadow='none'">
            <div style="width: 50px; 
                               height: 50px; 
                               background: #fff5f0; 
                               border-radius: 50%; 
                               display: flex; 
                               align-items: center; 
                               justify-content: center; 
                               margin-bottom: 20px; 
                               color: #ff6b00; 
                               font-size: 22px;">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div style="font-size: 32px; 
                               font-weight: 900; 
                               color: #000000; 
                               margin-bottom: 8px; 
                               line-height: 1;">
                RM <span id="revenue_value"><?php echo number_format($stats['total_revenue'], 0); ?></span>
            </div>
            <div style="font-size: 12px; 
                               color: #757575; 
                               text-transform: uppercase; 
                               letter-spacing: 1px; 
                               font-weight: 600; 
                               margin-bottom: 12px;">
                Total Revenue
            </div>
            <div id="revenue_percent" style="font-size: 13px; 
                               font-weight: 700; 
                               color: #00a859; 
                               display: inline-flex; 
                               align-items: center; 
                               gap: 5px;">
                <i class="fas fa-arrow-up" style="font-size: 11px;"></i>
                <span><?php echo $stats['revenue_change']; ?></span>% vs last month
            </div>
        </div>

        <div style="background: #ffffff; 
                           border: 2px solid #e5e5e5; 
                           padding: 30px; 
                           border-radius: 0; 
                           transition: all 0.3s ease; 
                           position: relative; 
                           overflow: hidden;"
            onmouseover="this.style.transform='translateY(-5px)'; this.style.borderColor='#ff6b00'; this.style.boxShadow='0 15px 40px rgba(255, 107, 0, 0.15)'"
            onmouseout="this.style.transform='translateY(0)'; this.style.borderColor='#e5e5e5'; this.style.boxShadow='none'">
            <div style="width: 50px; 
                               height: 50px; 
                               background: #fff5f0; 
                               border-radius: 50%; 
                               display: flex; 
                               align-items: center; 
                               justify-content: center; 
                               margin-bottom: 20px; 
                               color: #ff6b00; 
                               font-size: 22px;">
                <i class="fas fa-users"></i>
            </div>
            <div style="font-size: 32px; 
                               font-weight: 900; 
                               color: #000000; 
                               margin-bottom: 8px; 
                               line-height: 1;">
                <span id="users_value"><?php echo number_format($stats['total_users']); ?></span>
            </div>
            <div style="font-size: 12px; 
                               color: #757575; 
                               text-transform: uppercase; 
                               letter-spacing: 1px; 
                               font-weight: 600; 
                               margin-bottom: 12px;">
                Total Users
            </div>
            <div id="users_percent" style="font-size: 13px; 
                               font-weight: 700; 
                               color: #00a859; 
                               display: inline-flex; 
                               align-items: center; 
                               gap: 5px;">
                <i class="fas fa-arrow-up" style="font-size: 11px;"></i>
                <span><?php echo $stats['users_change']; ?></span>% vs last month
            </div>
        </div>

        <div style="background: #ffffff; 
                           border: 2px solid #e5e5e5; 
                           padding: 30px; 
                           border-radius: 0; 
                           transition: all 0.3s ease; 
                           position: relative; 
                           overflow: hidden;"
            onmouseover="this.style.transform='translateY(-5px)'; this.style.borderColor='#ff6b00'; this.style.boxShadow='0 15px 40px rgba(255, 107, 0, 0.15)'"
            onmouseout="this.style.transform='translateY(0)'; this.style.borderColor='#e5e5e5'; this.style.boxShadow='none'">
            <div style="width: 50px; 
                               height: 50px; 
                               background: #fff5f0; 
                               border-radius: 50%; 
                               display: flex; 
                               align-items: center; 
                               justify-content: center; 
                               margin-bottom: 20px; 
                               color: #ff6b00; 
                               font-size: 22px;">
                <i class="fas fa-box-open"></i>
            </div>
            <div style="font-size: 32px; 
                               font-weight: 900; 
                               color: #000000; 
                               margin-bottom: 8px; 
                               line-height: 1;">
                <span id="products_value"><?php echo number_format($stats['total_products']); ?></span>
            </div>
            <div style="font-size: 12px; 
                               color: #757575; 
                               text-transform: uppercase; 
                               letter-spacing: 1px; 
                               font-weight: 600; 
                               margin-bottom: 12px;">
                Total Products
            </div>
        </div>
    </div>

    <!-- Recent Orders and Top Products -->
    <div style="display: grid; 
                       grid-template-columns: 2fr 1fr; 
                       gap: 30px; 
                       margin-bottom: 30px;">
        <!-- Recent Orders -->
        <div style="background: #ffffff; 
                           border: 2px solid #e5e5e5; 
                           border-radius: 0; 
                           padding: 0; 
                           overflow: hidden; 
                           box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
            <div style="padding: 25px 30px; 
                               border-bottom: 2px solid #e5e5e5; 
                               background: #fafafa;">
                <h3 style="font-size: 18px; 
                                  font-weight: 900; 
                                  color: #000000; 
                                  text-transform: uppercase; 
                                  letter-spacing: 1px; 
                                  margin: 0;">
                    Recent Orders
                </h3>
            </div>
            <div style="padding: 0;">
                <table style="width: 100%;">
                    <thead style="background: #fafafa;">
                        <tr>
                            <th style="padding: 18px 30px; 
                                              font-size: 11px; 
                                              color: #757575; 
                                              text-transform: uppercase; 
                                              letter-spacing: 1px; 
                                              font-weight: 700; 
                                              border: none; 
                                              text-align: left;">
                                Order ID
                            </th>
                            <th style="padding: 18px 30px; 
                                              font-size: 11px; 
                                              color: #757575; 
                                              text-transform: uppercase; 
                                              letter-spacing: 1px; 
                                              font-weight: 700; 
                                              border: none; 
                                              text-align: left;">
                                Customer
                            </th>
                            <th style="padding: 18px 30px; 
                                              font-size: 11px; 
                                              color: #757575; 
                                              text-transform: uppercase; 
                                              letter-spacing: 1px; 
                                              font-weight: 700; 
                                              border: none; 
                                              text-align: left;">
                                Total
                            </th>
                            <th style="padding: 18px 30px; 
                                              font-size: 11px; 
                                              color: #757575; 
                                              text-transform: uppercase; 
                                              letter-spacing: 1px; 
                                              font-weight: 700; 
                                              border: none; 
                                              text-align: left;">
                                Status
                            </th>
                            <th style="padding: 18px 30px; 
                                              font-size: 11px; 
                                              color: #757575; 
                                              text-transform: uppercase; 
                                              letter-spacing: 1px; 
                                              font-weight: 700; 
                                              border: none; 
                                              text-align: left;">
                                Date
                            </th>
                        </tr>
                    </thead>
                    <tbody id="recent_orders_tbody">
                        <?php foreach ($recent_orders as $order): ?>
                            <tr style="transition: all 0.2s ease;" onmouseover="this.style.background='#fff5f0'"
                                onmouseout="this.style.background='transparent'">
                                <td style="padding: 20px 30px; 
                                              color: #000000; 
                                              font-size: 14px; 
                                              border-top: 1px solid #e5e5e5; 
                                              font-weight: 700;">
                                    <?php echo $order['id']; ?>
                                </td>
                                <td style="padding: 20px 30px; 
                                              color: #333333; 
                                              font-size: 14px; 
                                              border-top: 1px solid #e5e5e5;">
                                    <?php echo $order['customer']; ?>
                                </td>
                                <td style="padding: 20px 30px; 
                                              color: #000000; 
                                              font-size: 14px; 
                                              border-top: 1px solid #e5e5e5; 
                                              font-weight: 700;">
                                    RM <?php echo number_format($order['total'], 2); ?>
                                </td>
                                <td style="padding: 20px 30px; 
                                              color: #333333; 
                                              font-size: 14px; 
                                              border-top: 1px solid #e5e5e5;">
                                    <?php
                                    $statusClass = '';
                                    $statusStyle = '';
                                    $s = strtolower((string) ($order['status'] ?? ''));
                                    if (strpos($s, 'deliv') !== false || $s === 'delivered' || $s === 'completed') {
                                        $statusStyle = 'background: #e8f5e9; color: #2e7d32; border: 1px solid #66bb6a;';
                                    } elseif (strpos($s, 'pend') !== false || strpos($s, 'process') !== false) {
                                        $statusStyle = 'background: #fff3e0; color: #ef6c00; border: 1px solid #ffb74d;';
                                    } elseif (strpos($s, 'ship') !== false) {
                                        $statusStyle = 'background: #e3f2fd; color: #1565c0; border: 1px solid #64b5f6;';
                                    }
                                    ?>
                                    <span style="display: inline-block; 
                                                    padding: 6px 14px; 
                                                    border-radius: 20px; 
                                                    font-size: 11px; 
                                                    font-weight: 700; 
                                                    text-transform: uppercase; 
                                                    letter-spacing: 0.5px; 
                                                    <?php echo $statusStyle; ?>">
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td style="padding: 20px 30px; 
                                              color: #757575; 
                                              font-size: 14px; 
                                              border-top: 1px solid #e5e5e5;">
                                    <?php echo date('M j, H:i', strtotime($order['date'])); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Products -->
        <div style="background: #ffffff; 
                           border: 2px solid #e5e5e5; 
                           border-radius: 0; 
                           padding: 0; 
                           overflow: hidden; 
                           box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
            <div style="padding: 25px 30px; 
                               border-bottom: 2px solid #e5e5e5; 
                               background: #fafafa;">
                <h3 style="font-size: 18px; 
                                  font-weight: 900; 
                                  color: #000000; 
                                  text-transform: uppercase; 
                                  letter-spacing: 1px; 
                                  margin: 0;">
                    Top Products
                </h3>
            </div>
            <div style="padding: 0;" id="top_products_list">
                <?php foreach ($top_products as $index => $product): ?>
                    <div style="padding: 20px 30px; 
                                   border-bottom: <?php echo ($index < count($top_products) - 1) ? '1px solid #e5e5e5' : 'none'; ?>; 
                                   transition: all 0.2s ease;" onmouseover="this.style.background='#fff5f0'"
                        onmouseout="this.style.background='transparent'">
                        <?php
                        $imgSrc = !empty($product['image']) ? $product['image'] : '/Axis/assets/images/Axis_Default_Img.png';
                        ?>
                        <div style="float: left; margin-right: 12px;">
                            <img src="<?php echo $imgSrc; ?>"
                                style="width:55px;height:55px;object-fit:cover;border-radius:6px;border:1px solid #eee;"
                                alt="<?php echo htmlspecialchars($product['name']); ?>">
                        </div>
                        <div style="margin-left: 72px;">
                            <div style="font-size: 15px; 
                                           font-weight: 700; 
                                           color: #000000; 
                                           margin-bottom: 8px;">
                                <?php echo $product['name']; ?>
                            </div>
                            <div style="display: flex; 
                                           justify-content: space-between; 
                                           align-items: center; 
                                           margin-top: 12px;">
                                <div style="font-size: 12px; 
                                               color: #757575;">
                                    Sales: <strong style="color: #ff6b00; 
                                                             font-weight: 700;">
                                        <?php echo $product['sales']; ?>
                                    </strong>
                                </div>
                                <div style="font-size: 12px; 
                                               color: #757575;">
                                    Stock: <strong style="color: #ff6b00; 
                                                             font-weight: 700;">
                                        <?php echo $product['stock']; ?>
                                    </strong>
                                </div>
                            </div>
                            <div style="margin-top: 8px;">
                                <div style="font-size: 12px; 
                                               color: #757575;">
                                    Revenue: <strong style="color: #ff6b00; 
                                                               font-weight: 700;">
                                        RM <?php echo number_format($product['revenue'], 2); ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    (function () {
        const base = typeof BASE_URL !== 'undefined' ? BASE_URL : '<?php echo defined("BASE_URL") ? BASE_URL : "/"; ?>';
        const endpoint = base.replace(/\/$/, '') + '/dashboard/metrics';

        function formatNumber(n) {
            return (typeof n === 'number') ? n.toLocaleString() : n;
        }

        function formatCurrency(n) {
            if (n === null || n === undefined) return '0';
            return Math.round(n).toLocaleString();
        }

        function setPercent(containerId, value) {
            const el = document.getElementById(containerId);
            if (!el) return;
            const icon = el.querySelector('i');
            const span = el.querySelector('span');

            if (value === null || value === undefined) {
                el.style.color = '#888';
                if (icon) icon.className = '';
                if (span) span.textContent = '—';
                return;
            }

            const v = Number(value);
            if (isNaN(v)) {
                if (span) span.textContent = value;
                return;
            }

            const sign = v > 0 ? '+' : (v < 0 ? '-' : '');
            const abs = Math.abs(v).toFixed(2);

            if (v > 0) {
                el.style.color = '#00a859';
                if (icon) icon.className = 'fas fa-arrow-up';
            } else if (v < 0) {
                el.style.color = '#d32f2f';
                if (icon) icon.className = 'fas fa-arrow-down';
            } else {
                el.style.color = '#666';
                if (icon) icon.className = '';
            }

            if (span) span.textContent = sign + abs;
        }

        function updateMetrics(data) {
            if (!data) return;

            const orders = data.orders ?? null;
            if (orders) {
                const ev = document.getElementById('orders_value');
                if (ev) ev.textContent = formatNumber(Number(orders.total ?? 0));
                setPercent('orders_percent', orders.percent_change ?? null);
            }

            const rev = data.revenue ?? null;
            if (rev) {
                const rv = document.getElementById('revenue_value');
                if (rv) rv.textContent = formatCurrency(Number(rev.total ?? 0));
                setPercent('revenue_percent', rev.percent_change ?? null);
            }

            const users = data.users ?? null;
            if (users) {
                const uv = document.getElementById('users_value');
                if (uv) uv.textContent = formatNumber(Number(users.total ?? 0));
                setPercent('users_percent', users.percent_change ?? null);
            }

            const pro = data.products ?? null;
            if (pro) {
                const pv = document.getElementById('products_value');
                if (pv) pv.textContent = formatNumber(Number(pro.total ?? 0));
                setPercent('products_percent', pro.percent_change ?? null);
            }

            if (Array.isArray(data.recent_orders)) {
                renderRecentOrders(data.recent_orders);
            }

            if (Array.isArray(data.top_products)) {
                renderTopProducts(data.top_products);
            }
        }

        // --- Updated: renderRecentOrders (matches server HTML/CSS exactly) ---
        function renderRecentOrders(orders) {
            const tbody = document.getElementById('recent_orders_tbody');
            if (!tbody) return;

            // If no orders, show same fallback as server-rendered HTML
            if (!orders || orders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="padding:20px;text-align:center;color:#777;">No recent orders found</td></tr>';
                return;
            }

            const rows = orders.map(o => {
                // prefer API normalized keys but fall back to legacy keys
                const id = escapeHtml(o.pay_ref_no ?? o.order_id ?? o.id ?? '—');
                const customer = escapeHtml(o.username ?? o.customer ?? '—');
                const total = Number(o.final_price ?? o.total ?? 0).toFixed(2);
                // Prefer explicit status code (e.g., DELIVERED, PENDING). If not available, fall back to status_label or status.
                const statusRaw = o.status_code ?? o.status_label ?? o.status ?? '—';
                // Display first word of the status (uppercase) — matches requirement to capture first word / code only
                const status = escapeHtml(String(statusRaw).split(/\s+/)[0].toUpperCase());
                const rawDate = o.order_date ?? o.date ?? o.created_at ?? o.createdAt ?? null;

                // Format date as "M j, H:i" similar to PHP's date('M j, H:i')
                let dateStr = '—';
                if (rawDate) {
                    try {
                        const d = new Date(rawDate);
                        // Force locale format like "Nov 10, 14:30"
                        const opts = { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false };
                        dateStr = d.toLocaleString(undefined, opts).replace(',', '');
                        // Some browsers return "Nov 10, 14:30" with an extra comma — ensure format "Nov 10, 14:30"
                        // We'll rebuild string to ensure "Mon day, HH:MM" with 24hr hour
                        const month = d.toLocaleString(undefined, { month: 'short' });
                        const day = d.getDate();
                        const hh = String(d.getHours()).padStart(2, '0');
                        const mm = String(d.getMinutes()).padStart(2, '0');
                        dateStr = `${month} ${day}, ${hh}:${mm}`;
                    } catch (e) {
                        dateStr = '—';
                    }
                }

                // status inline styles same as server PHP switch
                let statusStyle = '';
                const code = String(status).toLowerCase();
                if (code.includes('deliv') || code === 'delivered' || code === 'completed') {
                    statusStyle = 'background: #e8f5e9; color: #2e7d32; border: 1px solid #66bb6a;';
                } else if (code.includes('pend') || code.includes('process') || code === 'pending' || code === 'processing') {
                    statusStyle = 'background: #fff3e0; color: #ef6c00; border: 1px solid #ffb74d;';
                } else if (code.includes('ship') || code === 'shipped' || code === 'in_transit') {
                    statusStyle = 'background: #e3f2fd; color: #1565c0; border: 1px solid #64b5f6;';
                }

                return `
                <tr style="transition: all 0.2s ease;"
                    onmouseover="this.style.background='#fff5f0'"
                    onmouseout="this.style.background='transparent'">
                    <td style="padding: 20px 30px; color: #000000; font-size: 14px; border-top: 1px solid #e5e5e5; font-weight: 700;">
                        ${id}
                    </td>
                    <td style="padding: 20px 30px; color: #333333; font-size: 14px; border-top: 1px solid #e5e5e5;">
                        ${customer}
                    </td>
                    <td style="padding: 20px 30px; color: #000000; font-size: 14px; border-top: 1px solid #e5e5e5; font-weight: 700;">
                        RM ${total}
                    </td>
                    <td style="padding: 20px 30px; color: #333333; font-size: 14px; border-top: 1px solid #e5e5e5;">
                        <span style="display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; ${statusStyle}">
                            ${status}
                        </span>
                    </td>
                    <td style="padding: 20px 30px; color: #757575; font-size: 14px; border-top: 1px solid #e5e5e5;">
                        ${dateStr}
                    </td>
                </tr>`;
            }).join('');

            tbody.innerHTML = rows;
        }

        // --- Updated: renderTopProducts (matches server HTML/CSS exactly) ---
        function renderTopProducts(products) {
            const container = document.getElementById('top_products_list');
            if (!container) return;

            if (!products || products.length === 0) {
                container.innerHTML = '<div style="padding:20px;text-align:center;color:#777;">No top products found</div>';
                return;
            }

            const html = products.map((p, idx) => {
                const name = escapeHtml(p.name ?? p.product_name ?? '—');
                // support both normalized API keys and legacy keys
                const sales = Number(p.total_quantity ?? p.sales ?? p.total_quantity ?? 0);
                const revenue = Number(p.total_sales ?? p.revenue ?? p.total_sales ?? 0).toFixed(2);
                const stock = (p.stock !== undefined && p.stock !== null) ? p.stock : (p.stock_level ?? '—');
                const img = p.image || '/Axis/assets/images/Axis_Default_Img.png';

                const imgHtml = `<div style="float: left; margin-right: 12px;">
                                        <img src="${escapeHtml(img)}" style="width:55px;height:55px;object-fit:cover;border-radius:6px;border:1px solid #eee;" alt="${name}">
                                   </div>`;

                const marginLeft = '72px';

                return `
                <div style="padding: 20px 30px; border-bottom: ${idx < products.length - 1 ? '1px solid #e5e5e5' : 'none'}; transition: all 0.2s ease;"
                     onmouseover="this.style.background='#fff5f0'"
                     onmouseout="this.style.background='transparent'">
                    ${imgHtml}
                    <div style="margin-left: ${marginLeft};">
                        <div style="font-size: 15px; font-weight: 700; color: #000000; margin-bottom: 8px;">
                            ${name}
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">
                            <div style="font-size:12px;color:#757575;">Sales: <strong style="color:#ff6b00;font-weight:700;">
                                ${sales}
                            </strong></div>
                            <div style="font-size:12px;color:#757575;">Stock: <strong style="color:#ff6b00;font-weight:700;">
                                ${stock}
                            </strong></div>
                        </div>
                        <div style="margin-top:8px;">
                            <div style="font-size:12px;color:#757575;">Revenue: <strong style="color:#ff6b00;font-weight:700;">
                                RM ${Number(revenue).toFixed(2)}
                            </strong></div>
                        </div>
                    </div>
                </div>`;
            }).join('');

            container.innerHTML = html;
        }

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>\"'`]/g, function (s) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#x60;' })[s];
            });
        }

        // AJAX call (keeps same behavior - credentials included)
        $.ajax({
            url: endpoint,
            method: "GET",
            dataType: "json",
            xhrFields: { withCredentials: true },
            success: function (payload) {
                if (payload && payload.success) {
                    console.log("Fetched dashboard metrics", payload.data);
                    updateMetrics(payload.data);
                }
            },
            error: function (xhr, status, error) {
                console.warn("Failed to fetch dashboard metrics", error);
            }
        });

    })();
</script>

</body>

</html>