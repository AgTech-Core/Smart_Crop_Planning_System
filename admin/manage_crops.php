<?php
// admin/manage_crops.php
require_once '../includes/header.php';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
   header('Location: ../loginForm/login.php');
  exit;
}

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
        mysqli_begin_transaction($conn);
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO crops (crop_name, season, description, ideal_temp_min, ideal_temp_max) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sssdd', $name, $season, $description, $temp_min, $temp_max);
            mysqli_stmt_execute($stmt);
            $new_crop_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Insert Soil Requirements
            if (!empty($_POST['soil_reqs'])) {
                foreach ($_POST['soil_reqs'] as $sid) {
                    $js = mysqli_prepare($conn, "INSERT INTO crop_soil_requirements (crop_id, soil_type_id) VALUES (?, ?)");
                    mysqli_stmt_bind_param($js, 'ii', $new_crop_id, $sid);
                    mysqli_stmt_execute($js);
                    mysqli_stmt_close($js);
                }
            }

            // Insert Water Requirements
            if (!empty($_POST['water_reqs'])) {
                foreach ($_POST['water_reqs'] as $wid) {
                    $jw = mysqli_prepare($conn, "INSERT INTO crop_water_requirements (crop_id, water_source_id) VALUES (?, ?)");
                    mysqli_stmt_bind_param($jw, 'ii', $new_crop_id, $wid);
                    mysqli_stmt_execute($jw);
                    mysqli_stmt_close($jw);
                }
            }

            mysqli_commit($conn);
            $success = "Crop '$name' registered successfully.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Failed to register crop.";
        }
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

// --- Fetch soil/water types for the form ---
$all_soils = [];
$res = mysqli_query($conn, "SELECT * FROM soil_types ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($res)) $all_soils[] = $row;

$all_waters = [];
$res = mysqli_query($conn, "SELECT * FROM water_sources ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($res)) $all_waters[] = $row;

// --- Fetch Crops with requirements ---
$crops_res = mysqli_query($conn, "
    SELECT c.*, 
    (SELECT GROUP_CONCAT(st.type_name SEPARATOR ', ') FROM crop_soil_requirements csr JOIN soil_types st ON csr.soil_type_id = st.id WHERE csr.crop_id = c.crop_id) as soil_reqs,
    (SELECT GROUP_CONCAT(ws.source_name SEPARATOR ', ') FROM crop_water_requirements cwr JOIN water_sources ws ON cwr.water_source_id = ws.id WHERE cwr.crop_id = c.crop_id) as water_reqs
    FROM crops c 
    ORDER BY c.crop_name ASC
");
$crops = [];
while ($row = mysqli_fetch_assoc($crops_res)) $crops[] = $row;
?>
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
                    <div style="grid-column: span 2;">
                        <label style="display:block; margin-bottom:8px; font-weight:500;">Soil Requirements</label>
                        <div style="display:flex; flex-wrap:wrap; gap:15px; padding:10px; background:#f8fafc; border-radius:6px; border:1px solid #cbd5e1;">
                            <?php foreach ($all_soils as $s): ?>
                                <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                                    <input type="checkbox" name="soil_reqs[]" value="<?= $s['id'] ?>"> <?= ucfirst($s['type_name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div style="grid-column: span 2;">
                        <label style="display:block; margin-bottom:8px; font-weight:500;">Water Source Requirements</label>
                        <div style="display:flex; flex-wrap:wrap; gap:15px; padding:10px; background:#f8fafc; border-radius:6px; border:1px solid #cbd5e1;">
                            <?php foreach ($all_waters as $w): ?>
                                <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                                    <input type="checkbox" name="water_reqs[]" value="<?= $w['id'] ?>"> <?= ucfirst($w['source_name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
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
              <th>Soil/Water</th>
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
              <td>
                <small><strong>Soil:</strong> <?= htmlspecialchars($c['soil_reqs'] ?? 'None') ?></small><br>
                <small><strong>Water:</strong> <?= htmlspecialchars($c['water_reqs'] ?? 'None') ?></small>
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
<?php require_once '../includes/footer.php'; ?>
