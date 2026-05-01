<?php
// admin/manage_crops.php
session_start();
$page_title = 'Manage Crops';
$active_page = 'crops';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit;
}

// ─────────────────────────────────────────────
// Handle POST redirect BEFORE any HTML output
// (PRG pattern — must run before header.php)
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['action'])
    && $_POST['action'] === 'edit') {

    require_once '../includes/db_connect.php'; // already included, safe to repeat
    $edit_id        = intval($_POST['crop_id']);
    $name           = trim($_POST['crop_name']);
    $season         = trim($_POST['season']);
    $description    = trim($_POST['description'] ?? '');
    $planting_notes = trim($_POST['planting_notes'] ?? '');
    $temp_min       = $_POST['ideal_temp_min'] !== '' ? floatval($_POST['ideal_temp_min']) : null;
    $temp_max       = $_POST['ideal_temp_max'] !== '' ? floatval($_POST['ideal_temp_max']) : null;
    $price_per_kg   = $_POST['price_per_kg']   !== '' ? floatval($_POST['price_per_kg'])   : null;

    if ($edit_id && $name && $season) {
        mysqli_begin_transaction($conn);
        try {
            $image_name = $_POST['existing_image'] ?? null;
            if (isset($_FILES['crop_image']) && $_FILES['crop_image']['error'] === UPLOAD_ERR_OK) {
                $ext        = pathinfo($_FILES['crop_image']['name'], PATHINFO_EXTENSION);
                $image_name = time() . '_' . str_replace(' ', '_', strtolower($name)) . '.' . $ext;
                move_uploaded_file($_FILES['crop_image']['tmp_name'], '../assets/images/' . $image_name);
            }

            $rain_tolerant = isset($_POST['rain_tolerant']) ? 1 : 0;

            $stmt = mysqli_prepare($conn,
                "UPDATE crops
                 SET crop_name=?, season=?, description=?, ideal_temp_min=?, ideal_temp_max=?,
                     image=?, rain_tolerant=?, price_per_kg=?, planting_notes=?
                 WHERE crop_id=?"
            );
            mysqli_stmt_bind_param($stmt, 'sssddsiisi', $name, $season, $description, $temp_min, $temp_max, $image_name, $rain_tolerant, $price_per_kg, $planting_notes, $edit_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Replace soil requirements
            mysqli_query($conn, "DELETE FROM crop_soil_requirements WHERE crop_id = $edit_id");
            if (!empty($_POST['soil_reqs'])) {
                foreach ($_POST['soil_reqs'] as $soil_val) {
                    $soil_val = trim($soil_val);
                    if ($soil_val === '') continue;
                    $js = mysqli_prepare($conn, "INSERT IGNORE INTO crop_soil_requirements (crop_id, soil_type) VALUES (?, ?)");
                    mysqli_stmt_bind_param($js, 'is', $edit_id, $soil_val);
                    mysqli_stmt_execute($js);
                    mysqli_stmt_close($js);
                }
            }

            // Replace water requirements
            mysqli_query($conn, "DELETE FROM crop_water_requirements WHERE crop_id = $edit_id");
            if (!empty($_POST['water_reqs'])) {
                foreach ($_POST['water_reqs'] as $water_val) {
                    $water_val = trim($water_val);
                    if ($water_val === '') continue;
                    $jw = mysqli_prepare($conn, "INSERT IGNORE INTO crop_water_requirements (crop_id, water_source) VALUES (?, ?)");
                    mysqli_stmt_bind_param($jw, 'is', $edit_id, $water_val);
                    mysqli_stmt_execute($jw);
                    mysqli_stmt_close($jw);
                }
            }

            mysqli_commit($conn);

            // PRG: redirect BEFORE any HTML is output
            $_SESSION['flash_success'] = "Crop '$name' updated successfully.";
            header('Location: manage_crops.php');
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['flash_error'] = "Failed to update crop.";
            header('Location: manage_crops.php');
            exit;
        }
    } else {
        $_SESSION['flash_error'] = 'Crop name and season are required.';
        header('Location: ' . $_SERVER['HTTP_REFERER'] ?? 'manage_crops.php');
        exit;
    }
}

require_once '../includes/header.php';

$success = '';
$error   = '';

// Read flash messages from session
if (!empty($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// ─────────────────────────────────────────────
// Known soil types and water sources
// (used to render checkboxes — edit as needed)
// ─────────────────────────────────────────────
$known_soils  = ['clay', 'loamy', 'sandy', 'silt', 'peat', 'chalk'];
$known_waters = ['rainfall', 'irrigation', 'well', 'river', 'drip'];

// ─────────────────────────────────────────────
// Helper: get checked soil/water values for a crop
// ─────────────────────────────────────────────
function getCropSoils($conn, $crop_id) {
    $ids = [];
    $res = mysqli_query($conn, "SELECT soil_type FROM crop_soil_requirements WHERE crop_id = " . intval($crop_id));
    while ($row = mysqli_fetch_assoc($res)) $ids[] = strtolower($row['soil_type']);
    return $ids;
}
function getCropWaters($conn, $crop_id) {
    $ids = [];
    $res = mysqli_query($conn, "SELECT water_source FROM crop_water_requirements WHERE crop_id = " . intval($crop_id));
    while ($row = mysqli_fetch_assoc($res)) $ids[] = strtolower($row['water_source']);
    return $ids;
}

// ─────────────────────────────────────────────
// Helper: image path
// ─────────────────────────────────────────────

// ─────────────────────────────────────────────
// HANDLE: Import from Excel
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    require_once '../includes/excel_helper.php';
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $result = parseExcelFile($_FILES['excel_file']['tmp_name']);
        if ($result['success']) {
            $importedCount = 0;
            $skippedCount  = 0;

            $existingCrops = [];
            $ex_res = mysqli_query($conn, "SELECT LOWER(crop_name) as cname FROM crops");
            while ($ex_row = mysqli_fetch_assoc($ex_res)) $existingCrops[] = $ex_row['cname'];

            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO crops (crop_name, season, description, ideal_temp_min, ideal_temp_max, rain_tolerant, price_per_kg, planting_notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                foreach ($result['data'] as $row) {
                    $name          = trim($row[0] ?? '');
                    $season        = trim(strtolower($row[1] ?? ''));
                    $minTemp       = isset($row[2]) && $row[2] !== '' ? floatval($row[2]) : null;
                    $maxTemp       = isset($row[3]) && $row[3] !== '' ? floatval($row[3]) : null;
                    $desc          = trim($row[4] ?? '');
                    $soil_input    = trim($row[5] ?? '');
                    $water_input   = trim($row[6] ?? '');
                    $rain_tol      = isset($row[7]) ? intval($row[7]) : 0;
                    $price_per_kg  = isset($row[8]) && $row[8] !== '' ? floatval($row[8]) : null;
                    $planting_notes= trim($row[9] ?? '');

                    if ($name && in_array($season, ['wet', 'dry', 'both'])) {
                        if (in_array(strtolower($name), $existingCrops)) {
                            $skippedCount++;
                            continue;
                        }

                        mysqli_stmt_bind_param($stmt, 'sssddids', $name, $season, $desc, $minTemp, $maxTemp, $rain_tol, $price_per_kg, $planting_notes);
                        mysqli_stmt_execute($stmt);
                        $new_id = mysqli_insert_id($conn);

                        // Soil — plain strings
                        if (!empty($soil_input)) {
                            foreach (array_map('trim', explode(',', $soil_input)) as $s) {
                                if ($s === '') continue;
                                $s_stmt = mysqli_prepare($conn, "INSERT IGNORE INTO crop_soil_requirements (crop_id, soil_type) VALUES (?, ?)");
                                mysqli_stmt_bind_param($s_stmt, 'is', $new_id, $s);
                                mysqli_stmt_execute($s_stmt);
                                mysqli_stmt_close($s_stmt);
                            }
                        }

                        // Water — plain strings
                        if (!empty($water_input)) {
                            foreach (array_map('trim', explode(',', $water_input)) as $w) {
                                if ($w === '') continue;
                                $w_stmt = mysqli_prepare($conn, "INSERT IGNORE INTO crop_water_requirements (crop_id, water_source) VALUES (?, ?)");
                                mysqli_stmt_bind_param($w_stmt, 'is', $new_id, $w);
                                mysqli_stmt_execute($w_stmt);
                                mysqli_stmt_close($w_stmt);
                            }
                        }

                        $importedCount++;
                    }
                }
                mysqli_stmt_close($stmt);
                mysqli_commit($conn);
                $success = "Successfully imported $importedCount crop(s).";
                if ($skippedCount > 0) $success .= " Skipped $skippedCount existing crop(s).";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Failed to import crops: " . $e->getMessage();
            }
        } else {
            $error = $result['error'];
        }
    } else {
        $error = "Please upload a valid Excel file.";
    }
}

// ─────────────────────────────────────────────
// HANDLE: Add Crop
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name          = trim($_POST['crop_name']);
    $season        = trim($_POST['season']);
    $description   = trim($_POST['description'] ?? '');
    $planting_notes= trim($_POST['planting_notes'] ?? '');
    $temp_min      = $_POST['ideal_temp_min'] !== '' ? floatval($_POST['ideal_temp_min']) : null;
    $temp_max      = $_POST['ideal_temp_max'] !== '' ? floatval($_POST['ideal_temp_max']) : null;
    $price_per_kg  = $_POST['price_per_kg'] !== '' ? floatval($_POST['price_per_kg']) : null;

    if ($name && $season) {
        mysqli_begin_transaction($conn);
        try {
            $image_name = null;
            if (isset($_FILES['crop_image']) && $_FILES['crop_image']['error'] === UPLOAD_ERR_OK) {
                $ext        = pathinfo($_FILES['crop_image']['name'], PATHINFO_EXTENSION);
                $image_name = time() . '_' . str_replace(' ', '_', strtolower($name)) . '.' . $ext;
                move_uploaded_file($_FILES['crop_image']['tmp_name'], '../assets/images/' . $image_name);
            }

            $rain_tolerant = isset($_POST['rain_tolerant']) ? 1 : 0;

            $stmt = mysqli_prepare($conn,
                "INSERT INTO crops (crop_name, season, description, ideal_temp_min, ideal_temp_max, image, rain_tolerant, price_per_kg, planting_notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, 'sssddsiis', $name, $season, $description, $temp_min, $temp_max, $image_name, $rain_tolerant, $price_per_kg, $planting_notes);
            mysqli_stmt_execute($stmt);
            $new_crop_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Soil requirements — store as VARCHAR strings
            if (!empty($_POST['soil_reqs'])) {
                foreach ($_POST['soil_reqs'] as $soil_val) {
                    $soil_val = trim($soil_val);
                    if ($soil_val === '') continue;
                    $js = mysqli_prepare($conn, "INSERT IGNORE INTO crop_soil_requirements (crop_id, soil_type) VALUES (?, ?)");
                    mysqli_stmt_bind_param($js, 'is', $new_crop_id, $soil_val);
                    mysqli_stmt_execute($js);
                    mysqli_stmt_close($js);
                }
            }

            // Water requirements — store as VARCHAR strings
            if (!empty($_POST['water_reqs'])) {
                foreach ($_POST['water_reqs'] as $water_val) {
                    $water_val = trim($water_val);
                    if ($water_val === '') continue;
                    $jw = mysqli_prepare($conn, "INSERT IGNORE INTO crop_water_requirements (crop_id, water_source) VALUES (?, ?)");
                    mysqli_stmt_bind_param($jw, 'is', $new_crop_id, $water_val);
                    mysqli_stmt_execute($jw);
                    mysqli_stmt_close($jw);
                }
            }

            mysqli_commit($conn);
            $success = "Crop '$name' registered successfully.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Failed to register crop.";
        }
    } else {
        $error = 'Crop name and season are required.';
    }
}



// ─────────────────────────────────────────────
// HANDLE: Delete Crop
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['crop_id']);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM crops WHERE crop_id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $success = 'Crop deleted.';
        } else {
            $error = 'Cannot delete this crop — it may be linked to history or other records.';
        }
        $stmt->close();
    }
}

