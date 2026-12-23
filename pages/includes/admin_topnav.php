<?php
// Fetch admin data for topnav
use App\Services\UserService;

$topnavAdminId = $_SESSION['user_id'] ?? null;
$topnavUserService = new UserService();
$topnavResult = $topnavAdminId ? $topnavUserService->getAdminProfile($topnavAdminId) : ['success' => false];

$topnavAdmin = $topnavResult['success'] ? $topnavResult['data'] : [
    'Username' => 'Admin User',
    'RoleLabel' => 'Administrator',
    'ProfilePictureDataUri' => null
];
?>
<!-- Top Navigation -->
<div id="topnav" class="topnav" style="position: fixed;
            top: 0;
            left: 280px;
            right: 0;
            height: 80px;
            background: #ffffff; 
            z-index: 999;
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 0 40px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
    <div style="display: flex;
                align-items: center;
                gap: 15px;">
        <i class="<?php echo isset($page_icon) ? $page_icon : 'fas fa-chart-line'; ?>"
            style="color: #ff6b00; font-size: 24px;"></i>
        <h1 style="margin: 0;
                   font-size: 24px; 
                   font-weight: 700; 
                   color: #000000;">
            <?php echo isset($page_title) ? $page_title : 'Dashboard'; ?>
        </h1>
    </div>
    <a href="profile" style="display: flex; 
               align-items: center; 
               gap: 15px;
               text-decoration: none;
               padding: 8px 12px;
               border-radius: 8px;
               transition: all 0.2s ease;" onmouseover="this.style.background='#fff5f0';"
        onmouseout="this.style.background='transparent';">
        <div style="text-align: right;">
            <div style="font-size: 14px; 
                       font-weight: 600; 
                       color: #000000;">
                <?php echo htmlspecialchars($topnavAdmin['Username']); ?>
            </div>
            <div style="font-size: 12px; 
                       color: #757575;">
                <?php echo htmlspecialchars($topnavAdmin['RoleLabel'] ?? 'Administrator'); ?>
            </div>
        </div>
        <?php if (!empty($topnavAdmin['ProfilePictureDataUri'])): ?>
            <img src="<?php echo htmlspecialchars($topnavAdmin['ProfilePictureDataUri']); ?>" alt="Profile" style="width: 45px; 
                        height: 45px; 
                        border-radius: 50%; 
                        object-fit: cover;
                        border: 2px solid #ff6b00;">
        <?php else: ?>
            <div style="width: 45px; 
                       height: 45px; 
                       background: linear-gradient(135deg, #ff6b00 0%, #ff8f3d 100%); 
                       border-radius: 50%; 
                       display: flex; 
                       align-items: center; 
                       justify-content: center; 
                       font-weight: 700; 
                       color: #ffffff; 
                       font-size: 16px;">
                <?php echo strtoupper(substr($topnavAdmin['Username'], 0, 1)); ?>
            </div>
        <?php endif; ?>
    </a>
</div>