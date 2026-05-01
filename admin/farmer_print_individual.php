<?php
// admin/farmer_print_individual.php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    die('Unauthorized');
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$user_id) die('Invalid farmer ID');

// Fetch farmer data
$sql = "SELECT * FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$farmer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$farmer) die('Farmer not found');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmer Profile - <?= htmlspecialchars($farmer['user_name']) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: white;
            padding: 30px;
            color: #1a2e1a;
        }
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #ddd;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #2e7d32;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 700;
            border-left: 4px solid #2e7d32;
            padding-left: 12px;
            margin-bottom: 15px;
            color: #1a5e1a;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
        }
        .info-item {
            display: flex;
            flex-direction: column;
        }
        .info-label {
            font-size: 11px;
            text-transform: uppercase;
            color: #666;
            font-weight: 600;
        }
        .info-value {
            font-size: 14px;
            font-weight: 500;
            margin-top: 4px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 10px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
        @media print {
            body {
                padding: 0;
                margin: 0;
            }
            .profile-container {
                box-shadow: none;
                border: none;
                padding: 10px;
            }
            .print-hide {
                display: none;
            }
            @page {
                size: A4;
                margin: 1.5cm;
            }
        }
        .print-btn {
            display: block;
            text-align: center;
            margin-top: 20px;
        }
        .print-btn button {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="profile-container">
    <div class="header">
        <h1>🌾 Farmer Profile</h1>
        <p>Generated on: <?= date('Y-m-d H:i:s') ?></p>
    </div>

    <div class="section">
        <div class="section-title">Basic Information</div>
        <div class="info-grid">
            <div class="info-item"><span class="info-label">Farmer name</span><span class="info-value"><?= htmlspecialchars($farmer['user_name']) ?></span></div>
            <div class="info-item"><span class="info-label">Email</span><span class="info-value"><?= htmlspecialchars($farmer['email']) ?></span></div>
            <div class="info-item"><span class="info-label">Location</span><span class="info-value"><?= htmlspecialchars($farmer['location'] ?? 'Not set') ?></span></div>
            <div class="info-item"><span class="info-label">Land Area (ha)</span><span class="info-value"><?= $farmer['land_area_hectares'] ? number_format($farmer['land_area_hectares'], 1) : '—' ?></span></div>
            <div class="info-item"><span class="info-label">Soil Type</span><span class="info-value"><?= htmlspecialchars($farmer['soil_type'] ?? 'Not set') ?></span></div>
            <div class="info-item"><span class="info-label">Water Source</span><span class="info-value"><?= htmlspecialchars($farmer['water_source'] ?? 'Not set') ?></span></div>
            <div class="info-item"><span class="info-label">Farming Experience (yrs)</span><span class="info-value"><?= $farmer['farming_experience_years'] ?? '—' ?></span></div>
            <div class="info-item"><span class="info-label">Member Since</span><span class="info-value"><?= date('M d, Y', strtotime($farmer['created_at'])) ?></span></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Crop History</div>
        <div class="info-grid">
            <div class="info-item"><span class="info-label">Current Crops</span><span class="info-value"><?= htmlspecialchars($farmer['current_crops'] ?? 'None') ?></span></div>
            <div class="info-item"><span class="info-label">Past Crops</span><span class="info-value"><?= htmlspecialchars($farmer['past_crops'] ?? 'None') ?></span></div>
            <div class="info-item"><span class="info-label">Failed Crops</span><span class="info-value"><?= htmlspecialchars($farmer['failed_crops'] ?? 'None') ?></span></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Resources & Goals</div>
        <div class="info-grid">
            <div class="info-item"><span class="info-label">Budget Range</span><span class="info-value"><?= ucfirst($farmer['budget_range'] ?? 'Not set') ?></span></div>
            <div class="info-item"><span class="info-label">Priority</span><span class="info-value"><?= ucwords(str_replace('_', ' ', $farmer['priority'] ?? 'Not set')) ?></span></div>
        </div>
    </div>

    <div class="footer">
        SmartCrop Planning System – Confidential Farmer Report
    </div>

    
</div>
</body>
</html>