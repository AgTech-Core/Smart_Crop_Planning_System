<?php
// admin/manage_calendar.php
session_start();
$page_title = 'Planting Calendar';
$active_page = 'calendar';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit;
}

require_once '../includes/header.php';

$success = '';
$error   = '';

$months_list = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'
];

// ─────────────────────────────────────────────
// HANDLE: Import from Excel
// Columns: Crop Name, Start Month (1-12), End Month (1-12), Month Type (best/possible)
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    require_once '../includes/excel_helper.php';
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $result = parseExcelFile($_FILES['excel_file']['tmp_name']);
        if ($result['success']) {
            $importedCount  = 0;
            $skippedCount   = 0;
            $notFoundCrops  = [];

            // Build crop name → id map (Trimmed and Lowercase for robust matching)
            $cropMap = [];
            $c_res   = mysqli_query($conn, "SELECT crop_id, TRIM(LOWER(crop_name)) as cname FROM crops");
            while ($c_row = mysqli_fetch_assoc($c_res)) $cropMap[$c_row['cname']] = $c_row['crop_id'];

            // Crops that already have planting months
            $existingCropIds = [];
            $ex_res = mysqli_query($conn, "SELECT DISTINCT crop_id FROM crop_planting_months");
            while ($ex_row = mysqli_fetch_assoc($ex_res)) $existingCropIds[] = $ex_row['crop_id'];

            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO crop_planting_months (crop_id, month_at, month_type) VALUES (?, ?, ?)"
                );

                foreach ($result['data'] as $row) {
                    $cropName   = trim(strtolower($row[0] ?? ''));
                    $startMonth = intval($row[1] ?? 0);
                    $endMonth   = intval($row[2] ?? 0);
                    if (!$endMonth) $endMonth = $startMonth; // Default to single month if end is empty

                    $monthType  = in_array(trim(strtolower($row[3] ?? '')), ['best', 'possible'])
                                  ? strtolower(trim($row[3])) : 'best';

                    if ($cropName && $startMonth >= 1 && $startMonth <= 12 && $endMonth >= 1 && $endMonth <= 12) {
                        if (!isset($cropMap[$cropName])) {
                            $notFoundCrops[] = $row[0];
                            continue;
                        }
                        $cId = $cropMap[$cropName];
                        if (in_array($cId, $existingCropIds)) {
                            $skippedCount++;
                            continue;
                        }

                        // Only trigger year-wrap if both months are valid and start > end
                        if ($startMonth > 0 && $endMonth > 0 && $startMonth > $endMonth) {
                            // Year-wrap range e.g. Nov(11) to Feb(2)
                            for ($m = $startMonth; $m <= 12; $m++) {
                                mysqli_stmt_bind_param($stmt, 'iis', $cId, $m, $monthType);
                                mysqli_stmt_execute($stmt);
                            }
                            for ($m = 1; $m <= $endMonth; $m++) {
                                mysqli_stmt_bind_param($stmt, 'iis', $cId, $m, $monthType);
                                mysqli_stmt_execute($stmt);
                            }
                        } else if ($startMonth > 0 && $endMonth > 0) {
                            // Normal range e.g. Mar(3) to Aug(8)
                            for ($m = $startMonth; $m <= $endMonth; $m++) {
                                mysqli_stmt_bind_param($stmt, 'iis', $cId, $m, $monthType);
                                mysqli_stmt_execute($stmt);
                            }
                        }
                        // Allow multiple rows for the same crop in the same Excel file
                        // $existingCropIds[] = $cId; 
                        $importedCount++;
                    }
                }
                mysqli_stmt_close($stmt);
                mysqli_commit($conn);
                $success = "Successfully imported $importedCount planting window(s).";
                if ($skippedCount > 0) $success .= " Skipped $skippedCount crops already configured.";
                if (!empty($notFoundCrops))
                    $error = "Crops not found and skipped: " . implode(', ', array_unique($notFoundCrops));
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Failed to import: " . $e->getMessage();
            }
        } else {
            $error = $result['error'];
        }
    } else {
        $error = "Please upload a valid Excel file.";
    }
}

// ─────────────────────────────────────────────
// HANDLE: Add planting months for a crop
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $crop_id         = intval($_POST['crop_id']);
    $best_months     = $_POST['best_months']     ?? [];
    $possible_months = $_POST['possible_months'] ?? [];

    if ($crop_id && !empty($best_months)) {
        mysqli_begin_transaction($conn);
        try {
            $stmt      = mysqli_prepare($conn,
                "INSERT INTO crop_planting_months (crop_id, month_at, month_type) VALUES (?, ?, ?)"
            );
            $type_best = 'best';
            foreach ($best_months as $m) {
                $m = intval($m);
                mysqli_stmt_bind_param($stmt, 'iis', $crop_id, $m, $type_best);
                mysqli_stmt_execute($stmt);
            }
            $type_possible = 'possible';
            foreach ($possible_months as $m) {
                $m = intval($m);
                mysqli_stmt_bind_param($stmt, 'iis', $crop_id, $m, $type_possible);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            $success = 'Planting window added successfully.';
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = 'Failed to add planting window: ' . $e->getMessage();
        }
    } else {
        $error = 'Crop and at least one best month are required.';
    }
}

