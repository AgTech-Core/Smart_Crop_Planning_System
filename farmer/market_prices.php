<?php
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';

// Fetch market prices from database
$sql = "SELECT c.crop_name, cp.price_per_kg, cp.updated_at
        FROM prices cp
        JOIN crops c ON cp.crop_id = c.crop_id
        ORDER BY cp.updated_at DESC";
$result = mysqli_query($conn, $sql);

$prices = [];
if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $prices[] = $row;
    }
} else {
    // Fallback data if no prices in database
    $prices = [
        ["crop_name" => "Rice (Well-milled)", "price_per_kg" => 42.00, "updated_at" => "2026-04-08"],
        ["crop_name" => "Corn (Yellow)", "price_per_kg" => 18.50, "updated_at" => "2026-04-08"],
        ["crop_name" => "Eggplant", "price_per_kg" => 55.00, "updated_at" => "2026-04-07"],
        ["crop_name" => "Tomato", "price_per_kg" => 48.00, "updated_at" => "2026-04-07"],
        ["crop_name" => "Mung Bean", "price_per_kg" => 70.00, "updated_at" => "2026-04-06"],
        ["crop_name" => "Sweet Potato", "price_per_kg" => 30.00, "updated_at" => "2026-04-08"],
        ["crop_name" => "Banana (Lakatan)", "price_per_kg" => 35.00, "updated_at" => "2026-04-07"],
        ["crop_name" => "Coconut (Copra)", "price_per_kg" => 28.00, "updated_at" => "2026-04-06"],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCrop | Market Prices</title>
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
        .page-content { padding: 24px; max-width: 1280px; margin: 0 auto; width: 100%; }
        .page-title { font-size: 24px; margin-bottom: 24px; }

        /* PRICES CARD */
        .prices-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .prices-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .prices-table thead tr {
            background: #2e7d32;
            color: #fff;
        }
        .prices-table thead th {
            text-align: left;
            padding: 14px 20px;
            font-weight: 500;
            font-family: 'Inter', sans-serif;
        }

        .prices-table tbody tr.row-even { background: #fff; }
        .prices-table tbody tr.row-odd  { background: #f8faf8; }

        .prices-table tbody td {
            padding: 14px 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .cell-crop    { font-weight: 600; color: #1c1917; }
        .cell-price   { color: #2e7d32; font-weight: 600; }
        .cell-updated { color: #888; font-size: 13px; }

        /* Responsive */
        @media (max-width: 640px) {
            .sidebar-nav { width: 64px; }
            .logo-text, .nav-label { display: none; }
            .sidebar-header { justify-content: center; padding: 16px 8px; }
            .nav-item { justify-content: center; padding: 12px 0; }
            .nav-icon { margin-right: 0; }
            .sidebar-footer-bottom { display: none; }
            .page-content { padding: 16px; }
            .prices-table thead th,
            .prices-table tbody td {
                padding: 10px 12px;
                font-size: 13px;
            }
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
            <li><a href="market_prices.php" class="nav-item active"><span class="nav-icon">📈</span><span class="nav-label">Market Prices</span></a></li>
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
            <h1 class="page-title">Market Prices</h1>

            <div class="prices-card">
                <table class="prices-table">
                    <thead>
                        <tr>
                            <th>Crop Name</th>
                            <th>Price per kg</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $row_num = 0;
                        foreach ($prices as $price): 
                            $row_class = ($row_num % 2 == 0) ? 'row-even' : 'row-odd';
                        ?>
                            <tr class="<?= $row_class ?>">
                                <td class="cell-crop"><?= htmlspecialchars($price['crop_name']) ?></td>
                                <td class="cell-price">₱<?= number_format($price['price_per_kg'], 2) ?></td>
                                <td class="cell-updated"><?= date('M d, Y', strtotime($price['updated_at'])) ?></td>
                            </tr>
                        <?php 
                            $row_num++;
                        endforeach; 
                        ?>
                    </tbody>
                </table>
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