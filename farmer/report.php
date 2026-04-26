<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'User';

$current_user_location = "";
$profile = null;
$stmt = $conn->prepare("SELECT fp.*, st.type_name as soil_type, ws.source_name as water_source FROM farmer_profiles fp LEFT JOIN soil_types st ON fp.soil_type_id = st.id LEFT JOIN water_sources ws ON fp.water_source_id = ws.id WHERE fp.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($profile) $current_user_location = $profile['location'] ?? '';

include '../api/get_weather.php';

// Fetch recommendation history
$history = [];
$hist_stmt = $conn->prepare("
    SELECT ch.*, c.crop_name, ch.match_weather, ch.match_season, ch.created_at
    FROM crop_history ch
    JOIN crops c ON ch.crop_id = c.id
    WHERE ch.farmer_id = ?
    ORDER BY ch.created_at DESC
");
if ($hist_stmt) {
    $hist_stmt->bind_param("i", $user_id);
    $hist_stmt->execute();
    $history = $hist_stmt->get_result();
    $hist_stmt->close();
}

$active_page = 'recommendations';
require_once '../includes/header.php';
?>

<style>
@media print {
    .topbar, .sidebar, .btn-print { display: none !important; }
    .main-content { margin: 0 !important; }
}
</style>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <h1 style="font-size:24px; font-weight:700; color:var(--primary-color);">📋 Recommendation Report</h1>
    <button class="btn-print" onclick="window.print()" style="background:#2e7d32; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:600; font-size:14px;">
        🖨️ Print / Save as PDF
    </button>
</div>

<!-- Farmer Info -->
<div class="card shadow-md bg-white" style="border-radius:16px; padding:24px; border:1px solid var(--border-color); margin-bottom:24px;">
    <h3 style="font-size:16px; font-weight:700; margin-bottom:16px; color:var(--primary-color);">👤 Farmer Information</h3>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:12px;">
        <p>📛 <strong>Name:</strong> <?= htmlspecialchars($name) ?></p>
        <p>📍 <strong>Location:</strong> <?= htmlspecialchars($profile['location'] ?? 'Not set') ?></p>
        <p>🌱 <strong>Soil:</strong> <?= ucfirst($profile['soil_type'] ?? 'Not set') ?></p>
        <p>💧 <strong>Water:</strong> <?= ucfirst($profile['water_source'] ?? 'Not set') ?></p>
        <p>📐 <strong>Land:</strong> <?= htmlspecialchars($profile['land_area_hectares'] ?? '—') ?> ha</p>
        <p>🚜 <strong>Experience:</strong> <?= htmlspecialchars($profile['farming_experience_years'] ?? '0') ?> years</p>
    </div>
</div>

<!-- Current Weather -->
<div class="card shadow-md bg-white" style="border-radius:16px; padding:24px; border:1px solid var(--border-color); margin-bottom:24px;">
    <h3 style="font-size:16px; font-weight:700; margin-bottom:16px; color:var(--primary-color);">🌤️ Current Conditions</h3>
    <?php if ($data): ?>
        <p>🌡️ Temperature: <?= $data['current']['temperature_2m'] ?>°C</p>
        <p><?= getWeatherCondition($data['current']['weathercode']) ?></p>
        <p>🌧️ Rainfall: <?= $data['current']['rain'] ?> mm</p>
        <p>⚠️ Alert: <?= $alert_icon . " " . $alert_message ?></p>
    <?php else: ?>
        <p>🌐 Weather data unavailable. Please check your internet connection.</p>
    <?php endif; ?>
</div>

<!-- Recommendation History -->
<div class="card shadow-md bg-white" style="border-radius:16px; padding:24px; border:1px solid var(--border-color);">
    <h3 style="font-size:16px; font-weight:700; margin-bottom:16px; color:var(--primary-color);">📅 Recommendation History</h3>
    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="background:#2e7d32; color:white;">
                <th style="padding:10px; text-align:left;">Crop</th>
                <th style="padding:10px; text-align:left;">Weather</th>
                <th style="padding:10px; text-align:left;">Season</th>
                <th style="padding:10px; text-align:left;">Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($history && $history->num_rows > 0): ?>
                <?php while ($row = $history->fetch_assoc()): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:10px;"><?= htmlspecialchars($row['crop_name']) ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($row['match_weather']) ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($row['match_season']) ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($row['created_at']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4" style="padding:10px; text-align:center; color:#999;">No recommendation history yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>