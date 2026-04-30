<?php
require_once __DIR__ . '/db_connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper function for crop image path
function crop_img_path($crop_name, $custom_image = null) {
    if (!empty($custom_image)) {
        return '../assets/images/crops/' . htmlspecialchars($custom_image);
    }
    $slug = strtolower(str_replace(' ', '_', $crop_name));
    return '../assets/images/crops/' . $slug . '.jpg';
}

// ── Determine who is logged in based on DB schema keys ──
$is_admin = isset($_SESSION['admin_id']);
$is_farmer = isset($_SESSION['user_id']);

if ($is_admin) {
    // Matches 'admin_name' column in 'admins' table
    $username = $_SESSION['admin_name'] ?? 'Admin';
    $panel_type = 'admin';
} elseif ($is_farmer) {
    // Matches 'user_name' column in 'users' table
    $username = $_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Farmer';
    $panel_type = 'farmer';
} else {
    $username = '';
    $panel_type = '';
}

// Determine base path
$script_path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$project_name = 'Smart_Crop_Planning_System';
$base = '/';
if (strpos($script_path, "/$project_name/") !== false) {
    $base = "/$project_name/";
}

$is_in_subfolder = (strpos($_SERVER['PHP_SELF'], '/farmer/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/admin/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/api/') !== false);
$rel_base = $is_in_subfolder ? '../' : '';

$body_class = ($panel_type !== '') ? $panel_type . '-panel' : '';
$page_title_display = isset($page_title) ? $page_title : 'Dashboard';

// Global helper for crop images using the 'image' column from 'crops' table
if (!function_exists('crop_img_path')) {
    function crop_img_path($crop_name, $db_image = null)
    {
        $is_in_subfolder = (strpos($_SERVER['PHP_SELF'], '/farmer/') !== false || strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
        $rel_base = $is_in_subfolder ? '../' : '';

        // 1. Priority: If 'image' column from DB exists
        if (!empty($db_image)) {
            return $rel_base . 'assets/images/' . $db_image;
        }

        // 2. Fallback: Check manual name mapping
        $key = strtolower(trim($crop_name));
        $map = [
            'rice (irrigated)' => 'rice.png',
            'corn (yellow)' => 'corn_yellow.png',
            'yellow corn' => 'corn_yellow.png',
            'peanut' => '1777301125_peanut.jpg',
            'bitter gourd' => '1777298645_bitter_gourd.jpg',
            'ampalaya' => '1777298645_bitter_gourd.jpg',
            'lettuce' => '1777366845_lettuce.jpg',
            'pechay' => '1777369024_pechay.jpg',
            'squash' => '1777368991_squash.jpg',
            'bell pepper' => 'bellpaper.jpg'
        ];

        if (isset($map[$key])) {
            return $rel_base . 'assets/images/' . $map[$key];
        }

        // 3. Fallback: Check for generic name match on disk
        $clean_name = str_replace([' ', '(', ')'], ['_', '', ''], $key);
        $extensions = ['png', 'jpg', 'jpeg', 'webp'];
        foreach ($extensions as $ext) {
            $filename = $clean_name . '.' . $ext;
            if (file_exists(__DIR__ . '/../assets/images/' . $filename)) {
                return $rel_base . 'assets/images/' . $filename;
            }
        }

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
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Inter:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css?v=<?= time() ?>">
    <?php if ($panel_type === 'admin'): ?>
        <link rel="stylesheet" href="<?= $base ?>assets/css/admin.css?v=<?= time() ?>">
    <?php elseif ($panel_type === 'farmer'): ?>
        <link rel="stylesheet" href="<?= $base ?>assets/css/farmer.css?v=<?= time() ?>">
    <?php endif; ?>
</head>

<body class="<?= $body_class ?>">

    <?php if ($is_farmer): ?>
        <?php require_once __DIR__ . '/farmer_profile_modal.php'; ?>
    <?php endif; ?>

    <?php if ($panel_type !== ''): ?>
        <div class="layout-container">
            <?php
            if ($panel_type === 'admin') {
                require_once __DIR__ . '/adminSideBar.php';
            } elseif ($panel_type === 'farmer') {
                require_once __DIR__ . '/farmerSideBar.php';
            }
            ?>

            <div class="main-content">
                <header class="topbar">
                    <div class="topbar-left">
                        <button class="topbar-toggle" onclick="toggleSidebar()">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <line x1="3" y1="12" x2="21" y2="12"></line>
                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                <line x1="3" y1="18" x2="21" y2="18"></line>
                            </svg>
                        </button>
                        <span class="topbar-title">SmartCrop <?= ucfirst($panel_type) ?></span>
                    </div>

                    <div style="position:relative; display:inline-block;" id="userIconWrapper">
                        <div onclick="toggleUserPopup()" class="user-profile-topbar" style="cursor:pointer;">
                            <div class="user-info">
                                <div class="user-name-topbar"><?= htmlspecialchars($username) ?></div>
                                <div class="user-role-topbar"><?= htmlspecialchars($panel_type) ?></div>
                            </div>
                            <div class="user-avatar-small">
                                <?php $avatar_img = ($panel_type === 'admin') ? 'admin.png' : 'farmer.png'; ?>
                                <img src="<?= $base ?>assets/images/<?= $avatar_img ?>" alt="Avatar"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <span
                                    style="display:none; color: #2d6a00; font-weight: bold;"><?= strtoupper(substr($username, 0, 1)) ?></span>
                            </div>
                        </div>

                        <?php if ($is_admin): ?>
                            <div id="userPopup"
                                style="display:none; position:absolute; right:0; top:60px; background:white; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.15); padding:20px; min-width:260px; z-index:9999; border:1px solid #e0e0e0;">
                                <p style="margin:0;">👤 <strong><?= htmlspecialchars($username) ?></strong></p>
                                <p style="margin:4px 0 0 0; font-size:13px; color:#666;">Administrator Account</p>
                                <hr style="margin:10px 0; border:0; border-top:1px solid #eee;">
                                <a href="<?= $base ?>admin/logout.php"
                                    style="color:#d32f2f; text-decoration:none; font-size:14px;">Logout</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </header>

                <main class="page-content">
                    <script>
                        function toggleUserPopup() {
                            <?php if ($is_farmer): ?>
                                if (typeof toggleProfileModal === "function") toggleProfileModal();
                            <?php else: ?>
                                const popup = document.getElementById('userPopup');
                                if (popup) popup.style.display = popup.style.display === 'none' ? 'block' : 'none';
                            <?php endif; ?>
                        }
                        document.addEventListener('click', function (e) {
                            const wrapper = document.getElementById('userIconWrapper');
                            const popup = document.getElementById('userPopup');
                            if (popup && wrapper && !wrapper.contains(e.target)) {
                                popup.style.display = 'none';
                            }
                        });
                    </script>
                <?php endif; ?>