<?php
// admin/manage_crops.php
$page_title = 'Manage Crops';
require_once '../includes/header.php';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard (session-based, not role-based) ---
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit;
}

$success = '';
$error   = '';

// --- Handle Import ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    require_once '../includes/excel_helper.php';
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $result = parseExcelFile($_FILES['excel_file']['tmp_name']);
        if ($result['success']) {
            $importedCount = 0;
            
            // Pre-fetch soil types and water sources for mapping
            $soilMap = [];
            $s_res = mysqli_query($conn, "SELECT id, LOWER(type_name) as tname FROM soil_types");
            if ($s_res) while ($s_row = mysqli_fetch_assoc($s_res)) $soilMap[$s_row['tname']] = $s_row['id'];
            
            $waterMap = [];
            $w_res = mysqli_query($conn, "SELECT id, LOWER(source_name) as sname FROM water_sources");
            if ($w_res) while ($w_row = mysqli_fetch_assoc($w_res)) $waterMap[$w_row['sname']] = $w_row['id'];

            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn, "INSERT INTO crops (crop_name, season, description, ideal_temp_min, ideal_temp_max) VALUES (?, ?, ?, ?, ?)");
                $soil_stmt = mysqli_prepare($conn, "INSERT INTO crop_soil_requirements (crop_id, soil_type_id) VALUES (?, ?)");
                $water_stmt = mysqli_prepare($conn, "INSERT INTO crop_water_requirements (crop_id, water_source_id) VALUES (?, ?)");

                foreach ($result['data'] as $row) {
                    $name = trim($row[0] ?? '');
                    $season = trim(strtolower($row[1] ?? ''));
                    $minTemp = isset($row[2]) && $row[2] !== '' ? floatval($row[2]) : null;
                    $maxTemp = isset($row[3]) && $row[3] !== '' ? floatval($row[3]) : null;
                    $desc = trim($row[4] ?? '');
                    
                    $soil_input = trim($row[5] ?? '');
                    $water_input = trim($row[6] ?? '');
                    
                    if ($name && in_array($season, ['wet', 'dry', 'both'])) {
                        mysqli_stmt_bind_param($stmt, 'sssdd', $name, $season, $desc, $minTemp, $maxTemp);
                        mysqli_stmt_execute($stmt);
                        $new_crop_id = mysqli_insert_id($conn);
                        
                        // Handle Soil Reqs
                        if (!empty($soil_input)) {
                            $soils = array_map('trim', explode(',', $soil_input));
                            foreach ($soils as $s) {
                                $s_key = strtolower($s);
                                if (isset($soilMap[$s_key])) {
                                    mysqli_stmt_bind_param($soil_stmt, 'ii', $new_crop_id, $soilMap[$s_key]);
                                    mysqli_stmt_execute($soil_stmt);
                                }
                            }
                        }
                        
                        // Handle Water Reqs
                        if (!empty($water_input)) {
                            $waters = array_map('trim', explode(',', $water_input));
                            foreach ($waters as $w) {
                                $w_key = strtolower($w);
                                if (isset($waterMap[$w_key])) {
                                    mysqli_stmt_bind_param($water_stmt, 'ii', $new_crop_id, $waterMap[$w_key]);
                                    mysqli_stmt_execute($water_stmt);
                                }
                            }
                        }

                        $importedCount++;
                    }
                }
                mysqli_stmt_close($stmt);
                mysqli_stmt_close($soil_stmt);
                mysqli_stmt_close($water_stmt);
                mysqli_commit($conn);
                $success = "Successfully imported $importedCount crops.";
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

// --- Handle Add ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name        = trim($_POST['crop_name']);
    $season      = trim($_POST['season']);
    $description = trim($_POST['description']);
    $temp_min    = $_POST['ideal_temp_min'] !== '' ? floatval($_POST['ideal_temp_min']) : null;
    $temp_max    = $_POST['ideal_temp_max'] !== '' ? floatval($_POST['ideal_temp_max']) : null;

    if ($name && $season) {
        mysqli_begin_transaction($conn);
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO crops (crop_name, season, description, ideal_temp_min, ideal_temp_max) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sssdd', $name, $season, $description, $temp_min, $temp_max);
            mysqli_stmt_execute($stmt);
            $new_crop_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Insert Soil Requirements
            if (!empty($_POST['soil_reqs'])) {
                foreach ($_POST['soil_reqs'] as $sid) {
                    $js = mysqli_prepare($conn, "INSERT INTO crop_soil_requirements (crop_id, soil_type_id) VALUES (?, ?)");
                    mysqli_stmt_bind_param($js, 'ii', $new_crop_id, $sid);
                    mysqli_stmt_execute($js);
                    mysqli_stmt_close($js);
                }
            }

            // Insert Water Requirements
            if (!empty($_POST['water_reqs'])) {
                foreach ($_POST['water_reqs'] as $wid) {
                    $jw = mysqli_prepare($conn, "INSERT INTO crop_water_requirements (crop_id, water_source_id) VALUES (?, ?)");
                    mysqli_stmt_bind_param($jw, 'ii', $new_crop_id, $wid);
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

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['crop_id']);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM crops WHERE crop_id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $success = 'Crop deleted.';
        } else {
            $error = 'Cannot delete this crop — it may be linked to prices or transactions.';
        }
        $stmt->close();
    }
}