// ─────────────────────────────────────────────
// HANDLE: Edit planting months for a crop
// (identified by crop_id — replaces all existing months for that crop)
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $crop_id         = intval($_POST['crop_id']);
    $best_months     = $_POST['best_months']     ?? [];
    $possible_months = $_POST['possible_months'] ?? [];

    if ($crop_id && !empty($best_months)) {
        mysqli_begin_transaction($conn);
        try {
            // Wipe existing months for this crop then re-insert
            mysqli_query($conn, "DELETE FROM crop_planting_months WHERE crop_id = $crop_id");

            $stmt          = mysqli_prepare($conn,
                "INSERT INTO crop_planting_months (crop_id, month_at, month_type) VALUES (?, ?, ?)"
            );
            $type_best = 'best';
            foreach ($best_months as $m) {
                $m = intval($m);
                mysqli_stmt_bind_param($stmt, 'iis', $crop_id, $m, $type_best);
                mysqli_stmt_execute($stmt);
            }
            $type_possible = 'possible';
            foreach ($possible_months as $m) {
                $m = intval($m);
                mysqli_stmt_bind_param($stmt, 'iis', $crop_id, $m, $type_possible);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            $success = 'Planting window updated successfully.';
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = 'Failed to update: ' . $e->getMessage();
        }
    } else {
        $error = 'Crop and at least one best month are required.';
    }
}

// ─────────────────────────────────────────────
// HANDLE: Delete all planting months for a crop
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $crop_id = intval($_POST['crop_id']);
    if ($crop_id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM crop_planting_months WHERE crop_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $crop_id);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Planting data removed.';
        } else {
            $error = 'Failed to delete entry.';
        }
        mysqli_stmt_close($stmt);
    }
}

// ─────────────────────────────────────────────
// Prefill for Edit (keyed by crop_id via ?edit_id=)
// ─────────────────────────────────────────────
$edit_crop_id = null;
$edit_crop    = null;
$edit_best    = [];
$edit_poss    = [];
if (isset($_GET['edit_id'])) {
    $edit_crop_id = intval($_GET['edit_id']);
    $e_res = mysqli_query($conn, "SELECT * FROM crops WHERE crop_id = $edit_crop_id");
    if ($e_res) $edit_crop = mysqli_fetch_assoc($e_res);

    $m_res = mysqli_query($conn,
        "SELECT month_at, month_type FROM crop_planting_months WHERE crop_id = $edit_crop_id"
    );
    while ($m_row = mysqli_fetch_assoc($m_res)) {
        if ($m_row['month_type'] === 'best') $edit_best[] = intval($m_row['month_at']);
        else $edit_poss[] = intval($m_row['month_at']);
    }
}

// ─────────────────────────────────────────────
// Fetch all configured crops with their planting months
// ─────────────────────────────────────────────
$calendar_entries = [];
$query = "
    SELECT
        c.crop_id,
        c.crop_name,
        c.image AS crop_image,
        c.planting_notes,
        (SELECT GROUP_CONCAT(month_at ORDER BY month_at)
         FROM crop_planting_months WHERE crop_id = c.crop_id AND month_type = 'best') AS best_months,
        (SELECT GROUP_CONCAT(month_at ORDER BY month_at)
         FROM crop_planting_months WHERE crop_id = c.crop_id AND month_type = 'possible') AS possible_months
    FROM crops c
    WHERE EXISTS (SELECT 1 FROM crop_planting_months WHERE crop_id = c.crop_id)
    ORDER BY c.crop_name ASC
";
$cal_res = mysqli_query($conn, $query);
while ($row = mysqli_fetch_assoc($cal_res)) $calendar_entries[] = $row;

// ─────────────────────────────────────────────
// Helper: format month CSV → "Jan, Mar, Apr"
// ─────────────────────────────────────────────
function format_months($csv, $list) {
    if (empty($csv)) return '—';
    $nums  = explode(',', $csv);
    sort($nums);
    $names = [];
    foreach ($nums as $n) {
        if (isset($list[intval($n)])) $names[] = $list[intval($n)];
    }
    return implode(', ', $names);
}

// Helper: image path (reuse from manage_crops)

?>

<div class="page-title-box" style="margin-bottom: 28px;">
    <h1 style="font-size: 28px; font-weight: 700; color: var(--primary-color);">Planting Calendar</h1>
    <p style="color: var(--text-muted); font-size: 14px;">Define ideal and possible planting seasons for crops.</p>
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
        <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 8px; font-weight: 700;">Import Planting Windows</h3>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Upload an Excel file (.xlsx) with columns: <strong>Crop Name, Start Month (1-12), End Month (1-12), Type (best/possible)</strong>.</p>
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

