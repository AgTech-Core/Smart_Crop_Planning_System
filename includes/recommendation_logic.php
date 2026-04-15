<?php
// includes/recommendation_logic.php

/**
 * Get current season based on month
 */
function getSeason() {
    $month = date("n");
    if ($month >= 5 && $month <= 10) {
        return "wet";
    } else {
        return "dry";
    }
}

/**
 * Map Open-Meteo weather codes to conditions
 */
if (!function_exists('getWeatherCondition')) {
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
}

/**
 * Main Recommendation Logic
 */
function get_recommendation($soil, $water, $weathercode) {
    global $conn;
    
    $season = getSeason();
    $weather_desc = getWeatherCondition($weathercode);
    $month_now = date('n');

    // Fetch the IDs for the user's specific soil and water profile
    $st_res = mysqli_query($conn, "SELECT id FROM soil_types WHERE LOWER(type_name) = LOWER('$soil') LIMIT 1");
    $user_soil_id = ($st_res && $row = mysqli_fetch_assoc($st_res)) ? $row['id'] : null;

    $ws_res = mysqli_query($conn, "SELECT id FROM water_sources WHERE LOWER(source_name) = LOWER('$water') LIMIT 1");
    $user_water_id = ($ws_res && $row = mysqli_fetch_assoc($ws_res)) ? $row['id'] : null;

    // A crop is recommended if:
    // 1. It is in the planting calendar for THIS month AND
    // 2. (The user's soil is listed in its Relational Soil Requirements OR its Soil Requirements are globally empty/null) AND
    // 3. (The user's water is listed in its Relational Water Requirements OR its Water Requirements are globally empty/null OR user has 'both')

    $query = "
        SELECT DISTINCT c.crop_id, c.crop_name 
        FROM crops c
        JOIN calendar cal ON c.crop_id = cal.crop_id
        JOIN calendar_months cm ON cal.calendar_id = cm.calendar_id
        
        -- Left Join to requirements to allow for 'null/empty' means 'any'
        LEFT JOIN crop_soil_requirements csr ON c.crop_id = csr.crop_id
        LEFT JOIN crop_water_requirements cwr ON c.crop_id = cwr.crop_id
        
        WHERE cm.month_at = ?
        AND (csr.soil_type_id IS NULL OR csr.soil_type_id = ?)
        AND (cwr.water_source_id IS NULL OR cwr.water_source_id = ? OR ? = (SELECT id FROM water_sources WHERE source_name = 'both'))
    ";

    $stmt = $conn->prepare($query);
    // User Water Source 'both' handles any requirement, so we check if the user's water_id is the ID for 'both'
    $stmt->bind_param("iiii", $month_now, $user_soil_id, $user_water_id, $user_water_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $recommended = [];
    while ($row = $result->fetch_assoc()) {
        $recommended[] = [
            'id' => $row['crop_id'],
            'name' => $row['crop_name']
        ];
    }

    if (!empty($recommended)) {
        return [
            "top" => $recommended[0]['name'],
            "top_id" => $recommended[0]['id'],
            "alternatives" => $recommended,
            "season" => $season,
            "weather" => $weather_desc,
            "match_soil_id" => $user_soil_id,
            "match_water_id" => $user_water_id
        ];
    } else {
        // Fallback to Rice (ID 2) if no specific matches found
        return [
            "top" => "Rice (Seasonal Fallback)",
            "top_id" => 2,
            "alternatives" => [["id" => 2, "name" => "Rice"]],
            "season" => $season,
            "weather" => $weather_desc
        ];
    }
}
?>