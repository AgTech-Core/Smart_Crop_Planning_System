<?php
// farmer/dashboard.php
$page_title = 'Farmer Dashboard';
$active_page = 'dashboard';
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'User';

// --- DATABASE REFACTOR: Unified Profile Query ---
$profile = null;
$q = "SELECT *, soil_type as soil_name, water_source as water_name 
      FROM users 
      WHERE user_id = ?";

$stmt = $conn->prepare($q);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Include APIs and Logic
$current_user_location = $profile['location'] ?? '';
include '../api/get_weather.php';
include '../includes/recommendation_logic.php';

// Weather variables (with fallbacks)
$temperature = $data['current']['temperature_2m'] ?? '--';
$weather_condition = isset($data['current']['weathercode']) ? getWeatherCondition($data['current']['weathercode']) : 'Unknown';
$humidity = $data['current']['relative_humidity_2m'] ?? '--';
$wind_speed = $data['current']['wind_speed_10m'] ?? ($data['current']['windspeed_10m'] ?? '--');

// ---- 5-Day Forecast Data (safe) ----
$forecast_data = [];

if (isset($data) && is_array($data) && isset($data['daily']) && isset($data['daily']['weathercode']) && is_array($data['daily']['weathercode'])) {
    $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
    $forecast_count = count($data['daily']['weathercode']);
    for ($i = 0; $i < 5 && $i < $forecast_count; $i++) {
        $forecast_data[] = [
            'day' => $days[$i],
            'condition' => getWeatherCondition($data['daily']['weathercode'][$i]),
            'max' => $data['daily']['temperature_2m_max'][$i] ?? 'N/A',
            'min' => $data['daily']['temperature_2m_min'][$i] ?? 'N/A'
        ];
    }
}
// If still empty (offline / API error), we leave as empty array; will show fallback message in HTML

// Recommendations Logic
$rec_data = null;
if ($profile && !empty($profile['soil_type']) && !empty($profile['water_source'])) {
    $weathercode_now = (int)($data['current']['weathercode'] ?? 0);
    $weathercode_day = (int)($data['daily']['weathercode'][0] ?? $weathercode_now);
    $rec_data = get_recommendation($profile['soil_type'], $profile['water_source'], $weathercode_now, $conn, $weathercode_day);
}

require_once '../includes/header.php';
?>

