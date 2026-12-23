<!-- Sidebar -->
<div id="sidebar" style="position: fixed; 
            left: 0; 
            top: 0; 
            width: 280px; 
            height: 100vh; 
            background: #ffffff; 
            padding: 0; 
            z-index: 1000; 
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
            transition: width 0.3s ease;
            display: flex;
            flex-direction: column;">

    <div style="padding: 23px 25px; 
                border-bottom: 2px solid #ff6b00; 
                background: #ffffff;
                display: flex;
                align-items: center;
                justify-content: space-between;">
        <div class="logo-text" style="font-size: 28px; 
                   font-weight: 900; 
                   color: #ff6b00; 
                   text-transform: uppercase; 
                   letter-spacing: 2px;">
            AXIS
        </div>
        <button id="toggleSidebar" style="background: none;
                   border: none;
                   color: #ff6b00;
                   font-size: 20px;
                   cursor: pointer;
                   padding: 5px 10px;
                   transition: all 0.2s ease;" onmouseover="this.style.background='#ffe8db'"
            onmouseout="this.style.background='none'">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div style="padding: 20px 0; flex: 1; overflow-y: auto;">
        <a href="/Axis/admin/dashboard" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: <?php echo ($current_page == 'dashboard') ? '#ff6b00' : '#757575'; ?>; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid <?php echo ($current_page == 'dashboard') ? '#ff6b00' : 'transparent'; ?>; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px; 
                  background: <?php echo ($current_page == 'dashboard') ? '#ffe8db' : 'transparent'; ?>;"
            onmouseover="if('<?php echo $current_page; ?>' !== 'dashboard') { this.style.background='#fff5f0'; this.style.color='#ff6b00'; this.style.borderLeftColor='#ff6b00'; }"
            onmouseout="if('<?php echo $current_page; ?>' !== 'dashboard') { this.style.background='transparent'; this.style.color='#757575'; this.style.borderLeftColor='transparent'; }">
            <i class="fas fa-chart-line menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i> <span
                class="menu-text">Dashboard</span>
        </a>

        <a href="/Axis/admin/manage_orders" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: <?php echo ($current_page == 'orders') ? '#ff6b00' : '#757575'; ?>; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid <?php echo ($current_page == 'orders') ? '#ff6b00' : 'transparent'; ?>; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px; 
                  background: <?php echo ($current_page == 'orders') ? '#ffe8db' : 'transparent'; ?>;"
            onmouseover="if('<?php echo $current_page; ?>' !== 'orders') { this.style.background='#fff5f0'; this.style.color='#ff6b00'; this.style.borderLeftColor='#ff6b00'; }"
            onmouseout="if('<?php echo $current_page; ?>' !== 'orders') { this.style.background='transparent'; this.style.color='#757575'; this.style.borderLeftColor='transparent'; }">
            <i class="fas fa-shopping-cart menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i>
            <span class="menu-text">Orders</span>
        </a>

        <a href="/Axis/admin/manage_products" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: <?php echo ($current_page == 'products') ? '#ff6b00' : '#757575'; ?>; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid <?php echo ($current_page == 'products') ? '#ff6b00' : 'transparent'; ?>; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px; 
                  background: <?php echo ($current_page == 'products') ? '#ffe8db' : 'transparent'; ?>;"
            onmouseover="if('<?php echo $current_page; ?>' !== 'products') { this.style.background='#fff5f0'; this.style.color='#ff6b00'; this.style.borderLeftColor='#ff6b00'; }"
            onmouseout="if('<?php echo $current_page; ?>' !== 'products') { this.style.background='transparent'; this.style.color='#757575'; this.style.borderLeftColor='transparent'; }">
            <i class="fas fa-box menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i> <span
                class="menu-text">Products</span>
        </a>

        <a href="/Axis/admin/users" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: <?php echo ($current_page == 'users') ? '#ff6b00' : '#757575'; ?>; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid <?php echo ($current_page == 'users') ? '#ff6b00' : 'transparent'; ?>; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px; 
                  background: <?php echo ($current_page == 'users') ? '#ffe8db' : 'transparent'; ?>;"
            onmouseover="if('<?php echo $current_page; ?>' !== 'users') { this.style.background='#fff5f0'; this.style.color='#ff6b00'; this.style.borderLeftColor='#ff6b00'; }"
            onmouseout="if('<?php echo $current_page; ?>' !== 'users') { this.style.background='transparent'; this.style.color='#757575'; this.style.borderLeftColor='transparent'; }">
            <i class="fas fa-users menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i> <span
                class="menu-text">Users</span>
        </a>

        <a href="/Axis/admin/manage_vouchers" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: <?php echo ($current_page == 'vouchers') ? '#ff6b00' : '#757575'; ?>; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid <?php echo ($current_page == 'vouchers') ? '#ff6b00' : 'transparent'; ?>; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px; 
                  background: <?php echo ($current_page == 'vouchers') ? '#ffe8db' : 'transparent'; ?>;"
            onmouseover="if('<?php echo $current_page; ?>' !== 'vouchers') { this.style.background='#fff5f0'; this.style.color='#ff6b00'; this.style.borderLeftColor='#ff6b00'; }"
            onmouseout="if('<?php echo $current_page; ?>' !== 'vouchers') { this.style.background='transparent'; this.style.color='#757575'; this.style.borderLeftColor='transparent'; }">
            <i class="fas fa-ticket-alt menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i> <span
                class="menu-text">Vouchers</span>
        </a>

        <a href="/Axis/admin/manage_reports" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: <?php echo ($current_page == 'reports') ? '#ff6b00' : '#757575'; ?>; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid <?php echo ($current_page == 'reports') ? '#ff6b00' : 'transparent'; ?>; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px; 
                  background: <?php echo ($current_page == 'reports') ? '#ffe8db' : 'transparent'; ?>;"
            onmouseover="if('<?php echo $current_page; ?>' !== 'reports') { this.style.background='#fff5f0'; this.style.color='#ff6b00'; this.style.borderLeftColor='#ff6b00'; }"
            onmouseout="if('<?php echo $current_page; ?>' !== 'reports') { this.style.background='transparent'; this.style.color='#757575'; this.style.borderLeftColor='transparent'; }">
            <i class="fas fa-file-alt menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i> <span
                class="menu-text">Reports</span>
        </a>

        <a href="/Axis/admin/banners" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: <?php echo ($current_page == 'banners') ? '#ff6b00' : '#757575'; ?>; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid <?php echo ($current_page == 'banners') ? '#ff6b00' : 'transparent'; ?>; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px; 
                  background: <?php echo ($current_page == 'banners') ? '#ffe8db' : 'transparent'; ?>;"
            onmouseover="if('<?php echo $current_page; ?>' !== 'banners') { this.style.background='#fff5f0'; this.style.color='#ff6b00'; this.style.borderLeftColor='#ff6b00'; }"
            onmouseout="if('<?php echo $current_page; ?>' !== 'banners') { this.style.background='transparent'; this.style.color='#757575'; this.style.borderLeftColor='transparent'; }">
            <i class="fas fa-images menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i> <span
                class="menu-text">Banners</span>
        </a>
    </div>

    <!-- Bottom Section -->
    <div style="border-top: 1px solid #e5e5e5; padding: 20px 0; margin-top: auto;">
        <a href="/Axis/auth/logout" style="display: flex; 
                  align-items: center; 
                  padding: 16px 25px; 
                  color: #ff6b00; 
                  text-decoration: none; 
                  transition: all 0.2s ease; 
                  border-left: 3px solid transparent; 
                  font-size: 14px; 
                  font-weight: 600; 
                  text-transform: uppercase; 
                  letter-spacing: 0.5px;">
            <i class="fas fa-sign-out-alt menu-icon" style="width: 20px; margin-right: 15px; font-size: 16px;"></i>
            <span class="menu-text">Logout</span>
        </a>
    </div>
</div>

<script>
    document.getElementById('toggleSidebar').addEventListener('click', function () {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const topnav = document.getElementById('topnav');

        sidebar.classList.toggle('sidebar-collapsed');
        mainContent.classList.toggle('main-content-expanded');
        topnav.classList.toggle('topnav-expanded');
    });
</script>