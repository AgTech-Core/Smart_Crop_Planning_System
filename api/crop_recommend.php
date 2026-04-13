<?php

include "../includes/db_connect.php";
include_once "../includes/recommendation_logic.php";
include_once "get_weather.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get farmer profile
$query = "SELECT * FROM farmer_profile WHERE user_id = '$user_id'";
$result = mysqli_query($conn, $query);
$farmer = mysqli_fetch_assoc($result);

$soil = $farmer['soil_type'];
$water = $farmer['water_source'];

// Get weather
$weathercode = $weather['current_weather']['weathercode'];

// Get recommendation
$rec = get_recommendation($soil, $water, $weathercode);

$top = $rec['top'];
$season = $rec['season'];
$weather = $rec['weather'];

// Save to history
$reason = "Matched soil: $soil, water: $water, weather: $weather, season: $season";

mysqli_query($conn, "
    INSERT INTO crop_history (farmer_id, recommended_crop, reason, date_generated)
    VALUES ('$user_id', '$top', '$reason', NOW())
");

?>