// --- Fetch soil/water types for the form ---
$all_soils = [];
$res = mysqli_query($conn, "SELECT * FROM soil_types ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($res)) $all_soils[] = $row;

$all_waters = [];
$res = mysqli_query($conn, "SELECT * FROM water_sources ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($res)) $all_waters[] = $row;

// --- Fetch Crops with requirements ---
$crops_res = mysqli_query($conn, "
    SELECT c.*, 
    (SELECT GROUP_CONCAT(st.type_name SEPARATOR ', ') FROM crop_soil_requirements csr JOIN soil_types st ON csr.soil_type_id = st.id WHERE csr.crop_id = c.crop_id) as soil_reqs,
    (SELECT GROUP_CONCAT(ws.source_name SEPARATOR ', ') FROM crop_water_requirements cwr JOIN water_sources ws ON cwr.water_source_id = ws.id WHERE cwr.crop_id = c.crop_id) as water_reqs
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
<div class="card shadow-md bg-white" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
    <div>
        <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 8px; font-weight: 700;">Import Crops</h3>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Upload an Excel file (.xlsx) with columns: <strong>Name, Season (wet/dry/both), Min Temp, Max Temp, Description</strong>.</p>
    </div>
    <form method="POST" action="" enctype="multipart/form-data" style="display: flex; gap: 12px; align-items: center;">
        <input type="hidden" name="action" value="import">
        <input type="file" name="excel_file" accept=".xlsx, .xls" required
               style="font-size: 14px; padding: 10px; border: 1.5px dashed var(--border-color); border-radius: 8px; cursor: pointer;">
        <button type="submit" style="height: 44px; padding: 0 24px; background: #2e7d32; color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; transition: background 0.2s;">
            Upload Data
        </button>
    </form>
</div>

<!-- Add Crop Card -->
<div class="card shadow-md bg-white" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">Register New Crop</h3>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="add">
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Crop Name *</label>
                <input type="text" name="crop_name" placeholder="e.g. Rice" required
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; transition: border-color 0.2s;">
            </div>
            
            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Season *</label>
                <select name="season" required
                        style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; appearance: none; background: #fff;">
                    <option value="">— Select Season —</option>
                    <option value="wet">Wet Season</option>
                    <option value="dry">Dry Season</option>
                    <option value="both">Both / Year-round</option>
                </select>
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Min Temp (°C)</label>
                <input type="number" name="ideal_temp_min" step="0.1" placeholder="e.g. 22"
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Max Temp (°C)</label>
                <input type="number" name="ideal_temp_max" step="0.1" placeholder="e.g. 34"
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
            </div>
        </div>

        <div style="margin-top: 20px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Description</label>
            <textarea name="description" rows="3" placeholder="Brief description of this crop..."
                      style="width: 100%; padding: 12px 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; resize: vertical;"></textarea>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
            <div>
                <label style="display:block; margin-bottom:12px; font-weight:600; font-size: 13px; color: var(--text-muted);">Soil Requirements</label>
                <div style="display:flex; flex-wrap:wrap; gap:12px; padding:16px; background:var(--bg-light); border-radius:12px; border:1px solid var(--border-color);">
                    <?php foreach ($all_soils as $s): ?>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size: 14px; color: var(--text-main);">
                            <input type="checkbox" name="soil_reqs[]" value="<?= $s['id'] ?>"> <?= ucfirst($s['type_name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label style="display:block; margin-bottom:12px; font-weight:600; font-size: 13px; color: var(--text-muted);">Water Source Requirements</label>
                <div style="display:flex; flex-wrap:wrap; gap:12px; padding:16px; background:var(--bg-light); border-radius:12px; border:1px solid var(--border-color);">
                    <?php foreach ($all_waters as $w): ?>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size: 14px; color: var(--text-main);">
                            <input type="checkbox" name="water_reqs[]" value="<?= $w['id'] ?>"> <?= ucfirst($w['source_name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div style="margin-top: 32px;">
            <button type="submit" style="height: 50px; padding: 0 32px; background: var(--primary-color); color: #fff; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer; transition: background 0.2s;">
                Add Crop Entry
            </button>
        </div>
    </form>
</div>

<!-- Crops List Card -->
<div class="card shadow-md bg-white" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); overflow-x: auto;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">Crop Inventory</h3>
    
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 2px solid var(--border-color);">
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Crop Name</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Season</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Temp Range</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Requirements</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($crops as $c): ?>
            <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.2s;">
                <td style="padding: 20px 8px; font-weight: 600; color: var(--primary-color);"><?= htmlspecialchars($c['crop_name']) ?></td>
                <td style="padding: 20px 8px;">
                    <?php 
                        $tag_bg = $c['season'] === 'wet' ? '#e1f5fe' : ($c['season'] === 'dry' ? '#fff9c4' : '#e8f5e9');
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
                    <div style="font-size: 12px; line-height: 1.5;">
                        <span style="color: var(--text-muted);">Soil:</span> <?= htmlspecialchars($c['soil_reqs'] ?? 'None') ?><br>
                        <span style="color: var(--text-muted);">Water:</span> <?= htmlspecialchars($c['water_reqs'] ?? 'None') ?>
                    </div>
                </td>
                <td style="padding: 20px 8px; text-align: center;">
                    <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete this crop?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="crop_id" value="<?= $c['crop_id'] ?>">
                        <button type="submit" style="padding: 6px 12px; background: #fff; border: 1.5px solid #ffcdd2; color: #c62828; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s;">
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
