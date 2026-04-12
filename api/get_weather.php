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

// Map weathercode to readable condition
function getWeatherCondition($code) {
    if ($code == 0) return "Clear sky ☀️";
    if (in_array($code, [1,2,3])) return "Partly cloudy ⛅";
    if (in_array($code, [45,48])) return "Foggy 🌫️";
    if (in_array($code, [51,53,55])) return "Drizzle 🌦️";
    if (in_array($code, [61,63,65])) return "Rain 🌧️";
    if (in_array($code, [71,73,75])) return "Snow ❄️";
    if (in_array($code, [80,81,82])) return "Rain showers 🌧️";
    if ($code == 95) return "Thunderstorm ⛈️";
    return "Unknown";
}
?>