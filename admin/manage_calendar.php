<?php
// admin/manage_calendar.php
require_once '../includes/header.php';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../loginForm/login.php');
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
    $crop_id = intval($_POST['crop_id']);
    $best_months = isset($_POST['best_months']) ? $_POST['best_months'] : [];
    $possible_months = isset($_POST['possible_months']) ? $_POST['possible_months'] : [];
    $notes = trim($_POST['notes']);

    if ($crop_id && !empty($best_months)) {
        // Start Transaction
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare(
                "INSERT INTO calendar (crop_id, notes) VALUES (?, ?)"
            );
            $stmt->bind_param('is', $crop_id, $notes);
            $stmt->execute();
            $calendar_id = $conn->insert_id;
            $stmt->close();

            // Insert Best Months
            $stmt_m = $conn->prepare("INSERT INTO calendar_months (calendar_id, month_at, month_type) VALUES (?, ?, ?)");
            $type_best = 'best';
            foreach ($best_months as $m) {
                $stmt_m->bind_param('iis', $calendar_id, $m, $type_best);
                $stmt_m->execute();
            }

            // Insert Possible Months
            $type_possible = 'possible';
            foreach ($possible_months as $m) {
                $stmt_m->bind_param('iis', $calendar_id, $m, $type_possible);
                $stmt_m->execute();
            }
            $stmt_m->close();

            $conn->commit();
            $success = 'Planting window added successfully.';
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to add planting window: ' . $e->getMessage();
        }
    } else {
        $error = 'Crop and best months are required.';
    }
}

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id_to_delete = intval($_POST['calendar_id']);
    if ($id_to_delete) {
        $stmt = $conn->prepare("DELETE FROM calendar WHERE calendar_id = ?");
        $stmt->bind_param('i', $id_to_delete);
        if ($stmt->execute()) {
            $success = 'Planting data removed.';
        } else {
            $error = 'Failed to delete entry.';
        }
        $stmt->close();
    }
}

// --- Fetch all calendar entries with normalized months ---
$query = "SELECT cal.*, cr.crop_name,
          (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = cal.calendar_id AND month_type = 'best') as best_months,
          (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = cal.calendar_id AND month_type = 'possible') as possible_months
          FROM calendar cal
          JOIN crops cr ON cal.crop_id = cr.crop_id
          ORDER BY cr.crop_name ASC";
$calendar_result = $conn->query($query);
$calendar_entries = [];
if ($calendar_result) {
    while ($row = $calendar_result->fetch_assoc()) {
        $calendar_entries[] = $row;
    }
}

function format_months($csv, $list) {
    if (empty($csv)) return '—';
    $nums = explode(',', $csv);
    sort($nums); // Keep them in order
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
            <label for="crop_id">Select Crop *</label>
            <select name="crop_id" id="crop_id" required style="width: 100%; max-width: 400px; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
              <option value="">-- Select Crop --</option>
              <?php
                $cr = $conn->query('SELECT crop_id, crop_name FROM crops ORDER BY crop_name');
                while ($c = $cr->fetch_assoc()):  ?>
                  <option value="<?= $c['crop_id'] ?>"><?= htmlspecialchars($c['crop_name']) ?></option>
              <?php endwhile; ?>
            </select>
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
              <td><span class="tag tag-veg"><?= format_months($entry['best_months'], $months_list) ?></span></td>
              <td><span class="tag tag-other"><?= format_months($entry['possible_months'], $months_list) ?></span></td>
              <td class="desc-cell"><?= htmlspecialchars($entry['notes'] ?? '—') ?></td>
              <td>
                <form method="POST" action="" style="display:inline" onsubmit="return confirm('Delete this record?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="calendar_id" value="<?= $entry['calendar_id'] ?>">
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
