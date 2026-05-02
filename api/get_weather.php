<?php
// api/get_weather.php – with humidity and offline fallback
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Default location
$lat = 8.1575;
$lon = 125.1282;
$region = "Malaybalay, Bukidnon";

// If location is provided by the page that includes this file
if (isset($current_user_location) && !empty($current_user_location)) {
    $search_query = trim($current_user_location);
    
    // Automatically append Bukidnon for accuracy since the system is localized
    if (stripos($search_query, 'bukidnon') === false) {
        $search_query .= ", Bukidnon";
    }
    
    $ctx = stream_context_create(['http' => ['timeout' => 3]]);
    $search_url = "https://geocoding-api.open-meteo.com/v1/search?name=" . urlencode($search_query) . "&count=1&format=json";
    $json = @file_get_contents($search_url, false, $ctx);
    if ($json) {
        $data = json_decode($json, true);
        if (!empty($data['results'][0])) {
            $lat = $data['results'][0]['latitude'];
            $lon = $data['results'][0]['longitude'];
            $region = $data['results'][0]['name'] . ", " . ($data['results'][0]['admin1'] ?? '');
        }
    }
}

// Cache key
$cache_key = "weather_" . md5("$lat,$lon");
if (isset($_SESSION[$cache_key]) && (time() - ($_SESSION[$cache_key . '_time'] ?? 0) < 3600)) {
    $data = $_SESSION[$cache_key];
} else {
    $url = "https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current=temperature_2m,relative_humidity_2m,wind_speed_10m,rain,weathercode&daily=weathercode,temperature_2m_max,temperature_2m_min&timezone=Asia/Manila&forecast_days=5";
    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $response = @file_get_contents($url, false, $ctx);
    if ($response === false) {
        $data = null;
    } else {
        $data = json_decode($response, true);
        $_SESSION[$cache_key] = $data;
        $_SESSION[$cache_key . '_time'] = time();
    }
}

// Fallback if offline or error
if (!$data || isset($data['error'])) {
    $data = [
        'current' => ['temperature_2m' => '--', 'relative_humidity_2m' => '--', 'wind_speed_10m' => '--', 'weathercode' => 0],
        'daily' => ['weathercode' => [], 'temperature_2m_max' => [], 'temperature_2m_min' => []]
    ];
}

// Helper function (if not already defined)
if (!function_exists('getWeatherCondition')) {
    function getWeatherCondition($code) {
        $map = [0=>'Clear',1=>'Partly cloudy',2=>'Partly cloudy',3=>'Partly cloudy',45=>'Fog',48=>'Fog',51=>'Drizzle',53=>'Drizzle',55=>'Drizzle',61=>'Rain',63=>'Rain',65=>'Rain',71=>'Snow',73=>'Snow',75=>'Snow',80=>'Rain showers',81=>'Rain showers',82=>'Rain showers',95=>'Thunderstorm'];
        return $map[$code] ?? 'Unknown';
    }
}
?>