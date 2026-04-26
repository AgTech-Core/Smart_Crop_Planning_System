<?php
include '../includes/db_connect.php';
session_start();

// Farmer Auth Guard — only farmer session (user_id) allowed here
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name    = $_SESSION['name'] ?? 'Farmer';
$message = "";
$message_type = "";

// Fetch profile
$profile = null;
$stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) $profile = $result->fetch_assoc();
    $stmt->close();
}

// Fetch soil options
$soil_options = [];
$soil_check = $conn->query("SHOW TABLES LIKE 'soil_types'");
if ($soil_check && $soil_check->num_rows > 0) {
    $res = $conn->query("SELECT id, type_name FROM soil_types ORDER BY type_name ASC");
    if ($res) while ($row = $res->fetch_assoc()) $soil_options[] = $row;
}

// Fetch water options
$water_options = [];
$water_check = $conn->query("SHOW TABLES LIKE 'water_sources'");
if ($water_check && $water_check->num_rows > 0) {
    $res = $conn->query("SELECT id, source_name FROM water_sources ORDER BY source_name ASC");
    if ($res) while ($row = $res->fetch_assoc()) $water_options[] = $row;
}

// Auto-create tables + defaults if missing
if (empty($soil_options)) {
    $conn->query("CREATE TABLE IF NOT EXISTS soil_types (id INT(11) AUTO_INCREMENT PRIMARY KEY, type_name VARCHAR(100) NOT NULL UNIQUE)");
    foreach (['clay','sandy','loamy','silty','peaty','chalky'] as $s)
        $conn->query("INSERT IGNORE INTO soil_types (type_name) VALUES ('$s')");
    $res = $conn->query("SELECT id, type_name FROM soil_types ORDER BY type_name ASC");
    if ($res) while ($row = $res->fetch_assoc()) $soil_options[] = $row;
}

