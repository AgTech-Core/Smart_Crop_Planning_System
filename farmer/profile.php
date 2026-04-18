<?php
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'Farmer';
$message = "";
$message_type = "";

// fetch profile
$profile = null;
$stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $profile = $result->fetch_assoc();
    }
    $stmt->close();
}

// Fetch lookup options for dropdowns with error handling
$soil_options = [];
$soil_check = $conn->query("SHOW TABLES LIKE 'soil_types'");
if ($soil_check && $soil_check->num_rows > 0) {
    $res = $conn->query("SELECT id, type_name FROM soil_types ORDER BY type_name ASC");
    if ($res) {
        while($row = $res->fetch_assoc()) {
            $soil_options[] = $row;
        }
    }
}

$water_options = [];
$water_check = $conn->query("SHOW TABLES LIKE 'water_sources'");
if ($water_check && $water_check->num_rows > 0) {
    $res = $conn->query("SELECT id, source_name FROM water_sources ORDER BY source_name ASC");
    if ($res) {
        while($row = $res->fetch_assoc()) {
            $water_options[] = $row;
        }
    }
}

// If tables don't exist, create them
if (empty($soil_options)) {
    $conn->query("CREATE TABLE IF NOT EXISTS soil_types (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        type_name VARCHAR(100) NOT NULL UNIQUE
    )");
    
    $default_soils = ['clay', 'sandy', 'loamy', 'silty', 'peaty', 'chalky'];
    foreach ($default_soils as $soil) {
        $conn->query("INSERT IGNORE INTO soil_types (type_name) VALUES ('$soil')");
    }
    
    $res = $conn->query("SELECT id, type_name FROM soil_types ORDER BY type_name ASC");
    if ($res) {
        while($row = $res->fetch_assoc()) {
            $soil_options[] = $row;
        }
    }
}

