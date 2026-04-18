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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCrop | Crop Recommendations</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f5f5f4;
            color: #1c1917;
        }
        h1, h2, h3, h4 { font-family: 'Outfit', sans-serif; font-weight: 700; }

        .layout-container { display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar-nav {
            width: 240px;
            background: #f8faf8;
            border-right: 1px solid #e0e0e0;
            display: flex;
            flex-direction: column;
            transition: width 0.3s ease;
        }
        .sidebar-nav.collapsed { width: 64px; }
        .sidebar-header {
            padding: 20px 16px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .logo-icon { font-size: 24px; }
        .logo-text { font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 18px; color: #2e7d32; }
        .sidebar-nav.collapsed .logo-text,
        .sidebar-nav.collapsed .nav-label { display: none; }
        .sidebar-nav.collapsed .sidebar-header { justify-content: center; padding: 16px 8px; }
        .sidebar-nav.collapsed .nav-item { justify-content: center; padding: 12px 0; }
        .sidebar-nav.collapsed .nav-icon { margin-right: 0; }

        .nav-menu { list-style: none; padding: 12px 0; flex: 1; }
        .nav-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #555;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.2s, color 0.2s;
        }
        .nav-item:hover { background: #e8f5e9; color: #1b5e20; }
        .nav-item.active { background: #c8e6c9; color: #1b5e20; font-weight: 600; }
        .nav-icon { margin-right: 12px; font-size: 18px; }
        .sidebar-footer { border-top: 1px solid #e0e0e0; padding: 8px 0; margin-top: auto; }
        .nav-item.logout { color: #c62828; }
        .nav-item.logout:hover { background: #ffebee; color: #b71c1c; }

        /* Sidebar footer bottom */
        .sidebar-footer-bottom {
            padding: 16px 20px;
            border-top: 1px solid #e0e0e0;
            font-size: 11px;
            color: #888;
            text-align: center;
        }
        .footer-content p { margin: 4px 0; line-height: 1.4; }
        .sidebar-nav.collapsed .sidebar-footer-bottom { display: none; }

        /* MAIN */
        .main-content { flex: 1; display: flex; flex-direction: column; }

        /* TOPBAR */
        .topbar {
            height: 56px;
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; }
        .topbar-toggle {
            background: none;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 6px 10px;
            cursor: pointer;
            font-size: 16px;
        }
        .topbar-toggle:hover { background: #f0f0f0; }
        .topbar-title { font-family: 'Outfit', sans-serif; font-weight: 600; font-size: 14px; color: #888; }
        .topbar-profile {
            color: #666;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .topbar-profile:hover { color: #2e7d32; }

        /* PAGE */
        .page-content { padding: 24px; max-width: 1280px; margin: 0 auto; width: 100%; }
        .page-title { font-size: 24px; margin-bottom: 24px; }

        /* ALERT BANNERS */
        .alert-danger {
            background: #ffe5e5;
            border: 1.5px solid #e53935;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 24px;
            text-align: center;
        }
        .alert-danger-icon { font-size: 2.5rem; margin-bottom: 10px; }
        .alert-danger-title { color: #b71c1c; margin: 0 0 8px; font-size: 1.5rem; }
        .alert-danger-text { color: #c62828; font-size: 1rem; margin: 0 0 6px; }
        .alert-danger-small { color: #e57373; }

        .alert-warning {
            background: #fff8e1;
            border: 1.5px solid #f9a825;
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .alert-warning-icon { font-size: 2rem; }
        .alert-warning-title { color: #e65100; font-size: 1rem; font-weight: 700; }
        .alert-warning-text { color: #bf360c; margin: 4px 0 0; font-size: 0.9rem; }

        /* GRID LAYOUT */
        .recs-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 24px;
        }

        /* HERO CARD */
        .hero-card {
            background: linear-gradient(135deg, #1a3300 0%, #2d6a00 100%);
            color: #fff;
            overflow: hidden;
            position: relative;
            border-radius: 16px;
            margin-bottom: 24px;
        }
        .hero-card-bg { position: absolute; top: -20px; right: -20px; opacity: 0.1; font-size: 150px; }
        .hero-header {
            padding: 16px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: #a6d841;
            font-weight: bold;
            letter-spacing: 1px;
            font-size: 12px;
        }
        .hero-body { padding: 40px; text-align: center; }
        .hero-label { color: rgba(255,255,255,0.7); margin-bottom: 10px; display: block; font-size: 12px; }
        .hero-crop { color: #ffffff; font-size: 3rem; margin-bottom: 15px; font-family: 'Outfit', sans-serif; }
        .hero-stats { display: flex; justify-content: center; gap: 20px; margin-top: 25px; }
        .hero-stat {
            background: rgba(255,255,255,0.1);
            padding: 10px 20px;
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        .hero-stat small { color: rgba(255,255,255,0.6); display: block; font-size: 11px; }
        .hero-stat strong { font-size: 1rem; }

        /* DASHBOARD CARD */
        .dashboard-card {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 24px;
        }
        .card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #e0e0e0;
            font-weight: 600;
            font-size: 16px;
            font-family: 'Outfit', sans-serif;
        }
        .card-body { padding: 20px; }
        .card-footer {
            padding: 12px 20px;
            border-top: 1px solid #e0e0e0;
            background: #fafafa;
        }

        /* PROFILE DIAGNOSTIC */
        .diagnostic-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .diagnostic-row:last-child { border-bottom: none; }
        .diagnostic-label { color: #888; font-size: 13px; }
        .diagnostic-badge {
            background: #f0f0f0;
            padding: 5px 12px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 13px;
        }
        .badge-warning { background: #fff3e0; color: #e65100; }

        /* ALTERNATIVES */
        .alt-item {
            padding: 15px;
            background: #f8faf8;
            border-radius: 10px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: 0.2s;
            cursor: pointer;
        }
        .alt-item:hover { background: #eaf4e9; }
        .alt-left { display: flex; align-items: center; gap: 12px; }
        .alt-icon {
            background: #fff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .alt-name { font-weight: 600; font-size: 14px; }
        .alt-badge { color: #888; font-size: 12px; }

        /* HISTORY TABLE */
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        .history-table th {
            text-align: left;
            padding: 12px 8px;
            font-size: 11px;
            color: #888;
            text-transform: uppercase;
            border-bottom: 2px solid #f0f0f0;
        }
        .history-table td {
            padding: 12px 8px;
            font-size: 13px;
            border-bottom: 1px solid #f0f0f0;
        }
        .history-crop-name { font-weight: 600; }
        .history-date { font-size: 11px; color: #aaa; }

        .empty-state {
            text-align: center;
            padding: 30px;
            color: #aaa;
        }

        .link-update {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
        }
        .link-update:hover { text-decoration: underline; }

        /* CROP GRID (from image) */
        .crop-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-top: 24px;
        }

        .crop-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: box-shadow 0.2s, transform 0.2s;
            display: flex;
            flex-direction: column;
        }
        .crop-card:hover {
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }

        .crop-img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            display: block;
            background: #e8f5e9;
        }

        .crop-body { padding: 18px 20px; }

        .crop-title-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }
        .crop-icon { font-size: 18px; color: #2e7d32; }
        .crop-name {
            font-family: 'Outfit', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: #1c1917;
        }

        .crop-season {
            font-size: 12px;
            font-weight: 600;
            color: #d97706;
            margin-bottom: 8px;
        }

        .crop-reason {
            font-size: 13px;
            color: #666;
            line-height: 1.5;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .recs-grid { grid-template-columns: 1fr; }
            .crop-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 640px) {
            .sidebar-nav { width: 64px; }
            .logo-text, .nav-label { display: none; }
            .sidebar-header { justify-content: center; padding: 16px 8px; }
            .nav-item { justify-content: center; padding: 12px 0; }
            .nav-icon { margin-right: 0; }
            .sidebar-footer-bottom { display: none; }
            .page-content { padding: 16px; }
            .hero-crop { font-size: 2rem; }
            .hero-stats { flex-direction: column; align-items: center; }
            .crop-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="layout-container">

    <!-- SIDEBAR -->
    <nav class="sidebar-nav" id="sidebarNav">
        <div class="sidebar-header">
            <span class="logo-icon">🌾</span>
            <span class="logo-text">SmartCrop</span>
        </div>
        <ul class="nav-menu">
            <li><a href="dashboard.php" class="nav-item"><span class="nav-icon">📊</span><span class="nav-label">Dashboard</span></a></li>
            <li><a href="profile.php" class="nav-item"><span class="nav-icon">👤</span><span class="nav-label">Farmer Profile</span></a></li>
            <li><a href="recommendations.php" class="nav-item active"><span class="nav-icon">🌱</span><span class="nav-label">Recommendations</span></a></li>
            <li><a href="market_prices.php" class="nav-item"><span class="nav-icon">📈</span><span class="nav-label">Market Prices</span></a></li>
            <li><a href="planting_calendar.php" class="nav-item"><span class="nav-icon">📅</span><span class="nav-label">Planting Calendar</span></a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item logout"><span class="nav-icon">🚪</span><span class="nav-label">Logout</span></a>
        </div>
    </nav>

    <!-- MAIN -->
    <div class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="topbar-toggle" onclick="toggleSidebar()">☰</button>
                <span class="topbar-title">SmartCrop</span>
            </div>
            <a href="profile.php" class="topbar-profile">👤 <span>Profile</span></a>
        </header>

        <!-- PAGE CONTENT -->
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
        </main>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebarNav').classList.toggle('collapsed');
}
</script>

<?php require_once '../includes/footer.php'; ?>

</body>
</html>