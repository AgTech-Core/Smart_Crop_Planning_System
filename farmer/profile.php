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

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

body {
    background: #eaeaea;
}

/* LAYOUT */
.container {
    display: flex;
    height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 220px;
    background: #9acd32;
    padding: 20px;
    display: flex;
    flex-direction: column;
}

.sidebar h2 {
    margin-bottom: 30px;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.menu a {
    text-decoration: none;
    padding: 10px;
    border-radius: 20px;
    background: #f4f4f4;
    color: #333;
    font-size: 14px;
    text-align: center;
    transition: all 0.3s ease;
}

.menu a.active {
    background: #2e7d32;
    color: #fff;
}

.menu a:hover {
    background: #2e7d32;
    color: #fff;
    transform: translateX(6px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

/* MAIN */
.main {
    flex: 1;
    padding: 20px;
    background: linear-gradient(to bottom right, #d4f5a3, #e9f8b5);
}

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.top h1 {
    font-size: 28px;
    font-weight: 600;
}

/* FORM CARD STYLE */
.card {
    margin-top: 20px;
    background: #FDFFEF;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.2);
}

input, select {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #ccc;
}

button {
    padding: 10px 20px;
    background: #2e7d32;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
}

button:hover {
    background: #256428;
}

.message {
    margin-top: 10px;
    color: green;
}
</style>
</head>

<body>

<div class="container">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>AgTech Core</h2>

        <div class="menu">
            <a href="dashboard.php">Dashboard</a>
            <a href="#" class="active">Farmer Profile</a>
            <a href="#">Recommendations</a>
            <a href="#">Market Prices</a>
            <a href="#">Planting Calendar</a>
        </div>
    </div>

    <!-- MAIN -->
    <div class="main">

        <div class="top">
            <h1>Farmer Profile</h1>
        </div>

        <div class="card">

            <form method="POST">

                <label>Farm Size (hectares)</label>
                <input type="text" name="farm_size"
                    value="<?php echo $profile['farm_size'] ?? ''; ?>">

                <label>Soil Type</label>
                <select name="soil_type">
                    <option value="clay" <?= ($profile['soil_type'] ?? '') == 'clay' ? 'selected' : '' ?>>Clay</option>
                    <option value="sandy" <?= ($profile['soil_type'] ?? '') == 'sandy' ? 'selected' : '' ?>>Sandy</option>
                    <option value="loam" <?= ($profile['soil_type'] ?? '') == 'loam' ? 'selected' : '' ?>>Loam</option>
                </select>

                <label>Water Source</label>
                <select name="water_source">
                    <option value="irrigation" <?= ($profile['water_source'] ?? '') == 'irrigation' ? 'selected' : '' ?>>Irrigation</option>
                    <option value="rainfall" <?= ($profile['water_source'] ?? '') == 'rainfall' ? 'selected' : '' ?>>Rainfall</option>
                    <option value="both" <?= ($profile['water_source'] ?? '') == 'both' ? 'selected' : '' ?>>Both</option>
                </select>

                <label>Region</label>
                <input type="text" name="region"
                    value="<?php echo $profile['region'] ?? ''; ?>">

                <label>Province</label>
                <input type="text" name="province"
                    value="<?php echo $profile['province'] ?? ''; ?>">

                <label>Typical Crops</label>
                <input type="text" name="typical_crops"
                    value="<?php echo $profile['typical_crops'] ?? ''; ?>">

                <button type="submit">Save Profile</button>

            </form>

        </div>

    </div>

</div>

</body>
</html>