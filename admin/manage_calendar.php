<?php
// admin/manage_calendar.php
session_start();
$page_title = 'Planting Calendar';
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

// --- Handle Import ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    require_once '../includes/excel_helper.php';
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $result = parseExcelFile($_FILES['excel_file']['tmp_name']);
        if ($result['success']) {
            $importedCount = 0;
            $skippedCount = 0;
            $notFoundCrops = [];
            
            $existingCalendarCrops = [];
            $ex_res = mysqli_query($conn, "SELECT crop_id FROM calendar");
            while ($ex_row = mysqli_fetch_assoc($ex_res)) $existingCalendarCrops[] = $ex_row['crop_id'];

            $cropMap = [];
            $c_res = mysqli_query($conn, "SELECT crop_id, LOWER(crop_name) as cname FROM crops");
            while ($c_row = mysqli_fetch_assoc($c_res)) {
                $cropMap[$c_row['cname']] = $c_row['crop_id'];
            }
            mysqli_begin_transaction($conn);
            try {
                $stmt   = mysqli_prepare($conn, "INSERT INTO calendar (crop_id, notes) VALUES (?, ?)");
                $stmt_m = mysqli_prepare($conn, "INSERT INTO calendar_months (calendar_id, month_at, month_type) VALUES (?, ?, ?)");
                $type_best = 'best';
                foreach ($result['data'] as $row) {
                    $cropName   = trim(strtolower($row[0] ?? ''));
                    $startMonth = isset($row[1]) ? intval($row[1]) : 0;
                    $endMonth   = isset($row[2]) ? intval($row[2]) : 0;
                    $notes      = trim($row[3] ?? '');
                    if ($cropName && $startMonth >= 1 && $startMonth <= 12 && $endMonth >= 1 && $endMonth <= 12) {
                        if (isset($cropMap[$cropName])) {
                            $cId = $cropMap[$cropName];
                            if (in_array($cId, $existingCalendarCrops)) {
                                $skippedCount++;
                                continue;
                            }
                            
                            mysqli_stmt_bind_param($stmt, 'is', $cId, $notes);
                            mysqli_stmt_execute($stmt);
                            $calendar_id = mysqli_insert_id($conn);
                            
                            // Add to local list to avoid duplicates in same file
                            $existingCalendarCrops[] = $cId;
                            $start = min($startMonth, $endMonth);
                            $end   = max($startMonth, $endMonth);
                            for ($m = $start; $m <= $end; $m++) {
                                mysqli_stmt_bind_param($stmt_m, 'iis', $calendar_id, $m, $type_best);
                                mysqli_stmt_execute($stmt_m);
                            }
                            $importedCount++;
                        } else {
                            $notFoundCrops[] = $row[0];
                        }
                    }
                }
                mysqli_stmt_close($stmt);
                mysqli_stmt_close($stmt_m);
                mysqli_commit($conn);
                $success = "Successfully imported $importedCount planting windows.";
                if ($skippedCount > 0) {
                    $success .= " Skipped $skippedCount crops that already have planting windows.";
                }
                if (!empty($notFoundCrops)) {
                    $error = "The following crops were not found and were skipped: " . implode(', ', array_unique($notFoundCrops));
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Failed to import calendar data: " . $e->getMessage();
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
    $crop_id        = intval($_POST['crop_id']);
    $best_months    = isset($_POST['best_months'])     ? $_POST['best_months']     : [];
    $possible_months = isset($_POST['possible_months']) ? $_POST['possible_months'] : [];
    $notes          = trim($_POST['notes']);

    if ($crop_id && !empty($best_months)) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO calendar (crop_id, notes) VALUES (?, ?)");
            $stmt->bind_param('is', $crop_id, $notes);
            $stmt->execute();
            $calendar_id = $conn->insert_id;
            $stmt->close();

            $stmt_m    = $conn->prepare("INSERT INTO calendar_months (calendar_id, month_at, month_type) VALUES (?, ?, ?)");
            $type_best = 'best';
            foreach ($best_months as $m) {
                $stmt_m->bind_param('iis', $calendar_id, $m, $type_best);
                $stmt_m->execute();
            }
            $type_possible = 'possible';
            foreach ($possible_months as $m) {
                $stmt_m->bind_param('iis', $calendar_id, $m, $type_possible);
                $stmt_m->execute();
            }
            $stmt_m->close();
            $conn->commit();
            $success = 'Planting window added successfully.';
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to add planting window: ' . $e->getMessage();
        }
    } else {
        $error = 'Crop and best months are required.';
    }
}

