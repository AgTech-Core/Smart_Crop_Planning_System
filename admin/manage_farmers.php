<?php
// admin/manage_farmers.php
session_start();
require_once '../includes/db.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
// fix this later
// --- Optional: Search/filter ---
$search = trim($_GET['search'] ?? '');

// --- Fetch farmers with their profiles ---
// LEFT JOIN so farmers without a profile still show up
$sql = "
    SELECT
        u.user_id,
        u.username,
        u.email,
        u.created_at,
        fp.farm_name,
        fp.farm_location,
        fp.farm_size_hectares,
        fp.farming_experience_years,
        fp.primary_crops,
        fp.soil_type,
        fp.water_source,
        fp.profile_complete
    FROM users u
    LEFT JOIN farmer_profile fp ON u.user_id = fp.user_id
    WHERE u.role = 'farmer'
";

if ($search) {
    $safe = $conn->real_escape_string($search);
    $sql .= " AND (u.username LIKE '%$safe%' OR u.email LIKE '%$safe%' OR fp.farm_location LIKE '%$safe%')";
}
$sql .= " ORDER BY u.created_at DESC";

$result  = $conn->query($sql);
$farmers = [];
while ($row = $result->fetch_assoc()) {
    $farmers[] = $row;
}
$total = count($farmers);

// --- Stats ---
$with_profile = array_filter($farmers, fn($f) => !empty($f['farm_name']));
$no_profile   = $total - count($with_profile);
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Farmers — SmartCrop Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg:        #0f1a0e;
    --surface:   #162014;
    --border:    #2a3d27;
    --accent:    #5db85a;
    --accent2:   #a8e063;
    --text:      #e8f0e6;
    --muted:     #7a9175;
    --danger:    #e05a5a;
    --warning:   #e0b85a;
    --radius:    10px;
    --font-head: 'DM Serif Display', serif;
    --font-body: 'DM Sans', sans-serif;
  }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: var(--bg); color: var(--text); font-family: var(--font-body); min-height: 100vh; }
  .layout { display: flex; min-height: 100vh; }
  .sidebar { width: 220px; min-height: 100vh; background: var(--surface); border-right: 1px solid var(--border); padding: 28px 0; flex-shrink: 0; display: flex; flex-direction: column; gap: 4px; }
  .sidebar-logo { font-family: var(--font-head); font-size: 1.3rem; color: var(--accent2); padding: 0 24px 24px; border-bottom: 1px solid var(--border); margin-bottom: 12px; }
  .sidebar-logo span { display: block; font-family: var(--font-body); font-size: .7rem; color: var(--muted); margin-top: 2px; letter-spacing: 1.5px; text-transform: uppercase; }
  .nav-link { display: flex; align-items: center; gap: 10px; padding: 10px 24px; color: var(--muted); text-decoration: none; font-size: .875rem; font-weight: 500; border-left: 3px solid transparent; transition: all .2s; }
  .nav-link:hover { color: var(--text); background: rgba(93,184,90,.06); }
  .nav-link.active { color: var(--accent2); border-left-color: var(--accent); background: rgba(93,184,90,.1); }
  .main { flex: 1; padding: 36px 40px; overflow-y: auto; }
  .page-title { font-family: var(--font-head); font-size: 2rem; color: var(--text); line-height: 1; margin-bottom: 28px; }
  .page-title span { display: block; font-family: var(--font-body); font-size: .75rem; color: var(--muted); letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 6px; }

  /* Stats Row */
  .stats-row { display: flex; gap: 16px; margin-bottom: 28px; flex-wrap: wrap; }
  .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 22px; flex: 1; min-width: 140px; }
  .stat-num { font-family: var(--font-head); font-size: 2rem; color: var(--accent2); line-height: 1; }
  .stat-label { font-size: .75rem; color: var(--muted); margin-top: 4px; letter-spacing: .5px; }
  .stat-card.warn .stat-num { color: var(--warning); }

  /* Search bar */
  .search-bar { display: flex; gap: 10px; margin-bottom: 20px; }
  .search-bar input { flex: 1; background: var(--surface); border: 1px solid var(--border); color: var(--text); padding: 9px 14px; border-radius: 7px; font-family: var(--font-body); font-size: .875rem; outline: none; transition: border-color .2s; }
  .search-bar input:focus { border-color: var(--accent); }
  .btn { padding: 9px 18px; border-radius: 7px; font-family: var(--font-body); font-size: .875rem; font-weight: 600; cursor: pointer; border: none; transition: all .2s; }
  .btn-primary { background: var(--accent); color: #0f1a0e; }
  .btn-primary:hover { background: var(--accent2); }
  .btn-ghost { background: transparent; color: var(--muted); border: 1px solid var(--border); }
  .btn-ghost:hover { color: var(--text); border-color: var(--muted); }

  /* Card & Table */
  .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 28px; }
  .card-title { font-size: .75rem; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); margin-bottom: 18px; font-weight: 600; }
  .table-wrap { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  thead th { text-align: left; padding: 11px 14px; font-size: .72rem; letter-spacing: 1.2px; text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--border); font-weight: 600; white-space: nowrap; }
  tbody tr { border-bottom: 1px solid rgba(42,61,39,.5); transition: background .15s; }
  tbody tr:last-child { border-bottom: none; }
  tbody tr:hover { background: rgba(93,184,90,.04); }
  tbody td { padding: 12px 14px; color: var(--text); vertical-align: middle; }
  .avatar { width: 34px; height: 34px; border-radius: 50%; background: rgba(93,184,90,.15); border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 700; color: var(--accent2); text-transform: uppercase; flex-shrink: 0; }
  .farmer-cell { display: flex; align-items: center; gap: 10px; }
  .farmer-name { font-weight: 600; font-size: .875rem; }
  .farmer-email { font-size: .75rem; color: var(--muted); margin-top: 1px; }
  .badge { display: inline-block; padding: 3px 9px; border-radius: 20px; font-size: .72rem; font-weight: 600; }
  .badge-yes { background: rgba(93,184,90,.15); color: var(--accent2); border: 1px solid rgba(93,184,90,.2); }
  .badge-no  { background: rgba(224,184,90,.12); color: var(--warning); border: 1px solid rgba(224,184,90,.2); }
  .crops-cell { max-width: 160px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--muted); font-size: .82rem; }
  .empty-state { text-align: center; padding: 48px; color: var(--muted); font-size: .875rem; }
  .empty-state svg { opacity: .3; display: block; margin: 0 auto 12px; }

  /* Expand row */
  .expand-btn { background: transparent; border: 1px solid var(--border); color: var(--muted); border-radius: 5px; padding: 4px 10px; font-size: .75rem; cursor: pointer; font-family: var(--font-body); transition: all .15s; }
  .expand-btn:hover { border-color: var(--accent); color: var(--accent2); }
  .detail-row { display: none; }
  .detail-row.open { display: table-row; }
  .detail-inner { padding: 16px 14px 16px 58px; background: rgba(93,184,90,.03); border-top: 1px solid var(--border); }
  .detail-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; }
  .detail-item label { font-size: .72rem; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); display: block; margin-bottom: 3px; }
  .detail-item p { font-size: .875rem; color: var(--text); }
