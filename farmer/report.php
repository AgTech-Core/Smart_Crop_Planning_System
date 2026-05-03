<?php
session_start();
$page_title = 'Official Recommendation Report';
include '../includes/db_connect.php';
include '../includes/recommendation_logic.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Fetch Farmer & User Info directly from 'users' table
// Based on your new schema: soil_type and water_source are columns in 'users'
$profile = null;
$stmt = $conn->prepare("
    SELECT 
        user_name, 
        email, 
        location, 
        land_area_hectares, 
        soil_type, 
        water_source,
        current_crops,
        failed_crops
    FROM users 
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

$name = $profile['user_name'] ?? 'User';
$email = $profile['email'] ?? 'Not available';

// 2. Get Weather & Recommendation
$current_user_location = $profile['location'] ?? '';
include '../api/get_weather.php'; // Defines $data, $weathercode, etc.

$rec_data = null;
if ($profile && !empty($profile['soil_type']) && !empty($profile['water_source'])) {
    $weathercode_now = (int)($data['current']['weathercode'] ?? 0);
    $weathercode_day = (int)($data['daily']['weathercode'][0] ?? $weathercode_now);
    $rec_data = get_recommendation($profile['soil_type'], $profile['water_source'], $weathercode_now, $conn, $weathercode_day);
}

// 3. Prepare Alternatives (Top 3)
$alternatives = [];
if ($rec_data && !empty($rec_data['alternatives'])) {
    $count = 0;
    foreach ($rec_data['alternatives'] as $alt) {
        if ($alt['name'] === $rec_data['top']) continue;
        $alternatives[] = $alt;
        if (++$count >= 3) break;
    }
}

// 4. Fetch Calendar for Top Crop using 'crop_planting_months' table
$planting_months = [];
if ($rec_data && isset($rec_data['top_id'])) {
    $cal_stmt = $conn->prepare("
        SELECT month_at, month_type 
        FROM crop_planting_months 
        WHERE crop_id = ? 
        ORDER BY month_at ASC
    ");
    $cal_stmt->bind_param("i", $rec_data['top_id']);
    $cal_stmt->execute();
    $cal_res = $cal_stmt->get_result();
    while ($crow = $cal_res->fetch_assoc()) {
        $planting_months[] = $crow;
    }
    $cal_stmt->close();
}

$month_names = ["", "Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

$active_page = 'report';
require_once '../includes/header.php';
?>

<style>
:root {
    --report-primary: #1b5e20;
    --report-secondary: #2e7d32;
    --report-bg: #f4f7f4;
    --report-border: #e0e6e0;
}

.report-container {
    max-width: 210mm; /* A4 Width */
    min-height: 297mm; /* A4 Height */
    margin: 40px auto;
    background: #ffffff;
    /* Subtle bond paper texture */
    background-image: url('data:image/svg+xml,%3Csvg width="200" height="200" xmlns="http://www.w3.org/2000/svg"%3E%3Cfilter id="noise"%3E%3CfeTurbulence type="fractalNoise" baseFrequency="0.65" numOctaves="3" stitchTiles="stitch"/%3E%3C/filter%3E%3Crect width="200" height="200" filter="url(%23noise)" opacity="0.04"/%3E%3C/svg%3E');
    padding: 60px 80px;
    border-radius: 2px;
    box-shadow: 0 15px 35px rgba(0,0,0,0.1), 0 0 0 1px rgba(0,0,0,0.05);
}

.report-header {
    text-align: center;
    border-bottom: 3px solid var(--report-primary);
    padding-bottom: 30px;
    margin-bottom: 40px;
}

.report-section {
    margin-bottom: 60px;
}

.report-section-title {
    font-size: 18px;
    font-weight: 700;
    color: var(--report-primary);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    border-left: 4px solid var(--report-primary);
    padding-left: 12px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 30px;
    background: var(--report-bg);
    padding: 32px;
    border-radius: 12px;
}

.info-item {
    display: flex;
    flex-direction: column;
}

.info-label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
    font-weight: 600;
}

.info-value {
    font-size: 15px;
    font-weight: 700;
    color: #333;
}

.rec-main {
    display: flex;
    gap: 40px;
    background: #fff;
    border: 2px solid var(--report-primary);
    border-radius: 16px;
    padding: 32px;
    margin-bottom: 40px;
}

.rec-img {
    width: 180px;
    height: 180px;
    border-radius: 12px;
    object-fit: cover;
}

.alt-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}

.alt-card {
    text-align: center;
    padding: 24px;
    border: 1px solid var(--report-border);
    border-radius: 12px;
}

.alt-img {
    width: 100%;
    height: 100px;
    border-radius: 8px;
    object-fit: cover;
    margin-bottom: 10px;
}

.calendar-grid {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.month-box {
    width: 60px;
    height: 60px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--report-border);
    border-radius: 8px;
    font-size: 12px;
}

.month-box.best {
    background: var(--report-primary);
    color: white;
    border-color: var(--report-primary);
}

.month-box.possible {
    background: #e8f5e9;
    color: var(--report-primary);
}

.history-table {
    width: 100%;
    border-collapse: collapse;
}

.history-table th {
    background: var(--report-primary);
    color: white;
    padding: 12px;
    text-align: left;
    font-size: 13px;
}

.history-table td {
    padding: 12px;
    border-bottom: 1px solid var(--report-border);
    font-size: 14px;
}

.failed-tag {
    color: #c62828;
    font-weight: 700;
    font-size: 12px;
}

@media print {
    @page {
        size: A4;
        margin: 10mm 10mm;
    }
    .topbar, .sidebar-nav, .btn-print, .sidebar, .site-footer { display: none !important; }
    .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; display: block !important; }
    .layout-container { display: block !important; }
    
    .report-container { 
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important; 
        margin: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
    }
    
    body { background: transparent !important; font-size: 11pt; }

    .report-header { margin-bottom: 8px !important; padding-bottom: 8px !important; }
    .report-header h1 { font-size: 18px !important; }
    .report-header p { font-size: 10px !important; margin-top: 2px !important; }

    .report-section { margin-bottom: 12px !important; }
    .report-section-title { font-size: 14px !important; margin-bottom: 8px !important; padding-left: 8px !important; }

    .info-grid {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 8px !important;
        padding: 12px !important;
        background: transparent !important;
        border: 1px solid var(--report-border) !important;
    }

    .rec-main {
        gap: 15px !important;
        padding: 12px !important;
        border-width: 1px !important;
        margin-bottom: 15px !important;
        background: transparent !important;
    }

    .alt-card {
        background: transparent !important;
    }

    .rec-img {
        width: 100px !important;
        height: 100px !important;
    }

    .rec-main h2 { font-size: 20px !important; }
    .rec-main p { font-size: 11px !important; line-height: 1.4 !important; }

    .alt-grid {
        gap: 10px !important;
        margin-top: 5px !important;
    }

    .alt-img {
        height: 50px !important;
    }

    .report-header h1 {
        font-size: 20px !important;
    }
    .report-header p {
        font-size: 11px !important;
    }

    .month-box {
        width: 35px !important;
        height: 35px !important;
        font-size: 8px !important;
        padding: 1px !important;
    }
    
    .calendar-grid {
        gap: 3px !important;
        flex-wrap: nowrap !important;
        overflow: hidden !important;
    }

    .month-box.best {
        background: transparent !important;
        color: black !important;
        border: 2px solid black !important;
    }

    .month-box.possible {
        background: transparent !important;
        border: 1px solid #ccc !important;
        color: #333 !important;
    }

    .month-box strong {
        font-size: 8px !important;
    }
    .month-box span {
        font-size: 6px !important;
    }
    
    .report-footer {
        margin-top: 10px !important;
        padding-top: 5px !important;
        font-size: 10px !important;
    }
}

