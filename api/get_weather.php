<?php
// Removed the db_connect.php include because this file doesn't query the DB, 
// and the parent file (crop_recommend.php) already handles the connection.

// Default location (Malaybalay)
$lat = 8.1575;
$lon = 125.1282;
$region = "Malaybalay, Bukidnon";

// Check for location provided by the including file
$search_query = "";
if (isset($current_user_location) && !empty($current_user_location)) {
    $search_query = trim($current_user_location);
} elseif (isset($user_location) && !empty($user_location)) {
    $search_query = trim($user_location);
}

// Create a context with a timeout (2 seconds) to prevent hanging on slow internet
$ctx = stream_context_create(['http' => ['timeout' => 2]]);

if (!empty($search_query)) {
    $search_url = "https://geocoding-api.open-meteo.com/v1/search?name=" . urlencode($search_query) . "&count=1&language=en&format=json";
    $search_response = @file_get_contents($search_url, false, $ctx);
    if ($search_response) {
        $search_data = json_decode($search_response, true);
        if (!empty($search_data['results'][0])) {
            $lat = $search_data['results'][0]['latitude'];
            $lon = $search_data['results'][0]['longitude'];
            $geo_name = $search_data['results'][0]['name'];
            $admin1 = $search_data['results'][0]['admin1'] ?? '';
            $region = $geo_name . ($admin1 ? ", $admin1" : "");
        }
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cache_key = "weather_" . md5($lat . "_" . $lon);
$cache_time_key = $cache_key . "_time";

if (isset($_SESSION[$cache_key]) && isset($_SESSION[$cache_time_key]) && (time() - $_SESSION[$cache_time_key] < 3600)) {
    $data = $_SESSION[$cache_key];
} else {
    // Build Weather API URL
    $url = "https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current=temperature_2m,wind_speed_10m,rain,weathercode&daily=weathercode,temperature_2m_max,temperature_2m_min,rain_sum&timezone=Asia/Manila&forecast_days=5";

    // Wrap in error check — graceful offline handling
    $response = @file_get_contents($url, false, $ctx);

    if (!$response) {
        // Offline or API failed — show friendly message, don't crash
        $data = null;
        $weather = null;
        $alert_level = "offline";
        $alert_message = "No internet connection. Weather data unavailable. Please connect to the internet for live updates.";
        $alert_color = "#95a5a6";
        $alert_icon = "🌐";
        $alert_label = "CONNECTION ERROR";
    } else {
        $data = json_decode($response, true);
        // Cache the successful response
        $_SESSION[$cache_key] = $data;
        $_SESSION[$cache_time_key] = time();
    }
}

if ($data) {

    // Fallback if API returns error
    if (!$data || isset($data['error'])) {
        $data = [
            'current' => [
                'temperature_2m' => '--',
                'wind_speed_10m' => '--',
                'rain' => 0,
                'weathercode' => 0
            ],
            'daily' => [
                'time' => [],
                'weathercode' => [],
                'temperature_2m_max' => [],
                'temperature_2m_min' => [],
                'rain_sum' => []
            ]
        ];
    }

    $weather = $data;

    // Alert detection
    $weathercode = $data['current']['weathercode'] ?? 0;

    if ($weathercode == 95) {
        $alert_level = "danger";
        $alert_message = "Storm detected in your area. Do not plant. Stay safe.";
        $alert_color = "#c0392b";
        $alert_icon = "🔴";
        $alert_label = "STORM ALERT";
    } elseif (in_array($weathercode, [80, 81, 82])) {
        $alert_level = "warning";
        $alert_message = "Heavy rain detected in your area. Consider delaying planting activities.";
        $alert_color = "#e67e22";
        $alert_icon = "🔶";
        $alert_label = "WEATHER WARNING";
    } elseif ($weathercode >= 51 && $weathercode <= 65) {
        $alert_level = "advisory";
        $alert_message = "Light rain detected in your area. Plan your planting accordingly.";
        $alert_color = "#f1c40f";
        $alert_icon = "⚠️";
        $alert_label = "ADVISORY";
    } else {
        $alert_level = "clear";
        $alert_message = "Weather is good for planting today!";
        $alert_color = "#27ae60";
        $alert_icon = "✅";
        $alert_label = "";
    }
}

// Map weathercode to readable condition
if (!function_exists('getWeatherCondition')) {
    function getWeatherCondition($code)
    {
        if ($code == 0)
            return "Clear sky ☀️";
        if (in_array($code, [1, 2, 3]))
            return "Partly cloudy ⛅";
        if (in_array($code, [45, 48]))
            return "Foggy 🌫️";
        if (in_array($code, [51, 53, 55]))
            return "Drizzle 🌦️";
        if (in_array($code, [61, 63, 65]))
            return "Rain 🌧️";
        if (in_array($code, [71, 73, 75]))
            return "Snow ❄️";
        if (in_array($code, [80, 81, 82]))
            return "Rain showers 🌧️";
        if ($code == 95)
            return "Thunderstorm ⛈️";
        return "Unknown";
    }
}
?>