<div class="card shadow-md bg-white animate-up" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px; background: linear-gradient(135deg, #1a2e1a 0%, #2d5a2d 100%); color: #fff;">
    <h1 style="font-size: 28px; font-weight: 700; margin-bottom: 8px;">Mabuhay, <?php echo htmlspecialchars($name); ?>!</h1>
    <p style="opacity: 0.9; font-size: 15px;">Stay updated with the latest weather and crop insights tailored for your farm.</p>
</div>

<?php
// ── Weather Alert Banner ──────────────────────────────────────────
$alert_level  = $rec_data['alert_level']  ?? 'normal';
$alert_reason = $rec_data['reason']       ?? '';
$alert_weather= $rec_data['weather']      ?? $weather_condition;

$banner_cfg = [
    'warning' => [
        'icon'    => '⚠️',
        'label'   => 'Weather Advisory',
        'bg'      => 'linear-gradient(135deg, #fff8e1 0%, #fff3cd 100%)',
        'border'  => '#f59e0b',
        'color'   => '#7c5a00',
        'badge_bg'=> '#f59e0b',
    ],
    'danger' => [
        'icon'    => '🚨',
        'label'   => 'Storm Warning',
        'bg'      => 'linear-gradient(135deg, #fff0f0 0%, #ffe0e0 100%)',
        'border'  => '#ef4444',
        'color'   => '#7f1d1d',
        'badge_bg'=> '#ef4444',
    ],
];
?>

<?php if (isset($banner_cfg[$alert_level])): ?>
<?php $cfg = $banner_cfg[$alert_level]; ?>
<div id="weatherAlertBanner"
     style="
        background: <?= $cfg['bg'] ?>;
        border: 1.5px solid <?= $cfg['border'] ?>;
        border-radius: 16px;
        padding: 18px 24px;
        margin-bottom: 28px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        animation: slideDown .5s cubic-bezier(.16,1,.3,1);
     ">

    <!-- Icon bubble -->
    <div style="
        font-size: 28px;
        line-height: 1;
        flex-shrink: 0;
        background: <?= $cfg['badge_bg'] ?>;
        border-radius: 12px;
        width: 52px; height: 52px;
        display: flex; align-items: center; justify-content: center;
        ">
        <?= $cfg['icon'] ?>
    </div>

    <!-- Text -->
    <div style="flex: 1;">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
            <span style="
                font-size: 11px; font-weight: 700; letter-spacing: .8px;
                text-transform: uppercase; color: <?= $cfg['color'] ?>;
                background: <?= $cfg['border'] ?>22;
                padding: 2px 8px; border-radius: 20px;
                "><?= $cfg['label'] ?></span>
            <span style="font-size: 13px; color: <?= $cfg['color'] ?>; opacity:.7;">
                <?= htmlspecialchars($alert_weather) ?>
            </span>
        </div>
        <p style="margin: 0; font-size: 15px; font-weight: 600; color: <?= $cfg['color'] ?>;">
            <?= htmlspecialchars($alert_reason) ?>
        </p>
    </div>
</div>

<style>
@keyframes slideDown {
    0%   { opacity: 0; transform: translateY(-12px); }
    100% { opacity: 1; transform: translateY(0); }
}
</style>
<?php endif; ?>

<!-- Weather Stats Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px; margin-bottom: 32px;">
    <div class="card shadow-md bg-white animate-up" style="border-radius: 16px; padding: 20px; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 16px; animation-delay: 0.1s;">
        <div style="font-size: 32px;">🌡️</div>
        <div>
            <p style="font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Temp</p>
            <h4 style="font-size: 20px; font-weight: 700;"><?php echo $temperature; ?>°C</h4>
        </div>
    </div>
    <div class="card shadow-md bg-white animate-up" style="border-radius: 16px; padding: 20px; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 16px; animation-delay: 0.2s;">
        <div style="font-size: 32px;">🌤️</div>
        <div>
            <p style="font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Condition</p>
            <h4 style="font-size: 20px; font-weight: 700;"><?php echo $weather_condition; ?></h4>
        </div>
    </div>
    <div class="card shadow-md bg-white animate-up" style="border-radius: 16px; padding: 20px; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 16px; animation-delay: 0.3s;">
        <div style="font-size: 32px;">💧</div>
        <div>
            <p style="font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Humidity</p>
            <h4 style="font-size: 20px; font-weight: 700;"><?php echo $humidity; ?>%</h4>
        </div>
    </div>
    <div class="card shadow-md bg-white animate-up" style="border-radius: 16px; padding: 20px; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 16px; animation-delay: 0.4s;">
        <div style="font-size: 32px;">🌬️</div>
        <div>
            <p style="font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Wind</p>
            <h4 style="font-size: 20px; font-weight: 700;"><?php echo $wind_speed; ?> km/h</h4>
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 32px;">
    
    <!-- Left Column -->
    <div style="display: flex; flex-direction: column; gap: 32px;">
        
        <!-- Recommendation Card -->
        <div class="card shadow-md bg-white" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color);">
            <h3 style="font-size: 18px; font-weight: 700; color: var(--primary-color); margin-bottom: 20px;">🌱 Smart Recommendation</h3>
            <?php if ($rec_data && isset($rec_data['top']) && $rec_data['top'] !== 'none'): ?>
                <div style="background: rgba(93, 184, 90, 0.05); padding: 24px; border-radius: 12px; border: 1px dashed var(--border-color); display: flex; align-items: center; gap: 24px;">
                    <div style="flex-shrink: 0; width: 100px; height: 100px; background: #fff; border-radius: 12px; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1px solid var(--border-color);">
                        <img src="<?= crop_img_path($rec_data['top'], $rec_data['top_image'] ?? null) ?>" 
                             alt="<?= htmlspecialchars($rec_data['top']) ?>" 
                             style="width: 100%; height: 100%; object-fit: cover;"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        <span style="display: none; font-size: 40px;">🌱</span>
                    </div>
                    <div>
                        <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 8px;">Based on your current soil and weather, we highly recommend:</p>
                        <h2 style="color: var(--accent-color); font-size: 32px; font-weight: 800; margin: 0;"><?= $rec_data['top'] ?></h2>
                        <a href="recommendations.php" style="display: inline-block; margin-top: 12px; color: var(--accent-color); font-weight: 600; text-decoration: none;">View Detailed Analysis →</a>
                    </div>
                </div>
            <?php elseif ($profile && !empty($profile['soil_type']) && !empty($profile['water_source'])): ?>
                <div style="text-align: center; padding: 32px; background: #f9f9f9; border-radius: 12px; border: 1px dashed #ccc;">
                    <p style="color: var(--text-muted); margin-bottom: 8px;">📊 <?= htmlspecialchars($rec_data['reason'] ?? 'Dataset not yet available.') ?></p>
                    <p style="color: #888; font-size: 14px;">Try updating your profile or check back later.</p>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 32px;">
                    <p style="color: var(--text-muted); margin-bottom: 16px;">Complete your farming profile to get personalized crop recommendations.</p>
                    <a href="profile.php" class="btn-primary" style="display: inline-block; text-decoration: none;">Complete Profile</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Forecast Card -->
        <div class="card shadow-md bg-white" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color);">
            <h3 style="font-size: 18px; font-weight: 700; color: var(--primary-color); margin-bottom: 20px;">📅 5-Day Outlook</h3>
            <div style="display: flex; flex-direction: column; gap: 12px;">
    <?php if (!empty($forecast_data)): ?>
        <?php foreach ($forecast_data as $day): ?>
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: var(--bg-light); border-radius: 10px;">
                <span style="font-weight: 600; width: 60px;"><?= htmlspecialchars($day['day']) ?></span>
                <span style="flex: 1; text-align: center; color: var(--text-muted);"><?= htmlspecialchars($day['condition']) ?></span>
                <span style="font-weight: 700; color: var(--primary-color);"><?= htmlspecialchars($day['max']) ?>° / <?= htmlspecialchars($day['min']) ?>°</span>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 20px; color: var(--text-muted);">
            🌐 Weather forecast unavailable. Please check your internet connection.
        </div>
    <?php endif; ?>