// ─────────────────────────────────────────────
// Prefill for Edit
// ─────────────────────────────────────────────
$edit_crop       = null;
$edit_soil_vals  = [];
$edit_water_vals = [];
if (isset($_GET['edit_id'])) {
    $eid    = intval($_GET['edit_id']);
    $e_res  = mysqli_query($conn, "SELECT * FROM crops WHERE crop_id = $eid");
    if ($e_res) $edit_crop = mysqli_fetch_assoc($e_res);

    $edit_soil_vals  = getCropSoils($conn, $eid);
    $edit_water_vals = getCropWaters($conn, $eid);
}

// ─────────────────────────────────────────────
// Fetch all crops with requirements (for list)
// ─────────────────────────────────────────────
$crops_res = mysqli_query($conn, "
    SELECT c.*,
        (SELECT GROUP_CONCAT(soil_type ORDER BY soil_type SEPARATOR ', ')
         FROM crop_soil_requirements WHERE crop_id = c.crop_id) AS soil_reqs,
        (SELECT GROUP_CONCAT(water_source ORDER BY water_source SEPARATOR ', ')
         FROM crop_water_requirements WHERE crop_id = c.crop_id) AS water_reqs
    FROM crops c
    ORDER BY c.crop_name ASC
");
$crops = [];
while ($row = mysqli_fetch_assoc($crops_res)) $crops[] = $row;
?>

<div class="page-title-box" style="margin-bottom: 28px;">
    <h1 style="font-size: 28px; font-weight: 700; color: var(--primary-color);">Manage Crops</h1>
    <p style="color: var(--text-muted); font-size: 14px;">Register and manage crops in the system.</p>
</div>

<?php if ($success): ?>
    <div style="padding: 16px; background: #eaf4ea; color: #1a6e18; border-radius: 12px; margin-bottom: 24px; border: 1px solid #c8e6c9; font-weight: 600;">
        ✓ <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div style="padding: 16px; background: #fdecea; color: #c62828; border-radius: 12px; margin-bottom: 24px; border: 1px solid #f5c6cb; font-weight: 600;">
        ⚠️ <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Import Card -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
    <div>
        <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 8px; font-weight: 700;">Import Crops</h3>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Upload an Excel file (.xlsx) with columns: <strong>Name, Season (wet/dry/both), Min Temp, Max Temp, Description, Soil (comma-sep), Water (comma-sep), Rain Tolerant (0/1), Price per kg, Planting Notes</strong>.</p>
    </div>
    <form method="POST" action="" enctype="multipart/form-data" style="display: flex; gap: 12px; align-items: center;">
        <input type="hidden" name="action" value="import">
        <input type="file" name="excel_file" accept=".xlsx, .xls" required
               style="font-size: 14px; padding: 10px; border: 1.5px dashed var(--border-color); border-radius: 8px; cursor: pointer;">
        <button type="submit" style="height: 44px; padding: 0 24px; background: #2e7d32; color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;">
            Upload Data
        </button>
    </form>
</div>

<!-- Add / Edit Crop Card -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">
        <?= $edit_crop ? '✏️ Edit Crop' : 'Register New Crop' ?>
    </h3>

    <?php if ($edit_crop): ?>
        <div style="padding: 10px 16px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #5d4037;">
            ✏️ You are editing: <strong><?= htmlspecialchars($edit_crop['crop_name']) ?></strong> — 
            <a href="manage_crops.php" style="color: #c62828; font-weight: 600;">Cancel Edit</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="action" value="<?= $edit_crop ? 'edit' : 'add' ?>">
        <?php if ($edit_crop): ?>
            <input type="hidden" name="crop_id" value="<?= $edit_crop['crop_id'] ?>">
            <input type="hidden" name="existing_image" value="<?= htmlspecialchars($edit_crop['image'] ?? '') ?>">
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Crop Name *</label>
                <input type="text" name="crop_name" placeholder="e.g. Rice" required
                       value="<?= htmlspecialchars($edit_crop['crop_name'] ?? '') ?>"
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Season *</label>
                <select name="season" required
                        style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; appearance: none; background: #fff;">
                    <option value="">— Select Season —</option>
                    <option value="wet"  <?= ($edit_crop['season'] ?? '') === 'wet'  ? 'selected' : '' ?>>Wet Season</option>
                    <option value="dry"  <?= ($edit_crop['season'] ?? '') === 'dry'  ? 'selected' : '' ?>>Dry Season</option>
                    <option value="both" <?= ($edit_crop['season'] ?? '') === 'both' ? 'selected' : '' ?>>Both / Year-round</option>
                </select>
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Min Temp (°C)</label>
                <input type="number" name="ideal_temp_min" step="0.1" placeholder="e.g. 22"
                       value="<?= htmlspecialchars($edit_crop['ideal_temp_min'] ?? '') ?>"
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Max Temp (°C)</label>
                <input type="number" name="ideal_temp_max" step="0.1" placeholder="e.g. 34"
                       value="<?= htmlspecialchars($edit_crop['ideal_temp_max'] ?? '') ?>"
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Price per kg (₱)</label>
                <input type="number" name="price_per_kg" step="0.01" placeholder="e.g. 45.00"
                       value="<?= htmlspecialchars($edit_crop['price_per_kg'] ?? '') ?>"
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Crop Image</label>
                <input type="file" name="crop_image" accept="image/*"
                       style="width: 100%; height: 48px; padding: 10px; border: 1.5px dashed var(--border-color); border-radius: 10px; font-size: 14px; outline: none; background: #fafafa;">
                <?php if ($edit_crop && !empty($edit_crop['image'])): ?>
                    <small style="display: block; margin-top: 4px; color: var(--accent-color);">Current: <?= htmlspecialchars($edit_crop['image']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group" style="display: flex; align-items: flex-end; padding-bottom: 12px;">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 14px; font-weight: 600; color: var(--primary-color); background: #f0f7f0; padding: 12px 16px; border-radius: 10px; border: 1.5px solid #c8e6c9;">
                    <input type="checkbox" name="rain_tolerant" value="1" <?= ($edit_crop['rain_tolerant'] ?? 0) ? 'checked' : '' ?>>
                    Rain Tolerant (Can withstand heavy rain)
                </label>
            </div>
        </div>

        <div style="margin-top: 20px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Description</label>
            <textarea name="description" rows="3" placeholder="Brief description of this crop..."
                      style="width: 100%; padding: 12px 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; resize: vertical;"><?= htmlspecialchars($edit_crop['description'] ?? '') ?></textarea>
        </div>

        <div style="margin-top: 20px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Planting Notes</label>
            <textarea name="planting_notes" rows="3" placeholder="Optional planting tips or reminders..."
                      style="width: 100%; padding: 12px 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; resize: vertical;"><?= htmlspecialchars($edit_crop['planting_notes'] ?? '') ?></textarea>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
            <div>
                <label style="display:block; margin-bottom:12px; font-weight:600; font-size: 13px; color: var(--text-muted);">Soil Requirements</label>
                <div style="display:flex; flex-wrap:wrap; gap:12px; padding:16px; background:var(--bg-light); border-radius:12px; border:1px solid var(--border-color);">
                    <?php foreach ($known_soils as $s): ?>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size: 14px; color: var(--text-main);">
                            <input type="checkbox" name="soil_reqs[]" value="<?= htmlspecialchars($s) ?>"
                                <?= in_array($s, $edit_soil_vals) ? 'checked' : '' ?>>
                            <?= ucfirst($s) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label style="display:block; margin-bottom:12px; font-weight:600; font-size: 13px; color: var(--text-muted);">Water Source Requirements</label>
                <div style="display:flex; flex-wrap:wrap; gap:12px; padding:16px; background:var(--bg-light); border-radius:12px; border:1px solid var(--border-color);">
                    <?php foreach ($known_waters as $w): ?>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size: 14px; color: var(--text-main);">
                            <input type="checkbox" name="water_reqs[]" value="<?= htmlspecialchars($w) ?>"
                                <?= in_array($w, $edit_water_vals) ? 'checked' : '' ?>>
                            <?= ucfirst($w) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div style="margin-top: 32px; display:flex; gap:12px;">
            <button type="submit" style="height: 50px; padding: 0 32px; background: var(--primary-color); color: #fff; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer;">
                <?= $edit_crop ? 'Update Crop' : 'Add Crop Entry' ?>
            </button>
            <?php if ($edit_crop): ?>
                <a href="manage_crops.php" style="height: 50px; padding: 0 24px; background: #fff; border: 1.5px solid #ccc; color: #555; border-radius: 12px; font-size: 15px; font-weight: 600; cursor: pointer; text-decoration:none; display:flex; align-items:center;">
                    Cancel
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Crops List Card -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); overflow-x: auto;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">Crop Inventory</h3>

    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 2px solid var(--border-color);">
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Crop Name</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Season</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Temp Range</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Rain Tolerant</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Price / kg</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Requirements</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($crops as $c): ?>
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 20px 8px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 48px; height: 48px; background: #f0f0f0; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <img src="<?= crop_img_path($c['crop_name'], $c['image']) ?>" 
                                 alt="<?= htmlspecialchars($c['crop_name']) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <span style="display: none; font-size: 20px;">🌱</span>
                        </div>
                        <span style="font-weight: 600; color: var(--primary-color);"><?= htmlspecialchars($c['crop_name']) ?></span>
                    </div>
                </td>
                <td style="padding: 20px 8px;">
                    <?php
                        $tag_bg    = $c['season'] === 'wet' ? '#e1f5fe' : ($c['season'] === 'dry' ? '#fff9c4' : '#e8f5e9');
                        $tag_color = $c['season'] === 'wet' ? '#01579b' : ($c['season'] === 'dry' ? '#f57f17' : '#1b5e20');
                    ?>
                    <span style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; background: <?= $tag_bg ?>; color: <?= $tag_color ?>;">
                        <?= ucfirst($c['season']) ?>
                    </span>
                </td>
                <td style="padding: 20px 8px; font-size: 14px;">
                    <?= $c['ideal_temp_min'] ?? '—' ?>°C – <?= $c['ideal_temp_max'] ?? '—' ?>°C
                </td>
                <td style="padding: 20px 8px;">
                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; background: <?= $c['rain_tolerant'] ? '#e8f5e9' : '#f5f5f5' ?>; color: <?= $c['rain_tolerant'] ? '#2e7d32' : '#999' ?>;">
                        <?= $c['rain_tolerant'] ? 'YES' : 'NO' ?>
                    </span>
                </td>
                <td style="padding: 20px 8px; font-size: 14px;">
                    <?= $c['price_per_kg'] !== null ? '₱' . number_format($c['price_per_kg'], 2) : '—' ?>
                </td>
                <td style="padding: 20px 8px;">
                    <div style="font-size: 12px; line-height: 1.5;">
                        <span style="color: var(--text-muted);">Soil:</span> <?= htmlspecialchars($c['soil_reqs'] ?? 'None') ?><br>
                        <span style="color: var(--text-muted);">Water:</span> <?= htmlspecialchars($c['water_reqs'] ?? 'None') ?>
                    </div>
                </td>
                <td style="padding: 20px 8px; text-align: center;">
                    <a href="?edit_id=<?= $c['crop_id'] ?>"
                       style="display:inline-block; margin-right:6px; padding: 6px 12px; background: #e8f5e9; border: 1.5px solid #c8e6c9; color: #2e7d32; border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration:none;">
                        Edit
                    </a>
                    <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete this crop?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="crop_id" value="<?= $c['crop_id'] ?>">
                        <button type="submit" style="padding: 6px 12px; background: #d32f2f !important; border: 1.5px solid #d32f2f !important; color: #fff !important; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>