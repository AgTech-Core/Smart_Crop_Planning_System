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
include "../api/crop_recommend.php"; // Sets $rec, $soil, $water, $top, etc.

require_once "../includes/header.php";
?>

<div class="layout-container">
    <?php $active_page = 'recommendations'; require_once '../includes/farmerSideBar.php'; ?>
    
    <main class="main-content">
        <header class="header-row">
            <h1>Crop Recommendations</h1>
            <p class="text-muted">Personalized agricultural insights for your farm</p>
        </header>

        <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'danger'): ?>
        <!-- ===== DANGER ALERT BANNER ===== -->
        <div style="background: #ffe5e5; border: 1.5px solid #e53935; border-radius: 12px; padding: 30px; margin-bottom: 24px; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 10px;">⛔</div>
            <h2 style="color: #b71c1c; margin: 0 0 8px;">No Recommendation Available</h2>
            <p style="color: #c62828; font-size: 1rem; margin: 0 0 6px;"><?= htmlspecialchars($rec['reason']) ?></p>
            <small style="color: #e57373;">Current Weather: <?= htmlspecialchars($rec['weather']) ?></small>
        </div>

        <?php elseif (isset($rec['alert_level']) && $rec['alert_level'] === 'warning'): ?>
        <!-- ===== WARNING ALERT BANNER ===== -->
        <div style="background: #fff8e1; border: 1.5px solid #f9a825; border-radius: 12px; padding: 20px 24px; margin-bottom: 24px; display: flex; align-items: center; gap: 16px;">
            <div style="font-size: 2rem;">⚠️</div>
            <div>
                <strong style="color: #e65100; font-size: 1rem;">Heavy Rain Warning</strong>
                <p style="color: #bf360c; margin: 4px 0 0; font-size: 0.9rem;"><?= htmlspecialchars($rec['reason']) ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!isset($rec['alert_level']) || $rec['alert_level'] !== 'danger'): ?>
        <section class="grid-container" style="display: grid; grid-template-columns: 1.5fr 1fr; gap: var(--space-6);">
            
            <!-- COLUMN 1: Hero & History -->
            <div style="display: flex; flex-direction: column; gap: var(--space-6);">
                
                <!-- HERO CARD: Top Recommendation -->
                <div class="dashboard-card" style="background: linear-gradient(135deg, #1a3300 0%, #2d6a00 100%); color: #fff; overflow: hidden; position: relative;">
                    <div style="position: absolute; top: -20px; right: -20px; opacity: 0.1; font-size: 150px;">🌿</div>
                    <div class="dashboard-card-header" style="border-bottom: 1px solid rgba(255,255,255,0.1); color: #a6d841; font-weight: bold; letter-spacing: 1px;">
                        <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning') ? '⚠️ RAIN-SAFE PICK' : '⭐ TOP EXPERT PICK' ?>
                    </div>
                    <div class="dashboard-card-body" style="padding: 40px; text-align: center;">
                        <span class="label-caps" style="color: rgba(255,255,255,0.7); margin-bottom: 10px; display: block;">
                            <?= (isset($rec['alert_level']) && $rec['alert_level'] === 'warning') ? 'Best crop for wet conditions' : 'Optimal Variety for Current Conditions' ?>
                        </span>
                        <h2 style="color: #ffffff; font-size: 3.5rem; margin-bottom: 15px; font-family: var(--font-head);"><?= htmlspecialchars($top) ?></h2>
                        
                        <div style="display: flex; justify-content: center; gap: 20px; margin-top: 25px;">
                            <div style="background: rgba(255,255,255,0.1); padding: 10px 20px; border-radius: 30px; border: 1px solid rgba(255,255,255,0.2);">
                                <small style="color: rgba(255,255,255,0.6); display: block;">Match Strength</small>
                                <strong style="font-size: 1.1rem;"><?= ($rec['top'] !== 'none') ? 'Excellent' : 'Low' ?></strong>
                            </div>
                            <div style="background: rgba(255,255,255,0.1); padding: 10px 20px; border-radius: 30px; border: 1px solid rgba(255,255,255,0.2);">
                                <small style="color: rgba(255,255,255,0.6); display: block;">Season</small>
                                <strong style="font-size: 1.1rem;"><?= ucfirst($rec['season']) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- HISTORY CARD -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">📜 Recommendation History</div>
                    <div class="dashboard-card-body">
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
                        $hist_stmt->bind_param("i", $user_id);
                        $hist_stmt->execute();
                        $hist_res = $hist_stmt->get_result();

                        if ($hist_res->num_rows > 0): ?>
                            <div class="table-wrap">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <thead>
                                        <tr style="text-align: left; border-bottom: 2px solid var(--surface);">
                                            <th style="padding: var(--space-4); font-size: var(--text-xs); color: var(--muted); text-transform: uppercase;">Crop Pick</th>
                                            <th style="padding: var(--space-4); font-size: var(--text-xs); color: var(--muted); text-transform: uppercase;">Soil</th>
                                            <th style="padding: var(--space-4); font-size: var(--text-xs); color: var(--muted); text-transform: uppercase;">Water</th>
                                            <th style="padding: var(--space-4); font-size: var(--text-xs); color: var(--muted); text-transform: uppercase;">Weather</th>
                                            <th style="padding: var(--space-4); font-size: var(--text-xs); color: var(--muted); text-transform: uppercase;">Season</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = $hist_res->fetch_assoc()): ?>
                                            <tr style="border-bottom: 1px solid var(--surface);">
                                                <td style="padding: var(--space-4); line-height: 1.2;">
                                                    <strong><?= htmlspecialchars($row['crop_name']) ?></strong><br>
                                                    <small class="text-muted"><?= date('M d, Y', strtotime($row['date_generated'])) ?></small>
                                                </td>
                                                <td style="padding: var(--space-4);"><?= ucfirst($row['soil_name'] ?? '—') ?></td>
                                                <td style="padding: var(--space-4);"><?= ucfirst($row['water_name'] ?? '—') ?></td>
                                                <td style="padding: var(--space-4);"><?= ucfirst($row['match_weather'] ?? '—') ?></td>
                                                <td style="padding: var(--space-4);"><?= ucfirst($row['match_season'] ?? '—') ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; padding: 30px; color: var(--muted);">
                                <p>No history found yet. Our future picks will appear here.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- COLUMN 2: Sidebar Stats -->
            <div style="display: flex; flex-direction: column; gap: var(--space-6);">
                
                <!-- CONTEXT CARD -->
                <div class="dashboard-card" style="border-left: 4px solid var(--accent2);">
                    <div class="dashboard-card-header">📊 Diagnostic Profile</div>
                    <div class="dashboard-card-body">
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="text-muted">Soil Composition:</span>
                                <span class="badge" style="background: var(--surface); padding: 5px 12px; border-radius: 12px; font-weight: 600;"><?= ucfirst($soil) ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="text-muted">Water Source:</span>
                                <span class="badge" style="background: var(--surface); padding: 5px 12px; border-radius: 12px; font-weight: 600;"><?= ucfirst($water) ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="text-muted">Season:</span>
                                <span class="badge" style="background: #e6fffa; color: #234e52; padding: 5px 12px; border-radius: 12px; font-weight: 600;"><?= ucfirst($rec['season']) ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="text-muted">Current Climate:</span>
                                <span class="badge" style="background: #fff8e1; color: #5d4037; padding: 5px 12px; border-radius: 12px; font-weight: 600;"><?= ucfirst($rec['weather']) ?></span>
                            </div>
                            <?php if (isset($rec['alert_level']) && $rec['alert_level'] === 'warning'): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="text-muted">Alert Status:</span>
                                <span class="badge" style="background: #fff3e0; color: #e65100; padding: 5px 12px; border-radius: 12px; font-weight: 600;">⚠️ Rain Warning</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ALTERNATIVES CARD -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">🌱 Viable Alternatives</div>
                    <div class="dashboard-card-body">
                        <?php 
                        if (!empty($rec['alternatives'])) {
                            $count = 0;
                            foreach ($rec['alternatives'] as $alt) {
                                if ($alt['name'] === $rec['top']) continue; // Skip top pick
                                if (++$count > 3) break; // Top 3 alternatives
                                ?>
                                <div style="padding: 15px; background: var(--surface); border-radius: 10px; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; transition: 0.2s;" onmouseover="this.style.background='#eaf4e9'" onmouseout="this.style.background='var(--surface)'">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div style="background: #fff; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm);">✅</div>
                                        <span style="font-weight: 600;"><?= htmlspecialchars($alt['name']) ?></span>
                                    </div>
                                    <small style="color: var(--muted);">Alternative</small>
                                </div>
                            <?php }
                            if ($count === 0) {
                                echo '<p class="text-muted" style="text-align: center; padding: 20px;">No other alternatives match your profile for this specific environmental window.</p>';
                            }
                        } else { ?>
                            <p class="text-muted" style="text-align: center; padding: 20px;">No other alternatives match your profile for this specific environmental window.</p>
                        <?php } ?>
                    </div>
                    <div class="dashboard-card-footer">
                        <a href="profile.php" style="color: var(--accent); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 5px;">
                            Update Profile <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

        </section>
        <?php endif; ?>

    </main>
</div>

<?php require_once "../includes/footer.php"; ?>
