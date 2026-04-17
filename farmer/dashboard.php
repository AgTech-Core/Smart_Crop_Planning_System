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

// Fetch full user profile for summary card and weather API
$profile = null;
$loc_stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
$loc_stmt->bind_param("i", $user_id);
$loc_stmt->execute();
$loc_res = $loc_stmt->get_result();
if ($profile = $loc_res->fetch_assoc()) {
    $current_user_location = $profile['location'];
} else {
    $current_user_location = "";
}
$loc_stmt->close();

// Include weather API AFTER setting the location variable
include '../api/get_weather.php';
include '../includes/recommendation_logic.php';

// Calculate real recommendation
// Calculate real recommendation
$rec_data = null;
if ($profile && !empty($profile['soil_type']) && !empty($profile['water_source'])) {
    $rec_data = get_recommendation(
        $profile['soil_type'], 
        $profile['water_source'], 
        $data['current']['weathercode']
    );
}
?>
<?php require_once '../includes/header.php'; ?>

<div class="layout-container">
    <?php $active_page = 'dashboard'; require_once '../includes/farmerSideBar.php'; ?>
    
    <main class="main-content">
        <header class="header-row">
            <h1>Welcome, <?= htmlspecialchars($name) ?>!</h1>
        </header>

        <!-- ALERT BANNER -->
        <div style="
            background-color: <?php echo $alert_color; ?>;
            color: <?php echo ($alert_level == 'advisory') ? '#333' : 'white'; ?>;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 15px;
        ">
            <?php
            if ($alert_label != "") {
                echo $alert_icon . " " . $alert_label . ": " . $alert_message;
            } else {
                echo $alert_icon . " " . $alert_message;
            }
            ?>
        </div>

        <section class="grid-container">
            <!-- Card 0: Profile Summary -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">👤 Farmer Profile Summary</div>
                <div class="dashboard-card-body">
                    <?php if ($profile): ?>
                        <p>📍 <strong>Location:</strong> <?= htmlspecialchars($profile['location'] ?: 'Not set') ?></p>
                        <p>🚜 <strong>Experience:</strong> <?= htmlspecialchars($profile['farming_experience_years'] ?? '0') ?> Years</p>
                        <p>🎯 <strong>Priority:</strong> <?= ucwords(str_replace('_', ' ', $profile['priority'] ?: 'Not set')) ?></p>
                        <p>🌱 <strong>Soil Type:</strong> <?= ucfirst($profile['soil_type'] ?: 'Unknown') ?></p>
                        <a href="profile.php" style="color: var(--active-green); font-weight: 600; display: block; margin-top: 10px;">Edit Profile →</a>
                    <?php else: ?>
                        <p>Your profile is incomplete.</p>
                        <a href="profile.php" class="btn btn-primary" style="display:inline-block; margin-top: 10px;">Complete Profile</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card 1: Live Weather -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">🌤️ Live Weather — <?php echo htmlspecialchars($region); ?></div>
                <div class="dashboard-card-body">
                    <p>🌡️ Temperature: <?php echo $data['current']['temperature_2m']; ?>°C</p>
                    <p><?php echo getWeatherCondition($data['current']['weathercode']); ?></p>
                    <p>🌧️ Rainfall: <?php echo $data['current']['rain']; ?> mm</p>
                    <p>💨 Wind Speed: <?php echo $data['current']['wind_speed_10m']; ?> km/h</p>
                </div>
            </div>

            <!-- Card 2: 5-Day Forecast -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">📅 5-Day Forecast</div>
                <div class="dashboard-card-body">
                    <div style="display:flex; gap:8px; flex-wrap: wrap;">
                    <?php
                    $days = ['Mon','Tue','Wed','Thu','Fri'];
                    for ($i = 0; $i < 5; $i++) {
                        $condition = getWeatherCondition($data['daily']['weathercode'][$i]);
                        $max = $data['daily']['temperature_2m_max'][$i];
                        $min = $data['daily']['temperature_2m_min'][$i];
                        $rain = $data['daily']['rain_sum'][$i];
                        echo "<div style='flex:1; min-width: 80px; border:1px solid #ccc; border-radius:8px; padding:6px; text-align:center; font-size:12px;'>
                            <strong>{$days[$i]}</strong><br>
                            {$condition}<br>
                            ↑{$max}°C<br>
                            ↓{$min}°C<br>
                            🌧️ {$rain} mm
                        </div>";
                    }
                    ?>
                    </div>
                </div>
            </div>

            <!-- Card 3: Crop Recommendation -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">🌱 Crop Recommendation</div>
                <div class="dashboard-card-body">
                    <p>Based on your profile and weather (<?= $rec_data['weather'] ?? 'N/A' ?>), we recommend:</p>
                    <p style="font-size: 1.2rem; margin: 10px 0;"><strong><?= $rec_data['top'] ?? 'Incomplete Profile' ?></strong></p>
                    <a href="recommendations.php" style="color: var(--active-green); font-weight: 600;">View Details →</a>
                </div>
            </div>

            <!-- Card 4: Market Prices -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">💰 Market Prices</div>
                <div class="dashboard-card-body">
                    <p>See the latest crop prices in your region.</p>
                    <a href="market_prices.php" style="color: var(--active-green); font-weight: 600;">View Market Prices →</a>
                </div>
            </div>
        </section>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
