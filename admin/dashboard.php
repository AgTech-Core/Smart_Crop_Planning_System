<?php
// admin/dashboard.php
require_once '../includes/header.php';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
   header('Location: ../loginForm/login.php');
   exit;
}

// --- Fetch farmers list (limited preview) ---
$farmers_result = mysqli_query($conn, "
    SELECT u.user_name
    FROM users u
    WHERE u.role = 'farmer'
    ORDER BY u.created_at DESC
    LIMIT 12
");
$farmers = [];
if ($farmers_result) {
    while ($row = mysqli_fetch_assoc($farmers_result)) {
        $farmers[] = $row;
    }
}

// --- Fetch one latest crop for the preview card ---
$crop_result = mysqli_query($conn, "
    SELECT crop_id, crop_name, season, description
    FROM crops
    ORDER BY crop_id DESC
    LIMIT 1
");
$latest_crop = $crop_result ? mysqli_fetch_assoc($crop_result) : null;

// --- Fetch one latest price for the preview card ---
$price_result = mysqli_query($conn, "
    SELECT c.crop_name, cp.price_per_kg
    FROM prices cp
    JOIN crops c ON cp.crop_id = c.crop_id
    ORDER BY cp.updated_at DESC
    LIMIT 1
");
$latest_price = $price_result ? mysqli_fetch_assoc($price_result) : null;
?>

<div class="layout">

  <?php $active_page = 'dashboard'; require_once '../includes/adminSideBar.php'; ?>

  <main class="main">

    <!-- Page Title (same pattern as manage_crops, manage_prices, manage_farmers) -->
    <div class="page-title">
      <span>Admin / Dashboard</span>
      Dashboard
    </div>

    <!-- Two-column dashboard grid (Forced 1/2 and 1/4 Layout inline to prevent cache issues) -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 28px; align-items: start;">

      <!-- LEFT: Farmers List Card (1/2 width) -->
      <div>
        <div class="card" id="card-farmers-list">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <div class="card-title" style="font-size: 20px; color: var(--text); font-weight: bold; text-transform: none; letter-spacing: normal; margin: 0;">List Of Farmers</div>
            <a href="manage_farmers.php" class="btn btn-primary" id="btn-show-all-farmers">Show All</a>
          </div>
          <?php if (empty($farmers)): ?>
            <div class="empty-state">No farmers registered yet.</div>
          <?php else: ?>
            <ol class="farmers-list" style="padding-left: 20px; line-height: 1.8;">
              <?php foreach ($farmers as $i => $f): ?>
                <li><strong><?= ($i + 1) . '. ' ?></strong><?= htmlspecialchars($f['user_name']) ?></li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>
      </div>

      <!-- RIGHT: Crops + Prices stacked (Each occupies roughly 1/4 total space visually) -->
      <div style="display: flex; flex-direction: column; gap: 28px;">

        <!-- Crops Preview Card -->
        <div class="card" id="preview-card-crops">
          <div class="card-title" style="font-size: 20px; margin-bottom: 20px; color: var(--text); font-weight: bold; text-transform: none; letter-spacing: normal;">Crops</div>
          <?php if ($latest_crop): ?>
            <div style="display: flex; gap: 24px; align-items: center;">
              <div style="width: 140px; height: 100px; border-radius: 8px; background: var(--bg); display: flex; align-items: center; justify-content: center; color: var(--muted); border: 1px solid var(--border); flex-shrink: 0;">
                <span>No image</span>
              </div>
              <div style="flex: 1;">
                <p style="margin: 0 0 8px; font-size: 14px;"><span style="font-weight: 600; min-width: 130px; display: inline-block;">Name:</span><?= htmlspecialchars($latest_crop['crop_name']) ?></p>
                <p style="margin: 0 0 8px; font-size: 14px;"><span style="font-weight: 600; min-width: 130px; display: inline-block;">Best Season:</span><?= htmlspecialchars(ucfirst($latest_crop['season'])) ?></p>
                <p style="margin: 0 0 16px; font-size: 14px;"><span style="font-weight: 600; min-width: 130px; display: inline-block;">Why Recommended:</span><?= htmlspecialchars($latest_crop['description'] ?? '—') ?></p>
                <div style="display: flex; gap: 12px;">
                  <a href="manage_crops.php" class="btn btn-primary" id="btn-crops-add">Add</a>
                  <a href="manage_crops.php" class="btn btn-secondary" id="btn-crops-edit">Edit</a>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="empty-state">No crops added yet.</div>
          <?php endif; ?>
        </div>

        <!-- Prices Preview Card -->
        <div class="card" id="preview-card-prices">
          <div class="card-title" style="font-size: 20px; margin-bottom: 20px; color: var(--text); font-weight: bold; text-transform: none; letter-spacing: normal;">Prices</div>
          <?php if ($latest_price): ?>
            <div style="display: flex; gap: 24px; align-items: center;">
              <div style="width: 140px; height: 100px; border-radius: 8px; background: var(--bg); display: flex; align-items: center; justify-content: center; color: var(--muted); border: 1px solid var(--border); flex-shrink: 0;">
                <span>No image</span>
              </div>
              <div style="flex: 1;">
                <p style="margin: 0 0 8px; font-size: 14px;"><span style="font-weight: 600; min-width: 130px; display: inline-block;">Name:</span><?= htmlspecialchars($latest_price['crop_name']) ?></p>
                <p style="margin: 0 0 16px; font-size: 14px;"><span style="font-weight: 600; min-width: 130px; display: inline-block;">Price per Kg (₱):</span><?= number_format($latest_price['price_per_kg'], 0) . '–' . number_format($latest_price['price_per_kg'] + 15, 0) ?></p>
                <div style="display: flex; gap: 12px;">
                  <a href="manage_prices.php" class="btn btn-primary" id="btn-prices-add">Add</a>
                  <a href="manage_prices.php" class="btn btn-secondary" id="btn-prices-edit">Edit</a>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="empty-state">No price entries yet.</div>
          <?php endif; ?>
        </div>

        <!-- Calendar Quick Link -->
        <div class="card" id="preview-card-calendar">
          <div class="card-title" style="font-size: 20px; color: var(--text); font-weight: bold; text-transform: none; letter-spacing: normal; margin-bottom: 20px;">Planting Calendar</div>
          <p style="font-size: 14px; margin-bottom: 16px; color: var(--muted);">Manage the ideal and possible planting seasons for different crops.</p>
          <a href="manage_calendar.php" class="btn btn-primary" style="width: 100%; text-align: center;">Manage Calendar →</a>
        </div>

      </div><!-- /.dash-right -->
    </div><!-- /.dash-grid -->

  </main>
</div>
<?php require_once '../includes/footer.php'; ?>
