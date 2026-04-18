<?php
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';

// Fetch farmer's current crops from farmer_profiles table
$farmer_crops = [];
$farmer_query = $conn->prepare("SELECT current_crops FROM farmer_profiles WHERE user_id = ?");
if ($farmer_query) {
    $farmer_query->bind_param("i", $user_id);
    $farmer_query->execute();
    $farmer_result = $farmer_query->get_result();
    if ($row = $farmer_result->fetch_assoc()) {
        $farmer_crops = array_map('trim', explode(',', strtolower($row['current_crops'])));
    }
    $farmer_query->close();
}

// Fetch planting calendar data from database with normalized months
$calendar_query = "SELECT cr.crop_name, 
                   (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = c.calendar_id AND month_type = 'best') as best_months,
                   (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = c.calendar_id AND month_type = 'possible') as possible_months
                   FROM calendar c 
                   JOIN crops cr ON c.crop_id = cr.crop_id
                   ORDER BY cr.crop_name";
$calendar_result = $conn->query($calendar_query);

$crops = [];
if ($calendar_result && $calendar_result->num_rows > 0) {
    while ($row = $calendar_result->fetch_assoc()) {
        $crops[] = [
            'crop' => $row['crop_name'],
            'best' => $row['best_months'] ? array_map('intval', explode(',', $row['best_months'])) : [],
            'possible' => $row['possible_months'] ? array_map('intval', explode(',', $row['possible_months'])) : []
        ];
    }
} else {
    // Fallback data if no calendar data in database
    $crops = [
        ["crop" => "Rice (Wet)",   "best" => [6,7,8,9],     "possible" => [5,10]],
        ["crop" => "Rice (Dry)",   "best" => [11,12,1,2],   "possible" => [3,10]],
        ["crop" => "Corn",         "best" => [5,6,10,11],   "possible" => [4,7,12]],
        ["crop" => "Tomato",       "best" => [9,10,11],     "possible" => [1,8,12]],
        ["crop" => "Eggplant",     "best" => [6,7,10,11],   "possible" => [5,8,9,12]],
        ["crop" => "Mung Bean",    "best" => [2,3,10,11],   "possible" => [1,4,9]],
        ["crop" => "Sweet Potato", "best" => [4,5,7,8],     "possible" => [3,6,9]],
        ["crop" => "Peanut",       "best" => [2,3,10,11],   "possible" => [1,4,9,12]],
        ["crop" => "Watermelon",   "best" => [11,12,1,2],   "possible" => [3,10]],
        ["crop" => "Squash",       "best" => [3,4,9,10],    "possible" => [2,5,8,11]],
    ];
}

$months = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
$full_months = ["January","February","March","April","May","June","July","August","September","October","November","December"];
$current_month = (int)date('n');
$current_month_name = $full_months[$current_month - 1];
$is_wet_season = ($current_month >= 5 && $current_month <= 10);

// Helper function to check if crop matches farmer's crops
function matches_farmer_crop($crop_name, $farmer_crops) {
    $crop_lower = strtolower(trim($crop_name));
    foreach ($farmer_crops as $fc) {
        if (strpos($crop_lower, $fc) !== false || strpos($fc, $crop_lower) !== false) {
            return true;
        }
    }
    return false;
}

// Sort: farmer's crops first
usort($crops, function($a, $b) use ($farmer_crops) {
    $a_match = matches_farmer_crop($a['crop'], $farmer_crops);
    $b_match = matches_farmer_crop($b['crop'], $farmer_crops);
    if ($a_match && !$b_match) return -1;
    if (!$a_match && $b_match) return 1;
    return strcmp($a['crop'], $b['crop']);
});

