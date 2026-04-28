<?php
// admin/manage_prices.php
session_start();
$page_title = 'Market Prices';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit;
}

require_once '../includes/header.php';

$success = '';
$error   = '';

// --- Handle Import ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    require_once '../includes/excel_helper.php';
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $result = parseExcelFile($_FILES['excel_file']['tmp_name']);
        if ($result['success']) {
            $importedCount = 0;
            $skippedCount = 0;
            $notFoundCrops = [];
            
            // Map to track existing prices to avoid duplicates within same dataset or against DB
            $existingPriceMap = [];
            $ep_res = mysqli_query($conn, "SELECT crop_id, price_per_kg FROM prices");
            while ($ep_row = mysqli_fetch_assoc($ep_res)) {
                $existingPriceMap[$ep_row['crop_id'] . '_' . floatval($ep_row['price_per_kg'])] = true;
            }

            $cropMap = [];
            $c_res = mysqli_query($conn, "SELECT crop_id, LOWER(crop_name) as cname FROM crops");
            while ($c_row = mysqli_fetch_assoc($c_res)) {
                $cropMap[$c_row['cname']] = $c_row['crop_id'];
            }
            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn, "INSERT INTO prices (crop_id, price_per_kg) VALUES (?, ?)");
                foreach ($result['data'] as $row) {
                    $cropName = trim(strtolower($row[0] ?? ''));
                    $price = isset($row[1]) ? floatval($row[1]) : 0;
                    if ($cropName && $price > 0) {
                        if (isset($cropMap[$cropName])) {
                            $cId = $cropMap[$cropName];
                            if (isset($existingPriceMap[$cId . '_' . floatval($price)])) {
                                $skippedCount++;
                                continue;
                            }
                            
                            mysqli_stmt_bind_param($stmt, 'id', $cId, $price);
                            mysqli_stmt_execute($stmt);
                            $importedCount++;
                            // Add to local map to avoid duplicates in the same file
                            $existingPriceMap[$cId . '_' . floatval($price)] = true;
                        } else {
                            $notFoundCrops[] = $row[0];
                        }
                    }
                }
                mysqli_stmt_close($stmt);
                mysqli_commit($conn);
                $success = "Successfully imported $importedCount prices.";
                if ($skippedCount > 0) {
                    $success .= " Skipped $skippedCount duplicate price entries.";
                }
                if (!empty($notFoundCrops)) {
                    $error = "The following crops were not found and were skipped: " . implode(', ', array_unique($notFoundCrops));
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Failed to import prices: " . $e->getMessage();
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
    $crop_id = intval($_POST['crop_id']);
    $price   = floatval($_POST['price_per_kg']);
    if ($crop_id && $price > 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO prices (crop_id, price_per_kg) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, 'id', $crop_id, $price);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Price entry added successfully.';
        } else {
            $error = 'Failed to add price. Please try again.';
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = 'Crop and a valid price are required.';
    }
}

// --- Handle Edit --- ✅ NEW
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $edit_id = intval($_POST['price_id']);
    $crop_id = intval($_POST['crop_id']);
    $price   = floatval($_POST['price_per_kg']);
    if ($edit_id && $crop_id && $price > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE prices SET crop_id=?, price_per_kg=? WHERE price_id=?");
        mysqli_stmt_bind_param($stmt, 'idi', $crop_id, $price, $edit_id);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Price updated successfully.';
        } else {
            $error = 'Failed to update price.';
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = 'Crop and a valid price are required.';
    }
}

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['price_id']);
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM prices WHERE price_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = 'Price entry deleted.';
    }
}

// --- Prefill for Edit --- ✅ NEW
$edit_price = null;
if (isset($_GET['edit_id'])) {
    $eid = intval($_GET['edit_id']);
    $e_res = mysqli_query($conn, "SELECT * FROM prices WHERE price_id = $eid");
    if ($e_res) $edit_price = mysqli_fetch_assoc($e_res);
}

// --- Fetch crops for dropdown ---
$crops_result = mysqli_query($conn, "SELECT crop_id, crop_name FROM crops ORDER BY crop_name ASC");
$crops = [];
while ($row = mysqli_fetch_assoc($crops_result)) {
    $crops[] = $row;
}