if (empty($water_options)) {
    $conn->query("CREATE TABLE IF NOT EXISTS water_sources (id INT(11) AUTO_INCREMENT PRIMARY KEY, source_name VARCHAR(100) NOT NULL UNIQUE)");
    foreach (['irrigation','rainfed','well','river','reservoir','canal'] as $w)
        $conn->query("INSERT IGNORE INTO water_sources (source_name) VALUES ('$w')");
    $res = $conn->query("SELECT id, source_name FROM water_sources ORDER BY source_name ASC");
    if ($res) while ($row = $res->fetch_assoc()) $water_options[] = $row;
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $farm_size        = trim($_POST['farm_size']          ?? '');
    $soil_type_id     = !empty($_POST['soil_type_id'])    ? intval($_POST['soil_type_id'])    : null;
    $water_source_id  = !empty($_POST['water_source_id']) ? intval($_POST['water_source_id']) : null;
    $location         = trim($_POST['location']           ?? '');
    $current_crops    = trim($_POST['current_crops']      ?? '');
    $past_crops       = trim($_POST['past_crops']         ?? '');
    $failed_crops     = trim($_POST['failed_crops']       ?? '');
    $budget_range     = trim($_POST['budget_range']       ?? '');
    $experience_years = trim($_POST['experience_years']   ?? '');
    $priority         = trim($_POST['priority']           ?? '');

    $exp_years_db = ($experience_years === '') ? null : (int)$experience_years;
    $farm_size_db = ($farm_size === '') ? null : $farm_size;

    if ($profile) {
        $stmt = $conn->prepare("
            UPDATE farmer_profiles
            SET land_area_hectares = ?, soil_type_id = ?, water_source_id = ?, location = ?,
                current_crops = ?, past_crops = ?, failed_crops = ?, budget_range = ?,
                farming_experience_years = ?, priority = ?, updated_at = NOW()
            WHERE user_id = ?
        ");
        if ($stmt) {
            $stmt->bind_param("siisssssisi",
                $farm_size_db, $soil_type_id, $water_source_id, $location,
                $current_crops, $past_crops, $failed_crops,
                $budget_range, $exp_years_db, $priority, $user_id
            );
            $message = $stmt->execute() ? "Profile saved successfully!" : "Database Error: " . $stmt->error;
            $message_type = $stmt->execute() === false ? "error" : "success";
            // Re-run cleanly
            if ($stmt->error === '') { $message = "Profile saved successfully!"; $message_type = "success"; }
            else { $message = "Database Error: " . $stmt->error; $message_type = "error"; }
            $stmt->close();
        }
    } else {
        $stmt = $conn->prepare("
            INSERT INTO farmer_profiles
            (user_id, land_area_hectares, soil_type_id, water_source_id, location,
             current_crops, past_crops, failed_crops, budget_range, farming_experience_years, priority)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if ($stmt) {
            $stmt->bind_param("isiisssssis",
                $user_id, $farm_size_db, $soil_type_id, $water_source_id, $location,
                $current_crops, $past_crops, $failed_crops,
                $budget_range, $exp_years_db, $priority
            );
            if ($stmt->execute()) { $message = "Profile saved successfully!"; $message_type = "success"; }
            else { $message = "Database Error: " . $stmt->error; $message_type = "error"; }
            $stmt->close();
        }
    }

    // Refresh profile
    $stmt = $conn->prepare("SELECT * FROM farmer_profiles WHERE user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) $profile = $result->fetch_assoc();
        $stmt->close();
    }
}

// Crop options from DB
$crop_options = [];
$crop_res = $conn->query("SELECT crop_name FROM crops ORDER BY crop_name ASC");
if ($crop_res) while ($row = $crop_res->fetch_assoc()) $crop_options[] = $row['crop_name'];

$budget_options   = ["low" => "Low", "medium" => "Medium", "high" => "High"];
$priority_options = ["maximize_profit" => "Maximize Profit", "minimize_risk" => "Minimize Risk", "both" => "Both"];
?>
<?php
$active_page = 'profile';
require_once '../includes/header.php';
?>

        <!-- PAGE CONTENT -->
        <main class="page-content">

            <h1 class="page-title">Farmer Profile</h1>

            <?php if ($message && $message_type === "success"): ?>
                <div class="alert-success">✅ <?= htmlspecialchars($message) ?></div>
            <?php elseif ($message && $message_type === "error"): ?>
                <div class="alert-error">❌ <?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form id="profileForm" method="POST" class="profile-card">

                <!-- Farm Details -->
                <section class="form-section">
                    <h2 class="section-title">Farm Details</h2>
                    <div class="grid-2">
                        <div class="field">
                            <label>Location (Province/Municipality)</label>
                            <input type="text" name="location"
                                   value="<?= htmlspecialchars($profile['location'] ?? '') ?>"
                                   placeholder="e.g. Batangas, Calabarzon">
                        </div>
                        <div class="field">
                            <label>Land Area (hectares)</label>
                            <input type="text" name="farm_size"
                                   value="<?= htmlspecialchars($profile['land_area_hectares'] ?? '') ?>"
                                   placeholder="e.g. 2.5">
                        </div>
                        <div class="field">
                            <label>Soil Type</label>
                            <select name="soil_type_id">
                                <option value="">Select...</option>
                                <?php foreach ($soil_options as $opt): ?>
                                    <option value="<?= $opt['id'] ?>"
                                        <?= intval($profile['soil_type_id'] ?? 0) === intval($opt['id']) ? 'selected' : '' ?>>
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
                                    <option value="<?= $opt['id'] ?>"
                                        <?= intval($profile['water_source_id'] ?? 0) === intval($opt['id']) ? 'selected' : '' ?>>
                                        <?= ucfirst(htmlspecialchars($opt['source_name'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </section>

                <!-- Crop History -->
                <section class="form-section">
                    <h2 class="section-title">Crop History</h2>
                    <div class="grid-2">
                        <div class="field">
                            <label>Current Crop</label>
                            <select name="current_crops">
                                <option value="">None</option>
                                <?php foreach ($crop_options as $crop): ?>
                                    <option value="<?= htmlspecialchars($crop) ?>"
                                        <?= trim($profile['current_crops'] ?? '') === trim($crop) ? 'selected' : '' ?>>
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
                                    <option value="<?= htmlspecialchars($crop) ?>"
                                        <?= trim($profile['past_crops'] ?? '') === trim($crop) ? 'selected' : '' ?>>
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
                                <option value="<?= htmlspecialchars($crop) ?>"
                                    <?= trim($profile['failed_crops'] ?? '') === trim($crop) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($crop) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </section>

                <!-- Resources -->
                <section class="form-section">
                    <h2 class="section-title">Resources</h2>
                    <div class="grid-2">
                        <div class="field">
                            <label>Budget per Season</label>
                            <select name="budget_range">
                                <option value="">Select...</option>
                                <?php foreach ($budget_options as $val => $label): ?>
                                    <option value="<?= $val ?>"
                                        <?= strtolower($profile['budget_range'] ?? '') === $val ? 'selected' : '' ?>>
                                        <?= $label ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label>Years of Experience</label>
                            <input type="text" name="experience_years"
                                   value="<?= htmlspecialchars($profile['farming_experience_years'] ?? '') ?>"
                                   placeholder="e.g. 5">
                        </div>
                    </div>
                </section>

                <!-- Goals -->
                <section class="form-section">
                    <h2 class="section-title">Goals</h2>
                    <div class="goal-group">
                        <?php foreach ($priority_options as $val => $label):
                            $is_selected = strtolower($profile['priority'] ?? '') === $val;
                        ?>
                            <label class="goal-option <?= $is_selected ? 'selected' : '' ?>">
                                <input type="radio" name="priority" value="<?= $val ?>"
                                       <?= $is_selected ? 'checked' : '' ?>>
                                <span><?= $label ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Submit -->
                <div class="form-footer">
                    <button type="submit" class="btn-primary">
    <?= $profile ? 'Update Profile' : 'Save Profile' ?>
</button>
                </div>

            </form>

        </main>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebarNav').classList.toggle('collapsed');
}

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