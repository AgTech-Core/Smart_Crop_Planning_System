<?php
// admin/manage_prices.php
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
    $crop_id = intval($_POST['crop_id']);
    $price   = floatval($_POST['price_per_kg']);

    if ($crop_id && $price > 0) {
        $stmt = $conn->prepare(
            "INSERT INTO prices (crop_id, price_per_kg) VALUES (?, ?)"
        );
        $stmt->bind_param('id', $crop_id, $price);
        if ($stmt->execute()) {
            $success = 'Price entry added successfully.';
        } else {
            $error = 'Failed to add price. Please try again.';
        }
        $stmt->close();
    } else {
        $error = 'Crop and a valid price are required.';
    }
}

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['price_id']);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM prices WHERE price_id = ?");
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
    "SELECT cp.price_id, c.crop_name, cp.price_per_kg, cp.updated_at
     FROM prices cp
     JOIN crops c ON cp.crop_id = c.crop_id
     ORDER BY cp.updated_at DESC"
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
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="layout">

  <?php $active_page = 'prices'; require_once '../includes/adminSideBar.php'; ?>

  <main class="main">
    <div class="page-title">
      <span>Admin / Prices</span>
      Market Prices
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
        </div>
        <div style="margin-top: 18px;">
          <button type="submit" class="btn btn-primary">Add Price Entry</button>
        </div>
      </form>
    </div>

    <!-- Prices Table -->
    <div class="card">
      <div class="card-title">All Market Prices (<?= count($prices) ?>)</div>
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
              <th>Last Updated</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($prices as $i => $p): ?>
            <tr>
              <td class="td-muted"><?= $i + 1 ?></td>
              <td><span class="badge badge-yes"><?= htmlspecialchars($p['crop_name']) ?></span></td>
              <td>₱<?= number_format($p['price_per_kg'], 2) ?></td>
              <td class="td-date"><?= date('M d, Y', strtotime($p['updated_at'])) ?></td>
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