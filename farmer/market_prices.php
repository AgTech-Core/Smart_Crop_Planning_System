<?php
include '../includes/db_connect.php';
session_start();

// Farmer Auth Guard — only farmer session (user_id) allowed here
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$name = $_SESSION['name'] ?? 'User';

/* =========================
   FETCH MARKET PRICES
========================= */
$sql = "SELECT crop_name, image as crop_image, price_per_kg, price_updated_at as updated_at
        FROM crops
        WHERE price_per_kg IS NOT NULL
        ORDER BY price_updated_at DESC";

$result = mysqli_query($conn, $sql);

$prices = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $prices[] = $row;
    }
}

/* =========================
   FALLBACK DATA
========================= */
if (empty($prices)) {
    $prices = [];
}

$active_page = 'market_prices';
$page_title = 'Market Prices';
require_once '../includes/header.php';
?>

        <!-- PAGE CONTENT -->


            <h1 class="page-title">Market Prices</h1>

            <div style="background: #fff8e1; border: 1px solid #ffe082; padding: 16px; border-radius: 12px; margin-bottom: 24px; color: #5d4037; font-size: 14px; display: flex; align-items: center; gap: 12px;" class="animate-up">
                <span style="font-size: 20px;">ℹ️</span>
                <span><strong>Disclaimer:</strong> The prices shown are indicative averages and may not be 100% accurate. Actual market prices vary significantly based on your specific region, local market demand, and farm-gate conditions.</span>
            </div>

            <div class="content-card card">
                <h3>Latest Crop Prices</h3>

                <div class="table-wrapper">
                    <table class="market-table">
                        <thead>
                            <tr>
                                <th>Crop Name</th>
                                <th>Price per kg</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (empty($prices)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 48px; color: var(--text-muted);">
                                        <div style="font-size: 24px; margin-bottom: 8px;">💰</div>
                                        No data uploaded yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php
                                $row_num = 0;
                                foreach ($prices as $price):
                                    $row_class = ($row_num % 2 == 0) ? 'row-even' : 'row-odd';
                                ?>
                                    <tr class="<?= $row_class ?>">
                                        <td class="cell-crop">
                                            <div style="display: flex; align-items: center; gap: 12px;">
                                                <div style="width: 32px; height: 32px; background: #f0f0f0; border-radius: 6px; overflow: hidden; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                    <img src="<?= crop_img_path($price['crop_name'], $price['crop_image'] ?? null) ?>" 
                                                         alt="<?= htmlspecialchars($price['crop_name']) ?>" 
                                                         style="width: 100%; height: 100%; object-fit: cover;"
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                    <span style="display: none; font-size: 14px;">🌱</span>
                                                </div>
                                                <?= htmlspecialchars($price['crop_name']) ?>
                                            </div>
                                        </td>
                                        <td class="cell-price">
                                            ₱<?= number_format($price['price_per_kg'], 2) ?>
                                        </td>
                                        <td class="cell-updated">
                                            <?= date('M d, Y', strtotime($price['updated_at'])) ?>
                                        </td>
                                    </tr>
                                <?php
                                    $row_num++;
                                endforeach;
                                ?>
                            <?php endif; ?>
                        </tbody>

                    </table>
                </div>
            </div>



<?php require_once '../includes/footer.php'; ?>