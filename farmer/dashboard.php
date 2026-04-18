<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'User';

// Fetch full user profile with soil and water names for summary card and weather API
$profile = null;
$current_user_location = "";

// First, check if the table exists and get its structure
$table_check = $conn->query("SHOW TABLES LIKE 'farmer_profiles'");
if ($table_check->num_rows == 0) {
    // Table doesn't exist - handle gracefully
    $profile = null;
} else {
    // Check what columns exist in farmer_profiles
    $columns_query = "SHOW COLUMNS FROM farmer_profiles";
    $columns_result = $conn->query($columns_query);
    $existing_columns = [];
    while ($col = $columns_result->fetch_assoc()) {
        $existing_columns[] = $col['Field'];
    }
    
    // Build query based on existing columns
    $q = "SELECT fp.* FROM farmer_profiles fp WHERE fp.user_id = ?";
    
    // Add joins only if the referenced tables and columns exist
    $soil_check = $conn->query("SHOW TABLES LIKE 'soil_types'");
    $water_check = $conn->query("SHOW TABLES LIKE 'water_sources'");
    
    $has_soil_join = false;
    $has_water_join = false;
    
    if ($soil_check->num_rows > 0 && in_array('soil_type_id', $existing_columns)) {
        $q = "SELECT fp.*, st.type_name as soil_name 
              FROM farmer_profiles fp
              LEFT JOIN soil_types st ON fp.soil_type_id = st.id
              WHERE fp.user_id = ?";
        $has_soil_join = true;
    }
    
    if ($water_check->num_rows > 0 && in_array('water_source_id', $existing_columns) && $has_soil_join) {
        $q = "SELECT fp.*, st.type_name as soil_name, ws.source_name as water_name 
              FROM farmer_profiles fp
              LEFT JOIN soil_types st ON fp.soil_type_id = st.id
              LEFT JOIN water_sources ws ON fp.water_source_id = ws.id
              WHERE fp.user_id = ?";
    } elseif ($water_check->num_rows > 0 && in_array('water_source_id', $existing_columns)) {
        $q = "SELECT fp.*, ws.source_name as water_name 
              FROM farmer_profiles fp
              LEFT JOIN water_sources ws ON fp.water_source_id = ws.id
              WHERE fp.user_id = ?";
    }
    
    $loc_stmt = $conn->prepare($q);
    
    // FIX: Check if prepare was successful
    if ($loc_stmt === false) {
        // Log error and show message
        error_log("SQL Prepare Error: " . $conn->error);
        echo '<div style="background: #fee; border: 1px solid #fcc; padding: 10px; margin: 10px; border-radius: 5px;">';
        echo '<strong>Database Configuration Error:</strong><br>';
        echo 'The database structure is incomplete. Please run the database setup script.<br>';
        echo 'Error: ' . htmlspecialchars($conn->error);
        echo '</div>';
        $profile = null;
    } else {
        $loc_stmt->bind_param("i", $user_id);
        $loc_stmt->execute();
        $loc_res = $loc_stmt->get_result();
        if ($profile = $loc_res->fetch_assoc()) {
            $current_user_location = $profile['location'] ?? "";
        } else {
            $current_user_location = "";
        }
        $loc_stmt->close();
    }
}

// Include weather API AFTER setting the location variable
include '../api/get_weather.php';
include '../includes/recommendation_logic.php';

// Extract weather variables for display in stats cards
$temperature = $data['current']['temperature_2m'] ?? '32';
$weather_condition = getWeatherCondition($data['current']['weathercode'] ?? 0);
$humidity = $data['current']['relative_humidity_2m'] ?? '72';
$wind_speed = $data['current']['wind_speed_10m'] ?? ($data['current']['windspeed_10m'] ?? '15');

// Prepare forecast data for the 5-day forecast
$forecast_data = [];
if (isset($data['daily']) && isset($data['daily']['weathercode'])) {
    $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
    for ($i = 0; $i < 5 && $i < count($data['daily']['weathercode']); $i++) {
        $forecast_data[] = [
            'day' => $days[$i],
            'condition' => getWeatherCondition($data['daily']['weathercode'][$i]),
            'max' => $data['daily']['temperature_2m_max'][$i] ?? 'N/A',
            'min' => $data['daily']['temperature_2m_min'][$i] ?? 'N/A'
        ];
    }
}

