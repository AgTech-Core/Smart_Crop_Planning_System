<?php
include '../includes/db_connect.php';
session_start();

// Farmer Auth Guard — only farmer session (user_id) allowed here
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'User';

// Fetch farmer's current crops from the 'users' table
$farmer_crops = [];
$farmer_query = $conn->prepare("SELECT current_crops FROM users WHERE user_id = ?");
if ($farmer_query) {
    $farmer_query->bind_param("i", $user_id);
    $farmer_query->execute();
    $farmer_result = $farmer_query->get_result();
    if ($row = $farmer_result->fetch_assoc()) {
        $farmer_crops = array_map('trim', explode(',', strtolower($row['current_crops'])));
    }
    $farmer_query->close();
}

// Fetch planting calendar from updated DB structure
$calendar_query = "SELECT 
                    c.crop_id, 
                    c.crop_name, 
                    c.planting_notes as notes,
                    c.description,
                    (SELECT GROUP_CONCAT(month_at) FROM crop_planting_months WHERE crop_id = c.crop_id AND month_type = 'best') as best_months,
                    (SELECT GROUP_CONCAT(month_at) FROM crop_planting_months WHERE crop_id = c.crop_id AND month_type = 'possible') as possible_months
                   FROM crops c
                   ORDER BY c.crop_name";
$calendar_result = $conn->query($calendar_query);

$crops = [];
if ($calendar_result && $calendar_result->num_rows > 0) {
    while ($row = $calendar_result->fetch_assoc()) {
        $crops[] = [
            'crop' => $row['crop_name'],
            'notes' => $row['notes'],
            'description' => $row['description'],
            'best' => $row['best_months'] ? array_map('intval', explode(',', $row['best_months'])) : [],
            'possible' => $row['possible_months'] ? array_map('intval', explode(',', $row['possible_months'])) : []
        ];
    }
}

$months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
$full_months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
$current_month = (int) date('n');
$current_month_name = $full_months[$current_month - 1];
$is_wet_season = ($current_month >= 5 && $current_month <= 10);

function matches_farmer_crop($crop_name, $farmer_crops)
{
    $crop_lower = strtolower(trim($crop_name));
    foreach ($farmer_crops as $fc) {
        if ($fc && (strpos($crop_lower, $fc) !== false || strpos($fc, $crop_lower) !== false))
            return true;
    }
    return false;
}

// Farmer crops float to top
usort($crops, function ($a, $b) use ($farmer_crops) {
    $am = matches_farmer_crop($a['crop'], $farmer_crops);
    $bm = matches_farmer_crop($b['crop'], $farmer_crops);
    if ($am && !$bm)
        return -1;
    if (!$am && $bm)
        return 1;
    return strcmp($a['crop'], $b['crop']);
});

function get_cell_status($crop, $month)
{
    if (in_array($month, $crop['best']))
        return 'best';
    if (in_array($month, $crop['possible']))
        return 'possible';
    return 'not';
}

// Find Top Pick
$top_pick = null;
foreach ($crops as $c) {
    if (in_array($current_month, $c['best'])) {
        $top_pick = $c;
        if (matches_farmer_crop($c['crop'], $farmer_crops)) {
            break;
        }
    }
}

