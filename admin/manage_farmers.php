<?php
// admin/manage_farmers.php
session_start();
$page_title = 'Registered Farmers';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit;
}

require_once '../includes/header.php';

$success = '';
$error = '';

// ─────────────────────────────────────────────
// HANDLE: Import from Excel
// Columns: Name, Email, Location, Land Area (ha), Soil Type, Water Source, Experience (years)
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    require_once '../includes/excel_helper.php';
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $result = parseExcelFile($_FILES['excel_file']['tmp_name']);
        if ($result['success']) {
            $importedCount = 0;
            $skippedCount = 0;

            $default_pass = password_hash('farmer123', PASSWORD_DEFAULT);

            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO users (user_name, email, password, location, land_area_hectares, soil_type, water_source, farming_experience_years)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                foreach ($result['data'] as $row) {
                    $name = trim($row[0] ?? '');
                    $email = trim($row[1] ?? '');
                    $location = trim($row[2] ?? '');
                    $land = isset($row[3]) && $row[3] !== '' ? floatval($row[3]) : null;
                    $soil = trim($row[4] ?? '');
                    $water = trim($row[5] ?? '');
                    $exp = isset($row[6]) && $row[6] !== '' ? intval($row[6]) : null;

                    if ($name && $email) {
                        $safe_email = mysqli_real_escape_string($conn, $email);
                        $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$safe_email'");
                        if (mysqli_num_rows($check) == 0) {
                            mysqli_stmt_bind_param(
                                $stmt,
                                'ssssdssi',
                                $name,
                                $email,
                                $default_pass,
                                $location,
                                $land,
                                $soil,
                                $water,
                                $exp
                            );
                            mysqli_stmt_execute($stmt);
                            $importedCount++;
                        } else {
                            $skippedCount++;
                        }
                    }
                }
                mysqli_stmt_close($stmt);
                mysqli_commit($conn);
                $success = "Successfully imported $importedCount farmer(s). (Default password: 'farmer123')";
                if ($skippedCount > 0)
                    $success .= " Skipped $skippedCount duplicate email(s).";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Failed to import farmers: " . $e->getMessage();
            }
        } else {
            $error = $result['error'];
        }
    } else {
        $error = "Please upload a valid Excel file.";
    }
}

// ─────────────────────────────────────────────
// Fetch farmers — all profile fields are in `users`
// ─────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        user_id,
        user_name,
        email,
        created_at,
        location,
        land_area_hectares,
        soil_type,
        water_source,
        current_crops,
        past_crops,
        failed_crops,
        budget_range,
        farming_experience_years,
        priority,
        profile_updated_at
    FROM users
    WHERE 1=1
";

if ($search) {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (email LIKE '%$safe%' OR location LIKE '%$safe%' OR user_name LIKE '%$safe%')";
}

$sql .= " ORDER BY created_at DESC";

$result = mysqli_query($conn, $sql);
if (!$result)
    die("SQL Error: " . mysqli_error($conn));

$farmers = [];
while ($row = mysqli_fetch_assoc($result))
    $farmers[] = $row;

$total = count($farmers);
// A profile is "complete" when the farmer has filled in the key fields
$with_profile = array_filter(
    $farmers,
    fn($f) =>
    !empty($f['location']) && !empty($f['soil_type']) && !empty($f['water_source'])
);
$no_profile = $total - count($with_profile);
?>

<div class="page-title-box" style="margin-bottom: 28px;">
    <h1 style="font-size: 28px; font-weight: 700; color: var(--primary-color);">Registered Farmers</h1>
    <p style="color: var(--text-muted); font-size: 14px;">Oversee and manage farmer profiles and their farming status.
    </p>
</div>

<?php if ($success): ?>
    <div
        style="padding: 16px; background: #eaf4ea; color: #1a6e18; border-radius: 12px; margin-bottom: 24px; border: 1px solid #c8e6c9; font-weight: 600;">
        ✓ <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div
        style="padding: 16px; background: #fdecea; color: #c62828; border-radius: 12px; margin-bottom: 24px; border: 1px solid #f5c6cb; font-weight: 600;">
        ⚠️ <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Import Card -->
<div class="card shadow-md bg-white card"
    style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
    <div>
        <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 8px; font-weight: 700;">Import Farmers
        </h3>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Upload an Excel file (.xlsx) with columns:
            <strong>Name, Email, Location, Land Area (ha), Soil Type, Water Source, Experience (years)</strong>.</p>
    </div>
    <form method="POST" action="" enctype="multipart/form-data" style="display: flex; gap: 12px; align-items: center;">
        <input type="hidden" name="action" value="import">
        <input type="file" name="excel_file" accept=".xlsx, .xls" required
            style="font-size: 14px; padding: 10px; border: 1.5px dashed var(--border-color); border-radius: 8px; cursor: pointer;">
        <button type="submit"
            style="height: 44px; padding: 0 24px; background: #2e7d32; color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; transition: background 0.2s;">
            Upload Data
        </button>
    </form>
</div>

<!-- Quick Stats -->
<div
    style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px; margin-bottom: 32px;">
    <div class="card shadow-md bg-white card"
        style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); text-align: center;">
        <p
            style="font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">
            Total Farmers</p>
        <h2 style="font-size: 32px; font-weight: 700; color: var(--primary-color);"><?= $total ?></h2>
    </div>
    <div class="card shadow-md bg-white card"
        style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); text-align: center;">
        <p
            style="font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">
            Profiles Complete</p>
        <h2 style="font-size: 32px; font-weight: 700; color: var(--accent-color);"><?= count($with_profile) ?></h2>
    </div>
    <div class="card shadow-md bg-white card"
        style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); text-align: center;">
        <p
            style="font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">
            Pending Profiles</p>
        <h2 style="font-size: 32px; font-weight: 700; color: #c62828;"><?= $no_profile ?></h2>
    </div>
