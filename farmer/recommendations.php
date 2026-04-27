<?php
// farmer/recommendations.php
session_start();
include "../includes/db_connect.php";
 
// Farmer Auth Guard — only farmer session (user_id) allowed here
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}
 
$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'Farmer';
include "../api/crop_recommend.php"; // Sets $rec, $soil, $water, $top, etc.
 
// Prepare Top Reason early so we can use it in the hero
$top_reason_text = "Top recommendation based on your profile.";
if (!empty($rec['top_desc'])) $top_reason_text = $rec['top_desc'];
if (!empty($rec['top_notes'])) $top_reason_text .= " " . $rec['top_notes'];
$top_reason_text = trim($top_reason_text);
 
// ── Helper: crop name → image path ───────────────────────────────────────────
function crop_img_path(string $crop_name): string {
    $map = [
        'rice (irrigated)'  => 'rice_irrigated.jpg',
        'rice'              => 'rice_irrigated.jpg',
        'corn (yellow)'     => 'corn_yellow.jpg',
        'corn'              => 'corn_yellow.jpg',
        'eggplant'          => 'eggplant.jpg',
        'tomato'            => 'tomato.jpg',
        'mung bean'         => 'mung_bean.jpg',
        'sweet potato'      => 'sweet_potato.jpg',
    ];
    $key = strtolower(trim($crop_name));
    $file = $map[$key] ?? (str_replace([' ', '(', ')'], ['_', '', ''], $key) . '.jpg');
    return '../assets/img/crops/' . $file;
}
?>
<?php
$active_page = 'recommendations';
require_once '../includes/header.php';
?>
 
        <!-- PAGE CONTENT -->
 
 
            <h1 class="page-title">Crop Recommendations</h1>
            <p class="page-subtitle">Personalized agricultural insights for your farm</p>
 
            <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'danger'): ?>
            <!-- ── DANGER: No recommendation ──────────────────── -->
            <div class="alert-danger">
                <div class="alert-danger-icon">⛔</div>
                <h2 class="alert-danger-title">No Recommendation Available</h2>
                <p class="alert-danger-text"><?= htmlspecialchars($rec['reason'] ?? 'Please complete your profile first') ?></p>
                <small class="alert-danger-small">Current Weather: <?= htmlspecialchars($rec['weather'] ?? 'Unknown') ?></small>
            </div>
 
            <?php else: ?>
 
            <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'warning'): ?>
            <!-- ── WARNING: Rain alert ────────────────────────── -->
            <div class="alert-warning">
                <div class="alert-warning-icon">⚠️</div>
                <div>
                    <strong class="alert-warning-title">Heavy Rain Warning</strong>
                    <p class="alert-warning-text"><?= htmlspecialchars($rec['reason'] ?? '') ?></p>
                </div>
            </div>
            <?php endif; ?>
 
            <!-- ── TOP SECTION: Hero + Side Cards ────────────── -->
            <div class="recs-grid">
 
                <!-- LEFT: Hero + History -->
                <div>
                    <div class="hero-card">
                        <div class="hero-card-bg">🌿</div>
                        <div class="hero-header">
                            <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning')
                                ? '⚠️ RAIN-SAFE PICK'
                                : '⭐ TOP EXPERT PICK' ?>
                        </div>
                        <div class="hero-body">
                            <span class="hero-label">
                                <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning')
                                    ? 'Best crop for wet conditions'
                                    : 'Optimal variety for current conditions' ?>
                            </span>
                            <h2 class="hero-crop"><?= htmlspecialchars($top ?? 'Not Available') ?></h2>
                            <?php if (isset($rec['top']) && $rec['top'] !== 'none'): ?>
                            <p style="margin-top: 12px; font-size: 14px; line-height: 1.5; color: rgba(255,255,255,0.9); background: rgba(0,0,0,0.15); padding: 12px; border-radius: 8px;">
                                <strong>Why this is an Excellent match:</strong><br>
                                <?= htmlspecialchars($top_reason_text) ?>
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
 
                    <!-- Recommendation History -->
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
                                                        <div class="history-crop-name"><?= htmlspecialchars($row['crop_name'] ?? 'Unknown') ?></div>
                                                        <div class="history-date"><?= date('M d, Y', strtotime($row['date_generated'] ?? 'now')) ?></div>
                                                    </td>
                                                    <td><?= ucfirst($row['soil_name']    ?? '—') ?></td>
                                                    <td><?= ucfirst($row['water_name']   ?? '—') ?></td>
                                                    <td><?= ucfirst($row['match_weather'] ?? '—') ?></td>
                                                    <td><?= ucfirst($row['match_season']  ?? '—') ?></td>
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
 
                <!-- RIGHT: Diagnostic + Alternatives -->
                <div>
                    <div class="dashboard-card">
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
                            <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'warning'): ?>
                            <div class="diagnostic-row">
                                <span class="diagnostic-label">Alert Status</span>
                                <span class="diagnostic-badge badge-warning">⚠️ Rain Warning</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
 
                    <div class="dashboard-card">
                        <div class="card-header">🌱 Viable Alternatives</div>
                        <div class="card-body">
                            <?php
                            $alt_count = 0;
                            if (!empty($rec['alternatives'])) {
                                foreach ($rec['alternatives'] as $alt) {
                                    if (!isset($alt['name']) || $alt['name'] === ($rec['top'] ?? '')) continue;
                                    if (++$alt_count > 3) break; ?>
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
 
            </div><!-- /.recs-grid -->
 
            <!-- ── CROP CARDS GRID ────────────────────────────── -->
            <?php
            /* Build display_crops with level tags */
            $display_crops = [];
 
            // Top pick — level: top
            if (!empty($top) && $top !== 'none' && $top !== 'Not Available') {
                $display_crops[] = [
                    'name'   => $top,
                    'season' => $rec['season'] ?? 'Current Season',
                    'reason' => $top_reason_text,
                    'level'  => 'top',
                    'img'    => crop_img_path($top)
                ];
            }
 
            // Alternatives — level: good (first 2), level: alt (rest)
            if (!empty($rec['alternatives'])) {
                $a = 0;
                foreach ($rec['alternatives'] as $alt) {
                    if (!isset($alt['name']) || $alt['name'] === ($rec['top'] ?? '')) continue;
                    
                    $alt_reason = "Suitable for your farm conditions.";
                    if (!empty($alt['desc'])) $alt_reason = $alt['desc'];
                    if (!empty($alt['notes'])) $alt_reason .= " " . $alt['notes'];
                    
                    $display_crops[] = [
                        'name'   => $alt['name'],
                        'season' => $rec['season'] ?? 'Seasonal',
                        'reason' => trim($alt_reason),
                        'level'  => $a < 2 ? 'good' : 'alt',
                        'img'    => crop_img_path($alt['name'])
                    ];
                    $a++;
                }
            }
 
            // Fallback if nothing from DB
            if (empty($display_crops)) {
                $display_crops = [
                    ["name" => "Rice (Irrigated)", "season" => "Wet Season (Jun–Nov)",  "reason" => "High demand, suitable for clay/loamy soil, good irrigation access.",            "level" => "top",  "img" => "../assets/images/rice.png"],
                    ["name" => "Corn (Yellow)",    "season" => "Dry Season (Dec–May)",  "reason" => "Low water requirement, strong market demand, good profit margin.",             "level" => "good", "img" => "../assets/images/corn_yellow.png"],
                    ["name" => "Eggplant",         "season" => "Year-round",            "reason" => "Short growing cycle, consistent market price, low input cost.",               "level" => "good", "img" => "../assets/images/eggplant.png"],
                    ["name" => "Tomato",           "season" => "Dry Season (Oct–Mar)",  "reason" => "High value crop, performs well in loamy soil with moderate water.",           "level" => "alt",  "img" => "../assets/images/tomato.png"],
                    ["name" => "Mung Bean",        "season" => "Dry Season (Feb–Apr)",  "reason" => "Nitrogen-fixing, improves soil health, minimal fertilizer needed.",           "level" => "alt",  "img" => "../assets/images/mung_bean.png"],
                    ["name" => "Sweet Potato",     "season" => "Wet Season (Jul–Oct)",  "reason" => "Drought-tolerant alternative, low maintenance, steady demand.",               "level" => "alt",  "img" => "../assets/images/sweet_potato.png"],
                ];
            }
 
            /* Level labels */
            $level_labels = ['top' => 'Top Pick', 'good' => 'Recommended', 'alt' => 'Alternative'];
            ?>
 
            <div class="crop-grid-section">
                <p class="crop-grid-label">All Suitable Crops</p>
                <div class="crop-grid">
                    <?php foreach ($display_crops as $crop): ?>
                        <div class="crop-card level-<?= $crop['level'] ?>">
 
                            <?php if (!empty($crop['img'])): ?>
                                <img class="crop-img"
                                     src="<?= htmlspecialchars($crop['img']) ?>"
                                     alt="<?= htmlspecialchars($crop['name']) ?>"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="crop-img-placeholder" style="display:none;">🌾</div>
                            <?php else: ?>
                                <div class="crop-img-placeholder">🌾</div>
                            <?php endif; ?>
 
                            <div class="crop-body">
                                <span class="crop-level-pill <?= $crop['level'] ?>">
                                    <?= $level_labels[$crop['level']] ?>
                                </span>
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
            </div>
 
            <?php endif; /* end not danger */ ?>
 
 
 
<script>
function toggleSidebar() {
    document.getElementById('sidebarNav').classList.toggle('collapsed');
}
</script>
 
<?php require_once '../includes/footer.php'; ?>