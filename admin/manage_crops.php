<?php
// admin/manage_crops.php
session_start();
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
 //   header('Location: ../login.php');
 //   exit;
//}

$success = '';
$error = '';

// --- Handle Add ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
  $name = trim($_POST['crop_name']);
  $season = trim($_POST['season']);
  $description = trim($_POST['description']);
  $temp_min = floatval($_POST['ideal_temp_min']);
  $temp_max = floatval($_POST['ideal_temp_max']);

  if ($name && $season) {
    $stmt = $conn->prepare(
      "INSERT INTO crops (crop_name, season, description, ideal_temp_min, ideal_temp_max)
             VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('sssdd', $name, $season, $description, $temp_min, $temp_max);
    if ($stmt->execute()) {
      $success = 'Crop "' . htmlspecialchars($name) . '" added successfully.';
    } else {
      $error = 'Failed to add crop. It may already exist.';
    }
    $stmt->close();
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
    $stmt->execute();
    $stmt->close();
    $success = 'Crop deleted.';
  }
}

// --- Fetch all crops ---
$crops_result = $conn->query(
  "SELECT crop_id, crop_name, season, description, ideal_temp_min, ideal_temp_max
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
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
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
    <a class="nav-link nav-logout" href="../logout.php">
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
        <div class="mt-4">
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
              <td class="td-muted"><?= $i + 1 ?></td>
              <td class="td-bold"><?= htmlspecialchars($c['crop_name']) ?></td>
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