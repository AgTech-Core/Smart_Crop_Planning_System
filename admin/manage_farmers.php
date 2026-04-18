<?php
require_once '../includes/header.php';
require_once '../includes/db_connect.php';

// --- Admin Auth Guard ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header('Location: ../loginForm/login.php');
 exit;
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        u.user_id,
        u.user_name,
        u.email,
        u.created_at,
        fp.profile_id,
        fp.location,
        fp.land_area_hectares,
        st.type_name as soil_type,
        ws.source_name as water_source,
        fp.current_crops,
        fp.past_crops,
        fp.failed_crops,
        fp.budget_range,
        fp.farming_experience_years,
        fp.priority,
        fp.updated_at
    FROM users u
    LEFT JOIN farmer_profiles fp ON u.user_id = fp.user_id
    LEFT JOIN soil_types st ON fp.soil_type_id = st.id
    LEFT JOIN water_sources ws ON fp.water_source_id = ws.id
    WHERE u.role = 'farmer'
";

if ($search) {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (u.email LIKE '%$safe%' OR fp.location LIKE '%$safe%')";
}

$sql .= " ORDER BY u.created_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("SQL Error: " . mysqli_error($conn));
}

$farmers = [];
while ($row = mysqli_fetch_assoc($result)) {
    $farmers[] = $row;
}

$total        = count($farmers);
$with_profile = array_filter($farmers, function($f) {
    return !empty($f['profile_id']) && 
           !empty($f['location']) && 
           !empty($f['soil_type']) && 
           !empty($f['water_source']);
});
$no_profile   = $total - count($with_profile);
?>
<div class="layout">

  <?php $active_page = 'farmers'; require_once '../includes/adminSideBar.php'; ?>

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
      <input type="text" name="search" placeholder="Search by email or location…"
        value="<?= htmlspecialchars($search) ?>">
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
            <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
              <circle cx="9" cy="7" r="4"/>
            </svg>
            No farmers found<?= $search ? ' matching your search.' : ' yet.' ?>
          </div>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Farmer</th>
                <th>Location</th>
                <th>Land Area</th>
                <th>Experience</th>
                <th>Current Crops</th>
                <th>Priority</th>
                <th>Profile</th>
                <th>Registered</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($farmers as $i => $f): ?>
                <?php 
                  $has_profile = !empty($f['profile_id']) && 
                                !empty($f['location']) && 
                                !empty($f['soil_type']) && 
                                !empty($f['water_source']); 
                ?>
                <tr>
                  <td class="td-muted"><?= $i + 1 ?></td>
                  <td>
                    <div class="farmer-cell">
                      <div class="avatar"><?= strtoupper(substr($f['user_name'], 0, 1)) ?></div>
                      <div>
                        <div class="farmer-name"><?= htmlspecialchars($f['user_name']) ?></div>
                        <div class="farmer-email"><?= htmlspecialchars($f['email']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td><?= $has_profile ? htmlspecialchars($f['location'] ?? '') : '<span class="td-muted">—</span>' ?></td>
                  <td><?= $has_profile && $f['land_area_hectares'] ? number_format($f['land_area_hectares'], 2) . ' ha' : '<span class="td-muted">—</span>' ?></td>
                  <td><?= $has_profile && $f['farming_experience_years'] ? $f['farming_experience_years'] . ' yrs' : '<span class="td-muted">—</span>' ?></td>
                  <td class="crops-cell" title="<?= htmlspecialchars($f['current_crops'] ?? '') ?>">
                    <?= $has_profile ? htmlspecialchars($f['current_crops'] ?? '—') : '<span class="td-muted">—</span>' ?>
                  </td>
                  <td><?= $has_profile && $f['priority'] ? htmlspecialchars($f['priority']) : '<span class="td-muted">—</span>' ?></td>
                  <td>
                    <?php if ($has_profile): ?>
                      <span class="badge badge-yes">Complete</span>
                    <?php else: ?>
                      <span class="badge badge-no">Pending</span>
                    <?php endif; ?>
                  </td>
                  <td class="td-date"><?= date('M d, Y', strtotime($f['created_at'])) ?></td>
                  <td>
                    <?php if ($has_profile): ?>
                      <button class="expand-btn" onclick="toggleDetail(<?= $f['user_id'] ?>)">View ▾</button>
                    <?php else: ?>
                      <span class="td-muted">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php if ($has_profile): ?>
                  <tr class="detail-row" id="detail-<?= $f['user_id'] ?>">
                    <td colspan="10">
                      <div class="detail-inner">
                        <div class="detail-grid">
                          <div class="detail-item">
                            <label>Location</label>
                            <p><?= htmlspecialchars($f['location'] ?? '—') ?></p>
                          </div>
                          <div class="detail-item">
                            <label>Land Area</label>
                            <p><?= $f['land_area_hectares'] ? number_format($f['land_area_hectares'], 2) . ' hectares' : '—' ?></p>
                          </div>
                          <div class="detail-item">
                            <label>Soil Type</label>
                            <p><?= htmlspecialchars($f['soil_type'] ?? '—') ?></p>
                          </div>
                          <div class="detail-item">
                            <label>Water Source</label>
                            <p><?= htmlspecialchars($f['water_source'] ?? '—') ?></p>
                          </div>
                          <div class="detail-item">
                            <label>Experience</label>
                            <p><?= $f['farming_experience_years'] ? $f['farming_experience_years'] . ' years' : '—' ?></p>
                          </div>
                          <div class="detail-item">
                            <label>Budget Range</label>
                            <p><?= htmlspecialchars($f['budget_range'] ?? '—') ?></p>
                          </div>
                          <div class="detail-item">
                            <label>Priority</label>
                            <p><?= htmlspecialchars($f['priority'] ?? '—') ?></p>
                          </div>
                          <div class="detail-item">
                            <label>Last Updated</label>
                            <p><?= $f['updated_at'] ? date('M d, Y', strtotime($f['updated_at'])) : '—' ?></p>
                          </div>
                          <div class="detail-item detail-full">
                            <label>Current Crops</label>
                            <p><?= htmlspecialchars($f['current_crops'] ?? '—') ?></p>
                          </div>
                          <div class="detail-item detail-full">
                            <label>Past Crops</label>
                            <p><?= htmlspecialchars($f['past_crops'] ?? '—') ?></p>
                          </div>
                          <div class="detail-item detail-full">
                            <label>Failed Crops</label>
                            <p><?= htmlspecialchars($f['failed_crops'] ?? '—') ?></p>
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
    const btn = row.previousElementSibling.querySelector('.expand-btn');
    if (btn) btn.textContent = row.classList.contains('open') ? 'Close ▴' : 'View ▾';
  }
</script>
<?php require_once '../includes/footer.php'; ?>