// --- Fetch all prices ---
$prices_result = mysqli_query($conn,
    "SELECT cp.price_id, c.crop_name, c.image as crop_image, cp.crop_id, cp.price_per_kg, cp.updated_at
     FROM prices cp
     JOIN crops c ON cp.crop_id = c.crop_id
     ORDER BY cp.updated_at DESC"
);
$prices = [];
while ($row = mysqli_fetch_assoc($prices_result)) {
    $prices[] = $row;
}
?>

<div class="page-title-box" style="margin-bottom: 28px;">
    <h1 style="font-size: 28px; font-weight: 700; color: var(--primary-color);">Market Prices</h1>
    <p style="color: var(--text-muted); font-size: 14px;">Monitor and update crop prices in the market.</p>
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
        <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 8px; font-weight: 700;">Import Prices</h3>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Upload an Excel file (.xlsx) with columns: <strong>Crop Name, Price per kg</strong>.</p>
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

<!-- Add / Edit Price Card -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">
        <?= $edit_price ? '✏️ Edit Price Entry' : 'New Price Entry' ?>
    </h3>

    <?php if ($edit_price): ?>
        <div style="padding: 10px 16px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #5d4037;">
            ✏️ You are editing a price entry —
            <a href="manage_prices.php" style="color: #c62828; font-weight: 600;">Cancel Edit</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="action" value="<?= $edit_price ? 'edit' : 'add' ?>">
        <?php if ($edit_price): ?>
            <input type="hidden" name="price_id" value="<?= $edit_price['price_id'] ?>">
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px;">
            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Select Crop</label>
                <select name="crop_id" required
                        style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; appearance: none; background: #fff;">
                    <option value="">— Select Crop —</option>
                    <?php foreach ($crops as $crop): ?>
                        <option value="<?= $crop['crop_id'] ?>"
                            <?= ($edit_price['crop_id'] ?? '') == $crop['crop_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($crop['crop_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px;">Price per kg (₱)</label>
                <input type="number" name="price_per_kg" step="0.01" min="0.01" placeholder="e.g. 35.00" required
                       value="<?= htmlspecialchars($edit_price['price_per_kg'] ?? '') ?>"
                       style="width: 100%; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
            </div>

            <div style="display: flex; align-items: flex-end; gap: 12px;">
                <button type="submit" style="height: 48px; flex:1; background: var(--primary-color); color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;">
                    <?= $edit_price ? 'Update Entry' : 'Save Entry' ?>
                </button>
                <?php if ($edit_price): ?>
                    <a href="manage_prices.php" style="height: 48px; padding: 0 16px; background: #fff; border: 1.5px solid #ccc; color: #555; border-radius: 10px; font-size: 14px; font-weight: 600; text-decoration:none; display:flex; align-items:center;">
                        Cancel
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<!-- Prices Table Card -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); overflow-x: auto;">
    <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 24px; font-weight: 700;">Price History</h3>

    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 2px solid var(--border-color);">
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Crop</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Price / Kg</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">Last Updated</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($prices as $p): ?>
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 20px 8px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; background: #f0f0f0; border-radius: 6px; overflow: hidden; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <img src="<?= crop_img_path($p['crop_name'], $p['crop_image'] ?? null) ?>" 
                                 alt="<?= htmlspecialchars($p['crop_name']) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <span style="display: none; font-size: 14px;">🌱</span>
                        </div>
                        <span style="display: inline-block; padding: 4px 12px; background: rgba(93, 184, 90, 0.1); color: var(--accent-color); border-radius: 8px; font-size: 14px; font-weight: 600;">
                            <?= htmlspecialchars($p['crop_name']) ?>
                        </span>
                    </div>
                </td>
                <td style="padding: 20px 8px; font-size: 18px; font-weight: 700; color: var(--primary-color);">
                    ₱<?= number_format($p['price_per_kg'], 2) ?>
                </td>
                <td style="padding: 20px 8px; font-size: 14px; color: var(--text-muted);">
                    <?= date('M d, Y', strtotime($p['updated_at'])) ?>
                </td>
                <td style="padding: 20px 8px; text-align: center;">
                    <!-- Edit Button ✅ NEW -->
                    <a href="?edit_id=<?= $p['price_id'] ?>"
                       style="display:inline-block; margin-right:6px; padding: 6px 12px; background: #e8f5e9; border: 1.5px solid #c8e6c9; color: #2e7d32; border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration:none;">
                        Edit
                    </a>
                    <!-- Delete Button -->
                    <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete this price entry?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="price_id" value="<?= $p['price_id'] ?>">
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