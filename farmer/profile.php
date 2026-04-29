<?php
include '../includes/db_connect.php';
session_start();

// Farmer Auth Guard
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

// 1. Fetch Existing Profile from 'users' table
$profile = null;
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) $profile = $result->fetch_assoc();
    $stmt->close();
}

// 2. Define Options (Based on your SQL ENUMs and standard types)
// Fetch actual soil types that appear in crop_soil_requirements
$soil_options = [];
$soil_res = $conn->query("SELECT DISTINCT soil_type FROM crop_soil_requirements ORDER BY soil_type");
if ($soil_res) {
    while ($row = $soil_res->fetch_assoc()) {
        $soil_options[] = $row['soil_type'];
    }
}
// Fallback if none found
if (empty($soil_options)) $soil_options = ['clay', 'sandy', 'loam', 'silt', 'mixed'];

// Fetch actual water sources that appear in crop_water_requirements
$water_options = [];
$water_res = $conn->query("SELECT DISTINCT water_source FROM crop_water_requirements ORDER BY water_source");
if ($water_res) {
    while ($row = $water_res->fetch_assoc()) {
        $water_options[] = $row['water_source'];
    }
}
if (empty($water_options)) $water_options = ['rain', 'irrigation', 'both'];
$budget_options   = ["low" => "Low", "medium" => "Medium", "high" => "High"];
$priority_options = ["maximize_profit" => "Maximize Profit", "minimize_risk" => "Minimize Risk", "both" => "Both"];

// Fetch crop names for dropdowns from 'crops' table
$crop_options = [];
$crop_res = $conn->query("SELECT crop_name FROM crops ORDER BY crop_name ASC");
if ($crop_res) {
    while ($row = $crop_res->fetch_assoc()) {
        $crop_options[] = $row['crop_name'];
    }
}

// 3. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $location         = trim($_POST['location'] ?? '');
    $farm_size        = !empty($_POST['farm_size']) ? floatval($_POST['farm_size']) : null;
    $soil_type        = $_POST['soil_type_id'] ?? null; // using the select name from your HTML
    $water_source     = $_POST['water_source_id'] ?? null;
    $current_crops    = $_POST['current_crops'] ?? null;
    $past_crops       = $_POST['past_crops'] ?? null;
    $failed_crops     = $_POST['failed_crops'] ?? null;
    $budget_range     = $_POST['budget_range'] ?? null;
    $experience_years = !empty($_POST['experience_years']) ? intval($_POST['experience_years']) : null;
    $priority         = $_POST['priority'] ?? null;

    // Update the 'users' table
    $sql = "UPDATE users SET 
            location = ?, 
            land_area_hectares = ?, 
            soil_type = ?, 
            water_source = ?, 
            current_crops = ?, 
            past_crops = ?, 
            failed_crops = ?, 
            budget_range = ?, 
            farming_experience_years = ?, 
            priority = ?, 
            profile_updated_at = NOW() 
            WHERE user_id = ?";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("sdssssssisi", 
            $location, 
            $farm_size, 
            $soil_type, 
            $water_source, 
            $current_crops, 
            $past_crops, 
            $failed_crops, 
            $budget_range, 
            $experience_years, 
            $priority, 
            $user_id
        );

        if ($stmt->execute()) {
            $message = "Profile updated successfully!";
            $message_type = "success";
            
            // Refresh local profile variable to show updated data in form
            $stmt_refresh = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt_refresh->bind_param("i", $user_id);
            $stmt_refresh->execute();
            $profile = $stmt_refresh->get_result()->fetch_assoc();
            $stmt_refresh->close();
        } else {
            $message = "Error updating profile: " . $conn->error;
            $message_type = "error";
        }
        $stmt->close();
    }
}

$active_page = 'profile';
$page_title = 'Farmer Profile';
require_once '../includes/header.php';
?>

<h1 class="page-title">Farmer Profile</h1>

<?php if ($message): ?>
    <div class="<?= ($message_type === "success") ? 'alert-success' : 'alert-error' ?>">
        <?= ($message_type === "success") ? '✅' : '❌' ?> <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<form id="profileForm" method="POST" class="profile-card card">

    <section class="form-section">
        <h2 class="section-title">Farm Details</h2>
        <div class="grid-2">
            <div class="field">
                <label>Location (Province/Municipality)</label>
                <input type="text" name="location" value="<?= htmlspecialchars($profile['location'] ?? '') ?>" placeholder="e.g. Batangas">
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
                        <option value="<?= $opt ?>" <?= ($profile['soil_type'] ?? '') === $opt ? 'selected' : '' ?>>
                            <?= ucfirst(htmlspecialchars($opt)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Water Source</label>
                <select name="water_source_id">
                    <option value="">Select...</option>
                    <?php foreach ($water_options as $opt): ?>
                        <option value="<?= $opt ?>" <?= ($profile['water_source'] ?? '') === $opt ? 'selected' : '' ?>>
                            <?= ucfirst(htmlspecialchars($opt)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </section>

    <section class="form-section">
        <h2 class="section-title">Crop History</h2>
        <div class="grid-2">
            <div class="field">
                <label>Current Crop</label>
                <select name="current_crops">
                    <option value="">None</option>
                    <?php foreach ($crop_options as $crop): ?>
                        <option value="<?= htmlspecialchars($crop) ?>" <?= ($profile['current_crops'] ?? '') === $crop ? 'selected' : '' ?>>
                            <?= htmlspecialchars($crop) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Previous Crop</label>
                <select name="past_crops">
                    <option value="">None</option>
                    <?php foreach ($crop_options as $crop): ?>
                        <option value="<?= htmlspecialchars($crop) ?>" <?= ($profile['past_crops'] ?? '') === $crop ? 'selected' : '' ?>>
                            <?= htmlspecialchars($crop) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="field" style="margin-top: 16px;">
            <label>Failed Crop <span style="font-weight: 400; color: var(--text-muted);">(optional)</span></label>
            <select name="failed_crops">
                <option value="">None</option>
                <?php foreach ($crop_options as $crop): ?>
                    <option value="<?= htmlspecialchars($crop) ?>" <?= ($profile['failed_crops'] ?? '') === $crop ? 'selected' : '' ?>>
                        <?= htmlspecialchars($crop) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </section>

    <section class="form-section">
        <h2 class="section-title">Resources</h2>
        <div class="grid-2">
            <div class="field">
                <label>Budget per Season</label>
                <select name="budget_range">
                    <option value="">Select...</option>
                    <?php foreach ($budget_options as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($profile['budget_range'] ?? '') === $val ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Years of Experience</label>
                <input type="text" name="experience_years" value="<?= htmlspecialchars($profile['farming_experience_years'] ?? '') ?>" placeholder="e.g. 5">
            </div>
        </div>
    </section>

    <section class="form-section">
        <h2 class="section-title">Goals</h2>
        <div class="goal-group">
            <?php foreach ($priority_options as $val => $label): 
                $is_selected = ($profile['priority'] ?? '') === $val;
            ?>
                <label class="goal-option <?= $is_selected ? 'selected' : '' ?>">
                    <input type="radio" name="priority" value="<?= $val ?>" <?= $is_selected ? 'checked' : '' ?>>
                    <span><?= $label ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="form-footer">
        <button type="submit" class="btn-primary">Update Profile</button>
    </div>
</form>

<script>
document.querySelectorAll('.goal-option input[type="radio"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.goal-option').forEach(function(el) {
            el.classList.remove('selected');
        });
        if (this.checked) this.closest('.goal-option').classList.add('selected');
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>