// Keep the rest of your HTML/UI code below this line...
$active_page = 'planting_calendar';
$page_title = 'Planting Calendar';
require_once '../includes/header.php';
?>

        <!-- PAGE CONTENT -->


            <h1 class="page-title">🌿 Planting Calendar</h1>
            <p class="pc-subtitle">Philippine crop planting guide by month</p>

            <!-- ── Indicator Pills ──────────────────────────── -->
            <div class="pc-indicators">
                <div class="pc-pill pc-pill-month">
                    📅 You are currently in: <strong><?= $current_month_name ?></strong>
                </div>
                <div class="pc-pill <?= $is_wet_season ? 'pc-pill-wet' : 'pc-pill-dry' ?>">
                    <?= $is_wet_season ? '🌧️ Current Season: Wet Season' : '☀️ Current Season: Dry Season' ?>
                </div>
            </div>

            <!-- ── Top Pick Card ────────────────────────────── -->
            <?php if ($top_pick): ?>
            <div class="dashboard-card" style="margin-bottom: 24px; border-left: 4px solid var(--accent-color);">
                <div class="card-header" style="background: rgba(93, 184, 90, 0.1); color: var(--accent-color); border-bottom: none; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 20px;">⭐</span> Top Pick for <?= $current_month_name ?>
                </div>
                <div class="card-body" style="padding-top: 8px;">
                    <h2 style="font-size: 24px; color: var(--primary-color); margin-bottom: 8px;"><?= htmlspecialchars($top_pick['crop']) ?></h2>
                    <p style="color: var(--text-muted); font-size: 15px; line-height: 1.6;">
                        <strong>Why plant now?</strong> <?= !empty($top_pick['description']) ? htmlspecialchars($top_pick['description']) : (!empty($top_pick['notes']) ? htmlspecialchars($top_pick['notes']) : "This crop is currently in its optimal planting window.") ?>
                    </p>
                </div>
            </div>
            <?php endif; ?>

            <!-- ── Legend ───────────────────────────────────── -->
            <div class="pc-legend">
                <span><span class="legend-box legend-best"></span> Best planting window</span>
                <span><span class="legend-box legend-possible"></span> Possible but not ideal</span>
                <span><span class="legend-box legend-not"></span> Not recommended</span>
                <?php if (!empty($farmer_crops)): ?>
                <span><span class="legend-star">⭐</span> Your crops from your farm profile</span>
                <?php endif; ?>
            </div>

            <!-- ── Calendar Table ───────────────────────────── -->
            <div class="pc-table-wrap card">
                <table class="pc-table">
                    <thead>
                        <tr>
                            <th class="pc-crop-col">Crop</th>
                            <?php foreach ($months as $i => $m):
                                $month_num = $i + 1;
                            ?>
                                <th class="<?= $month_num === $current_month ? 'pc-current-col' : '' ?>">
                                    <?= $m ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($crops)): ?>
                            <tr>
                                <td colspan="13" style="text-align: center; padding: 64px; color: var(--text-muted);">
                                    <div style="font-size: 32px; margin-bottom: 12px;">📅</div>
                                    No data uploaded yet. Please wait for the admin to configure the planting calendar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($crops as $crop):
                                $is_farmer_crop = matches_farmer_crop($crop['crop'], $farmer_crops);
                            ?>
                                <tr class="<?= $is_farmer_crop ? 'pc-farmer-row' : '' ?>">
                                    <td class="pc-crop-cell">
                                        <?php if ($is_farmer_crop): ?>
                                            <span class="pc-star">⭐</span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($crop['crop']) ?>
                                    </td>
                                    <?php for ($m = 1; $m <= 12; $m++):
                                        $status     = get_cell_status($crop, $m);
                                        $is_current = ($m === $current_month);
                                        $tooltip    = htmlspecialchars($crop['crop']) . ' — ' . $full_months[$m - 1] . ': ' .
                                                      ($status === 'best' ? 'Best planting window' :
                                                      ($status === 'possible' ? 'Possible but not ideal' : 'Not recommended'));
                                    ?>
                                        <td class="<?= $is_current ? 'pc-current-col' : '' ?>">
                                            <div class="pc-cell pc-cell-<?= $status ?>" title="<?= $tooltip ?>"></div>
                                        </td>
                                    <?php endfor; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ── Season Reference ─────────────────────────── -->
            <div class="pc-season-grid">
                <div class="pc-season-card pc-season-wet">
                    <h3>🌧️ Wet Season</h3>
                    <p>May – October</p>
                </div>
                <div class="pc-season-card pc-season-dry">
                    <h3>☀️ Dry Season</h3>
                    <p>November – April</p>
                </div>
            </div>



<?php require_once '../includes/footer.php'; ?>