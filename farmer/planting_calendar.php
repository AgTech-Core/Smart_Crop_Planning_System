<?php
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';

// Fetch farmer's current crops from farmer_profiles table
$farmer_crops = [];
$farmer_query = $conn->prepare("SELECT current_crops FROM farmer_profiles WHERE user_id = ?");
if ($farmer_query) {
    $farmer_query->bind_param("i", $user_id);
    $farmer_query->execute();
    $farmer_result = $farmer_query->get_result();
    if ($row = $farmer_result->fetch_assoc()) {
        $farmer_crops = array_map('trim', explode(',', strtolower($row['current_crops'])));
    }
    $farmer_query->close();
}

// Fetch planting calendar data from database with normalized months
$calendar_query = "SELECT cr.crop_name, 
                   (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = c.calendar_id AND month_type = 'best') as best_months,
                   (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = c.calendar_id AND month_type = 'possible') as possible_months
                   FROM calendar c 
                   JOIN crops cr ON c.crop_id = cr.crop_id
                   ORDER BY cr.crop_name";
$calendar_result = $conn->query($calendar_query);

$crops = [];
if ($calendar_result && $calendar_result->num_rows > 0) {
    while ($row = $calendar_result->fetch_assoc()) {
        $crops[] = [
            'crop' => $row['crop_name'],
            'best' => $row['best_months'] ? array_map('intval', explode(',', $row['best_months'])) : [],
            'possible' => $row['possible_months'] ? array_map('intval', explode(',', $row['possible_months'])) : []
        ];
    }
} else {
    // Fallback data if no calendar data in database
    $crops = [
        ["crop" => "Rice (Wet)",   "best" => [6,7,8,9],     "possible" => [5,10]],
        ["crop" => "Rice (Dry)",   "best" => [11,12,1,2],   "possible" => [3,10]],
        ["crop" => "Corn",         "best" => [5,6,10,11],   "possible" => [4,7,12]],
        ["crop" => "Tomato",       "best" => [9,10,11],     "possible" => [1,8,12]],
        ["crop" => "Eggplant",     "best" => [6,7,10,11],   "possible" => [5,8,9,12]],
        ["crop" => "Mung Bean",    "best" => [2,3,10,11],   "possible" => [1,4,9]],
        ["crop" => "Sweet Potato", "best" => [4,5,7,8],     "possible" => [3,6,9]],
        ["crop" => "Peanut",       "best" => [2,3,10,11],   "possible" => [1,4,9,12]],
        ["crop" => "Watermelon",   "best" => [11,12,1,2],   "possible" => [3,10]],
        ["crop" => "Squash",       "best" => [3,4,9,10],    "possible" => [2,5,8,11]],
    ];
}

$months = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
$full_months = ["January","February","March","April","May","June","July","August","September","October","November","December"];
$current_month = (int)date('n');
$current_month_name = $full_months[$current_month - 1];
$is_wet_season = ($current_month >= 5 && $current_month <= 10);

// Helper function to check if crop matches farmer's crops
function matches_farmer_crop($crop_name, $farmer_crops) {
    $crop_lower = strtolower(trim($crop_name));
    foreach ($farmer_crops as $fc) {
        if (strpos($crop_lower, $fc) !== false || strpos($fc, $crop_lower) !== false) {
            return true;
        }
    }
    return false;
}

// Sort: farmer's crops first
usort($crops, function($a, $b) use ($farmer_crops) {
    $a_match = matches_farmer_crop($a['crop'], $farmer_crops);
    $b_match = matches_farmer_crop($b['crop'], $farmer_crops);
    if ($a_match && !$b_match) return -1;
    if (!$a_match && $b_match) return 1;
    return strcmp($a['crop'], $b['crop']);
});

function get_cell_status($crop, $month) {
    if (in_array($month, $crop['best'])) return 'best';
    if (in_array($month, $crop['possible'])) return 'possible';
    return 'not';
}
?>
<?php 
$active_page = 'planting_calendar';
require_once '../includes/header.php'; 
?>
<main class="page-content">
            <div class="pc-header">
                <h1 class="page-title">🌿 Planting Calendar</h1>
                <p class="pc-subtitle">Philippine crop planting guide by month</p>
            </div>

            <!-- INDICATORS -->
            <div class="pc-indicators">
                <div class="pc-pill pc-pill-month">
                    📅 You are currently in: <strong><?php echo $current_month_name; ?></strong>
                </div>
                <div class="pc-pill <?php echo $is_wet_season ? 'pc-pill-wet' : 'pc-pill-dry'; ?>">
                    <?php echo $is_wet_season ? '🌧️ Current Season: Wet Season' : '☀️ Current Season: Dry Season'; ?>
                </div>
            </div>

            <!-- LEGEND -->
            <div class="pc-legend">
                <span><span class="legend-box legend-best"></span> Best planting window</span>
                <span><span class="legend-box legend-possible"></span> Possible but not ideal</span>
                <span><span class="legend-box legend-not"></span> Not recommended</span>
                <?php if (!empty($farmer_crops)): ?>
                <span><span class="legend-star">⭐</span> Your crops from your farm profile</span>
                <?php endif; ?>
            </div>

            <!-- CALENDAR TABLE -->
            <div class="pc-table-wrap">
                <table class="pc-table">
                    <thead>
                        <tr>
                            <th class="pc-crop-col">Crop</th>
                            <?php foreach ($months as $i => $m): $month_num = $i + 1; ?>
                                <th class="<?php echo $month_num === $current_month ? 'pc-current-col' : ''; ?>">
                                    <?php echo $m; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($crops as $crop):
                            $is_farmer_crop = matches_farmer_crop($crop['crop'], $farmer_crops);
                        ?>
                            <tr class="<?php echo $is_farmer_crop ? 'pc-farmer-row' : ''; ?>">
                                <td class="pc-crop-cell">
                                    <?php if ($is_farmer_crop): ?>
                                        <span class="pc-star">⭐</span>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($crop['crop']); ?>
                                </td>
                                <?php for ($m = 1; $m <= 12; $m++):
                                    $status = get_cell_status($crop, $m);
                                    $is_current = $m === $current_month;
                                ?>
                                    <td class="<?php echo $is_current ? 'pc-current-col' : ''; ?>">
                                        <div class="pc-cell pc-cell-<?php echo $status; ?>"
                                             title="<?php echo htmlspecialchars($crop['crop']) . ' - ' . $full_months[$m-1] . ': ' . ($status === 'best' ? 'Best planting window' : ($status === 'possible' ? 'Possible but not ideal' : 'Not recommended')); ?>">
                                        </div>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- SEASON REFERENCE -->
            <div class="pc-season-grid">
                <div class="pc-season-card pc-season-wet">
                    <h3>🌧️ Wet Season</h3>
                    <p>May – October</p>
                </div>
                <div class="pc-season-card pc-season-dry">
                    <h3>☀️ Dry Season</h3>
                    <p>November – April</p>
                </div>
            </div>
        <?php require_once '../includes/footer.php'; ?>