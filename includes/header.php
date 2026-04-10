<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role     = $_SESSION['role']   ?? '';
$username = $_SESSION['name']   ?? '';

// Determine base path relative to document root
$script   = $_SERVER['SCRIPT_NAME'];
$base = '../';

$body_class = '';
if ($role === 'farmer') {
    $body_class = 'farmer-panel';
} elseif ($role === 'admin') {
    $body_class = 'admin-panel';
}

$page_title_display = isset($page_title) ? $page_title : 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css?v=<?= time() ?>">
    <?php if ($role === 'admin'): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/admin.css?v=<?= time() ?>">
    <?php elseif ($role === 'farmer'): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/farmer.css?v=<?= time() ?>">
    <?php endif; ?>
    <style>
        .top-bar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            background: #ffffff;
            box-sizing: border-box;
            padding: 12px 28px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            width: 100%;
            z-index: 100;
            border-bottom: 1px solid #eaeaea;
        }
        .dashboard-title {
            font-family: inherit;
            font-size: 22px;
            font-weight: 700;
            margin: 0;
            color: #1a3300;
        }
        .top-bar-right {
            display: flex;
            align-items: center;
        }
        .user-profile-topbar {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-avatar-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #eef7e0;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #a6d841;
            overflow: hidden;
        }
        .user-avatar-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .user-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
            text-align: right;
        }
        .user-name-topbar {
            font-weight: 600;
            font-size: 14px;
            color: #111;
            line-height: 1.2;
        }
        .user-role-topbar {
            font-size: 12px;
            color: #6b7280;
            text-transform: capitalize;
            line-height: 1.2;
            margin-top: 2px;
        }
    </style>
</head>
<body class="<?= $body_class ?>">

<?php if ($role !== ''): ?>
<div class="top-bar">
    <div class="top-bar-right">
        <div class="user-profile-topbar">
            <div class="user-info">
                <div class="user-name-topbar"><?= htmlspecialchars($username) ?></div>
                <div class="user-role-topbar"><?= htmlspecialchars($role) ?></div>
            </div>
            <div class="user-avatar-small">
                <?php $avatar_img = ($role === 'admin') ? 'admin.png' : 'farmer.png'; ?>
                <img src="<?= $base ?>assets/images/<?= $avatar_img ?>" alt="User Avatar" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <span style="display:none; color: #2d6a00; font-weight: bold;"><?= strtoupper(substr($username, 0, 1)) ?></span>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
