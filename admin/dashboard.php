<?php
// admin/dashboard.php
session_start();
$page_title = 'Admin Dashboard';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit;
}

require_once '../includes/header.php';

// ─────────────────────────────────────────────
// Fetch recent farmers (preview list)
// ─────────────────────────────────────────────
$farmers_result = mysqli_query($conn, "
    SELECT user_name
    FROM users
    ORDER BY created_at DESC
    LIMIT 12
");
$farmers = [];
if ($farmers_result) {
    while ($row = mysqli_fetch_assoc($farmers_result)) $farmers[] = $row;
}

// ─────────────────────────────────────────────
// Fetch latest registered crop
// ─────────────────────────────────────────────
$crop_result = mysqli_query($conn, "
    SELECT crop_id, crop_name, season, description, image
    FROM crops
    ORDER BY crop_id DESC
    LIMIT 1
");
$latest_crop = $crop_result ? mysqli_fetch_assoc($crop_result) : null;

// ─────────────────────────────────────────────
// Fetch latest price update — price lives in crops.price_per_kg
// (ordered by price_updated_at so we get the most recently set price)
// ─────────────────────────────────────────────
$price_result = mysqli_query($conn, "
    SELECT crop_name, price_per_kg, price_updated_at
    FROM crops
    WHERE price_per_kg IS NOT NULL
    ORDER BY price_updated_at DESC
    LIMIT 1
");
$latest_price = $price_result ? mysqli_fetch_assoc($price_result) : null;

// ─────────────────────────────────────────────
// Helper: image path
// ─────────────────────────────────────────────
function crop_img_path($crop_name, $image) {
    if (!empty($image)) return '../assets/images/' . htmlspecialchars($image);
    return '../assets/images/' . strtolower(str_replace(' ', '_', $crop_name)) . '.jpg';
}
?>

<!-- Page Title -->
<div class="page-title-box" style="margin-bottom: 28px;">
    <h1 style="font-size: 28px; font-weight: 700; color: var(--primary-color);">Dashboard Overview</h1>
    <p style="color: var(--text-muted); font-size: 14px;">Welcome back, Admin. Here's what's happening with SmartCrop.</p>
</div>

<!-- Dashboard Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 28px;">

    <!-- Farmers List Card -->
    <div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 style="font-size: 18px; color: var(--primary-color);">Recent Farmers</h3>
            <a href="manage_farmers.php" style="color: var(--accent-color); font-size: 13px; font-weight: 600; text-decoration: none;">View All</a>
        </div>
        <?php if (empty($farmers)): ?>
            <div style="padding: 40px; text-align: center; color: var(--text-muted); font-style: italic;">No farmers registered yet.</div>
        <?php else: ?>
            <ul style="list-style: none;">
                <?php foreach ($farmers as $f): ?>
                    <li style="padding: 10px 0; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background: rgba(93, 184, 90, 0.1); color: var(--accent-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px;">
                            <?= strtoupper(substr($f['user_name'], 0, 1)) ?>
                        </div>
                        <span style="font-size: 14px; font-weight: 500;"><?= htmlspecialchars($f['user_name']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <!-- Crops & Prices Column -->
    <div style="display: flex; flex-direction: column; gap: 28px;">

        <!-- Latest Crop Preview -->
        <div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color);">
            <h3 style="font-size: 18px; color: var(--primary-color); margin-bottom: 16px;">Latest Crop</h3>
            <?php if ($latest_crop): ?>
                <div style="display: flex; gap: 20px; align-items: center;">
                    <div style="width: 80px; height: 80px; background: #f8fcf8; border-radius: 12px; overflow: hidden; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <img src="<?= crop_img_path($latest_crop['crop_name'], $latest_crop['image'] ?? null) ?>"
                             alt="<?= htmlspecialchars($latest_crop['crop_name']) ?>"
                             style="width: 100%; height: 100%; object-fit: cover;"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        <span style="display: none; font-size: 32px;">🌱</span>
                    </div>
                    <div style="flex: 1;">
                        <h4 style="font-size: 16px; margin-bottom: 4px;"><?= htmlspecialchars($latest_crop['crop_name']) ?></h4>
                        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px;">Best Season: <span class="text-accent"><?= ucfirst($latest_crop['season']) ?></span></p>
                        <a href="manage_crops.php" style="display: inline-block; padding: 8px 16px; background: var(--primary-color); color: #fff; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600;">Manage Crops</a>
                    </div>
                </div>
            <?php else: ?>
                <p style="color: var(--text-muted); font-style: italic;">No crops found.</p>
            <?php endif; ?>
        </div>

        <!-- Latest Market Price -->
        <div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color);">
            <h3 style="font-size: 18px; color: var(--primary-color); margin-bottom: 16px;">Latest Market Price</h3>
            <?php if ($latest_price): ?>
                <div>
                    <h4 style="font-size: 16px; margin-bottom: 4px;"><?= htmlspecialchars($latest_price['crop_name']) ?></h4>
                    <p style="font-size: 24px; font-weight: 700; color: var(--accent-color); margin-bottom: 4px;">₱<?= number_format($latest_price['price_per_kg'], 2) ?></p>
                    <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">
                        Updated: <?= $latest_price['price_updated_at'] ? date('M d, Y', strtotime($latest_price['price_updated_at'])) : '—' ?>
                    </p>
                    <a href="manage_prices.php" style="display: inline-block; padding: 8px 16px; background: var(--primary-color); color: #fff; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600;">Update Prices</a>
                </div>
            <?php else: ?>
                <p style="color: var(--text-muted); font-style: italic;">No price data yet.</p>
            <?php endif; ?>
        </div>

    </div>

</div>

<?php require_once '../includes/footer.php'; ?>