<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Determine who is logged in based on session KEY, not role ──
// Admin session:  $_SESSION['admin_id']  set by admin/adminLogin.php
// Farmer session: $_SESSION['user_id']   set by loginForm/login.php

$is_admin  = isset($_SESSION['admin_id']);
$is_farmer = isset($_SESSION['user_id']);

// Derive display values from the correct session
if ($is_admin) {
    $username   = $_SESSION['admin_name'] ?? 'Admin';
    $panel_type = 'admin';
} elseif ($is_farmer) {
    $username   = $_SESSION['name'] ?? 'Farmer';
    $panel_type = 'farmer';
} else {
    $username   = '';
    $panel_type = '';
}

// Determine base path relative to document root
$base = '/Smart_Crop_Planning_System/';

$body_class = '';
if ($panel_type === 'farmer') {
    $body_class = 'farmer-panel';
} elseif ($panel_type === 'admin') {
    $body_class = 'admin-panel';
}

$page_title_display = isset($page_title) ? $page_title : 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCrop | <?= ($panel_type === 'farmer') ? 'Dashboard' : htmlspecialchars($page_title_display) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Inter:wght@400;500;600&family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css?v=<?= time() ?>">
    <!-- Dashboard Structure Merged into style.css -->
    <?php if ($panel_type === 'admin'): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/admin.css?v=<?= time() ?>">
    <?php elseif ($panel_type === 'farmer'): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/farmer.css?v=<?= time() ?>">
    <?php endif; ?>
</head>
<body class="<?= $body_class ?>">

<?php if ($panel_type !== ''): ?>
<div class="layout-container">

    <!-- Automatic Sidebar Inclusion based on session type -->
    <?php
        if ($panel_type === 'admin') {
            require_once 'adminSideBar.php';
        } elseif ($panel_type === 'farmer') {
            require_once 'farmerSideBar.php';
        }
    ?>

    <!-- Main Content Area Wrapper -->
    <div class="main-content">

        <!-- Universal Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="topbar-toggle" onclick="toggleSidebar()">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <span class="topbar-title">SmartCrop <?= ucfirst($panel_type) ?></span>
            </div>
            
            <!-- User Icon with Popup (Fix 6) -->
<div style="position:relative; display:inline-block;" id="userIconWrapper">
    <div onclick="toggleUserPopup()" class="user-profile-topbar" style="cursor:pointer; text-decoration:none;">
        <div class="user-info">
            <div class="user-name-topbar"><?= htmlspecialchars($username) ?></div>
            <div class="user-role-topbar"><?= htmlspecialchars($panel_type) ?></div>
        </div>
        <div class="user-avatar-small">
            <?php $avatar_img = ($panel_type === 'admin') ? 'admin.png' : 'farmer.png'; ?>
            <img src="<?= $base ?>assets/images/<?= $avatar_img ?>" alt="User Avatar" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
            <span style="display:none; color: #2d6a00; font-weight: bold; font-size: 18px;"><?= strtoupper(substr($username, 0, 1)) ?></span>
        </div>
    </div>

    <!-- Popup -->
    <div id="userPopup" style="display:none; position:absolute; right:0; top:60px; background:white; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.15); padding:20px; min-width:260px; z-index:9999; border:1px solid #e0e0e0;">
        <p style="margin:0 0 4px 0;">👤 <strong><?= htmlspecialchars($username) ?></strong></p>
        <p style="margin:0 0 4px 0; font-size:13px; color:#666;">📧 <?= htmlspecialchars($_SESSION['email'] ?? 'N/A') ?></p>
        <p style="margin:0 0 12px 0; font-size:13px; color:#666;">🔑 <?= ucfirst($panel_type) ?></p>
        <?php if ($is_farmer): ?>
        <?php
            $p_stmt = $conn->prepare("SELECT fp.*, st.type_name as soil_type, ws.source_name as water_source FROM farmer_profiles fp LEFT JOIN soil_types st ON fp.soil_type_id = st.id LEFT JOIN water_sources ws ON fp.water_source_id = ws.id WHERE fp.user_id = ?");
            $p_stmt->bind_param("i", $_SESSION['user_id']);
            $p_stmt->execute();
            $p = $p_stmt->get_result()->fetch_assoc();
            $p_stmt->close();
        ?>
        <hr style="border:none; border-top:1px solid #eee; margin:8px 0;">
        <p style="font-weight:700; font-size:13px; margin:0 0 8px 0;">🌾 Farm Information</p>
        <p style="margin:0 0 4px 0; font-size:13px;">📍 <?= htmlspecialchars($p['location'] ?? 'Not set') ?></p>
        <p style="margin:0 0 4px 0; font-size:13px;">🌱 Soil: <?= ucfirst($p['soil_type'] ?? 'Not set') ?></p>
        <p style="margin:0 0 4px 0; font-size:13px;">💧 Water: <?= ucfirst($p['water_source'] ?? 'Not set') ?></p>
        <p style="margin:0 0 12px 0; font-size:13px;">📐 Land: <?= htmlspecialchars($p['land_area_hectares'] ?? 'Not set') ?> ha</p>
        <hr style="border:none; border-top:1px solid #eee; margin:8px 0;">
        <a href="/Smart_Crop_Planning_System/farmer/profile.php" style="color:#2e7d32; font-weight:600; display:block; margin-bottom:8px; font-size:13px; text-decoration:none;">✏️ Edit Profile</a>
        <?php endif; ?>
        <a href="/Smart_Crop_Planning_System/loginForm/logout.php" style="color:#c62828; font-weight:600; font-size:13px; text-decoration:none;">🚪 Logout</a>
    </div>
</div>

<script>
function toggleUserPopup() {
    const popup = document.getElementById('userPopup');
    popup.style.display = popup.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
    const wrapper = document.getElementById('userIconWrapper');
    const popup = document.getElementById('userPopup');
    if (popup && wrapper && !wrapper.contains(e.target)) {
        popup.style.display = 'none';
    }
});
</script>
        </header>

        <!-- Main Page Content Starts Here -->
        <main class="page-content">
<?php endif; ?>
