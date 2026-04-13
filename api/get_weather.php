<?php
include '../includes/db_connect.php';

// Default location if nothing matches
$lat = 8.1575; 
$lon = 125.1282;
// Check for location provided by the including file (dashboard.php uses $current_user_location)
$search_query = "";
if (isset($current_user_location) && !empty($current_user_location)) {
    $search_query = trim($current_user_location);
} elseif (isset($user_location) && !empty($user_location)) {
    $search_query = trim($user_location);
}

if (!empty($search_query)) {
    // 1. Search for coordinates using Open-Meteo Geocoding API
    $search_url = "https://geocoding-api.open-meteo.com/v1/search?name=" . urlencode($search_query) . "&count=1&language=en&format=json";
    
    // Using a simple timeout/suppress errors just in case
    $search_response = @file_get_contents($search_url);
    
    if ($search_response) {
        $search_data = json_decode($search_response, true);
        
        if (!empty($search_data['results'][0])) {
            $lat    = $search_data['results'][0]['latitude'];
            $lon    = $search_data['results'][0]['longitude'];
            $name   = $search_data['results'][0]['name'];
            $admin1 = $search_data['results'][0]['admin1'] ?? '';
            $region = $name . ($admin1 ? ", $admin1" : "");
        }
    }
}

// 2. Build Weather API URL using either detected or default coordinates
$url = "https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current=temperature_2m,rain,windspeed_10m,weathercode&daily=temperature_2m_max,temperature_2m_min,rain_sum,weathercode&timezone=Asia/Manila&forecast_days=5";


// Fetch data
$response = file_get_contents($url);
$data = json_decode($response, true);
$weather = $data;
?>