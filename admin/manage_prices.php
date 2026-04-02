<?php
// admin/manage_prices.php
session_start();
require_once '../includes/db.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// fix this later
$success = '';
$error   = '';

// --- Handle Add ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $crop_id    = intval($_POST['crop_id']);
    $price      = floatval($_POST['price_per_kg']);
    $market     = trim($_POST['market_location']);
    $date       = $_POST['price_date'];

    if ($crop_id && $price > 0 && $market && $date) {
        $stmt = $conn->prepare(
            "INSERT INTO market_prices (crop_id, price_per_kg, market_location, price_date) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param('idss', $crop_id, $price, $market, $date);
        if ($stmt->execute()) {
            $success = 'Price entry added successfully.';
        } else {
            $error = 'Failed to add price. Please try again.';
        }
        $stmt->close();
    } else {
        $error = 'All fields are required and price must be greater than 0.';
    }
}

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['price_id']);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM market_prices WHERE price_id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $success = 'Price entry deleted.';
    }
}

// --- Fetch crops for dropdown ---
$crops_result = $conn->query("SELECT crop_id, crop_name FROM crops ORDER BY crop_name ASC");
$crops = [];
while ($row = $crops_result->fetch_assoc()) {
    $crops[] = $row;
}

// --- Fetch all prices ---
$prices_result = $conn->query(
    "SELECT mp.price_id, c.crop_name, mp.price_per_kg, mp.market_location, mp.price_date
     FROM market_prices mp
     JOIN crops c ON mp.crop_id = c.crop_id
     ORDER BY mp.price_date DESC"
);
$prices = [];
while ($row = $prices_result->fetch_assoc()) {
    $prices[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Market Prices — SmartCrop Admin</title>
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

  /* Layout */
  .layout { display: flex; min-height: 100vh; }

  /* Sidebar */
  .sidebar {
    width: 220px; min-height: 100vh; background: var(--surface);
    border-right: 1px solid var(--border); padding: 28px 0; flex-shrink: 0;
    display: flex; flex-direction: column; gap: 4px;
  }
  .sidebar-logo {
    font-family: var(--font-head); font-size: 1.3rem; color: var(--accent2);
    padding: 0 24px 24px; border-bottom: 1px solid var(--border); margin-bottom: 12px;
    letter-spacing: .5px;
  }
  .sidebar-logo span { display: block; font-family: var(--font-body); font-size: .7rem; color: var(--muted); margin-top: 2px; letter-spacing: 1.5px; text-transform: uppercase; }
  .nav-link {
    display: flex; align-items: center; gap: 10px; padding: 10px 24px;
    color: var(--muted); text-decoration: none; font-size: .875rem; font-weight: 500;
    border-left: 3px solid transparent; transition: all .2s;
  }
  .nav-link:hover { color: var(--text); background: rgba(93,184,90,.06); }
  .nav-link.active { color: var(--accent2); border-left-color: var(--accent); background: rgba(93,184,90,.1); }
  .nav-link svg { flex-shrink: 0; opacity: .7; }
  .nav-link.active svg { opacity: 1; }

  /* Main */
  .main { flex: 1; padding: 36px 40px; overflow-y: auto; }
  .page-header { display: flex; align-items: flex-end; justify-content: space-between; margin-bottom: 32px; }
  .page-title { font-family: var(--font-head); font-size: 2rem; color: var(--text); line-height: 1; }
  .page-title span { display: block; font-family: var(--font-body); font-size: .75rem; color: var(--muted); letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 6px; }

  /* Alert */
  .alert { padding: 12px 16px; border-radius: var(--radius); font-size: .875rem; margin-bottom: 24px; border: 1px solid; }
  .alert.success { background: rgba(93,184,90,.1); border-color: var(--accent); color: var(--accent2); }
  .alert.error   { background: rgba(224,90,90,.1); border-color: var(--danger); color: #f0a0a0; }

  /* Card */
  .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 28px; }
  .card-title { font-size: .75rem; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); margin-bottom: 18px; font-weight: 600; }

  /* Form grid */
  .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; }
  label { display: block; font-size: .8rem; color: var(--muted); margin-bottom: 6px; font-weight: 500; }
  select, input[type="text"], input[type="number"], input[type="date"] {
    width: 100%; background: var(--bg); border: 1px solid var(--border); color: var(--text);
    padding: 9px 12px; border-radius: 7px; font-family: var(--font-body); font-size: .875rem;
    transition: border-color .2s; outline: none;
  }
  select:focus, input:focus { border-color: var(--accent); }
  select option { background: var(--bg); }

  .btn {
    padding: 10px 20px; border-radius: 7px; font-family: var(--font-body); font-size: .875rem;
    font-weight: 600; cursor: pointer; border: none; transition: all .2s; letter-spacing: .3px;
  }
  .btn-primary { background: var(--accent); color: #0f1a0e; }
  .btn-primary:hover { background: var(--accent2); }
  .btn-danger { background: transparent; color: var(--danger); border: 1px solid var(--danger); padding: 6px 12px; font-size: .8rem; }
  .btn-danger:hover { background: rgba(224,90,90,.1); }

  /* Table */
  .table-wrap { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  thead th {
    text-align: left; padding: 11px 14px; font-size: .72rem; letter-spacing: 1.2px;
    text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--border); font-weight: 600;
  }
  tbody tr { border-bottom: 1px solid rgba(42,61,39,.5); transition: background .15s; }
  tbody tr:last-child { border-bottom: none; }
  tbody tr:hover { background: rgba(93,184,90,.04); }
  tbody td { padding: 12px 14px; color: var(--text); vertical-align: middle; }
  .badge {
    display: inline-block; padding: 3px 9px; border-radius: 20px; font-size: .75rem; font-weight: 600;
    background: rgba(93,184,90,.15); color: var(--accent2); border: 1px solid rgba(93,184,90,.2);
  }
  .empty-state { text-align: center; padding: 40px; color: var(--muted); font-size: .875rem; }
</style>
</head>
<body>
<div class="layout">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-logo">SmartCrop<span>Admin Panel</span></div>
    <a class="nav-link" href="dashboard.php">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      Dashboard
    </a>
    <a class="nav-link active" href="manage_prices.php">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
      Market Prices
    </a>
    <a class="nav-link" href="manage_crops.php">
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

  <!-- Main Content -->
  <main class="main">
    <div class="page-header">
      <div class="page-title">
        <span>Admin / Prices</span>
        Market Prices
      </div>
    </div>

    <?php if ($success): ?>
      <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Add Price Form -->
    <div class="card">
      <div class="card-title">Add New Price Entry</div>
      <form method="POST" action="">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
          <div>
            <label for="crop_id">Crop</label>
            <select name="crop_id" id="crop_id" required>
              <option value="">— Select Crop —</option>
              <?php foreach ($crops as $crop): ?>
                <option value="<?= $crop['crop_id'] ?>"><?= htmlspecialchars($crop['crop_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="price_per_kg">Price per kg (₱)</label>
            <input type="number" name="price_per_kg" id="price_per_kg" step="0.01" min="0.01" placeholder="e.g. 35.00" required>
          </div>
          <div>
            <label for="market_location">Market Location</label>
            <input type="text" name="market_location" id="market_location" placeholder="e.g. Divisoria Market" required>
          </div>
          <div>
            <label for="price_date">Date</label>
            <input type="date" name="price_date" id="price_date" required value="<?= date('Y-m-d') ?>">
          </div>
        </div>
        <div style="margin-top:18px;">
          <button type="submit" class="btn btn-primary">Add Price Entry</button>
        </div>
      </form>
    </div>

    <!-- Prices Table -->
    <div class="card">
      <div class="card-title">All Market Prices</div>
      <div class="table-wrap">
        <?php if (empty($prices)): ?>
          <div class="empty-state">No price entries yet. Add one above.</div>
        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Crop</th>
              <th>Price / kg</th>
              <th>Market Location</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($prices as $i => $p): ?>
            <tr>
              <td style="color:var(--muted)"><?= $i + 1 ?></td>
              <td><span class="badge"><?= htmlspecialchars($p['crop_name']) ?></span></td>
              <td>₱<?= number_format($p['price_per_kg'], 2) ?></td>
              <td><?= htmlspecialchars($p['market_location']) ?></td>
              <td><?= htmlspecialchars($p['price_date']) ?></td>
              <td>
                <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete this entry?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="price_id" value="<?= $p['price_id'] ?>">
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