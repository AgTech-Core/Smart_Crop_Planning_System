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
 * Get Alert Level from weather code (Julia's alert logic)
 * Returns: 'danger', 'warning', or 'normal'
 */
function getAlertLevel($weathercode) {
    // DANGER — Thunderstorm or heavy rain showers
    if ($weathercode == 95 || $weathercode == 82) {
        return 'danger';
    }
    // WARNING — Moderate rain, rain showers, drizzle
    if (in_array($weathercode, [61, 63, 65, 80, 81])) {
        return 'warning';
    }
    // NORMAL — Everything else
    return 'normal';
}

/**
 * Main Recommendation Logic
 */
function get_recommendation($soil, $water, $weathercode) {
    global $conn;

    $season = getSeason();
    $weather_desc = getWeatherCondition($weathercode);
    $alert_level = getAlertLevel($weathercode);
    $month_now = date('n');

    // -------------------------------------------------------
    // ALERT AWARENESS — Week 4 Addition
    // -------------------------------------------------------

    // DANGER: Storm detected — do not recommend anything
    if ($alert_level === 'danger') {
        return [
            "top"          => "none",
            "top_id"       => null,
            "alternatives" => [],
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "danger",
            "reason"       => "Storm detected in your area. Not safe to plant this week. Please wait for the weather to clear."
        ];
    }

    // -------------------------------------------------------
    // Fetch soil and water IDs from DB
    // -------------------------------------------------------

    $st_res = mysqli_query($conn, "SELECT id FROM soil_types WHERE LOWER(type_name) = LOWER('$soil') LIMIT 1");
    $user_soil_id = ($st_res && $row = mysqli_fetch_assoc($st_res)) ? $row['id'] : null;

    $ws_res = mysqli_query($conn, "SELECT id FROM water_sources WHERE LOWER(source_name) = LOWER('$water') LIMIT 1");
    $user_water_id = ($ws_res && $row = mysqli_fetch_assoc($ws_res)) ? $row['id'] : null;

    // -------------------------------------------------------
    // WARNING: Heavy rain — only rain-tolerant crops
    // -------------------------------------------------------

    if ($alert_level === 'warning') {
        $query = "
            SELECT DISTINCT c.crop_id, c.crop_name
            FROM crops c
            JOIN calendar cal ON c.crop_id = cal.crop_id
            JOIN calendar_months cm ON cal.calendar_id = cm.calendar_id
            LEFT JOIN crop_soil_requirements csr ON c.crop_id = csr.crop_id
            LEFT JOIN crop_water_requirements cwr ON c.crop_id = cwr.crop_id
            WHERE cm.month_at = ?
            AND (csr.soil_type_id IS NULL OR csr.soil_type_id = ?)
            AND (cwr.water_source_id IS NULL OR cwr.water_source_id = ? OR ? = (SELECT id FROM water_sources WHERE source_name = 'both'))
            AND c.rain_tolerant = 1
        ";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("iiii", $month_now, $user_soil_id, $user_water_id, $user_water_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $recommended = [];
        while ($row = $result->fetch_assoc()) {
            $recommended[] = [
                'id'   => $row['crop_id'],
                'name' => $row['crop_name']
            ];
        }

        if (!empty($recommended)) {
            return [
                "top"          => $recommended[0]['name'],
                "top_id"       => $recommended[0]['id'],
                "alternatives" => $recommended,
                "season"       => $season,
                "weather"      => $weather_desc,
                "alert_level"  => "warning",
                "reason"       => "Heavy rain expected — only crops that can withstand wet conditions are shown."
            ];
        } else {
            return [
                "top"          => "none",
                "top_id"       => null,
                "alternatives" => [],
                "season"       => $season,
                "weather"      => $weather_desc,
                "alert_level"  => "warning",
                "reason"       => "Heavy rain expected and no rain-tolerant crops match your profile this month. Consider waiting for better conditions."
            ];
        }
    }

    // -------------------------------------------------------
    // NORMAL: original Week 3 logic runs here
    // -------------------------------------------------------

    $query = "
        SELECT DISTINCT c.crop_id, c.crop_name 
        FROM crops c
        JOIN calendar cal ON c.crop_id = cal.crop_id
        JOIN calendar_months cm ON cal.calendar_id = cm.calendar_id
        LEFT JOIN crop_soil_requirements csr ON c.crop_id = csr.crop_id
        LEFT JOIN crop_water_requirements cwr ON c.crop_id = cwr.crop_id
        WHERE cm.month_at = ?
        AND (csr.soil_type_id IS NULL OR csr.soil_type_id = ?)
        AND (cwr.water_source_id IS NULL OR cwr.water_source_id = ? OR ? = (SELECT id FROM water_sources WHERE source_name = 'both'))
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("iiii", $month_now, $user_soil_id, $user_water_id, $user_water_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $recommended = [];
    while ($row = $result->fetch_assoc()) {
        $recommended[] = [
            'id'   => $row['crop_id'],
            'name' => $row['crop_name']
        ];
    }

    if (!empty($recommended)) {
        return [
            "top"          => $recommended[0]['name'],
            "top_id"       => $recommended[0]['id'],
            "alternatives" => $recommended,
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "normal",
            "match_soil_id"  => $user_soil_id,
            "match_water_id" => $user_water_id
        ];
    } else {
        // Fallback to Rice (ID 2) if no specific matches found
        return [
            "top"          => "Rice (Seasonal Fallback)",
            "top_id"       => 2,
            "alternatives" => [["id" => 2, "name" => "Rice"]],
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "normal"
        ];
    }
}
?>