function get_cell_status($crop, $month) {
    if (in_array($month, $crop['best'])) return 'best';
    if (in_array($month, $crop['possible'])) return 'possible';
    return 'not';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCrop | Planting Calendar</title>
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
        .page-content { padding: 24px; max-width: 1400px; margin: 0 auto; width: 100%; }

        /* HEADER */
        .pc-header { margin-bottom: 16px; }
        .page-title { font-size: 24px; margin-bottom: 4px; }
        .pc-subtitle { color: #888; font-size: 13px; margin-top: 4px; }

        /* INDICATORS */
        .pc-indicators {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }
        .pc-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid transparent;
        }
        .pc-pill-month {
            background: rgba(46,125,50,0.08);
            border-color: rgba(46,125,50,0.2);
            color: #1c1917;
        }
        .pc-pill-month strong { color: #2e7d32; font-weight: 700; }
        .pc-pill-wet {
            background: rgba(33,150,243,0.08);
            border-color: rgba(33,150,243,0.2);
            color: #0d47a1;
        }
        .pc-pill-dry {
            background: rgba(255,152,0,0.08);
            border-color: rgba(255,152,0,0.25);
            color: #b45309;
        }

        /* LEGEND */
        .pc-legend {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
            font-size: 12px;
            font-weight: 500;
            color: #444;
            margin-bottom: 16px;
        }
        .pc-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .legend-box {
            display: inline-block;
            width: 16px;
            height: 16px;
            border-radius: 3px;
        }
        .legend-best     { background: rgba(16,185,129,0.8); }
        .legend-possible { background: rgba(250,204,21,0.7); }
        .legend-not      { background: rgba(248,113,113,0.5); }
        .legend-star { font-size: 14px; }

        /* CALENDAR TABLE */
        .pc-table-wrap {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e7e5e4;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            overflow-x: auto;
            margin-bottom: 20px;
        }
        .pc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .pc-table thead tr {
            background: #f5f5f4;
            border-bottom: 1px solid #e7e5e4;
        }
        .pc-table thead th {
            padding: 12px 6px;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
            min-width: 48px;
        }
        .pc-crop-col {
            text-align: left !important;
            padding-left: 14px !important;
            min-width: 140px;
            position: sticky;
            left: 0;
            background: #f5f5f4;
            z-index: 2;
        }
        .pc-current-col {
            background: rgba(46,125,50,0.12) !important;
            color: #2e7d32;
        }

        .pc-table tbody tr {
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.15s;
        }
        .pc-table tbody tr:hover { background: #fafafa; }
        .pc-farmer-row { background: rgba(46,125,50,0.04); }

        .pc-crop-cell {
            padding: 10px 14px;
            font-weight: 500;
            font-size: 13px;
            position: sticky;
            left: 0;
            background: #fff;
            z-index: 1;
            border-right: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .pc-farmer-row .pc-crop-cell { background: #f6fbf6; }
        .pc-star { color: #f59e0b; font-size: 12px; }

        .pc-table tbody td { padding: 6px 2px; text-align: center; }
        .pc-cell {
            width: 32px;
            height: 22px;
            border-radius: 3px;
            margin: 0 auto;
        }
        .pc-cell-best     { background: rgba(16,185,129,0.8); }
        .pc-cell-possible { background: rgba(250,204,21,0.7); }
        .pc-cell-not      { background: rgba(248,113,113,0.5); }

        /* SEASON CARDS */
        .pc-season-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            font-size: 14px;
        }
        .pc-season-card {
            border-radius: 10px;
            padding: 16px;
            border: 1px solid;
        }
        .pc-season-card h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .pc-season-card p { color: #666; }
        .pc-season-wet {
            background: rgba(33,150,243,0.05);
            border-color: rgba(33,150,243,0.2);
        }
        .pc-season-dry {
            background: rgba(255,152,0,0.05);
            border-color: rgba(255,152,0,0.25);
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .sidebar-nav { width: 64px; }
            .logo-text, .nav-label { display: none; }
            .sidebar-header { justify-content: center; padding: 16px 8px; }
            .nav-item { justify-content: center; padding: 12px 0; }
            .nav-icon { margin-right: 0; }
            .sidebar-footer-bottom { display: none; }
            .page-content { padding: 16px; }
        }
        @media (max-width: 640px) {
            .pc-season-grid { grid-template-columns: 1fr; }
            .pc-table thead th { min-width: 40px; font-size: 12px; }
            .pc-cell { width: 26px; height: 20px; }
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
            <li><a href="recommendations.php" class="nav-item"><span class="nav-icon">🌱</span><span class="nav-label">Recommendations</span></a></li>
            <li><a href="market_prices.php" class="nav-item"><span class="nav-icon">📈</span><span class="nav-label">Market Prices</span></a></li>
            <li><a href="planting_calendar.php" class="nav-item active"><span class="nav-icon">📅</span><span class="nav-label">Planting Calendar</span></a></li>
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
            <div class="pc-header">
                <h1 class="page-title">🌿 Planting Calendar</h1>
                <p class="pc-subtitle">Philippine crop planting guide by month</p>
            </div>

            <!-- INDICATORS -->
            <div class="pc-indicators">
                <div class="pc-pill pc-pill-month">
                    📅 You are currently in: <strong><?php echo $current_month_name; ?></strong>
                </div>
                <div class="pc-pill <?php echo $is_wet_season ? 'pc-pill-wet' : 'pc-pill-dry'; ?>">
                    <?php echo $is_wet_season ? '🌧️ Current Season: Wet Season' : '☀️ Current Season: Dry Season'; ?>
                </div>
            </div>

            <!-- LEGEND -->
            <div class="pc-legend">
                <span><span class="legend-box legend-best"></span> Best planting window</span>
                <span><span class="legend-box legend-possible"></span> Possible but not ideal</span>
                <span><span class="legend-box legend-not"></span> Not recommended</span>
                <?php if (!empty($farmer_crops)): ?>
                <span><span class="legend-star">⭐</span> Your crops from your farm profile</span>
                <?php endif; ?>
            </div>

            <!-- CALENDAR TABLE -->
            <div class="pc-table-wrap">
                <table class="pc-table">
                    <thead>
                        <tr>
                            <th class="pc-crop-col">Crop</th>
                            <?php foreach ($months as $i => $m): $month_num = $i + 1; ?>
                                <th class="<?php echo $month_num === $current_month ? 'pc-current-col' : ''; ?>">
                                    <?php echo $m; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($crops as $crop):
                            $is_farmer_crop = matches_farmer_crop($crop['crop'], $farmer_crops);
                        ?>
                            <tr class="<?php echo $is_farmer_crop ? 'pc-farmer-row' : ''; ?>">
                                <td class="pc-crop-cell">
                                    <?php if ($is_farmer_crop): ?>
                                        <span class="pc-star">⭐</span>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($crop['crop']); ?>
                                </td>
                                <?php for ($m = 1; $m <= 12; $m++):
                                    $status = get_cell_status($crop, $m);
                                    $is_current = $m === $current_month;
                                ?>
                                    <td class="<?php echo $is_current ? 'pc-current-col' : ''; ?>">
                                        <div class="pc-cell pc-cell-<?php echo $status; ?>"
                                             title="<?php echo htmlspecialchars($crop['crop']) . ' - ' . $full_months[$m-1] . ': ' . ($status === 'best' ? 'Best planting window' : ($status === 'possible' ? 'Possible but not ideal' : 'Not recommended')); ?>">
                                        </div>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- SEASON REFERENCE -->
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