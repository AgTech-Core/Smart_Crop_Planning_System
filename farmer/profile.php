<?php
require_once '../includes/header.php';
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name    = $_SESSION['name'] ?? 'User';
$message = "";

// fetch profile
$stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

// Fetch lookup options for dropdowns
$soil_options = [];
$res = $conn->query("SELECT id, type_name FROM soil_types ORDER BY type_name ASC");
while($row = $res->fetch_assoc()) $soil_options[] = $row;

$water_options = [];
$res = $conn->query("SELECT id, source_name FROM water_sources ORDER BY source_name ASC");
while($row = $res->fetch_assoc()) $water_options[] = $row;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $farm_size        = trim($_POST['farm_size']       ?? '');
    $soil_type_id     = !empty($_POST['soil_type_id']) ? intval($_POST['soil_type_id']) : null;
    $water_source_id  = !empty($_POST['water_source_id']) ? intval($_POST['water_source_id']) : null;
    $location         = trim($_POST['location']         ?? '');
    $current_crops    = trim($_POST['current_crops']    ?? '');
    $past_crops       = trim($_POST['past_crops']       ?? '');
    $failed_crops     = trim($_POST['failed_crops']     ?? '');
    $budget_range     = trim($_POST['budget_range']     ?? '');
    $experience_years = trim($_POST['experience_years'] ?? '');
    $priority         = trim($_POST['priority']         ?? '');

    // Convert empty numeric strings to NULL for DB compatibility
    $exp_years_db = ($experience_years === '') ? null : (int)$experience_years;

    if ($profile) {
        // UPDATE EXISTING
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
        // Types: 1 string, 2 ints, 7 strings, 1 int for WHERE
        $stmt->bind_param("siisssssssi", 
            $farm_size, $soil_type_id, $water_source_id, $location, 
            $current_crops, $past_crops, $failed_crops, 
            $budget_range, $exp_years_db, $priority, $user_id
        );
    } else {
        // INSERT NEW
        $stmt = $conn->prepare("
            INSERT INTO farmer_profiles 
            (user_id, land_area_hectares, soil_type_id, water_source_id, location, 
             current_crops, past_crops, failed_crops, budget_range, 
             farming_experience_years, priority) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        // Types: 1 integer, 1 string, 2 ints, 7 strings
        $stmt->bind_param("isiisssssss", 
            $user_id, $farm_size, $soil_type_id, $water_source_id, $location, 
            $current_crops, $past_crops, $failed_crops, 
            $budget_range, $exp_years_db, $priority
        );
    }

    if ($stmt->execute()) {
        $message = "Profile saved successfully!";
    } else {
        $message = "Database Error: " . $stmt->error;
    }
    // refresh
    $stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
}

function isChecked($field, $value) {
    if (empty($field)) return '';
    return in_array($value, array_map('trim', explode(',', $field))) ? 'checked' : '';
}
?>
<style>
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
.success-msg { color: green; font-weight: 600; margin-bottom: 10px; }
.error-msg   { color: red;   font-weight: 600; margin-bottom: 10px; }
</style>

<div class="layout-container">

    <?php $active_page = 'profile'; require_once '../includes/farmerSideBar.php'; ?>

    <main class="main-content">
        <header class="header-row">
            <h1>Profile</h1>

        </header>

        <?php if ($message): ?>
            <p class="<?= str_contains($message, 'success') ? 'success-msg' : 'error-msg' ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <form method="POST">
        <div class="grid-container">

            <!-- CARD 1: Farm Details -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">Farm Details</div>
                <div class="dashboard-card-body">

                    <label>Location</label>
                    <input type="text" name="location"
                           value="<?= htmlspecialchars($profile['location'] ?? '') ?>"
                           placeholder="e.g. Batangas, Calabarzon">

                    <label>Land Area (hectares)</label>
                    <input type="text" name="farm_size"
                           value="<?= htmlspecialchars($profile['land_area_hectares'] ?? '') ?>"
                           placeholder="e.g. 2.5">

                    <label>Soil Type</label>
                    <select name="soil_type_id">
                        <option value="">-- Select --</option>
                        <?php foreach ($soil_options as $opt): ?>
                            <option value="<?= $opt['id'] ?>" <?= (intval($profile['soil_type_id'] ?? 0)) === intval($opt['id']) ? 'selected' : '' ?>>
                                <?= ucfirst(htmlspecialchars($opt['type_name'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label>Water Source</label>
                    <select name="water_source_id">
                        <option value="">-- Select --</option>
                        <?php foreach ($water_options as $opt): ?>
                            <option value="<?= $opt['id'] ?>" <?= (intval($profile['water_source_id'] ?? 0)) === intval($opt['id']) ? 'selected' : '' ?>>
                                <?= ucfirst(htmlspecialchars($opt['source_name'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                </div>
            </div>

            <!-- CARD 2: Crop History -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">Crop History</div>
                <div class="dashboard-card-body">

                    <label>What crop do you currently plant?</label>
                    <select name="current_crops">
                        <option value="">-- Select one --</option>
                        <?php foreach (['rice'=>'Rice','corn'=>'Corn','sugarcane'=>'Sugarcane','potato'=>'Potato','carrot'=>'Carrot','others'=>'Others'] as $val=>$lbl): ?>
                            <option value="<?= $val ?>" <?= (strtolower($profile['current_crops'] ?? '')) === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>What crop have you tried before?</label>
                    <select name="past_crops">
                        <option value="">-- Select one --</option>
                        <?php foreach (['rice'=>'Rice','corn'=>'Corn','sugarcane'=>'Sugarcane','potato'=>'Potato','carrot'=>'Carrot','others'=>'Others'] as $val=>$lbl): ?>
                            <option value="<?= $val ?>" <?= (strtolower($profile['past_crops'] ?? '')) === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Any crops that failed?</label>
                    <input type="text" name="failed_crops"
                           value="<?= htmlspecialchars($profile['failed_crops'] ?? '') ?>"
                           placeholder="e.g. corn">

                </div>
            </div>

            <!-- CARD 3: Resources -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">Resources</div>
                <div class="dashboard-card-body">

                    <label>Estimated budget per season</label>
                    <select name="budget_range">
                        <option value="">-- Select --</option>
                        <?php foreach (['low'=>'Low','medium'=>'Medium','high'=>'High'] as $val=>$lbl): ?>
                            <option value="<?= $val ?>" <?= (strtolower($profile['budget_range'] ?? '')) === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Years of farming experience</label>
                    <input type="text" name="experience_years"
                           value="<?= htmlspecialchars($profile['farming_experience_years'] ?? '') ?>"
                           placeholder="e.g. 5">

                </div>
            </div>

            <!-- CARD 4: Goals -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">Goals</div>
                <div class="dashboard-card-body">

                    <label>Priority</label>
                    <select name="priority">
                        <option value="">-- Select --</option>
                        <?php foreach (['maximize_profit'=>'Maximize profit','minimize_risk'=>'Minimize risk','both'=>'Both'] as $val=>$lbl): ?>
                            <option value="<?= $val ?>" <?= (strtolower($profile['priority'] ?? '')) === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>

                </div>
            </div>

        </div>

        <button type="submit" style="background: var(--active-green); color: white; border: none; padding: 10px 25px; border-radius: 20px; cursor: pointer; font-weight: 600; margin-top: 10px;">
            Save Profile
        </button>
        </form>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
