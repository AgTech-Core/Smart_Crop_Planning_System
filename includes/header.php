<?php
require_once __DIR__ . '/db_connect.php';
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
// Determine relative base path based on folder depth
$script_path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$project_name = 'Smart_Crop_Planning_System';
$base = '/';
if (strpos($script_path, "/$project_name/") !== false) {
    $base = "/$project_name/";
}

// Fallback for asset linking: detect if we are in a subfolder to prepend ../
$is_in_subfolder = (strpos($_SERVER['PHP_SELF'], '/farmer/') !== false || strpos($_SERVER['PHP_SELF'], '/admin/') !== false || strpos($_SERVER['PHP_SELF'], '/api/') !== false);
$rel_base = $is_in_subfolder ? '../' : '';

$body_class = '';
if ($panel_type === 'farmer') {
    $body_class = 'farmer-panel';
} elseif ($panel_type === 'admin') {
    $body_class = 'admin-panel';
}

$page_title_display = isset($page_title) ? $page_title : 'Dashboard';
?>
<?php
// Global helper for crop images
if (!function_exists('crop_img_path')) {
    function crop_img_path($crop_name, $db_image = null) {
        $is_in_subfolder = (strpos($_SERVER['PHP_SELF'], '/farmer/') !== false || strpos($_SERVER['PHP_SELF'], '/admin/') !== false || strpos($_SERVER['PHP_SELF'], '/api/') !== false);
        $rel_base = $is_in_subfolder ? '../' : '';

        // If we have a specific image from the DB, use it
        if (!empty($db_image)) {
            return $rel_base . 'assets/images/' . $db_image;
        }
        
        $key = strtolower(trim($crop_name));
        $clean_name = str_replace([' ', '(', ')'], ['_', '', ''], $key);
        
        // Check for specific manual mappings
        $map = [
            'rice (irrigated)'  => 'rice.png',
            'corn (yellow)'     => 'corn_yellow.png',
            'yellow corn'       => 'corn_yellow.png',
            'mung bean'         => 'mung_bean.png',
            'sweet potato'      => 'sweet_potato.png',
            'bell pepper'       => 'bellpaper.jpg',
            'white corn'        => 'whitecorn.jpg',
            'tomato'            => 'tomato.png',
            'eggplant'          => 'eggplant.png',
            'cabbage'           => 'cabbage.jpg',
            'onion'             => 'onion.jpg',
            'garlic'            => 'garlic.jpg',
            'peanut'            => '1777301125_peanut.jpg',
            'cassava'           => 'cassava.jpg',
            'banana'            => 'banana.png',
            'mango'             => 'mango.png',
            'coffee'            => 'coffee.jpg',
            'sugarcane'         => 'sugarcane.jpg',
            'sugar cane'        => 'sugarcane.jpg',
            'abaca'             => 'abaca.png',
            'tobacco'           => 'tobacco.png',
            'bitter gourd'      => '1777298645_bitter_gourd.jpg',
            'ampalaya'          => '1777298645_bitter_gourd.jpg',
            'okra'              => 'okra.png',
            'ginger'            => 'ginger.png',
            'pineapple'         => 'pineapple.png',
            'carrot'            => 'carrot.jpg',
            'carrots'           => 'carrot.jpg',
            'cacao'             => 'cacao.jpg',
            'potato'            => 'potato.jpg',
            'lettuce'           => '1777366845_lettuce.jpg',
            'pechay'            => '1777369024_pechay.jpg',
            'squash'            => '1777368991_squash.jpg',
        ];
        
        if (isset($map[$key])) {
            return $rel_base . 'assets/images/' . $map[$key];
        }

        // Try to find the file with common extensions
        $extensions = ['png', 'jpg', 'jpeg', 'webp'];
        foreach ($extensions as $ext) {
            $filename = $clean_name . '.' . $ext;
            $disk_path = __DIR__ . '/../assets/images/' . $filename;
            if (file_exists($disk_path)) {
                return $rel_base . 'assets/images/' . $filename;
            }
        }
        
        // Default fallback if nothing found
        return $rel_base . 'assets/images/sprout_placeholder.png'; 
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCrop | <?= htmlspecialchars($page_title_display) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Inter:wght@400;500;600&family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css?v=<?= time() ?>">
    <!-- Dashboard Structure Merged into style.css -->
    <?php if ($panel_type === 'admin'): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/admin.css?v=<?= time() ?>">
    <?php elseif ($panel_type === 'farmer'): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/farmer.css?v=<?= time() ?>">
    <?php endif; ?>
    <style>
    .card, .report-section {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }

    .nav-item:hover .nav-icon {
        filter: drop-shadow(0 0 5px rgba(93, 184, 90, 0.5));
    }
    </style>
</head>
<body class="<?= $body_class ?>">

<?php if ($is_farmer): ?>
    <?php require_once __DIR__ . '/farmer_profile_modal.php'; ?>
<?php endif; ?>

<?php if ($panel_type !== ''): ?>
<div class="layout-container">

    <!-- Automatic Sidebar Inclusion based on session type -->
    <?php
        if ($panel_type === 'admin') {
            require_once __DIR__ . '/adminSideBar.php';
        } elseif ($panel_type === 'farmer') {
            require_once __DIR__ . '/farmerSideBar.php';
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

    <!-- Admin Popup (Farmers use the full-screen modal) -->
    <?php if ($is_admin): ?>
    <div id="userPopup" style="display:none; position:absolute; right:0; top:60px; background:white; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.15); padding:20px; min-width:260px; z-index:9999; border:1px solid #e0e0e0;">
        <p style="margin:0 0 4px 0;">👤 <strong><?= htmlspecialchars($username) ?></strong></p>
        <p style="margin:0; font-size:13px; color:#666;">🔑 <?= ucfirst($panel_type) ?></p>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleUserPopup() {
    <?php if ($is_farmer): ?>
        toggleProfileModal();
    <?php else: ?>
        const popup = document.getElementById('userPopup');
        if (popup) popup.style.display = popup.style.display === 'none' ? 'block' : 'none';
    <?php endif; ?>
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
