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

// 2. Get farmer profile directly from the users table
$profile = null;
$soil = 'unknown';
$water = 'unknown';

// Check if farmer_profiles table exists
$table_check = $conn->query("SHOW TABLES LIKE 'farmer_profiles'");
if ($table_check && $table_check->num_rows > 0) {
    $stmt = $conn->prepare("
        SELECT p.*, s.type_name as soil_type_name, w.source_name as water_source_name 
        FROM farmer_profiles p
        LEFT JOIN soil_types s ON p.soil_type_id = s.id
        LEFT JOIN water_sources w ON p.water_source_id = w.id
        WHERE p.user_id = ?
    ");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $profile = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

if (!$profile) {
    // No profile found - set defaults
    $soil = 'not_set';
    $water = 'not_set';
    $rec = [
        'top' => 'Complete Your Profile',
        'weather' => 'Unknown',
        'season' => 'Unknown',
        'alternatives' => [],
        'alert_level' => 'danger',
        'reason' => 'Please complete your farmer profile to get personalized recommendations.'
    ];
    $top = $rec['top'];
    $season = $rec['season'];
    $weather_desc = $rec['weather'];
    return; // Stop execution here
}

// Map strings directly from the users table schema
$soil = $profile['soil_type'] ?? 'unknown';
$water = $profile['water_source'] ?? 'unknown';

// 3. Get weather - Include get_weather.php with error handling
$weathercode = 0;
$data = null;
$current_user_location = $profile['location'] ?? '';

if (file_exists("../api/get_weather.php")) {
    include_once "../api/get_weather.php";
    if (isset($data) && isset($data['current'])) {
        $weathercode = $data['current']['weathercode'] ?? 0;
    } else {
        $weathercode = 0; // Default weather code
    }
} else {
    $weathercode = 0;
}

// 4. Get recommendation - Check if function exists
if (function_exists('get_recommendation')) {
    // Note: Passed $soil and $water as strings now. Make sure recommendation_logic.php expects strings!
    $rec = get_recommendation($soil, $water, $weathercode);
} else {
    $rec = [
        'top' => 'System Error',
        'weather' => 'Unknown',
        'season' => 'Unknown',
        'alternatives' => [],
        'alert_level' => 'danger',
        'reason' => 'Recommendation system not properly configured.'
    ];
}

$top = $rec['top'] ?? 'No recommendation';
$season = $rec['season'] ?? 'Unknown';
$weather_desc = $rec['weather'] ?? 'Unknown';

// 5. Save to history - Only if we have valid data and top crop is not an error message
if (isset($rec['top_id']) && $rec['top_id'] > 0 && isset($rec['top']) && $rec['top'] !== 'Complete Your Profile' && $rec['top'] !== 'System Error') {
    $top_id = $rec['top_id'] ?? 0;

    // Grab the string values (fallback to the user's profile strings)
    $match_soil = $rec['match_soil'] ?? $soil;
    $match_water = $rec['match_water'] ?? $water;
    $weath = $rec['weather'] ?? '';
    $seas = $rec['season'] ?? '';

    // Strip known emojis so it matches the DB ENUM perfectly
    $emojis = ['☀️', '⛅', '🌫️', '🌦️', '🌧️', '❄️', '⛈️'];
    $clean_weather = trim(str_replace($emojis, '', $weath));

    // Update query to match actual columns: match_soil and match_water
    $hist_stmt = $conn->prepare("
        INSERT INTO crop_history (farmer_id, crop_id, match_soil, match_water, match_weather, match_season) 
        VALUES (?, ?, ?, ?, ?, ?)");

    if ($hist_stmt) {
        // Change binds: 'iissss' = int, int, string, string, string, string
        $hist_stmt->bind_param("iissss", $user_id, $top_id, $match_soil, $match_water, $clean_weather, $seas);
        $hist_stmt->execute();
        $hist_stmt->close();
    }
}
?>