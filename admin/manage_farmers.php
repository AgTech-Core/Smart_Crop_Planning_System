<?php
// admin/manage_farmers.php
session_start();
$page_title = 'Registered Farmers';
$active_page = 'farmers';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit;
}

require_once '../includes/header.php';

// ─────────────────────────────────────────────
// Fetch farmers — all profile fields are in `users`
// ─────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');
$sql = "SELECT user_id, user_name, email, created_at, location,
               land_area_hectares, soil_type, water_source,
               current_crops, past_crops, failed_crops, budget_range,
               farming_experience_years, priority, profile_updated_at
        FROM users
        WHERE 1=1";

if ($search) {
    $sql .= " AND (email LIKE ? OR location LIKE ? OR user_name LIKE ?)";
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if ($search) {
    $param = "%" . $search . "%";
    $stmt->bind_param("sss", $param, $param, $param);
}
$stmt->execute();
$result = $stmt->get_result();

if (!$result)
    die("SQL Error: " . $conn->error);

$farmers = [];
while ($row = mysqli_fetch_assoc($result))
    $farmers[] = $row;

$total = count($farmers);
$with_profile = array_filter(
    $farmers,
    fn($f) => !empty($f['location']) && !empty($f['soil_type']) && !empty($f['water_source'])
);
$no_profile = $total - count($with_profile);
?>

<div class="page-title-box" style="margin-bottom: 28px;">
    <h1 style="font-size: 28px; font-weight: 700; color: var(--primary-color);">Registered Farmers</h1>
    <p style="color: var(--text-muted); font-size: 14px;">Oversee and manage farmer profiles and their farming status.</p>
</div>

<!-- Export Card (green button, no new tab) -->
<div class="card shadow-md bg-white card"
    style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
    <div>
        <h3 style="font-size: 20px; color: var(--primary-color); margin-bottom: 8px; font-weight: 700;">Export Farmers</h3>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Generate a printable PDF report of all registered farmers. Respects current search filter.</p>
    </div>
    <button type="button" id="exportPdfBtn"
        style="height: 44px; padding: 0 24px; background: #2e7d32; color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
        Export PDF
    </button>
</div>

<!-- Hidden iframe container (will be used for printing) -->
<iframe id="printFrame" style="display: none; width: 0; height: 0; border: none;"></iframe>

<script>
    document.getElementById('exportPdfBtn').addEventListener('click', function() {
        var search = <?= json_encode($search) ?>;
        var url = 'farmers_print.php' + (search ? '?search=' + encodeURIComponent(search) : '');
        var iframe = document.getElementById('printFrame');
        iframe.onload = function() {
            setTimeout(function() {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch(e) { console.error(e); }
                iframe.onload = null;
            }, 500);
        };
        iframe.src = url;
    });

    function printFarmer(userId) {
        var iframe = document.getElementById('printFrame');
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.id = 'printFrame';
            iframe.style.display = 'none';
            iframe.style.width = '0';
            iframe.style.height = '0';
            document.body.appendChild(iframe);
        }
        iframe.onload = function() {
            setTimeout(function() {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch(e) { console.error(e); }
                iframe.onload = null;
            }, 500);
        };
        iframe.src = 'farmer_print_individual.php?id=' + userId;
    }
</script>

<!-- Quick Stats -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px; margin-bottom: 32px;">
    <div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); text-align: center;">
        <p style="font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">Total Farmers</p>
        <h2 style="font-size: 32px; font-weight: 700; color: var(--primary-color);"><?= $total ?></h2>
    </div>
    <div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); text-align: center;">
        <p style="font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">Profiles Complete</p>
        <h2 style="font-size: 32px; font-weight: 700; color: var(--accent-color);"><?= count($with_profile) ?></h2>
    </div>
    <div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); text-align: center;">
        <p style="font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">Pending Profiles</p>
        <h2 style="font-size: 32px; font-weight: 700; color: #c62828;"><?= $no_profile ?></h2>
    </div>
</div>

