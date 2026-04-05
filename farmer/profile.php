<?php
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User'; 
$message = "";

// fetch profile
$stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();

// save/update
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $farm_size = $_POST['farm_size'] ?? '';
    $soil_type = $_POST['soil_type'] ?? '';
    $water_source = $_POST['water_source'] ?? '';
    $region = $_POST['region'] ?? '';
    $province = $_POST['province'] ?? '';
    $typical_crops = $_POST['typical_crops'] ?? '';

    if ($profile) {
        $stmt = $conn->prepare("
            UPDATE farmer_profiles 
            SET land_area_hectares=?, soil_type=?, water_source=?
            WHERE user_id=?
        "); // I will do minimum fields for now to match the user's placeholders
        $stmt->bind_param("sssi",
            $farm_size, $soil_type, $water_source, $user_id
        );
    } else {
        $stmt = $conn->prepare("
            INSERT INTO farmer_profiles 
            (user_id, land_area_hectares, soil_type, water_source)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("isss",
            $user_id, $farm_size, $soil_type, $water_source
        );
    }

    if ($stmt->execute()) {
        $message = "Profile saved successfully!";
    } else {
        $message = "Error saving profile.";
    }

    // refresh
    $stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AgTech Core | Farmer Profile</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/farmer.css">
<style>
/* FORM ELEMENTS LOCAL STYLES ONLY */
label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

input[type="text"], select {
    width: 100%;
    padding: 8px 12px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 10px;
    background: #fff;
}

.checkbox-group {
    display: grid;
    grid-template-columns: 1fr 1fr 1.2fr;
    gap: 8px;
    margin-bottom: 15px;
}

.checkbox-item {
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.checkbox-item input {
    margin: 0;
}
</style>
</head>

<body class="farmer-panel">

<div class="layout-container">

    <?php $active_page = 'profile'; require_once '../includes/farmerSideBar.php'; ?>

    <main class="main-content">
     <header class="header-row">
            <h1>Profile</h1>
            <div class="user-profile-icon">
                <span><?= htmlspecialchars($name) ?></span>
                <div class="circle-avatar"></div>
            </div>
        </header>

        <form method="POST">
        <div class="grid-container">
            <div class="dashboard-card">
                <div class="dashboard-card-header">Farm Details</div>
                <div class="dashboard-card-body">
                    <label>Location</label>
                    <input type="text" placeholder="">
                    
                    <label>Land Area</label>
                    <input type="text" placeholder="">
                    
                    <label>Soil Type</label>
                    <select name="soil_type">
                        <option value="clay" <?php echo ($profile['soil_type'] ?? '') == 'clay' ? 'selected' : ''; ?>>Clay</option>
                        <option value="sandy" <?php echo ($profile['soil_type'] ?? '') == 'sandy' ? 'selected' : ''; ?>>Sandy</option>
                        <option value="loam" <?php echo ($profile['soil_type'] ?? '') == 'loam' ? 'selected' : ''; ?>>Loam</option>
                    </select>
                    
                    <label>Water Source</label>
                    <select name="water_source">
                        <option value="irrigation" <?php echo ($profile['water_source'] ?? '') == 'irrigation' ? 'selected' : ''; ?>>Irrigation</option>
                        <option value="rainfall" <?php echo ($profile['water_source'] ?? '') == 'rainfall' ? 'selected' : ''; ?>>Rainfall</option>
                        <option value="both" <?php echo ($profile['water_source'] ?? '') == 'both' ? 'selected' : ''; ?>>Both</option>
                    </select>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="dashboard-card-header">Farm Details</div>
                <div class="dashboard-card-body">
                    <label>What crops do you currently plant?</label>
                    <div class="checkbox-group">
                        <div class="checkbox-item"><input type="checkbox"> Rice</div>
                        <div class="checkbox-item"><input type="checkbox"> Corn</div>
                        <div class="checkbox-item"><input type="checkbox"> Sugarcane</div>
                        <div class="checkbox-item"><input type="checkbox"> Potato</div>
                        <div class="checkbox-item"><input type="checkbox"> Carrot</div>
                        <div class="checkbox-item"><input type="checkbox"> Others</div>
                    </div>

                    <label>What crops have you tried before?</label>
                    <div class="checkbox-group">
                        <div class="checkbox-item"><input type="checkbox"> Rice</div>
                        <div class="checkbox-item"><input type="checkbox"> Corn</div>
                        <div class="checkbox-item"><input type="checkbox"> Sugarcane</div>
                        <div class="checkbox-item"><input type="checkbox"> Potato</div>
                        <div class="checkbox-item"><input type="checkbox"> Carrot</div>
                        <div class="checkbox-item"><input type="checkbox"> Others</div>
                    </div>

                    <label>Any crops that failed?</label>
                    <input type="text" placeholder="">
                </div>
            </div>

            <div class="dashboard-card">
                <div class="dashboard-card-header">Resources</div>
                <div class="dashboard-card-body">
                    <label>Estimated budget per season</label>
                    <div class="checkbox-group">
                        <div class="checkbox-item"><input type="checkbox"> Low</div>
                        <div class="checkbox-item"><input type="checkbox"> Medium</div>
                        <div class="checkbox-item"><input type="checkbox"> High</div>
                    </div>
                    
                    <label>Years of farming experience</label>
                    <input type="text">
                </div>
            </div>

            <div class="dashboard-card">
                <div class="dashboard-card-header">Goals</div>
                <div class="dashboard-card-body">
                    <label>Priority</label>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <div class="checkbox-item"><input type="checkbox"> Maximize profit</div>
                        <div class="checkbox-item"><input type="checkbox"> Minimize risk</div>
                        <div class="checkbox-item"><input type="checkbox"> Both</div>
                    </div>
                </div>
            </div>
        </div>
        <button type="submit" style="background: var(--active-green); color: white; border: none; padding: 10px 25px; border-radius: 20px; cursor: pointer; font-weight: 600; margin-top: 10px;">
                    Save Profile
                </button>
        </form>
    </main>
</div>

</body>
</html>