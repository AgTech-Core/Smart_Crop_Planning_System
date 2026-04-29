<?php
// api/crop_recommend.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../includes/db_connect.php";
require_once "../includes/recommendation_logic.php";

// 1. Auth Check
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
    $profile = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$profile || empty($profile['soil_type']) || empty($profile['water_source'])) {
    $soil  = 'not_set';
    $water = 'not_set';
    $rec = [
        'top'          => 'Complete Your Profile',
        'weather'      => 'Unknown',
        'season'       => 'Unknown',
        'alternatives' => [],
        'alert_level'  => 'danger',
        'reason'       => 'Please complete your farmer profile to get personalized recommendations.'
    ];
    $top          = $rec['top'];
    $season       = $rec['season'];
    $weather_desc = $rec['weather'];
    return;
}

// 3. Get soil and water as strings from users table
$soil  = $profile['soil_type']   ?? 'unknown';
$water = $profile['water_source'] ?? 'unknown';

// 4. Get weather
$weathercode = 0;
$data = null;
$current_user_location = $profile['location'] ?? '';

if (file_exists("../api/get_weather.php")) {
    include_once "../api/get_weather.php";
    if (isset($data) && isset($data['current'])) {
        $weathercode = $data['current']['weathercode'] ?? 0;
    }
}

// 5. Get recommendation
$rec = get_recommendation($soil, $water, $weathercode);

$top          = $rec['top']     ?? 'No recommendation';
$season       = $rec['season']  ?? 'Unknown';
$weather_desc = $rec['weather'] ?? 'Unknown';

// 6. Save to history
if (isset($rec['top_id']) && $rec['top_id'] > 0 
    && $rec['top'] !== 'Complete Your Profile' 
    && $rec['top'] !== 'System Error'
    && $rec['top'] !== 'none') {

    $top_id      = $rec['top_id'];
    $match_soil  = $rec['match_soil']  ?? $soil;
    $match_water = $rec['match_water'] ?? $water;
    $weath       = $rec['weather']     ?? '';
    $seas        = $rec['season']      ?? '';

    // Strip emojis to match DB ENUM
    $emojis = ['☀️','⛅','🌫️','🌦️','🌧️','❄️','⛈️'];
    $clean_weather = trim(str_replace($emojis, '', $weath));

    $hist_stmt = $conn->prepare("
        INSERT INTO crop_history (farmer_id, crop_id, match_soil, match_water, match_weather, match_season)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    if ($hist_stmt) {
        $hist_stmt->bind_param("iissss", $user_id, $top_id, $match_soil, $match_water, $clean_weather, $seas);
        $hist_stmt->execute();
        $hist_stmt->close();
    }
}
?>