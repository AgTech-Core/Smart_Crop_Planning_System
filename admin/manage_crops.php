<?php
// admin/manage_crops.php
session_start();
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
 //   header('Location: ../login.php');
  //  exit;
//}

$success = '';
$error   = '';

// --- Handle Add ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name        = trim($_POST['crop_name']);
    $season      = trim($_POST['season']);
    $description = trim($_POST['description']);
    $temp_min    = $_POST['ideal_temp_min'] !== '' ? floatval($_POST['ideal_temp_min']) : null;
    $temp_max    = $_POST['ideal_temp_max'] !== '' ? floatval($_POST['ideal_temp_max']) : null;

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
        if ($stmt->execute()) {
            $success = 'Crop deleted.';
        } else {
            $error = 'Cannot delete this crop — it may be linked to prices or transactions.';
        }
        $stmt->close();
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

  <?php $active_page = 'crops'; require_once '../includes/adminSideBar.php'; ?>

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
            <label for="season">Season *</label>
            <select name="season" id="season" required>
              <option value="">— Select Season —</option>
              <option value="wet">Wet Season</option>
              <option value="dry">Dry Season</option>
              <option value="both">Both / Year-round</option>
            </select>
          </div>
          <div>
            <label for="ideal_temp_min">Ideal Temp Min (°C)</label>
            <input type="number" name="ideal_temp_min" id="ideal_temp_min" step="0.1" placeholder="e.g. 22">
          </div>
          <div>
            <label for="ideal_temp_max">Ideal Temp Max (°C)</label>
            <input type="number" name="ideal_temp_max" id="ideal_temp_max" step="0.1" placeholder="e.g. 34">
          </div>
          <div class="form-full">
            <label for="description">Description</label>
            <textarea name="description" id="description" rows="3" placeholder="Brief description of this crop..."></textarea>
          </div>
        </div>
        <div style="margin-top: 16px;">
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
              <th>Season</th>
              <th>Temp Range</th>
              <th>Description</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $season_class = ['wet' => 'tag-veg', 'dry' => 'tag-root', 'both' => 'tag-grain'];
            $season_label = ['wet' => 'Wet', 'dry' => 'Dry', 'both' => 'Both'];
            foreach ($crops as $i => $c):
                $sc = $season_class[$c['season']] ?? 'tag-other';
                $sl = $season_label[$c['season']] ?? ucfirst($c['season']);
            ?>
            <tr>
              <td class="td-muted"><?= $i + 1 ?></td>
              <td class="td-bold"><?= htmlspecialchars($c['crop_name']) ?></td>
              <td><span class="tag <?= $sc ?>"><?= $sl ?></span></td>
              <td>
                <?php if ($c['ideal_temp_min'] !== null && $c['ideal_temp_max'] !== null): ?>
                  <?= $c['ideal_temp_min'] ?>°C – <?= $c['ideal_temp_max'] ?>°C
                <?php elseif ($c['ideal_temp_min'] !== null): ?>
                  ≥ <?= $c['ideal_temp_min'] ?>°C
                <?php elseif ($c['ideal_temp_max'] !== null): ?>
                  ≤ <?= $c['ideal_temp_max'] ?>°C
                <?php else: ?>
                  <span class="td-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="desc-cell" title="<?= htmlspecialchars($c['description'] ?? '') ?>">
                <?= htmlspecialchars($c['description'] ?? '—') ?>
              </td>
              <td>
                <form method="POST" action="" style="display:inline"
                      onsubmit="return confirm('Delete this crop? This may affect prices and recommendations.')">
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