</div>

<!-- Search -->
<div class="card shadow-md bg-white card"
    style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); margin-bottom: 32px; display: flex; gap: 16px; align-items: center;">
    <form method="GET" action="" style="flex: 1; display: flex; gap: 12px;">
        <input type="text" name="search" placeholder="Search by name, email or location…"
            value="<?= htmlspecialchars($search) ?>"
            style="flex: 1; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
        <button type="submit"
            style="padding: 0 24px; background: var(--primary-color); color: #fff; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">Search</button>
        <?php if ($search): ?>
            <a href="manage_farmers.php"
                style="display: flex; align-items: center; padding: 0 16px; color: var(--text-muted); text-decoration: none; font-size: 14px; font-weight: 600;">Clear
                Filters</a>
        <?php endif; ?>
    </form>
</div>

<!-- Farmers List -->
<div class="card shadow-md bg-white card"
    style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 2px solid var(--border-color);">
                <th
                    style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">
                    Farmer</th>
                <th
                    style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">
                    Location</th>
                <th
                    style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">
                    Land Area</th>
                <th
                    style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">
                    Profile</th>
                <th
                    style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase;">
                    Registered</th>
                <th
                    style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; font-size: 13px; text-transform: uppercase; text-align: center;">
                    Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($farmers as $f):
                $has_profile = !empty($f['location']) && !empty($f['soil_type']) && !empty($f['water_source']);
                ?>
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 20px 8px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div
                                style="width: 36px; height: 36px; background: rgba(93, 184, 90, 0.1); color: var(--accent-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                <?= strtoupper(substr($f['user_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-weight: 600; color: var(--primary-color);">
                                    <?= htmlspecialchars($f['user_name']) ?></div>
                                <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($f['email']) ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 20px 8px; font-size: 14px;">
                        <?= $has_profile ? htmlspecialchars($f['location']) : '<span style="color: #999;">Not Set</span>' ?>
                    </td>
                    <td style="padding: 20px 8px; font-size: 14px;">
                        <?= ($has_profile && $f['land_area_hectares']) ? number_format($f['land_area_hectares'], 1) . ' ha' : '<span style="color: #999;">—</span>' ?>
                    </td>
                    <td style="padding: 20px 8px;">
                        <span
                            style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; background: <?= $has_profile ? '#e8f5e9' : '#fff3e0' ?>; color: <?= $has_profile ? '#1b5e20' : '#e65100' ?>;">
                            <?= $has_profile ? 'COMPLETE' : 'PENDING' ?>
                        </span>
                    </td>
                    <td style="padding: 20px 8px; font-size: 13px; color: var(--text-muted);">
                        <?= date('M d, Y', strtotime($f['created_at'])) ?>
                    </td>
                    <td style="padding: 20px 8px; text-align: center;">
                        <button onclick="toggleDetail(<?= $f['user_id'] ?>)"
                            style="padding: 6px 14px; background: #fff; border: 1.5px solid var(--border-color); border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s;">
                            View Profile
                        </button>
                    </td>
                </tr>
                <!-- Detail Row -->
                <tr id="detail-<?= $f['user_id'] ?>" style="display: none; background: #fafafa;">
                    <td colspan="6" style="padding: 24px; border-bottom: 1px solid var(--border-color);">
                        <?php if ($has_profile): ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px;">
                                <div>
                                    <h4
                                        style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">
                                        Soil Type</h4>
                                    <p style="font-size: 14px; font-weight: 600;">
                                        <?= htmlspecialchars($f['soil_type'] ?? '—') ?></p>
                                </div>
                                <div>
                                    <h4
                                        style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">
                                        Water Source</h4>
                                    <p style="font-size: 14px; font-weight: 600;">
                                        <?= htmlspecialchars($f['water_source'] ?? '—') ?></p>
                                </div>
                                <div>
                                    <h4
                                        style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">
                                        Experience</h4>
                                    <p style="font-size: 14px; font-weight: 600;"><?= $f['farming_experience_years'] ?? '0' ?>
                                        years</p>
                                </div>
                                <div>
                                    <h4
                                        style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">
                                        Budget Range</h4>
                                    <p style="font-size: 14px; font-weight: 600;">
                                        <?= htmlspecialchars(ucfirst($f['budget_range'] ?? '—')) ?></p>
                                </div>
                                <div>
                                    <h4
                                        style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">
                                        Priority</h4>
                                    <p style="font-size: 14px; font-weight: 600;">
                                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $f['priority'] ?? '—'))) ?></p>
                                </div>
                                <div style="grid-column: span 2;">
                                    <h4
                                        style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">
                                        Current Crops</h4>
                                    <p style="font-size: 14px; font-weight: 600;">
                                        <?= htmlspecialchars($f['current_crops'] ?? 'None listed') ?></p>
                                </div>
                                <div style="grid-column: span 2;">
                                    <h4
                                        style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">
                                        Past / Failed Crops</h4>
                                    <p style="font-size: 14px; font-weight: 600;">
                                        Past: <?= htmlspecialchars($f['past_crops'] ?? '—') ?> &nbsp;|&nbsp;
                                        Failed: <?= htmlspecialchars($f['failed_crops'] ?? '—') ?>
                                    </p>
                                </div>
                            </div>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-style: italic;">Farmer has not
                                completed their profile yet.</p>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
    function toggleDetail(userId) {
        const row = document.getElementById('detail-' + userId);
        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
</script>

<?php require_once '../includes/footer.php'; ?>