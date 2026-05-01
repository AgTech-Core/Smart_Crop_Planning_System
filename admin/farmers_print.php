<?php
// admin/farmers_print.php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    die('Unauthorized');
}

$search = trim($_GET['search'] ?? '');

$sql = "SELECT user_name, email, location, land_area_hectares,
               soil_type, water_source, current_crops, past_crops,
               failed_crops, budget_range, farming_experience_years,
               priority, DATE(created_at) as registered_date
        FROM users
        WHERE 1=1";

if ($search) {
    $sql .= " AND (email LIKE ? OR location LIKE ? OR user_name LIKE ?)";
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if ($search) {
    $param = "%" . $search . "%";
    $stmt->bind_param("sss", $param, $param, $param);
}
$stmt->execute();
$result = $stmt->get_result();

$farmers = [];
while ($row = mysqli_fetch_assoc($result)) {
    $farmers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmers Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: white;
            padding: 20px;
            color: #1a2e1a;
        }
        .print-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .report-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2e7d32;
        }
        .report-header h1 {
            font-size: 24px;
            color: #2e7d32;
        }
        .report-header p {
            font-size: 12px;
            color: #555;
            margin-top: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 11px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #eaf4ea;
            font-weight: 600;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 10px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        @media print {
            body {
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none;
            }
            @page {
                size: A4 landscape;
                margin: 10mm;
            }
            th, td {
                border-width: 0.5px;
            }
        }
        .print-btn {
            display: block;
            text-align: center;
            margin-bottom: 20px;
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
<div class="print-container">
    
    <div class="report-header">
        <h1>🌾 Registered Farmers Report</h1>
        <p>Generated on: <?= date('Y-m-d H:i:s') ?></p>
        <?php if ($search): ?>
            <p><strong>Filter:</strong> <?= htmlspecialchars($search) ?></p>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Farmer Name</th>
                <th>Email</th>
                <th>Location</th>
                <th>Land (ha)</th>
                <th>Soil Type</th>
                <th>Water Source</th>
                <th>Experience (yrs)</th>
                <th>Current Crops</th>
                <th>Registered Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($farmers)): ?>
                <tr>
                    <td colspan="9" style="text-align:center;">No farmers found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($farmers as $f): ?>
                    <tr>
                        <td><?= htmlspecialchars($f['user_name']) ?></td>
                        <td><?= htmlspecialchars($f['email']) ?></td>
                        <td><?= htmlspecialchars($f['location'] ?? '—') ?></td>
                        <td><?= $f['land_area_hectares'] ? number_format($f['land_area_hectares'], 1) : '—' ?></td>
                        <td><?= htmlspecialchars($f['soil_type'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($f['water_source'] ?? '—') ?></td>
                        <td><?= $f['farming_experience_years'] ?? '—' ?></td>
                        <td><?= htmlspecialchars($f['current_crops'] ?? '—') ?></td>
                        <td><?= date('M d, Y', strtotime($f['registered_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <div class="footer">
        SmartCrop Planning System – Confidential Report
    </div>
</div>
</body>
</html>