<!-- Search (no export button here anymore) -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); margin-bottom: 32px;">
    <form method="GET" action="" style="flex: 1; display: flex; gap: 12px;">
        <input type="text" name="search" placeholder="Search by name, email or location…" value="<?= htmlspecialchars($search) ?>" style="flex: 1; height: 48px; padding: 0 16px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 14px;">
        <button type="submit" style="padding: 0 24px; background: var(--primary-color); color: #fff; border: none; border-radius: 10px; font-weight: 600;">Search</button>
        <?php if ($search): ?>
            <a href="manage_farmers.php" style="display: flex; align-items: center; padding: 0 16px; color: var(--text-muted); text-decoration: none;">Clear Filters</a>
        <?php endif; ?>
    </form>
</div>

<!-- Farmers List -->
<div class="card shadow-md bg-white card" style="border-radius: 16px; padding: 32px; border: 1px solid var(--border-color); overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 2px solid var(--border-color);">
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Farmer</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Location</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Land Area</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Profile</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Registered</th>
                <th style="padding: 16px 8px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($farmers as $f):
                $has_profile = !empty($f['location']) && !empty($f['soil_type']) && !empty($f['water_source']);
                ?>
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 20px 8px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 36px; height: 36px; background: rgba(93,184,90,0.1); color: var(--accent-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                <?= strtoupper(substr($f['user_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-weight: 600; color: var(--primary-color);"><?= htmlspecialchars($f['user_name']) ?></div>
                                <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($f['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 20px 8px;"><?= $has_profile ? htmlspecialchars($f['location']) : '<span style="color: #999;">Not Set</span>' ?></td>
                    <td style="padding: 20px 8px;"><?= ($has_profile && $f['land_area_hectares']) ? number_format($f['land_area_hectares'], 1) . ' ha' : '<span style="color: #999;">—</span>' ?></td>
                    <td style="padding: 20px 8px;">
                        <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; background: <?= $has_profile ? '#e8f5e9' : '#fff3e0' ?>; color: <?= $has_profile ? '#1b5e20' : '#e65100' ?>;">
                            <?= $has_profile ? 'COMPLETE' : 'PENDING' ?>
                        </span>
                    </td>
                    <td style="padding: 20px 8px;"><?= date('M d, Y', strtotime($f['created_at'])) ?></td>
                    <td style="padding: 20px 8px; text-align: center; display: flex; gap: 8px; justify-content: center;">
                        <button onclick="toggleDetail(<?= $f['user_id'] ?>)" class="view-profile-btn"
                            style="padding: 6px 14px; background: #fff; border: 1.5px solid var(--border-color); border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
                            View Profile
                        </button>
                        <button onclick="printFarmer(<?= $f['user_id'] ?>)" class="print-farmer-btn"
                            style="padding: 6px 14px; background: #1976d2; color: white; border: none; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
                             Print
                        </button>
                    </td>
                </tr>
                <tr id="detail-<?= $f['user_id'] ?>" style="display: none; background: #fafafa;">
                    <td colspan="6" style="padding: 24px; border-bottom: 1px solid var(--border-color);">
                        <?php if ($has_profile): ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px;">
                                <div><h4 style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Soil Type</h4><p><?= htmlspecialchars($f['soil_type'] ?? '—') ?></p></div>
                                <div><h4 style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Water Source</h4><p><?= htmlspecialchars($f['water_source'] ?? '—') ?></p></div>
                                <div><h4 style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Experience</h4><p><?= $f['farming_experience_years'] ?? '0' ?> years</p></div>
                                <div><h4 style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Budget Range</h4><p><?= htmlspecialchars(ucfirst($f['budget_range'] ?? '—')) ?></p></div>
                                <div><h4 style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Priority</h4><p><?= htmlspecialchars(ucwords(str_replace('_', ' ', $f['priority'] ?? '—'))) ?></p></div>
                                <div style="grid-column: span 2;"><h4 style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Current Crops</h4><p><?= htmlspecialchars($f['current_crops'] ?? 'None listed') ?></p></div>
                                <div style="grid-column: span 2;"><h4 style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Past / Failed Crops</h4><p>Past: <?= htmlspecialchars($f['past_crops'] ?? '—') ?> &nbsp;|&nbsp; Failed: <?= htmlspecialchars($f['failed_crops'] ?? '—') ?></p></div>
                            </div>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-style: italic;">Farmer has not completed their profile yet.</p>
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
        if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
</script>

<?php require_once '../includes/footer.php'; ?>