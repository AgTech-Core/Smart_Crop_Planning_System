<?php
// admin/manage_crops.php
session_start();
require_once '../includes/db.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$success = '';
$error   = '';

// --- Handle Add ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name        = trim($_POST['crop_name']);
    $type        = trim($_POST['crop_type']);
    $season      = trim($_POST['growing_season']);
    $duration    = intval($_POST['growth_duration_days']);
    $water       = trim($_POST['water_requirement']);
    $soil        = trim($_POST['soil_type']);
    $description = trim($_POST['description']);

    if ($name && $type && $season && $duration > 0) {
        $stmt = $conn->prepare(
            "INSERT INTO crops (crop_name, crop_type, growing_season, growth_duration_days, water_requirement, soil_type, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sssisss', $name, $type, $season, $duration, $water, $soil, $description);
        if ($stmt->execute()) {
            $success = 'Crop "' . htmlspecialchars($name) . '" added successfully.';
        } else {
            $error = 'Failed to add crop. It may already exist.';
        }
        $stmt->close();
    } else {
        $error = 'Crop name, type, season, and duration are required.';
    }
}

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['crop_id']);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM crops WHERE crop_id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $success = 'Crop deleted.';
    }
}

// --- Fetch all crops ---
$crops_result = $conn->query(
    "SELECT crop_id, crop_name, crop_type, growing_season, growth_duration_days, water_requirement, soil_type, description
     FROM crops ORDER BY crop_name ASC"
);
$crops = [];
while ($row = $crops_result->fetch_assoc()) {
    $crops[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Crops — SmartCrop Admin</title>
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
    --radius:    10px;
    --font-head: 'DM Serif Display', serif;
    --font-body: 'DM Sans', sans-serif;
  }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: var(--bg); color: var(--text); font-family: var(--font-body); min-height: 100vh; }
  .layout { display: flex; min-height: 100vh; }
  .sidebar {
    width: 220px; min-height: 100vh; background: var(--surface);
    border-right: 1px solid var(--border); padding: 28px 0; flex-shrink: 0;
    display: flex; flex-direction: column; gap: 4px;
  }
  .sidebar-logo { font-family: var(--font-head); font-size: 1.3rem; color: var(--accent2); padding: 0 24px 24px; border-bottom: 1px solid var(--border); margin-bottom: 12px; }
  .sidebar-logo span { display: block; font-family: var(--font-body); font-size: .7rem; color: var(--muted); margin-top: 2px; letter-spacing: 1.5px; text-transform: uppercase; }
  .nav-link { display: flex; align-items: center; gap: 10px; padding: 10px 24px; color: var(--muted); text-decoration: none; font-size: .875rem; font-weight: 500; border-left: 3px solid transparent; transition: all .2s; }
  .nav-link:hover { color: var(--text); background: rgba(93,184,90,.06); }
  .nav-link.active { color: var(--accent2); border-left-color: var(--accent); background: rgba(93,184,90,.1); }
  .main { flex: 1; padding: 36px 40px; overflow-y: auto; }
  .page-title { font-family: var(--font-head); font-size: 2rem; color: var(--text); line-height: 1; margin-bottom: 32px; }
  .page-title span { display: block; font-family: var(--font-body); font-size: .75rem; color: var(--muted); letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 6px; }
  .alert { padding: 12px 16px; border-radius: var(--radius); font-size: .875rem; margin-bottom: 24px; border: 1px solid; }
  .alert.success { background: rgba(93,184,90,.1); border-color: var(--accent); color: var(--accent2); }
  .alert.error   { background: rgba(224,90,90,.1); border-color: var(--danger); color: #f0a0a0; }
  .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 28px; }
  .card-title { font-size: .75rem; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); margin-bottom: 18px; font-weight: 600; }
  .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; }
  .form-full { grid-column: 1 / -1; }
  label { display: block; font-size: .8rem; color: var(--muted); margin-bottom: 6px; font-weight: 500; }
  select, input[type="text"], input[type="number"], textarea {
    width: 100%; background: var(--bg); border: 1px solid var(--border); color: var(--text);
    padding: 9px 12px; border-radius: 7px; font-family: var(--font-body); font-size: .875rem;
    transition: border-color .2s; outline: none; resize: vertical;
  }
  select:focus, input:focus, textarea:focus { border-color: var(--accent); }
  .btn { padding: 10px 20px; border-radius: 7px; font-family: var(--font-body); font-size: .875rem; font-weight: 600; cursor: pointer; border: none; transition: all .2s; }
  .btn-primary { background: var(--accent); color: #0f1a0e; }
  .btn-primary:hover { background: var(--accent2); }
  .btn-danger { background: transparent; color: var(--danger); border: 1px solid var(--danger); padding: 6px 12px; font-size: .8rem; }
  .btn-danger:hover { background: rgba(224,90,90,.1); }
  .table-wrap { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  thead th { text-align: left; padding: 11px 14px; font-size: .72rem; letter-spacing: 1.2px; text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--border); font-weight: 600; }
  tbody tr { border-bottom: 1px solid rgba(42,61,39,.5); transition: background .15s; }
  tbody tr:last-child { border-bottom: none; }
  tbody tr:hover { background: rgba(93,184,90,.04); }
  tbody td { padding: 12px 14px; color: var(--text); vertical-align: middle; }
  .tag { display: inline-block; padding: 3px 9px; border-radius: 20px; font-size: .73rem; font-weight: 600; }
  .tag-veg  { background: rgba(93,184,90,.15); color: var(--accent2); border: 1px solid rgba(93,184,90,.2); }
  .tag-root { background: rgba(224,184,90,.15); color: #e0c85a; border: 1px solid rgba(224,184,90,.2); }
  .tag-fruit{ background: rgba(224,120,90,.15); color: #e08a5a; border: 1px solid rgba(224,120,90,.2); }
  .tag-grain{ background: rgba(90,150,224,.15); color: #8ab0e0; border: 1px solid rgba(90,150,224,.2); }
  .tag-other{ background: rgba(180,90,224,.15); color: #c08ae0; border: 1px solid rgba(180,90,224,.2); }
  .desc-cell { max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--muted); font-size: .82rem; }
  .empty-state { text-align: center; padding: 40px; color: var(--muted); font-size: .875rem; }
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
    <a class="nav-link active" href="manage_crops.php">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 1 10 10c0 5.52-4.48 10-10 10S2 17.52 2 12"/><path d="M12 6v6l4 2"/></svg>
      Crop Data
    </a>
    <a class="nav-link" href="manage_farmers.php">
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
      <span>Admin / Crops</span>
      Crop Data
    </div>

    <?php if ($success): ?>
      <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Add Crop Form -->
    <div class="card">
      <div class="card-title">Add New Crop</div>
      <form method="POST" action="">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
          <div>
            <label for="crop_name">Crop Name *</label>
            <input type="text" name="crop_name" id="crop_name" placeholder="e.g. Rice" required>
          </div>
          <div>
            <label for="crop_type">Crop Type *</label>
            <select name="crop_type" id="crop_type" required>
              <option value="">— Select Type —</option>
              <option value="Vegetable">Vegetable</option>
              <option value="Root Crop">Root Crop</option>
              <option value="Fruit">Fruit</option>
              <option value="Grain">Grain</option>
              <option value="Legume">Legume</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div>
            <label for="growing_season">Growing Season *</label>
            <select name="growing_season" id="growing_season" required>
              <option value="">— Select Season —</option>
              <option value="Dry Season">Dry Season</option>
              <option value="Wet Season">Wet Season</option>
              <option value="Year-round">Year-round</option>
            </select>
          </div>
          <div>
            <label for="growth_duration_days">Growth Duration (days) *</label>
            <input type="number" name="growth_duration_days" id="growth_duration_days" min="1" placeholder="e.g. 90" required>
          </div>
          <div>
            <label for="water_requirement">Water Requirement</label>
            <select name="water_requirement" id="water_requirement">
              <option value="">— Select —</option>
              <option value="Low">Low</option>
              <option value="Medium">Medium</option>
              <option value="High">High</option>
            </select>
          </div>
          <div>
            <label for="soil_type">Soil Type</label>
            <input type="text" name="soil_type" id="soil_type" placeholder="e.g. Loamy, Clay">
          </div>
          <div class="form-full">
            <label for="description">Description</label>
            <textarea name="description" id="description" rows="3" placeholder="Brief description of this crop..."></textarea>
          </div>
        </div>
        <div style="margin-top:18px;">
          <button type="submit" class="btn btn-primary">Add Crop</button>
        </div>
      </form>
    </div>

    <!-- Crops Table -->
    <div class="card">
      <div class="card-title">All Crops (<?= count($crops) ?>)</div>
      <div class="table-wrap">
        <?php if (empty($crops)): ?>
          <div class="empty-state">No crops yet. Add one above.</div>
        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Crop Name</th>
              <th>Type</th>
              <th>Season</th>
              <th>Duration</th>
              <th>Water Req.</th>
              <th>Soil Type</th>
              <th>Description</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $tag_map = [
              'Vegetable' => 'tag-veg',
              'Root Crop' => 'tag-root',
              'Fruit'     => 'tag-fruit',
              'Grain'     => 'tag-grain',
              'Legume'    => 'tag-grain',
            ];
            foreach ($crops as $i => $c):
              $tag_class = $tag_map[$c['crop_type']] ?? 'tag-other';
            ?>
            <tr>
              <td style="color:var(--muted)"><?= $i + 1 ?></td>
              <td style="font-weight:600"><?= htmlspecialchars($c['crop_name']) ?></td>
              <td><span class="tag <?= $tag_class ?>"><?= htmlspecialchars($c['crop_type']) ?></span></td>
              <td><?= htmlspecialchars($c['growing_season'] ?? '—') ?></td>
              <td><?= $c['growth_duration_days'] ? $c['growth_duration_days'] . ' days' : '—' ?></td>
              <td><?= htmlspecialchars($c['water_requirement'] ?? '—') ?></td>
              <td><?= htmlspecialchars($c['soil_type'] ?? '—') ?></td>
              <td class="desc-cell" title="<?= htmlspecialchars($c['description'] ?? '') ?>"><?= htmlspecialchars($c['description'] ?? '—') ?></td>
              <td>
                <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete crop? This may affect prices and recommendations.')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="crop_id" value="<?= $c['crop_id'] ?>">
                  <button type="submit" class="btn btn-danger">Delete</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

  </main>
</div>
</body>
</html>