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
 * Get Alert Level from weather code
 * Returns: 'danger', 'warning', or 'normal'
 */
function getAlertLevel($weathercode) {
    if ($weathercode == 95 || $weathercode == 82) {
        return 'danger';
    }
    if (in_array($weathercode, [61, 63, 65, 80, 81])) {
        return 'warning';
    }
    return 'normal';
}

/**
 * Main Recommendation Logic
 */
function get_recommendation($user_soil_id, $user_water_id, $weathercode) {
    global $conn;

    $season       = getSeason();
    $weather_desc = getWeatherCondition($weathercode);
    $alert_level  = getAlertLevel($weathercode);
    $month_now    = date('n');

    // -------------------------------------------------------
    // SAFETY CHECK — if profile is incomplete, return message
    // -------------------------------------------------------
    if (empty($user_soil_id) || empty($user_water_id)) {
        return [
            "top"          => "none",
            "top_id"       => null,
            "alternatives" => [],
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "normal",
            "reason"       => "Please complete your Farmer Profile — set your soil type and water source to get crop recommendations."
        ];
    }

    // -------------------------------------------------------
    // DANGER: Storm detected — do not recommend anything
    // -------------------------------------------------------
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
    // WARNING: Heavy rain — only rain-tolerant crops
    // -------------------------------------------------------
    if ($alert_level === 'warning') {
        $query = "
            SELECT DISTINCT c.crop_id, c.crop_name, c.description, c.image, cal.notes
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

        // Safety check — if query fails
        if (!$stmt) {
            return [
                "top"          => "none",
                "top_id"       => null,
                "alternatives" => [],
                "season"       => $season,
                "weather"      => $weather_desc,
                "alert_level"  => "warning",
                "reason"       => "Database error: " . $conn->error
            ];
        }

        $stmt->bind_param("iiii", $month_now, $user_soil_id, $user_water_id, $user_water_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $recommended = [];
        while ($row = $result->fetch_assoc()) {
            $recommended[] = [
                'id'   => $row['crop_id'],
                'name' => $row['crop_name'],
                'desc' => $row['description'],
                'image'=> $row['image'],
                'notes'=> $row['notes']
            ];
        }
        $stmt->close();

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
    // NORMAL: regular recommendation logic
    // -------------------------------------------------------
    $query = "
        SELECT DISTINCT c.crop_id, c.crop_name, c.description, c.image, cal.notes 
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

    // Safety check — if query fails
    if (!$stmt) {
        return [
            "top"          => "none",
            "top_id"       => null,
            "alternatives" => [],
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "normal",
            "reason"       => "Database error: " . $conn->error
        ];
    }

    $stmt->bind_param("iiii", $month_now, $user_soil_id, $user_water_id, $user_water_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $recommended = [];
    while ($row = $result->fetch_assoc()) {
        $recommended[] = [
            'id'   => $row['crop_id'],
            'name' => $row['crop_name'],
            'desc' => $row['description'],
            'image'=> $row['image'],
            'notes'=> $row['notes']
        ];
    }
    $stmt->close();

    if (!empty($recommended)) {
        return [
            "top"          => $recommended[0]['name'],
            "top_id"       => $recommended[0]['id'],
            "top_desc"     => $recommended[0]['desc'],
            "top_notes"    => $recommended[0]['notes'],
            "top_image"    => $recommended[0]['image'],
            "alternatives" => $recommended,
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "normal",
            "match_soil_id"  => $user_soil_id,
            "match_water_id" => $user_water_id
        ];
    } else {
        return [
            "top"          => "none",
            "top_id"       => null,
            "alternatives" => [],
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "normal",
            "reason"       => "No results match your soil type and water source for this month's conditions."
        ];
    }
}
?>