<?php
// admin/manage_calendar.php
require_once '../includes/header.php';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../farmer/login.php');
    exit;
}

$success = '';
$error   = '';

$months_list = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'
];

// --- Handle Add ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $crop_name = trim($_POST['crop_name']);
    $best_months = isset($_POST['best_months']) ? implode(',', $_POST['best_months']) : '';
    $possible_months = isset($_POST['possible_months']) ? implode(',', $_POST['possible_months']) : '';
    $notes = trim($_POST['notes']);

    if ($crop_name && $best_months) {
        // Try to find matching crop_id for integrity
        $crop_id = null;
        $lookup = $conn->prepare("SELECT crop_id FROM crops WHERE crop_name = ? LIMIT 1");
        $lookup->bind_param('s', $crop_name);
        $lookup->execute();
        $res = $lookup->get_result();
        if ($c = $res->fetch_assoc()) {
            $crop_id = $c['crop_id'];
        }
        $lookup->close();

        $stmt = $conn->prepare(
            "INSERT INTO calendar (crop_name, crop_id, best_month_start, best_month_end, notes)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sisss', $crop_name, $crop_id, $best_months, $possible_months, $notes);
        
        if ($stmt->execute()) {
            $success = 'Planting window for "' . htmlspecialchars($crop_name) . '" added successfully.';
        } else {
            $error = 'Failed to add planting window: ' . $conn->error;
        }
        $stmt->close();
    } else {
        $error = 'Crop name and best months are required.';
    }
}

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $crop_name_to_delete = $_POST['crop_name'];
    if ($crop_name_to_delete) {
        $stmt = $conn->prepare("DELETE FROM calendar WHERE crop_name = ?");
        $stmt->bind_param('s', $crop_name_to_delete);
        if ($stmt->execute()) {
            $success = 'Planting data removed.';
        } else {
            $error = 'Failed to delete entry.';
        }
        $stmt->close();
    }
}

// --- Fetch all calendar entries ---
$calendar_result = $conn->query("SELECT * FROM calendar ORDER BY crop_name ASC");
$calendar_entries = [];
if ($calendar_result) {
    while ($row = $calendar_result->fetch_assoc()) {
        $calendar_entries[] = $row;
    }
}

function format_months($csv, $list) {
    if (empty($csv)) return '—';
    $nums = explode(',', $csv);
    $names = [];
    foreach ($nums as $n) {
        if (isset($list[$n])) {
            $names[] = $list[$n];
        }
    }
    return implode(', ', $names);
}
?>
<div class="layout">

  <?php $active_page = 'calendar'; require_once '../includes/adminSideBar.php'; ?>

  <main class="main">
    <div class="page-title">
      <span>Admin / Calendar</span>
      Manage Planting Calendar
    </div>

    <?php if ($success): ?>
      <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Add Calendar Entry Form -->
    <div class="card">
      <div class="card-title">Add New Planting Window</div>
      <form method="POST" action="">
        <input type="hidden" name="action" value="add">
        <div class="form-grid" style="display: block;">
          <div style="margin-bottom: 20px;">
            <label for="crop_name">Crop Name *</label>
            <input type="text" name="crop_name" id="crop_name" placeholder="e.g. Rice" required style="width: 100%; max-width: 400px;">
          </div>

          <div style="margin-bottom: 20px;">
            <label>Best Months (Ideal) *</label>
            <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-top: 10px;">
              <?php foreach ($months_list as $num => $name): ?>
                <label style="display: flex; align-items: center; gap: 5px; font-weight: normal; cursor: pointer;">
                  <input type="checkbox" name="best_months[]" value="<?= $num ?>"> <?= $name ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div style="margin-bottom: 20px;">
            <label>Possible Months (Acceptable but not ideal)</label>
            <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-top: 10px;">
              <?php foreach ($months_list as $num => $name): ?>
                <label style="display: flex; align-items: center; gap: 5px; font-weight: normal; cursor: pointer;">
                  <input type="checkbox" name="possible_months[]" value="<?= $num ?>"> <?= $name ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="form-full" style="margin-bottom: 20px;">
            <label for="notes">Special Instructions / Notes</label>
            <textarea name="notes" id="notes" rows="3" placeholder="e.g. Requires heavy irrigation if planted in May..." style="width: 100%;"></textarea>
          </div>
        </div>
        <div style="margin-top: 16px;">
          <button type="submit" class="btn btn-primary">Save Planting Window</button>
        </div>
      </form>
    </div>

    <!-- Calendar Table -->
    <div class="card">
      <div class="card-title">Existing Calendar (<?= count($calendar_entries) ?>)</div>
      <div class="table-wrap">
        <?php if (empty($calendar_entries)): ?>
          <div class="empty-state">No planting data yet. Add one above.</div>
        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Crop Name</th>
              <th>Best Months</th>
              <th>Possible Months</th>
              <th>Notes</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($calendar_entries as $entry): ?>
            <tr>
              <td class="td-bold"><?= htmlspecialchars($entry['crop_name']) ?></td>
              <td><span class="tag tag-veg"><?= format_months($entry['best_month_start'], $months_list) ?></span></td>
              <td><span class="tag tag-other"><?= format_months($entry['best_month_end'], $months_list) ?></span></td>
              <td class="desc-cell"><?= htmlspecialchars($entry['notes'] ?? '—') ?></td>
              <td>
                <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete this record?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="crop_name" value="<?= htmlspecialchars($entry['crop_name']) ?>">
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
