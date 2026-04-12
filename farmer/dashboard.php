<?php
include '../includes/db_connect.php';
include '../api/get_weather.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}

$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgTech Core | Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/farmer.css">
</head>
<body class="farmer-panel">
<div class="layout-container">
    <?php $active_page = 'dashboard'; require_once '../includes/farmerSideBar.php'; ?>
    <main class="main-content">
        <header class="header-row">
            <h1>Welcome!</h1>
            <div class="user-profile-icon">
                <span><?= htmlspecialchars($name) ?></span>
                <div class="circle-avatar"></div>
            </div>
        </header>
        <section class="grid-container">

            <!-- Card 1: Live Weather -->
            <div class="dashboard-card" style="height: 250px; padding: 20px;">
                <h3>🌤️ Live Weather — <?php echo $region; ?></h3>
                <p>🌡️ Temperature: <?php echo $data['current']['temperature_2m']; ?>°C</p>
                <p><?php echo getWeatherCondition($data['current']['weathercode']); ?></p>
                <p>🌧️ Rainfall: <?php echo $data['current']['rain']; ?> mm</p>
                <p>💨 Wind Speed: <?php echo $data['current']['windspeed_10m']; ?> km/h</p>
            </div>

            <!-- Card 2: 5-Day Forecast -->
            <div class="dashboard-card" style="height: 250px; padding: 20px;">
                <h3>📅 5-Day Forecast</h3>
                <div style="display:flex; gap:8px; margin-top:10px;">
                <?php
                $days = ['Mon','Tue','Wed','Thu','Fri'];
                for ($i = 0; $i < 5; $i++) {
                    $condition = getWeatherCondition($data['daily']['weathercode'][$i]);
                    $max = $data['daily']['temperature_2m_max'][$i];
                    $min = $data['daily']['temperature_2m_min'][$i];
                    $rain = $data['daily']['rain_sum'][$i];
                    echo "<div style='flex:1; border:1px solid #ccc; border-radius:8px; padding:6px; text-align:center; font-size:12px;'>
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

            <!-- Card 3: Crop Recommendation (Chennie's part) -->
            <div class="dashboard-card" style="height: 250px; padding: 20px;">
                <h3>🌱 Crop Recommendation</h3>
                <p>Coming soon...</p>
            </div>

            <!-- Card 4: Market Prices -->
            <div class="dashboard-card" style="height: 250px; padding: 20px;">
                <h3>💰 Market Prices</h3>
                <p>See the latest crop prices.</p>
                <a href="market_prices.php">View Market Prices →</a>
            </div>

        </section>
    </main>
</div>
</body>
</html>