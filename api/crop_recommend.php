<?php
// api/crop_recommend.php – fixed to use users table only
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../includes/db_connect.php";
require_once __DIR__ . "/../includes/recommendation_logic.php";

if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized');
}

$user_id = $_SESSION['user_id'];

// 2. Get farmer profile directly from users table (new schema)
$profile = null;
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile = $result->fetch_assoc();
    $stmt->close();
}

// Check if soil_type and water_source are set
if (!$profile || empty($profile['soil_type']) || empty($profile['water_source'])) {
    $soil  = 'not_set';
    $water = 'not_set';
    $rec = [
        'top'          => 'none',
        'weather'      => 'Unknown',
        'season'       => 'Unknown',
        'alternatives' => [],
        'alert_level'  => 'normal',
        'reason'       => 'Please complete your farmer profile (soil type and water source) to get personalized recommendations.'
    ];
    $top          = $rec['top'];
    $season       = $rec['season'];
    $weather_desc = $rec['weather'];
} else {
    // Get soil and water as strings from users table
    $soil  = $profile['soil_type'];
    $water = $profile['water_source'];

    // 4. Get weather
    $weathercode = 0;
    $data = null;
    $current_user_location = $profile['location'] ?? '';

    if (file_exists(__DIR__ . "/get_weather.php")) {
        include_once __DIR__ . "/get_weather.php";
        if (isset($data) && isset($data['current'])) {
            $weathercode = $data['current']['weathercode'] ?? 0;
        }
    }

    // 5. Get recommendation
    $weathercode_day = (int)($data['daily']['weathercode'][0] ?? $weathercode);
    $rec = get_recommendation($soil, $water, $weathercode, $conn, $weathercode_day);

    // Ensure weather description is included
    if (empty($rec['weather']) && function_exists('getWeatherCondition')) {
        $rec['weather'] = getWeatherCondition($weathercode);
    }

    $top          = $rec['top'] ?? 'No recommendation';
    $season       = $rec['season'] ?? 'Unknown';
    $weather_desc = $rec['weather'] ?? 'Unknown';

    // 6. Save to history (only if a valid crop is recommended)
    if (isset($rec['top_id']) && $rec['top_id'] > 0 && $rec['top'] !== 'none') {
        $match_soil  = $rec['match_soil'] ?? $soil;
        $match_water = $rec['match_water'] ?? $water;
        $weath       = $rec['weather'] ?? '';
        $seas        = $rec['season'] ?? '';

        // Strip emojis for cleaner storage (optional)
        $emojis = ['☀️','⛅','🌫️','🌦️','🌧️','❄️','⛈️'];
        $clean_weather = trim(str_replace($emojis, '', $weath));

        $hist_stmt = $conn->prepare("
            INSERT INTO crop_history (farmer_id, crop_id, match_soil, match_water, match_weather, match_season)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if ($hist_stmt) {
            $hist_stmt->bind_param("iissss", $user_id, $rec['top_id'], $match_soil, $match_water, $clean_weather, $seas);
            $hist_stmt->execute();
            $hist_stmt->close();
        }
    }
}

// These variables are used in recommendations.php
$soil = isset($soil) ? $soil : 'not_set';
$water = isset($water) ? $water : 'not_set';
$weathercode = isset($weathercode) ? $weathercode : 0;
?>