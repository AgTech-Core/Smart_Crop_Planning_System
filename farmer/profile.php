<?php
/*include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// fetch profile
$stmt = $conn->prepare("SELECT * FROM farmer_profile WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();

// save/update
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $farm_size = $_POST['farm_size'];
    $soil_type = $_POST['soil_type'];
    $water_source = $_POST['water_source'];
    $region = $_POST['region'];
    $province = $_POST['province'];
    $typical_crops = $_POST['typical_crops'];

    if ($profile) {
        $stmt = $conn->prepare("
            UPDATE farmer_profile 
            SET farm_size=?, soil_type=?, water_source=?, region=?, province=?, typical_crops=? 
            WHERE user_id=?
        ");
        $stmt->bind_param("ssssssi",
            $farm_size, $soil_type, $water_source,
            $region, $province, $typical_crops, $user_id
        );
    } else {
        $stmt = $conn->prepare("
            INSERT INTO farmer_profile 
            (user_id, farm_size, soil_type, water_source, region, province, typical_crops)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issssss",
            $user_id, $farm_size, $soil_type,
            $water_source, $region, $province, $typical_crops
        );
    }

    if ($stmt->execute()) {
        $message = "Profile saved successfully!";
    } else {
        $message = "Error saving profile.";
    }

    // refresh
    $stmt = $conn->prepare("SELECT * FROM farmer_profile WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
} */
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AgTech Core | Farmer Profile</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --sidebar-green: #90CC38;
    --bg-light-green: #D9F791;
    --card-header: #88B476;
    --card-bg: #FDFFEF;
    --active-green: #3D8C1B;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background-color: var(--bg-light-green);
    overflow: hidden;
}

.container {
    display: flex;
    height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    background: var(--sidebar-green);
    padding: 40px 20px;
    display: flex;
    flex-direction: column;
}

.sidebar h2 {
    color: #1a3300;
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 40px;
    padding-left: 10px;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.menu a {
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 25px;
    background: #FFFFFF;
    color: #333;
    font-size: 14px;
    font-weight: 600;
    transition: 0.3s;
}

.menu a.active {
    background: var(--active-green);
    color: #fff;
}

.menu a:hover:not(.active) {
            background: #f0f0f0;
            transform: translateX(5px);
        }

/* MAIN CONTENT */
.main {
    flex: 1;
    padding: 40px;
    background: linear-gradient(135deg, #D9F791 0%, #E6F9B8 100%);
    overflow-y: auto;
}

.header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header-row h1 {
    font-size: 32px;
    font-weight: 700;
}

        .user-profile-icon {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 500;
        }

        .circle-avatar {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            border: 1px solid #ccc;
        }

/* GRID SYSTEM */
.grid-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

.card {
    background: var(--card-bg);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.card-header {
    background: var(--card-header);
    color: white;
    padding: 12px 20px;
    font-weight: 600;
    font-size: 18px;
}

.card-body {
    padding: 20px;
}

/* FORM ELEMENTS */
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

<body>

<div class="container">
    <div class="sidebar">
        <h2>AgTech Core</h2>
        <div class="menu">
            <a href="#">Dashboard</a>
            <a href="#" class="active">Farmer Profile</a>
            <a href="#">Recommendations</a>
            <a href="#">Market Prices</a>
            <a href="#">Planting Calendar</a>
        </div>
    </div>

    <div class="main">
        <div class="header-row">
            <h1>Welcome!</h1>
            <div class="user-profile-icon">
                <span>User</span>
                <div class="circle-avatar"></div>
            </div>
        </div>

        <div class="grid-container">
            <div class="card">
                <div class="card-header">Farm Details</div>
                <div class="card-body">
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

            <div class="card">
                <div class="card-header">Farm Details</div>
                <div class="card-body">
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

            <div class="card">
                <div class="card-header">Resources</div>
                <div class="card-body">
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

            <div class="card">
                <div class="card-header">Goals</div>
                <div class="card-body">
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
    </div>
</div>

</body>
</html>