.report-footer {
    text-align: center;
    margin-top: 50px;
    padding-top: 20px;
    border-top: 1px solid var(--report-border);
    color: #666;
    font-style: italic;
    font-size: 14px;
}
</style>

<div style="margin-bottom: 20px; display: flex; justify-content: flex-end;" class="btn-print">
    <button onclick="window.print()" style="background:var(--report-primary); color:white; border:none; padding:12px 24px; border-radius:8px; cursor:pointer; font-weight:700; display:flex; align-items:center; gap:8px;">
        🖨️ Print or Save as PDF
    </button>
</div>

<div class="report-container">
    
    <div class="report-header">
        <h1 style="margin:0; font-size: 28px; color: var(--report-primary);">SMART CROP PLANNING SYSTEM</h1>
        <p style="margin:5px 0 0 0; color: #666; font-weight: 600;">OFFICIAL RECOMMENDATION REPORT</p>
        <p style="margin:5px 0 0 0; font-size: 13px;">Date Generated: <?= date('F d, Y h:i A') ?></p>
    </div>

    <!-- Farmer Information -->
    <div class="report-section">
        <div class="report-section-title">👤 Farmer & Farm Profile</div>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Farmer Name</span>
                <span class="info-value"><?= htmlspecialchars($name) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Email Address</span>
                <span class="info-value"><?= htmlspecialchars($email) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Farm Location</span>
                <span class="info-value"><?= htmlspecialchars($profile['location'] ?? 'Not set') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Land Area</span>
                <span class="info-value"><?= htmlspecialchars($profile['land_area_hectares'] ?? '0') ?> Hectares</span>
            </div>
            <div class="info-item">
                <span class="info-label">Soil Composition</span>
                <span class="info-value"><?= ucfirst(htmlspecialchars($profile['soil_type'] ?? 'Not set')) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Water Source</span>
                <span class="info-value"><?= ucfirst(htmlspecialchars($profile['water_source'] ?? 'Not set')) ?></span>
            </div>
        </div>
    </div>

    <!-- Current Recommendation -->
    <div class="report-section">
        <div class="report-section-title">🌟 Top Recommended Crop</div>
        <?php if ($rec_data && $rec_data['top'] !== 'none'): ?>
            <div class="rec-main">
                <img src="<?= crop_img_path($rec_data['top'], $rec_data['top_image'] ?? null) ?>" class="rec-img" alt="Top Crop">
                <div style="flex:1;">
                    <h2 style="margin:0; color:var(--report-primary); font-size: 32px;"><?= htmlspecialchars($rec_data['top']) ?></h2>
                    <p style="margin:10px 0; font-size:14px; line-height:1.6; color:#444;">
                        <strong>Reason for Recommendation:</strong><br>
                        <?= htmlspecialchars($rec_data['top_desc'] ?? '') ?> 
                        <?= htmlspecialchars($rec_data['top_notes'] ?? '') ?>
                    </p>
                    <div style="margin-top:15px; display:flex; gap:20px;">
                        <div>
                            <span class="info-label">Season</span><br>
                            <span class="info-value"><?= ucfirst($rec_data['season'] ?? 'Unknown') ?></span>
                        </div>
                        <div>
                            <span class="info-label">Current Weather</span><br>
                            <span class="info-value"><?= htmlspecialchars($rec_data['weather'] ?? 'Unknown') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alternatives -->
            <div style="margin-top: 40px;">
                <p style="font-weight: 700; color: #555; margin-bottom: 20px; font-size: 16px;">🌱 Top 3 Viable Alternatives</p>
                <div class="alt-grid">
                    <?php foreach ($alternatives as $alt): ?>
                        <div class="alt-card">
                            <img src="<?= crop_img_path($alt['name'], $alt['image'] ?? null) ?>" class="alt-img" alt="Alt Crop">
                            <div style="font-weight: 700; color: var(--report-primary); font-size: 16px; margin-bottom: 4px;"><?= htmlspecialchars($alt['name']) ?></div>
                            <div style="font-size: 13px; color: #888;">Suitable Alternative</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Calendar -->
            <div style="margin-top: 40px;">
                <p style="font-weight: 700; color: #555; margin-bottom: 20px; font-size: 16px;">📅 Optimal Planting Calendar for <?= htmlspecialchars($rec_data['top']) ?></p>
                <div class="calendar-grid">
                    <?php for($m=1; $m<=12; $m++): 
                        $status = '';
                        foreach($planting_months as $pm) {
                            if ($pm['month_at'] == $m) { $status = $pm['month_type']; break; }
                        }
                    ?>
                        <div class="month-box <?= $status ?>">
                            <strong><?= $month_names[$m] ?></strong>
                            <span style="font-size: 9px;"><?= ucfirst($status ?: '—') ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

        <?php else: ?>
            <div style="padding: 40px; background: #fffde7; border-radius: 12px; border: 1px dashed #fbc02d; text-align: center;">
                <p style="margin: 0; font-weight: 700; color: #f57f17;">No recommendation available for current conditions.</p>
                <p style="margin: 10px 0 0 0; font-size: 14px; color: #7f8c8d;"><?= htmlspecialchars($rec_data['reason'] ?? 'Please update your farm profile.') ?></p>
            </div>
        <?php endif; ?>
    </div>

    <div class="report-footer">
        <p>This document is generated by the Smart Crop Planning System.</p>
        <p><strong>NOTE: This is for decision making only.</strong></p>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