// Calculate real recommendation
$rec_data = null;
if ($profile && !empty($profile['soil_type_id']) && !empty($profile['water_source_id'])) {
    if (isset($data['current']['weathercode'])) {
        $rec_data = get_recommendation(
            $profile['soil_type_id'], 
            $profile['water_source_id'], 
            $data['current']['weathercode']
        );
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCrop | Dashboard</title>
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
        .sidebar-footer { border-top: 1px solid #e0e0e0; padding: 8px 0; }
        .nav-item.logout { color: #c62828; }
        .nav-item.logout:hover { background: #ffebee; color: #b71c1c; }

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

        /* ALERT BANNER */
        .alert-banner {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 15px;
        }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .stat-icon { font-size: 32px; }
        .stat-value { font-family: 'Outfit', sans-serif; font-size: 22px; font-weight: 700; }
        .stat-label { font-size: 12px; color: #888; }

        /* WELCOME */
        .welcome-card {
            background: #fff;
            border-radius: 10px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 24px;
        }
        .welcome-card h2 { font-size: 18px; margin-bottom: 6px; }
        .welcome-card p { color: #666; font-size: 14px; }

        /* CONTENT GRID */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 16px;
        }
        .content-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .content-card h3 { font-size: 16px; margin-bottom: 16px; }

        /* PROFILE SUMMARY INSIDE CONTENT CARD */
        .profile-summary p {
            margin-bottom: 8px;
            font-size: 14px;
        }
        .profile-summary a {
            color: #2e7d32;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 8px;
        }
        .profile-summary a:hover { text-decoration: underline; }

        /* FORECAST */
        .forecast-list { display: flex; flex-direction: column; gap: 10px; }
        .forecast-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            background: #f8faf8;
            border-radius: 8px;
            font-size: 14px;
        }
        .forecast-day { font-weight: 600; }
        .forecast-cond { color: #666; }
        .forecast-temp { color: #2e7d32; font-weight: 600; }
        .muted { color: #999; font-size: 14px; }

        /* SHORTCUTS */
        .shortcut-stack { display: flex; flex-direction: column; gap: 16px; }
        .shortcut-card {
            background: #fff;
            border-radius: 10px;
            padding: 18px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            text-decoration: none;
            color: inherit;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .shortcut-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .shortcut-card h4 { font-size: 15px; margin-bottom: 4px; }
        .shortcut-card p { font-size: 13px; color: #666; }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .content-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .stats-grid { grid-template-columns: 1fr; }
            .sidebar-nav { width: 64px; }
            .logo-text, .nav-label { display: none; }
            .sidebar-header { justify-content: center; padding: 16px 8px; }
            .nav-item { justify-content: center; padding: 12px 0; }
            .nav-icon { margin-right: 0; }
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
            <li><a href="dashboard.php" class="nav-item active"><span class="nav-icon">📊</span><span class="nav-label">Dashboard</span></a></li>
            <li><a href="profile.php" class="nav-item"><span class="nav-icon">👤</span><span class="nav-label">Farmer Profile</span></a></li>
            <li><a href="recommendations.php" class="nav-item"><span class="nav-icon">🌱</span><span class="nav-label">Recommendations</span></a></li>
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
            <h1 class="page-title">Dashboard</h1>

            <!-- ALERT BANNER (from original code) -->
            <?php if (isset($alert_color) && isset($alert_level) && isset($alert_icon) && isset($alert_message)): ?>
            <div class="alert-banner" style="background-color: <?php echo $alert_color; ?>; color: <?php echo ($alert_level == 'advisory') ? '#333' : 'white'; ?>;">
                <?php
                if (isset($alert_label) && $alert_label != "") {
                    echo $alert_icon . " " . $alert_label . ": " . $alert_message;
                } elseif (isset($alert_message)) {
                    echo $alert_icon . " " . $alert_message;
                }
                ?>
            </div>
            <?php endif; ?>

            <!-- WEATHER STATS GRID -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon temp">🌡️</div>
                    <div>
                        <p class="stat-value"><?php echo $temperature; ?>°C</p>
                        <p class="stat-label">Temperature</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon cloud">☁️</div>
                    <div>
                        <p class="stat-value"><?php echo $weather_condition; ?></p>
                        <p class="stat-label">Condition</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon humid">💧</div>
                    <div>
                        <p class="stat-value"><?php echo $humidity; ?>%</p>
                        <p class="stat-label">Humidity</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon wind">🌬️</div>
                    <div>
                        <p class="stat-value"><?php echo $wind_speed; ?> km/h</p>
                        <p class="stat-label">Wind Speed</p>
                    </div>
                </div>
            </div>

            <!-- WELCOME CARD -->
            <div class="welcome-card">
                <h2>Welcome back, <?php echo htmlspecialchars($name); ?>!</h2>
                <p>Check your crop recommendations, view updated market prices, or plan your next planting season using the navigation on the left.</p>
            </div>

            <!-- CONTENT GRID -->
            <div class="content-grid">
                <!-- Left Column: 5-Day Forecast + Profile Summary -->
                <div class="content-card">
                    <h3>📅 5-Day Forecast</h3>
                    <div class="forecast-list">
                        <?php if (!empty($forecast_data)): ?>
                            <?php foreach ($forecast_data as $day): ?>
                                <div class="forecast-item">
                                    <span class="forecast-day"><?php echo $day['day']; ?></span>
                                    <span class="forecast-cond"><?php echo $day['condition']; ?></span>
                                    <span class="forecast-temp">↑<?php echo $day['max']; ?>° ↓<?php echo $day['min']; ?>°</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="muted">Forecast data unavailable.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Profile Summary Section (integrated from original) -->
                    <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #e0e0e0;">
                        <h3>👤 Farmer Profile Summary</h3>
                        <div class="profile-summary">
                            <?php if ($profile): ?>
                                <p>📍 <strong>Location:</strong> <?= htmlspecialchars($profile['location'] ?? 'Not set') ?></p>
                                <?php if (isset($profile['farming_experience_years'])): ?>
                                <p>🚜 <strong>Experience:</strong> <?= htmlspecialchars($profile['farming_experience_years'] ?? '0') ?> Years</p>
                                <?php endif; ?>
                                <?php if (isset($profile['priority'])): ?>
                                <p>🎯 <strong>Priority:</strong> <?= ucwords(str_replace('_', ' ', $profile['priority'] ?? 'Not set')) ?></p>
                                <?php endif; ?>
                                <p>🌱 <strong>Soil Type:</strong> <?= htmlspecialchars($profile['soil_name'] ?? ($profile['soil_type'] ?? 'Unknown')) ?></p>
                                <?php if (isset($profile['water_name']) || isset($profile['water_source'])): ?>
                                <p>💧 <strong>Water Source:</strong> <?= htmlspecialchars($profile['water_name'] ?? ($profile['water_source'] ?? 'Unknown')) ?></p>
                                <?php endif; ?>
                                <a href="profile.php">Edit Profile →</a>
                            <?php else: ?>
                                <p>Your profile is incomplete.</p>
                                <a href="profile.php" style="display:inline-block; margin-top: 10px;">Complete Profile</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Shortcut Cards with Recommendations -->
                <div class="shortcut-stack">
                    <a href="recommendations.php" class="shortcut-card">
                        <h4>🌱 Crop Recommendations</h4>
                        <p>Based on your profile and weather (<?= $rec_data['weather'] ?? 'N/A' ?>), we recommend: <strong><?= $rec_data['top'] ?? 'Complete your profile first' ?></strong></p>
                    </a>
                    <a href="market_prices.php" class="shortcut-card">
                        <h4>💰 Market Prices</h4>
                        <p>See the latest crop prices in your region.</p>
                    </a>
                    <a href="planting_calendar.php" class="shortcut-card">
                        <h4>📆 Planting Calendar</h4>
                        <p>Plan your next planting season</p>
                    </a>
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

