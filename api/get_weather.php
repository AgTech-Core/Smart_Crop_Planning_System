<?php
include '../includes/db_connect.php';

// Malaybalay, Bukidnon
$region = "Malaybalay, Bukidnon";

$regions = [
    "Malaybalay, Bukidnon" => ["lat" => 8.1575, "lon" => 125.1282]
];

$lat = $regions[$region]['lat'];
$lon = $regions[$region]['lon'];

// Build API URL
$url = "https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current=temperature_2m,rain,windspeed_10m,weathercode&daily=temperature_2m_max,temperature_2m_min,rain_sum,weathercode&timezone=Asia/Manila&forecast_days=5";

// Fetch data
$response = file_get_contents($url);
$data = json_decode($response, true);
$weather = $data;
?>