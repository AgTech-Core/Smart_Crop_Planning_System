<?php
// farmer/recommendations.php
session_start();
$page_title = 'Recommendations';
include "../includes/db_connect.php";
// Ensure these are defined
$soil = $soil ?? 'Not set';
$water = $water ?? 'Not set';
$active_page = 'recommendations';
require_once '../includes/header.php';

// Farmer Auth Guard — only farmer session (user_id) allowed here
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'Farmer';

// This file likely handles the heavy lifting of matching logic 
// Ensure it uses the new 'crop_soil_requirements' and 'crop_water_requirements' tables
include "../api/crop_recommend.php";

// Prepare Top Reason early
$top_reason_text = "Top recommendation based on your profile.";
if (!empty($rec['top_desc']))
    $top_reason_text = $rec['top_desc'];
if (!empty($rec['top_notes']))
    $top_reason_text .= " " . $rec['top_notes'];
$top_reason_text = trim($top_reason_text);
?>

<h1 class="page-title">Crop Recommendations</h1>
<p class="page-subtitle">Personalized agricultural insights for your farm</p>

<?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'danger'): ?>
    <div class="alert-danger">
        <div class="alert-danger-icon">⛔</div>
        <h2 class="alert-danger-title">No Recommendation Available</h2>
        <p class="alert-danger-text"><?= htmlspecialchars($rec['reason'] ?? 'Please complete your profile first') ?></p>
        <small class="alert-danger-small">Current Weather: <?= htmlspecialchars($rec['weather'] ?? 'Unknown') ?></small>
    </div>
