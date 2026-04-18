<?php
// api/crop_recommend.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../includes/db_connect.php";
require_once "../includes/recommendation_logic.php";

// 1. Auth Check - Redirect to dashboard login and fix path
if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized');
}

$user_id = $_SESSION['user_id'];

// 2. Get farmer profile - FETCH IDs AND NAMES
$q = "SELECT fp.soil_type_id, fp.water_source_id, st.type_name as soil_name, ws.source_name as water_name 
      FROM farmer_profiles fp
      LEFT JOIN soil_types st ON fp.soil_type_id = st.id
      LEFT JOIN water_sources ws ON fp.water_source_id = ws.id
      WHERE fp.user_id = ?";
$stmt = $conn->prepare($q);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$farmer = $stmt->get_result()->fetch_assoc();

if (!$farmer) {
    exit('Profile not found. Please complete your profile first.');
}

$soil_id  = $farmer['soil_type_id']  ?? null;
$water_id = $farmer['water_source_id'] ?? null;
$soil     = $farmer['soil_name']       ?? 'Unknown';
$water    = $farmer['water_name']      ?? 'Unknown';

if (!$soil_id || !$water_id) {
    exit('Profile incomplete. Please set your soil type and water source in your profile first.');
}

// 3. Get weather - Include get_weather.php and use its $data variable
include_once "get_weather.php"; 
// The variable in get_weather.php is $data
$weathercode = $data['current']['weathercode'] ?? 0;

// 4. Get recommendation - This now queries the DB using IDs
$rec = get_recommendation($soil_id, $water_id, $weathercode);

$top = $rec['top'];
$season = $rec['season'];
$weather_desc = $rec['weather'];

// 5. Save to history - RELATIONAL ATOMIC COLUMNS
$top_id = $rec['top_id'];
$s_id   = $rec['match_soil_id'];
$w_id   = $rec['match_water_id'];
$weath  = $rec['weather'];
$seas   = $rec['season'];

$hist_stmt = $conn->prepare("
    INSERT INTO crop_history (farmer_id, crop_id, match_soil_id, match_water_id, match_weather, match_season) 
    VALUES (?, ?, ?, ?, ?, ?)");
$hist_stmt->bind_param("iiiiss", $user_id, $top_id, $s_id, $w_id, $weath, $seas);
$hist_stmt->execute();
$hist_stmt->close();
?>