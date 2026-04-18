<?php
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

require_once '../includes/header.php';

$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';
?>


<div class="layout-container">
    <?php
$active_page = 'planting_calendar';
include '../includes/farmerSideBar.php';
?>

    <main class="main-content">
        <header class="header-row">
            <h1>Planting Calendar</h1>
        </header>

        <style>
            .calendar-indicators { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
            .indicator-box { padding: 8px 16px; border-radius: 8px; font-weight: bold; }
            .indicator-month { background: #e8f5e9; }
            .indicator-month span { color: #2e7d32; }
            .indicator-wet { background: #e3f2fd; }
            .indicator-dry { background: #fff8e1; }
            .legend { display: flex; gap: 20px; margin-bottom: 20px; font-size: 14px; }
            .calendar-table-wrapper { overflow-x: auto; }
            .calendar-table { width: 100%; border-collapse: collapse; font-size: 14px; }
            .calendar-table th, .calendar-table td { border: 1px solid #ddd; padding: 8px; text-align: center; }
            .calendar-table th { background: #f5f5f5; }
            .calendar-table td:first-child { text-align: left; font-weight: 500; min-width: 140px; }
            .calendar-table th.current-month { background: #c8e6c9; font-weight: bold; }
            .cell-best { background: #4caf50; }
            .cell-possible { background: #ffeb3b; }
            .cell-not { background: #ef5350; }
            .cell-highlight { outline: 3px solid #1b5e20; outline-offset: -2px; }
            .farmer-crop-row { background: #f1f8e9; }
            .season-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
            .season-box { padding: 16px; border-radius: 8px; }
            .season-wet { border: 1px solid #bbdefb; background: #e3f2fd; }
            .season-dry { border: 1px solid #ffe0b2; background: #fff8e1; }
        </style>

        <?php
        // Fetch farmer's current crops from farmer_profiles table
        $farmer_crops = [];
        $farmer_query = $conn->prepare("SELECT current_crops FROM farmer_profiles WHERE user_id = ?");
        if ($farmer_query) {
            $farmer_query->bind_param("i", $_SESSION['user_id']);
            $farmer_query->execute();
            $farmer_result = $farmer_query->get_result();
            if ($row = $farmer_result->fetch_assoc()) {
                $farmer_crops = array_map('trim', explode(',', strtolower($row['current_crops'])));
            }
            $farmer_query->close();
        }

        // Fetch planting calendar data with normalized months
        $calendar_query = "SELECT cr.crop_name, 
                           (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = c.calendar_id AND month_type = 'best') as best_month_start,
                           (SELECT GROUP_CONCAT(month_at) FROM calendar_months WHERE calendar_id = c.calendar_id AND month_type = 'possible') as best_month_end
                           FROM calendar c 
                           JOIN crops cr ON c.crop_id = cr.crop_id
                           ORDER BY cr.crop_name";
        $calendar_result = $conn->query($calendar_query);

        $current_month = (int)date('n');
        $current_month_name = date('F');
        $is_wet = ($current_month >= 5 && $current_month <= 10);
        $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        ?>

        <div class="calendar-indicators">
            <div class="indicator-box indicator-month">
                📅 You are currently in: <span><?php echo $current_month_name; ?></span>
            </div>
            <div class="indicator-box <?php echo $is_wet ? 'indicator-wet' : 'indicator-dry'; ?>">
                <?php echo $is_wet ? '🌧️ Current Season: Wet Season' : '☀️ Current Season: Dry Season'; ?>
            </div>
        </div>

        <div class="legend">
            <span>🟢 Best planting window</span>
            <span>🟡 Possible but not ideal</span>
            <span>🔴 Not recommended</span>
            <?php if (!empty($farmer_crops)): ?>
                <span>⭐ Your crops from your farm profile</span>
            <?php endif; ?>
        </div>

        <div class="calendar-table-wrapper">
            <table class="calendar-table">
                <thead>
                    <tr>
                        <th>Crop</th>
                        <?php foreach ($months as $i => $m): ?>
                            <th class="<?php echo ($i + 1 == $current_month) ? 'current-month' : ''; ?>">
                                <?php echo $m; ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $crops = [];
                    if ($calendar_result) {
                        while ($row = $calendar_result->fetch_assoc()) {
                            $crops[] = $row;
                        }
                    }

                    usort($crops, function($a, $b) use ($farmer_crops) {
                        $aMatch = in_array(strtolower(trim($a['crop_name'])), $farmer_crops);
                        $bMatch = in_array(strtolower(trim($b['crop_name'])), $farmer_crops);
                        if ($aMatch && !$bMatch) return -1;
                        if (!$aMatch && $bMatch) return 1;
                        return strcmp($a['crop_name'], $b['crop_name']);
                    });

                    foreach ($crops as $crop):
                        $best = array_map('intval', explode(',', $crop['best_month_start']));
                        $possible = array_map('intval', explode(',', $crop['best_month_end']));
                        $is_farmer_crop = in_array(strtolower(trim($crop['crop_name'])), $farmer_crops);
                    ?>
                    <tr class="<?php echo $is_farmer_crop ? 'farmer-crop-row' : ''; ?>">
                        <td>
                            <?php echo $is_farmer_crop ? '⭐ ' : ''; ?><?php echo htmlspecialchars($crop['crop_name']); ?>
                        </td>
                        <?php for ($m = 1; $m <= 12; $m++):
                            $cell_class = '';
                            if (in_array($m, $best)) {
                                $cell_class = 'cell-best';
                            } elseif (in_array($m, $possible)) {
                                $cell_class = 'cell-possible';
                            } else {
                                $cell_class = 'cell-not';
                            }
                            if ($m == $current_month) {
                                $cell_class .= ' cell-highlight';
                            }
                        ?>
                            <td class="<?php echo $cell_class; ?>"></td>
                        <?php endfor; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="season-grid">
            <div class="season-box season-wet">
                <strong>🌧️ Wet Season</strong><br>May – October
            </div>
            <div class="season-box season-dry">
                <strong>☀️ Dry Season</strong><br>November – April
            </div>
        </div>

    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
