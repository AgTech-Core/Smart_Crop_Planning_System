<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
include '../includes/db_connect.php';

// Farmer Auth Guard — only farmer session (user_id) allowed here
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
<?php 
$active_page = 'dashboard';
require_once '../includes/header.php'; 
?>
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

            <!-- WELCOME CARD -->
            <div class="welcome-card">
                <h2>Welcome back, <?php echo htmlspecialchars($name); ?>!</h2>
                <p>Check your crop recommendations, view updated market prices, or plan your next planting season using the navigation on the left.</p>
            </div>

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