</div>
        </div>

    </div>

    <!-- Right Column -->
    <div style="display: flex; flex-direction: column; gap: 32px;">
        
        <!-- Profile Summary -->
        <div class="card shadow-md bg-white" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color);">
            <h3 style="font-size: 18px; font-weight: 700; color: var(--primary-color); margin-bottom: 20px;">👤 Farm Profile</h3>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <span style="color: var(--text-muted); font-size: 13px;">Location</span>
                    <span style="font-weight: 600; font-size: 14px;"><?= htmlspecialchars($profile['location'] ?? 'Not set') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <span style="color: var(--text-muted); font-size: 13px;">Soil Type</span>
                    <span style="font-weight: 600; font-size: 14px;"><?= htmlspecialchars($profile['soil_name'] ?? 'Unknown') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <span style="color: var(--text-muted); font-size: 13px;">Water Source</span>
                    <span style="font-weight: 600; font-size: 14px;"><?= htmlspecialchars($profile['water_name'] ?? 'Unknown') ?></span>
                </div>
                <a href="profile.php" style="text-align: center; color: var(--accent-color); font-weight: 600; font-size: 14px; text-decoration: none; margin-top: 8px;">Edit Farm Data</a>
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 16px;">
            <a href="market_prices.php" class="interactive-card animate-up" style="display: block; padding: 20px; background: #fff; border: 1px solid var(--border-color); border-radius: 16px; text-decoration: none; animation-delay: 0.5s;">
                <h4 style="color: var(--primary-color); font-weight: 700; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 1.2em;">💰</span> Market Prices
                </h4>
                <p style="color: var(--text-muted); font-size: 13px;">Check latest crop values and market trends.</p>
            </a>
            <a href="planting_calendar.php" class="interactive-card animate-up" style="display: block; padding: 20px; background: #fff; border: 1px solid var(--border-color); border-radius: 16px; text-decoration: none; animation-delay: 0.6s;">
                <h4 style="color: var(--primary-color); font-weight: 700; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 1.2em;">📅</span> Planting Calendar
                </h4>
                <p style="color: var(--text-muted); font-size: 13px;">View your personalized seasonal planting guide.</p>
            </a>
            <a href="report.php" class="interactive-card animate-up" style="display: block; padding: 20px; background: #fff; border: 1px solid var(--border-color); border-radius: 16px; text-decoration: none; animation-delay: 0.7s;">
                <h4 style="color: var(--primary-color); font-weight: 700; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 1.2em;">📋</span> Detailed Report
                </h4>
                <p style="color: var(--text-muted); font-size: 13px;">Generate and print your farm analysis reports.</p>
            </a>
        </div>

    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
