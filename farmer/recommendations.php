<?php
// farmer/recommendations.php
session_start();
include "../includes/db_connect.php";

// Auth Guard
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'Farmer';
include "../api/crop_recommend.php"; // Sets $rec, $soil, $water, $top, etc.
?>
<?php 
$active_page = 'recommendations';
require_once '../includes/header.php'; 
?>
<main class="page-content">
            <h1 class="page-title">Crop Recommendations</h1>
            <p style="color: #666; margin-bottom: 24px;">Personalized agricultural insights for your farm</p>

            <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'danger'): ?>
                <!-- DANGER ALERT BANNER -->
                <div class="alert-danger">
                    <div class="alert-danger-icon">⛔</div>
                    <h2 class="alert-danger-title">No Recommendation Available</h2>
                    <p class="alert-danger-text"><?= htmlspecialchars($rec['reason'] ?? 'Please complete your profile first') ?></p>
                    <small class="alert-danger-small">Current Weather: <?= htmlspecialchars($rec['weather'] ?? 'Unknown') ?></small>
                </div>

            <?php elseif (isset($rec['alert_level']) && $rec['alert_level'] === 'warning'): ?>
                <!-- WARNING ALERT BANNER -->
                <div class="alert-warning">
                    <div class="alert-warning-icon">⚠️</div>
                    <div>
                        <strong class="alert-warning-title">Heavy Rain Warning</strong>
                        <p class="alert-warning-text"><?= htmlspecialchars($rec['reason'] ?? '') ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!isset($rec['alert_level']) || $rec['alert_level'] !== 'danger'): ?>
                
                <!-- MAIN GRID: Hero + History | Profile + Alternatives -->
                <div class="recs-grid">
                    
                    <!-- LEFT COLUMN -->
                    <div>
                        <!-- HERO CARD: Top Recommendation -->
                        <div class="hero-card">
                            <div class="hero-card-bg">🌿</div>
                            <div class="hero-header">
                                <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning') ? '⚠️ RAIN-SAFE PICK' : '⭐ TOP EXPERT PICK' ?>
                            </div>
                            <div class="hero-body">
                                <span class="hero-label">
                                    <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning') ? 'Best crop for wet conditions' : 'Optimal Variety for Current Conditions' ?>
                                </span>
                                <h2 class="hero-crop"><?= htmlspecialchars($top ?? 'Not Available') ?></h2>
                                
                                <div class="hero-stats">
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

                        <!-- HISTORY CARD -->
                        <div class="dashboard-card">
                            <div class="card-header">📜 Recommendation History</div>
                            <div class="card-body">
                                <?php
                                $hist_query = "
                                    SELECT h.*, c.crop_name, st.type_name as soil_name, ws.source_name as water_name
                                    FROM crop_history h
                                    JOIN crops c ON h.crop_id = c.crop_id
                                    LEFT JOIN soil_types st ON h.match_soil_id = st.id
                                    LEFT JOIN water_sources ws ON h.match_water_id = ws.id
                                    WHERE h.farmer_id = ? 
                                    ORDER BY h.date_generated DESC 
                                    LIMIT 5";
                                
                                $hist_stmt = $conn->prepare($hist_query);
                                
                                if ($hist_stmt === false) {
                                    echo '<div class="empty-state">Unable to load recommendation history.</div>';
                                } else {
                                    $hist_stmt->bind_param("i", $user_id);
                                    $hist_stmt->execute();
                                    $hist_res = $hist_stmt->get_result();

                                    if ($hist_res && $hist_res->num_rows > 0): ?>
                                        <table class="history-table">
                                            <thead>
                                                <tr><th>Crop Pick</th><th>Soil</th><th>Water</th><th>Weather</th><th>Season</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($row = $hist_res->fetch_assoc()): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="history-crop-name"><?= htmlspecialchars($row['crop_name'] ?? 'Unknown') ?></div>
                                                            <div class="history-date"><?= date('M d, Y', strtotime($row['date_generated'] ?? 'now')) ?></div>
                                                        </td>
                                                        <td><?= ucfirst($row['soil_name'] ?? '—') ?></td>
                                                        <td><?= ucfirst($row['water_name'] ?? '—') ?></td>
                                                        <td><?= ucfirst($row['match_weather'] ?? '—') ?></td>
                                                        <td><?= ucfirst($row['match_season'] ?? '—') ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <p>No history found yet. Your recommendations will appear here.</p>
                                        </div>
                                    <?php endif;
                                    $hist_stmt->close();
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN -->
                    <div>
                        <!-- PROFILE DIAGNOSTIC CARD -->
                        <div class="dashboard-card">
                            <div class="card-header">📊 Diagnostic Profile</div>
                            <div class="card-body">
                                <div class="diagnostic-row">
                                    <span class="diagnostic-label">Soil Composition:</span>
                                    <span class="diagnostic-badge"><?= ucfirst($soil ?? 'Not set') ?></span>
                                </div>
                                <div class="diagnostic-row">
                                    <span class="diagnostic-label">Water Source:</span>
                                    <span class="diagnostic-badge"><?= ucfirst($water ?? 'Not set') ?></span>
                                </div>
                                <div class="diagnostic-row">
                                    <span class="diagnostic-label">Season:</span>
                                    <span class="diagnostic-badge"><?= ucfirst($rec['season'] ?? 'Unknown') ?></span>
                                </div>
                                <div class="diagnostic-row">
                                    <span class="diagnostic-label">Current Climate:</span>
                                    <span class="diagnostic-badge"><?= ucfirst($rec['weather'] ?? 'Unknown') ?></span>
                                </div>
                                <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'warning'): ?>
                                <div class="diagnostic-row">
                                    <span class="diagnostic-label">Alert Status:</span>
                                    <span class="diagnostic-badge badge-warning">⚠️ Rain Warning</span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- ALTERNATIVES CARD -->
                        <div class="dashboard-card">
                            <div class="card-header">🌱 Viable Alternatives</div>
                            <div class="card-body">
                                <?php 
                                if (!empty($rec['alternatives'])) {
                                    $count = 0;
                                    foreach ($rec['alternatives'] as $alt) {
                                        if (isset($alt['name']) && $alt['name'] === ($rec['top'] ?? '')) continue;
                                        if (++$count > 3) break;
                                        ?>
                                        <div class="alt-item">
                                            <div class="alt-left">
                                                <div class="alt-icon">✅</div>
                                                <span class="alt-name"><?= htmlspecialchars($alt['name']) ?></span>
                                            </div>
                                            <small class="alt-badge">Alternative</small>
                                        </div>
                                    <?php }
                                    if ($count === 0) {
                                        echo '<div class="empty-state">No other alternatives match your profile.</div>';
                                    }
                                } else { ?>
                                    <div class="empty-state">No other alternatives match your profile.</div>
                                <?php } ?>
                            </div>
                            <div class="card-footer">
                                <a href="profile.php" class="link-update">
                                    Update Profile →
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CROP RECOMMENDATIONS GRID (from image) -->
                <div class="crop-grid">
                    <?php
                    // Use the recommendation data if available, otherwise show fallback crops
                    $display_crops = [];
                    if (!empty($rec['alternatives'])) {
                        foreach ($rec['alternatives'] as $alt) {
                            if (isset($alt['name']) && $alt['name'] !== ($rec['top'] ?? '')) {
                                $display_crops[] = [
                                    'name' => $alt['name'],
                                    'season' => $rec['season'] ?? 'Seasonal',
                                    'reason' => $alt['reason'] ?? 'Suitable for your farm conditions.'
                                ];
                            }
                        }
                    }
                    
                    // Add top pick if not already included
                    if (!empty($top) && $top !== 'none' && $top !== 'Not Available') {
                        array_unshift($display_crops, [
                            'name' => $top,
                            'season' => $rec['season'] ?? 'Current Season',
                            'reason' => 'Top recommendation based on your soil, water source, and current weather conditions.'
                        ]);
                    }
                    
                    // If no recommendations from database, show fallback crops
                    if (empty($display_crops)) {
                        $fallback_crops = [
                            ["name" => "Rice (Irrigated)", "season" => "Wet Season (Jun–Nov)", "reason" => "High demand, suitable for clay/loamy soil, good irrigation access."],
                            ["name" => "Corn (Yellow)", "season" => "Dry Season (Dec–May)", "reason" => "Low water requirement, strong market demand, good profit margin."],
                            ["name" => "Eggplant", "season" => "Year-round", "reason" => "Short growing cycle, consistent market price, low input cost."],
                            ["name" => "Tomato", "season" => "Dry Season (Oct–Mar)", "reason" => "High value crop, performs well in loamy soil with moderate water."],
                            ["name" => "Mung Bean", "season" => "Dry Season (Feb–Apr)", "reason" => "Nitrogen-fixing, improves soil health, minimal fertilizer needed."],
                            ["name" => "Sweet Potato", "season" => "Wet Season (Jul–Oct)", "reason" => "Drought-tolerant alternative, low maintenance, steady demand."]
                        ];
                        $display_crops = $fallback_crops;
                    }
                    ?>
                    
                    <?php foreach ($display_crops as $crop): ?>
                        <div class="crop-card">
                            <div class="crop-img" style="background: #e8f5e9; display: flex; align-items: center; justify-content: center; font-size: 48px;">
                                🌾
                            </div>
                            <div class="crop-body">
                                <div class="crop-title-row">
                                    <span class="crop-icon">🌱</span>
                                    <h3 class="crop-name"><?= htmlspecialchars($crop['name']) ?></h3>
                                </div>
                                <p class="crop-season"><?= htmlspecialchars($crop['season']) ?></p>
                                <p class="crop-reason"><?= htmlspecialchars($crop['reason']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
            <?php endif; ?>
        <?php require_once '../includes/footer.php'; ?>