// --- Handle Edit --- ✅ NEW
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $edit_id         = intval($_POST['calendar_id']);
    $best_months     = isset($_POST['best_months'])     ? $_POST['best_months']     : [];
    $possible_months = isset($_POST['possible_months']) ? $_POST['possible_months'] : [];
    $notes           = trim($_POST['notes']);

    if ($edit_id && !empty($best_months)) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE calendar SET notes=? WHERE calendar_id=?");
            $stmt->bind_param('si', $notes, $edit_id);
            $stmt->execute();
            $stmt->close();

            $conn->query("DELETE FROM calendar_months WHERE calendar_id = $edit_id");

            $stmt_m    = $conn->prepare("INSERT INTO calendar_months (calendar_id, month_at, month_type) VALUES (?, ?, ?)");
            $type_best = 'best';
            foreach ($best_months as $m) {
                $stmt_m->bind_param('iis', $edit_id, $m, $type_best);
                $stmt_m->execute();
            }
            $type_possible = 'possible';
            foreach ($possible_months as $m) {
                $stmt_m->bind_param('iis', $edit_id, $m, $type_possible);
                $stmt_m->execute();
            }
            $stmt_m->close();
            $conn->commit();
            $success = 'Planting window updated successfully.';
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to update: ' . $e->getMessage();
        }
    } else {
        $error = 'Crop and best months are required.';
    }
}

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id_to_delete = intval($_POST['calendar_id']);
    if ($id_to_delete) {
        $stmt = $conn->prepare("DELETE FROM calendar WHERE calendar_id = ?");
        $stmt->bind_param('i', $id_to_delete);
        if ($stmt->execute()) {
            $success = 'Planting data removed.';
        } else {
            $error = 'Failed to delete entry.';
        }
        $stmt->close();
    }
}

// --- Prefill for Edit --- ✅ NEW
$edit_cal  = null;
$edit_best = [];
$edit_poss = [];
if (isset($_GET['edit_id'])) {
    $eid   = intval($_GET['edit_id']);
    $e_res = $conn->query("SELECT * FROM calendar WHERE calendar_id = $eid");
    if ($e_res) $edit_cal = $e_res->fetch_assoc();

    $m_res = $conn->query("SELECT month_at, month_type FROM calendar_months WHERE calendar_id = $eid");
    while ($m_row = $m_res->fetch_assoc()) {
        if ($m_row['month_type'] === 'best') $edit_best[] = $m_row['month_at'];
        else $edit_poss[] = $m_row['month_at'];
    }
}

// --- Fetch all calendar entries ---
$query = "SELECT cal.*, cr.crop_name, cr.image as crop_image,
          (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = cal.calendar_id AND month_type = 'best') as best_months,
          (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = cal.calendar_id AND month_type = 'possible') as possible_months
          FROM calendar cal
          JOIN crops cr ON cal.crop_id = cr.crop_id
          ORDER BY cr.crop_name ASC";
$calendar_result  = $conn->query($query);
$calendar_entries = [];
if ($calendar_result) {
    while ($row = $calendar_result->fetch_assoc()) {
        $calendar_entries[] = $row;
    }
}

function format_months($csv, $list) {
    if (empty($csv)) return '—';
    $nums  = explode(',', $csv);
    sort($nums);
    $names = [];
    foreach ($nums as $n) {
        if (isset($list[$n])) $names[] = $list[$n];
    }
    return implode(', ', $names);
}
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
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Upload an Excel file (.xlsx) with columns: <strong>Crop Name, Start Month (1-12), End Month (1-12), Notes</strong>.</p>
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
        <?= $edit_cal ? '✏️ Edit Planting Window' : 'Add New Window' ?>
    </h3>

    <?php if ($edit_cal): ?>
        <div style="padding: 10px 16px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #5d4037;">
            ✏️ You are editing a planting window —
            <a href="manage_calendar.php" style="color: #c62828; font-weight: 600;">Cancel Edit</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="action" value="<?= $edit_cal ? 'edit' : 'add' ?>">
        <?php if ($edit_cal): ?>
            <input type="hidden" name="calendar_id" value="<?= $edit_cal['calendar_id'] ?>">
        <?php endif; ?>

        <?php if (!$edit_cal): ?>
        <div style="margin-bottom: 24px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Select Crop *</label>
            <select name="crop_id" required
                    style="width: 100%; max-width: 400px; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; appearance: none; background: #fff;">
                <option value="">-- Select Crop --</option>
                <?php
                $cr = $conn->query('SELECT crop_id, crop_name FROM crops ORDER BY crop_name');
                while ($c = $cr->fetch_assoc()): ?>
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

        <div style="margin-bottom: 24px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Special Instructions / Notes</label>
            <textarea name="notes" rows="3" placeholder="e.g. Requires heavy irrigation if planted in May..."
                      style="width: 100%; padding: 12px 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; resize: vertical;"><?= htmlspecialchars($edit_cal['notes'] ?? '') ?></textarea>
        </div>

        <div style="display:flex; gap:12px;">
            <button type="submit" style="height: 50px; padding: 0 32px; background: var(--primary-color); color: #fff; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer;">
                <?= $edit_cal ? 'Update Planting Window' : 'Save Planting Window' ?>
            </button>
            <?php if ($edit_cal): ?>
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
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Notes</th>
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
                    <?= htmlspecialchars($entry['notes'] ?? '—') ?>
                </td>
                <td style="padding: 20px 8px; text-align: center;">
                    <!-- Edit Button ✅ NEW -->
                    <a href="?edit_id=<?= $entry['calendar_id'] ?>"
                       style="display:inline-block; margin-right:6px; padding: 6px 12px; background: #e8f5e9; border: 1.5px solid #c8e6c9; color: #2e7d32; border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration:none;">
                        Edit
                    </a>
                    <!-- Delete Button -->
                    <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete this record?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="calendar_id" value="<?= $entry['calendar_id'] ?>">
                        <button type="submit" style="padding: 6px 12px; background: #fff; border: 1.5px solid #ffcdd2; color: #c62828; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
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