if (empty($water_options)) {
    $conn->query("CREATE TABLE IF NOT EXISTS water_sources (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        source_name VARCHAR(100) NOT NULL UNIQUE
    )");
    
    $default_water = ['irrigation', 'rainfed', 'well', 'river', 'reservoir', 'canal'];
    foreach ($default_water as $water) {
        $conn->query("INSERT IGNORE INTO water_sources (source_name) VALUES ('$water')");
    }
    
    $res = $conn->query("SELECT id, source_name FROM water_sources ORDER BY source_name ASC");
    if ($res) {
        while($row = $res->fetch_assoc()) {
            $water_options[] = $row;
        }
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $farm_size        = trim($_POST['farm_size']       ?? '');
    $soil_type_id     = !empty($_POST['soil_type_id']) ? intval($_POST['soil_type_id']) : null;
    $water_source_id  = !empty($_POST['water_source_id']) ? intval($_POST['water_source_id']) : null;
    $location         = trim($_POST['location']         ?? '');
    $current_crops    = isset($_POST['current_crops']) ? implode(',', $_POST['current_crops']) : '';
    $past_crops       = isset($_POST['past_crops']) ? implode(',', $_POST['past_crops']) : '';
    $failed_crops     = trim($_POST['failed_crops']     ?? '');
    $budget_range     = trim($_POST['budget_range']     ?? '');
    $experience_years = trim($_POST['experience_years'] ?? '');
    $priority         = trim($_POST['priority']         ?? '');

    $exp_years_db = ($experience_years === '') ? null : (int)$experience_years;
    $farm_size_db = ($farm_size === '') ? null : $farm_size;

    if ($profile) {
        $stmt = $conn->prepare("
            UPDATE farmer_profiles 
            SET land_area_hectares = ?, 
                soil_type_id = ?, 
                water_source_id = ?, 
                location = ?, 
                current_crops = ?, 
                past_crops = ?, 
                failed_crops = ?, 
                budget_range = ?, 
                farming_experience_years = ?, 
                priority = ?, 
                updated_at = NOW() 
            WHERE user_id = ?
        ");
        if ($stmt) {
            $stmt->bind_param("siiissssssi", 
                $farm_size_db, $soil_type_id, $water_source_id, $location, 
                $current_crops, $past_crops, $failed_crops, 
                $budget_range, $exp_years_db, $priority, $user_id
            );
            
            if ($stmt->execute()) {
                $message = "Profile saved successfully!";
                $message_type = "success";
            } else {
                $message = "Database Error: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    } else {
        $stmt = $conn->prepare("
            INSERT INTO farmer_profiles 
            (user_id, land_area_hectares, soil_type_id, water_source_id, location, 
             current_crops, past_crops, failed_crops, budget_range, 
             farming_experience_years, priority) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if ($stmt) {
            $stmt->bind_param("isiiissssss", 
                $user_id, $farm_size_db, $soil_type_id, $water_source_id, $location, 
                $current_crops, $past_crops, $failed_crops, 
                $budget_range, $exp_years_db, $priority
            );
            
            if ($stmt->execute()) {
                $message = "Profile saved successfully!";
                $message_type = "success";
            } else {
                $message = "Database Error: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    }
    
    // refresh profile data
    $stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $profile = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

function isCropSelected($field, $value) {
    if (empty($field)) return '';
    $selected = array_map('trim', explode(',', $field));
    return in_array($value, $selected) ? 'checked' : '';
}

$crop_options = ["Rice", "Corn", "Sugarcane", "Coconut", "Banana", "Vegetables", "Root Crops", "Mango"];
$budget_options = ["low" => "Low", "medium" => "Medium", "high" => "High"];
$priority_options = ["maximize_profit" => "Maximize Profit", "minimize_risk" => "Minimize Risk", "both" => "Both"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCrop | Farmer Profile</title>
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

        /* PROFILE SPECIFIC STYLES */
        .profile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .btn-primary {
            background: #2e7d32;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.2s;
            font-family: 'Inter', sans-serif;
        }
        .btn-primary:hover { opacity: 0.9; }

        .alert-success {
            background: #e8f5e9;
            color: #1b5e20;
            border: 1px solid #c8e6c9;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        /* Card */
        .profile-card {
            background: #fff;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            gap: 32px;
        }

        .section-title {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 16px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 4px; }
        .field label {
            font-size: 13px;
            font-weight: 500;
            color: #1c1917;
        }
        .field input,
        .field select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d6d3d1;
            border-radius: 8px;
            background: #fff;
            color: #1c1917;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .field input:focus,
        .field select:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.15);
        }

        /* Chips */
        .chip-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 4px;
        }
        .chip {
            display: inline-flex;
            align-items: center;
            padding: 7px 14px;
            border: 1px solid #d6d3d1;
            border-radius: 6px;
            color: #666;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            user-select: none;
            background: #fff;
        }
        .chip:hover { border-color: #2e7d32; background: #f1f8e9; }
        .chip input { display: none; }
        .chip.selected {
            background: #2e7d32;
            color: #fff;
            border-color: #2e7d32;
        }

        /* Goals */
        .goal-group {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        .goal-option {
            display: inline-flex;
            align-items: center;
            padding: 10px 18px;
            border: 1px solid #d6d3d1;
            border-radius: 8px;
            color: #666;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            background: #fff;
        }
        .goal-option:hover { border-color: #2e7d32; background: #f1f8e9; }
        .goal-option input { display: none; }
        .goal-option.selected {
            background: #2e7d32;
            color: #fff;
            border-color: #2e7d32;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .sidebar-nav { width: 64px; }
            .logo-text, .nav-label { display: none; }
            .sidebar-header { justify-content: center; padding: 16px 8px; }
            .nav-item { justify-content: center; padding: 12px 0; }
            .nav-icon { margin-right: 0; }
            .sidebar-footer-bottom { display: none; }
            .page-content { padding: 16px; }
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
            <li><a href="profile.php" class="nav-item active"><span class="nav-icon">👤</span><span class="nav-label">Farmer Profile</span></a></li>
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
            <div class="profile-header">
                <h1 class="page-title">Farmer Profile</h1>
            </div>

            <?php if ($message && $message_type == "success"): ?>
                <div class="alert-success">✅ <?= htmlspecialchars($message) ?></div>
            <?php elseif ($message && $message_type == "error"): ?>
                <div class="alert-error">❌ <?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form id="profileForm" method="POST" class="profile-card">
                <!-- Section 1: Farm Details -->
                <section class="form-section">
                    <h2 class="section-title">Farm Details</h2>
                    <div class="grid-2">
                        <div class="field">
                            <label>Location (Province/Municipality)</label>
                            <input type="text" name="location" value="<?= htmlspecialchars($profile['location'] ?? '') ?>" placeholder="e.g. Batangas, Calabarzon">
                        </div>
                        <div class="field">
                            <label>Land Area (hectares)</label>
                            <input type="text" name="farm_size" value="<?= htmlspecialchars($profile['land_area_hectares'] ?? '') ?>" placeholder="e.g. 2.5">
                        </div>
                        <div class="field">
                            <label>Soil Type</label>
                            <select name="soil_type_id">
                                <option value="">Select...</option>
                                <?php foreach ($soil_options as $opt): ?>
                                    <option value="<?= $opt['id'] ?>" <?= (intval($profile['soil_type_id'] ?? 0)) === intval($opt['id']) ? 'selected' : '' ?>>
                                        <?= ucfirst(htmlspecialchars($opt['type_name'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label>Water Source</label>
                            <select name="water_source_id">
                                <option value="">Select...</option>
                                <?php foreach ($water_options as $opt): ?>
                                    <option value="<?= $opt['id'] ?>" <?= (intval($profile['water_source_id'] ?? 0)) === intval($opt['id']) ? 'selected' : '' ?>>
                                        <?= ucfirst(htmlspecialchars($opt['source_name'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </section>

                <!-- Section 2: Crop History -->
                <section class="form-section">
                    <h2 class="section-title">Crop History</h2>

                    <div class="field">
                        <label>Current Crops</label>
                        <div class="chip-group">
                            <?php foreach ($crop_options as $crop): ?>
                                <label class="chip <?= isCropSelected($profile['current_crops'] ?? '', $crop) ? 'selected' : '' ?>">
                                    <input type="checkbox" name="current_crops[]" value="<?= $crop ?>" <?= isCropSelected($profile['current_crops'] ?? '', $crop) ?>>
                                    <span><?= $crop ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="field">
                        <label>Previous Crops</label>
                        <div class="chip-group">
                            <?php foreach ($crop_options as $crop): ?>
                                <label class="chip <?= isCropSelected($profile['past_crops'] ?? '', $crop) ? 'selected' : '' ?>">
                                    <input type="checkbox" name="past_crops[]" value="<?= $crop ?>" <?= isCropSelected($profile['past_crops'] ?? '', $crop) ?>>
                                    <span><?= $crop ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="field">
                        <label>Failed Crops (optional)</label>
                        <input type="text" name="failed_crops" value="<?= htmlspecialchars($profile['failed_crops'] ?? '') ?>" placeholder="e.g. corn, tomato">
                    </div>
                </section>

                <!-- Section 3: Resources -->
                <section class="form-section">
                    <h2 class="section-title">Resources</h2>
                    <div class="grid-2">
                        <div class="field">
                            <label>Budget per Season</label>
                            <select name="budget_range">
                                <option value="">Select...</option>
                                <?php foreach ($budget_options as $val => $label): ?>
                                    <option value="<?= $val ?>" <?= (strtolower($profile['budget_range'] ?? '')) === $val ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label>Years of Experience</label>
                            <input type="text" name="experience_years" value="<?= htmlspecialchars($profile['farming_experience_years'] ?? '') ?>" placeholder="e.g. 5">
                        </div>
                    </div>
                </section>

                <!-- Section 4: Goals -->
                <section class="form-section">
                    <h2 class="section-title">Goals</h2>
                    <div class="goal-group">
                        <?php foreach ($priority_options as $val => $label): ?>
                            <label class="goal-option <?= (strtolower($profile['priority'] ?? '')) === $val ? 'selected' : '' ?>">
                                <input type="radio" name="priority" value="<?= $val ?>" <?= (strtolower($profile['priority'] ?? '')) === $val ? 'checked' : '' ?>>
                                <span><?= $label ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <button type="submit" class="btn-primary">Save Profile</button>
            </form>
        </main>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebarNav').classList.toggle('collapsed');
}

// Toggle chip "selected" styling on checkbox change
document.querySelectorAll('.chip input[type=checkbox]').forEach(cb => {
    const sync = () => cb.parentElement.classList.toggle('selected', cb.checked);
    cb.addEventListener('change', sync);
    sync();
});

// Toggle goal radio selected styling
document.querySelectorAll('.goal-option input[type=radio]').forEach(rb => {
    rb.addEventListener('change', () => {
        document.querySelectorAll('.goal-option').forEach(g => g.classList.remove('selected'));
        if (rb.checked) rb.parentElement.classList.add('selected');
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>

</body>
</html>