<!-- Add / Edit Calendar Card -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">
        <?= $edit_crop ? '✏️ Edit Planting Window' : 'Add New Window' ?>
    </h3>

    <?php if ($edit_crop): ?>
        <div style="padding: 10px 16px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #5d4037;">
            ✏️ You are editing: <strong><?= htmlspecialchars($edit_crop['crop_name']) ?></strong> —
            <a href="manage_calendar.php" style="color: #c62828; font-weight: 600;">Cancel Edit</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="action" value="<?= $edit_crop ? 'edit' : 'add' ?>">
        <?php if ($edit_crop): ?>
            <!-- On edit, pass the crop_id so the handler knows which crop to update -->
            <input type="hidden" name="crop_id" value="<?= $edit_crop_id ?>">
        <?php endif; ?>

        <?php if (!$edit_crop): ?>
        <div style="margin-bottom: 24px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Select Crop *</label>
            <select name="crop_id" required
                    style="width: 100%; max-width: 400px; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; appearance: none; background: #fff;">
                <option value="">-- Select Crop --</option>
                <?php
                $cr = mysqli_query($conn, 'SELECT crop_id, crop_name FROM crops ORDER BY crop_name');
                while ($c = mysqli_fetch_assoc($cr)): ?>
                    <option value="<?= $c['crop_id'] ?>"><?= htmlspecialchars($c['crop_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <?php endif; ?>

        <div style="margin-bottom: 24px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 12px;">Best Months (Ideal) *</label>
            <div style="display: flex; flex-wrap: wrap; gap: 12px; padding: 16px; background: var(--bg-light); border-radius: 12px; border: 1px solid var(--border-color);">
                <?php foreach ($months_list as $num => $name): ?>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 14px;">
                        <input type="checkbox" name="best_months[]" value="<?= $num ?>"
                            <?= in_array($num, $edit_best) ? 'checked' : '' ?>>
                        <?= $name ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="margin-bottom: 24px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 12px;">Possible Months (Acceptable but not ideal)</label>
            <div style="display: flex; flex-wrap: wrap; gap: 12px; padding: 16px; background: var(--bg-light); border-radius: 12px; border: 1px solid var(--border-color);">
                <?php foreach ($months_list as $num => $name): ?>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 14px;">
                        <input type="checkbox" name="possible_months[]" value="<?= $num ?>"
                            <?= in_array($num, $edit_poss) ? 'checked' : '' ?>>
                        <?= $name ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="display:flex; gap:12px;">
            <button type="submit" style="height: 50px; padding: 0 32px; background: var(--primary-color); color: #fff; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer;">
                <?= $edit_crop ? 'Update Planting Window' : 'Save Planting Window' ?>
            </button>
            <?php if ($edit_crop): ?>
                <a href="manage_calendar.php" style="height: 50px; padding: 0 24px; background: #fff; border: 1.5px solid #ccc; color: #555; border-radius: 12px; font-size: 15px; font-weight: 600; text-decoration:none; display:flex; align-items:center;">
                    Cancel
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Calendar Table Card -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); overflow-x: auto;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">Configured Windows</h3>

    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 2px solid var(--border-color);">
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Crop</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Best Months</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Possible Months</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Planting Notes</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($calendar_entries as $entry): ?>
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 20px 8px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; background: #f0f0f0; border-radius: 6px; overflow: hidden; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <img src="<?= crop_img_path($entry['crop_name'], $entry['crop_image'] ?? null) ?>"
                                 alt="<?= htmlspecialchars($entry['crop_name']) ?>"
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <span style="display: none; font-size: 14px;">🌱</span>
                        </div>
                        <span style="font-weight: 700; color: var(--primary-color);"><?= htmlspecialchars($entry['crop_name']) ?></span>
                    </div>
                </td>
                <td style="padding: 20px 8px;">
                    <span style="display: inline-block; padding: 4px 12px; background: #e8f5e9; color: #2e7d32; border-radius: 8px; font-size: 12px; font-weight: 700;">
                        <?= format_months($entry['best_months'], $months_list) ?>
                    </span>
                </td>
                <td style="padding: 20px 8px;">
                    <span style="display: inline-block; padding: 4px 12px; background: #fff3e0; color: #e65100; border-radius: 8px; font-size: 12px; font-weight: 700;">
                        <?= format_months($entry['possible_months'], $months_list) ?>
                    </span>
                </td>
                <td style="padding: 20px 8px; font-size: 13px; color: var(--text-muted); max-width: 250px;">
                    <?= htmlspecialchars($entry['planting_notes'] ?? '—') ?>
                </td>
                <td style="padding: 20px 8px; text-align: center;">
                    <!-- Edit uses crop_id as the key -->
                    <a href="?edit_id=<?= $entry['crop_id'] ?>"
                       style="display:inline-block; margin-right:6px; padding: 6px 12px; background: #e8f5e9; border: 1.5px solid #c8e6c9; color: #2e7d32; border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration:none;">
                        Edit
                    </a>
                    <form method="POST" action="" style="display:inline" onsubmit="return confirm('Remove all planting months for this crop?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="crop_id" value="<?= $entry['crop_id'] ?>">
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