</style>
</head>
<body>
<div class="layout">

  <aside class="sidebar">
    <div class="sidebar-logo">SmartCrop<span>Admin Panel</span></div>
    <a class="nav-link" href="dashboard.php">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      Dashboard
    </a>
    <a class="nav-link" href="manage_prices.php">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
      Market Prices
    </a>
    <a class="nav-link" href="manage_crops.php">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 1 10 10c0 5.52-4.48 10-10 10S2 17.52 2 12"/><path d="M12 6v6l4 2"/></svg>
      Crop Data
    </a>
    <a class="nav-link active" href="manage_farmers.php">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Farmers
    </a>
    <a class="nav-link" href="../logout.php" style="margin-top:auto;">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Logout
    </a>
  </aside>

  <main class="main">
    <div class="page-title">
      <span>Admin / Farmers</span>
      Registered Farmers
    </div>

    <!-- Stats -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-num"><?= $total ?></div>
        <div class="stat-label">Total Farmers</div>
      </div>
      <div class="stat-card">
        <div class="stat-num"><?= count($with_profile) ?></div>
        <div class="stat-label">Profile Complete</div>
      </div>
      <div class="stat-card warn">
        <div class="stat-num"><?= $no_profile ?></div>
        <div class="stat-label">No Profile Yet</div>
      </div>
    </div>

    <!-- Search -->
    <form method="GET" action="" class="search-bar">
      <input type="text" name="search" placeholder="Search by name, email, or location…" value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if ($search): ?>
        <a href="manage_farmers.php" class="btn btn-ghost">Clear</a>
      <?php endif; ?>
    </form>

    <!-- Farmers Table -->
    <div class="card">
      <div class="card-title">
        Farmer List <?= $search ? '— Results for "' . htmlspecialchars($search) . '"' : '' ?>
        (<?= $total ?>)
      </div>
      <div class="table-wrap">
        <?php if (empty($farmers)): ?>
          <div class="empty-state">
            <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            No farmers found<?= $search ? ' matching your search.' : ' yet.' ?>
          </div>
        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Farmer</th>
              <th>Farm Name</th>
              <th>Location</th>
              <th>Farm Size</th>
              <th>Experience</th>
              <th>Primary Crops</th>
              <th>Profile</th>
              <th>Registered</th>
              <th>Details</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($farmers as $i => $f): ?>
            <?php $has_profile = !empty($f['farm_name']); ?>
            <tr>
              <td style="color:var(--muted)"><?= $i + 1 ?></td>
              <td>
                <div class="farmer-cell">
                  <div class="avatar"><?= strtoupper(substr($f['username'], 0, 1)) ?></div>
                  <div>
                    <div class="farmer-name"><?= htmlspecialchars($f['username']) ?></div>
                    <div class="farmer-email"><?= htmlspecialchars($f['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= $has_profile ? htmlspecialchars($f['farm_name']) : '<span style="color:var(--muted)">—</span>' ?></td>
              <td><?= $has_profile ? htmlspecialchars($f['farm_location']) : '<span style="color:var(--muted)">—</span>' ?></td>
              <td><?= $has_profile && $f['farm_size_hectares'] ? number_format($f['farm_size_hectares'], 2) . ' ha' : '<span style="color:var(--muted)">—</span>' ?></td>
              <td><?= $has_profile && $f['farming_experience_years'] ? $f['farming_experience_years'] . ' yrs' : '<span style="color:var(--muted)">—</span>' ?></td>
              <td class="crops-cell" title="<?= htmlspecialchars($f['primary_crops'] ?? '') ?>"><?= $has_profile ? htmlspecialchars($f['primary_crops'] ?? '—') : '<span style="color:var(--muted)">—</span>' ?></td>
              <td>
                <?php if ($has_profile): ?>
                  <span class="badge badge-yes">Complete</span>
                <?php else: ?>
                  <span class="badge badge-no">Pending</span>
                <?php endif; ?>
              </td>
              <td style="color:var(--muted);font-size:.8rem;white-space:nowrap">
                <?= date('M d, Y', strtotime($f['created_at'])) ?>
              </td>
              <td>
                <?php if ($has_profile): ?>
                  <button class="expand-btn" onclick="toggleDetail(<?= $f['user_id'] ?>)">View ▾</button>
                <?php else: ?>
                  <span style="color:var(--muted);font-size:.8rem">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php if ($has_profile): ?>
            <tr class="detail-row" id="detail-<?= $f['user_id'] ?>">
              <td colspan="10">
                <div class="detail-inner">
                  <div class="detail-grid">
                    <div class="detail-item">
                      <label>Farm Name</label>
                      <p><?= htmlspecialchars($f['farm_name']) ?></p>
                    </div>
                    <div class="detail-item">
                      <label>Location</label>
                      <p><?= htmlspecialchars($f['farm_location']) ?></p>
                    </div>
                    <div class="detail-item">
                      <label>Farm Size</label>
                      <p><?= number_format($f['farm_size_hectares'], 2) ?> hectares</p>
                    </div>
                    <div class="detail-item">
                      <label>Experience</label>
                      <p><?= $f['farming_experience_years'] ?> years</p>
                    </div>
                    <div class="detail-item">
                      <label>Water Source</label>
                      <p><?= htmlspecialchars($f['water_source'] ?? '—') ?></p>
                    </div>
                    <div class="detail-item">
                      <label>Soil Type</label>
                      <p><?= htmlspecialchars($f['soil_type'] ?? '—') ?></p>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1">
                      <label>Primary Crops</label>
                      <p><?= htmlspecialchars($f['primary_crops'] ?? '—') ?></p>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
            <?php endif; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

  </main>
</div>

<script>
function toggleDetail(userId) {
  const row = document.getElementById('detail-' + userId);
  if (!row) return;
  row.classList.toggle('open');
  // Update button label
  const btn = row.previousElementSibling.querySelector('.expand-btn');
  if (btn) btn.textContent = row.classList.contains('open') ? 'Close ▴' : 'View ▾';
}
</script>
</body>
</html>