<?php else: ?>

    <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'warning'): ?>
        <div class="alert-warning">
            <div class="alert-warning-icon">⚠️</div>
            <div>
                <strong class="alert-warning-title">Heavy Rain Warning</strong>
                <p class="alert-warning-text"><?= htmlspecialchars($rec['reason'] ?? '') ?></p>
            </div>
        </div>
    <?php endif; ?>

    <div class="recs-grid">
        <div>
            <div class="hero-card">
                <div class="hero-card-bg">🌿</div>
                <div class="hero-header">
                    <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning') ? '⚠️ RAIN-SAFE PICK' : '⭐ TOP EXPERT PICK' ?>
                </div>
                <div class="hero-body">
                    <span class="hero-label">
                        <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning') ? 'Best crop for wet conditions' : 'Optimal variety for current conditions' ?>
                    </span>
                    <h2 class="hero-crop"><?= htmlspecialchars($rec['top'] !== 'none' ? $rec['top'] : 'No Recommendation') ?></h2>
                    <?php if (isset($rec['top']) && $rec['top'] !== 'none'): ?>
                        <p
                            style="margin-top: 12px; font-size: 14px; line-height: 1.5; color: rgba(255,255,255,0.9); background: rgba(0,0,0,0.15); padding: 12px; border-radius: 8px;">
                            <strong>Why this is an Excellent match:</strong><br>
                            <?= htmlspecialchars($top_reason_text) ?>
                        </p>
                    <?php else: ?>
                        <p style="margin-top: 12px; font-size: 14px; line-height: 1.5; color: rgba(255,255,255,0.9); background: rgba(211, 47, 47, 0.2); padding: 12px; border-radius: 8px;">
                            <strong>Status:</strong><br>
                            <?= htmlspecialchars($rec['reason'] ?? 'Please complete your profile to get recommendations.') ?>
                        </p>
                    <?php endif; ?>
                    <div class="hero-stats" style="margin-top: 20px;">
                        <div class="hero-stat">
                            <small>Match Strength</small>
                            <strong><?= (isset($rec['top']) && $rec['top'] !== 'none') ? 'Excellent' : 'Low' ?></strong>
                        </div>
                        <div class="hero-stat">
                            <small>Season</small>
                            <strong><?= ucfirst($rec['season'] ?? 'Unknown') ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="dashboard-card card">
                <div class="card-header">📜 Recommendation History</div>
                <div class="card-body">
                    <?php
                    // UPDATED QUERY: Removed joins to non-existent soil_types/water_sources tables
                    // Now fetching direct varchar values from crop_history
                    $hist_query = "
                        SELECT h.*, c.crop_name, c.image as crop_image
                        FROM crop_history h
                        JOIN crops c ON h.crop_id = c.crop_id
                        WHERE h.farmer_id = ?
                        ORDER BY h.date_generated DESC
                        LIMIT 5";
                    $hist_stmt = $conn->prepare($hist_query);
                    if ($hist_stmt === false): ?>
                        <div class="empty-state">Unable to load recommendation history.</div>
                    <?php else:
                        $hist_stmt->bind_param("i", $user_id);
                        $hist_stmt->execute();
                        $hist_res = $hist_stmt->get_result();
                        if ($hist_res && $hist_res->num_rows > 0): ?>
                            <table class="history-table">
                                <thead>
                                    <tr>
                                        <th>Crop Pick</th>
                                        <th>Soil</th>
                                        <th>Water</th>
                                        <th>Weather</th>
                                        <th>Season</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $hist_res->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <div
                                                        style="width: 32px; height: 32px; background: rgba(93, 184, 90, 0.1); border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid rgba(93, 184, 90, 0.2);">
                                                        <img src="<?= crop_img_path($row['crop_name'], $row['crop_image'] ?? null) ?>"
                                                            alt="<?= htmlspecialchars($row['crop_name']) ?>"
                                                            style="width: 100%; height: 100%; object-fit: cover;"
                                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                        <span style="display: none; font-size: 14px;">🌱</span>
                                                    </div>
                                                    <div>
                                                        <div class="history-crop-name">
                                                            <?= htmlspecialchars($row['crop_name'] ?? 'Unknown') ?></div>
                                                        <div class="history-date">
                                                            <?= date('M d, Y', strtotime($row['date_generated'] ?? 'now')) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= ucfirst($row['match_soil'] ?? '—') ?></td>
                                            <td><?= ucfirst($row['match_water'] ?? '—') ?></td>
                                            <td><?= ucfirst($row['match_weather'] ?? '—') ?></td>
                                            <td><?= ucfirst($row['match_season'] ?? '—') ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state">No history yet. Your recommendations will appear here.</div>
                        <?php endif;
                        $hist_stmt->close();
                    endif; ?>
                </div>
            </div>
        </div>

        <div>
            <div class="dashboard-card card">
                <div class="card-header">📊 Diagnostic Profile</div>
                <div class="card-body">
                    <div class="diagnostic-row">
                        <span class="diagnostic-label">Soil Composition</span>
                        <span class="diagnostic-badge"><?= ucfirst($soil ?? 'Not set') ?></span>
                    </div>
                    <div class="diagnostic-row">
                        <span class="diagnostic-label">Water Source</span>
                        <span class="diagnostic-badge"><?= ucfirst($water ?? 'Not set') ?></span>
                    </div>
                    <div class="diagnostic-row">
                        <span class="diagnostic-label">Season</span>
                        <span class="diagnostic-badge"><?= ucfirst($rec['season'] ?? 'Unknown') ?></span>
                    </div>
                    <div class="diagnostic-row">
                        <span class="diagnostic-label">Current Climate</span>
                        <span class="diagnostic-badge"><?= ucfirst($rec['weather'] ?? 'Unknown') ?></span>
                    </div>
                </div>
            </div>

            <div class="dashboard-card card">
                <div class="card-header">🌱 Viable Alternatives</div>
                <div class="card-body">
                    <?php
                    $alt_count = 0;
                    if (!empty($rec['alternatives'])) {
                        foreach ($rec['alternatives'] as $alt) {
                            if (!isset($alt['name']) || $alt['name'] === ($rec['top'] ?? ''))
                                continue;
                            if (++$alt_count > 3)
                                break; ?>
                            <div class="alt-item">
                                <div class="alt-left">
                                    <div class="alt-icon">✅</div>
                                    <span class="alt-name"><?= htmlspecialchars($alt['name']) ?></span>
                                </div>
                                <small class="alt-badge">Alternative</small>
                            </div>
                        <?php }
                    }
                    if ($alt_count === 0): ?>
                        <div class="empty-state">No other alternatives match your profile.</div>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="profile.php" class="link-update">Update Profile →</a>
                </div>
            </div>
        </div>
    </div>

    <div class="crop-grid-section">
        <p class="crop-grid-label">All Suitable Crops</p>
        <div class="crop-grid">
            <?php
            $display_crops = [];
            if (!empty($top) && $top !== 'none' && $top !== 'Not Available') {
                $display_crops[] = [
                    'name' => $top,
                    'season' => $rec['season'] ?? 'Current Season',
                    'reason' => $top_reason_text,
                    'level' => 'top',
                    'img' => crop_img_path($top, $rec['top_image'] ?? null)
                ];
            }

            if (!empty($rec['alternatives'])) {
                $a = 0;
                foreach ($rec['alternatives'] as $alt) {
                    if (!isset($alt['name']) || $alt['name'] === ($rec['top'] ?? ''))
                        continue;
                    $alt_reason = !empty($alt['desc']) ? $alt['desc'] : "Suitable for your farm conditions.";
                    $display_crops[] = [
                        'name' => $alt['name'],
                        'season' => $rec['season'] ?? 'Seasonal',
                        'reason' => trim($alt_reason),
                        'level' => $a < 2 ? 'good' : 'alt',
                        'img' => crop_img_path($alt['name'], $alt['image'] ?? null)
                    ];
                    $a++;
                }
            }

            $level_labels = ['top' => 'Top Pick', 'good' => 'Recommended', 'alt' => 'Alternative'];

            if (empty($display_crops)): ?>
                <div
                    style="grid-column: 1 / -1; text-align: center; padding: 40px; background: #fff; border-radius: 12px; border: 1px dashed #ccc;">
                    <p style="color: #666; font-size: 16px;">No recommendations found for your current profile settings.</p>
                </div>
            <?php else: ?>
                <?php foreach ($display_crops as $crop): ?>
                    <div class="crop-card card level-<?= $crop['level'] ?>">
                        <?php if (!empty($crop['img'])): ?>
                            <img class="crop-img" src="<?= htmlspecialchars($crop['img']) ?>"
                                alt="<?= htmlspecialchars($crop['name']) ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="crop-img-placeholder" style="display:none;">🌾</div>
                        <?php else: ?>
                            <div class="crop-img-placeholder">🌾</div>
                        <?php endif; ?>
                        <div class="crop-body">
                            <span class="crop-level-pill <?= $crop['level'] ?>"><?= $level_labels[$crop['level']] ?></span>
                            <div class="crop-title-row">
                                <span class="crop-icon">🌱</span>
                                <h3 class="crop-name"><?= htmlspecialchars($crop['name']) ?></h3>
                            </div>
                            <p class="crop-season"><?= htmlspecialchars($crop['season']) ?></p>
                            <p class="crop-reason"><?= htmlspecialchars($crop['reason']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>