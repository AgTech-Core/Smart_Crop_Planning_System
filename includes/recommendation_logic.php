<?php
// includes/recommendation_logic.php - Updated for new schema

function getSeason() {
    $month = (int) date("n");
    return ($month >= 5 && $month <= 10) ? "wet" : "dry";
}

if (!function_exists('getWeatherCondition')) {
    function getWeatherCondition($code) {
        $conditions = [
            0 => "Clear sky", 1 => "Partly cloudy", 2 => "Partly cloudy",
            3 => "Partly cloudy", 45 => "Foggy", 48 => "Foggy",
            51 => "Drizzle", 53 => "Drizzle", 55 => "Drizzle",
            61 => "Rain", 63 => "Rain", 65 => "Rain",
            71 => "Snow", 73 => "Snow", 75 => "Snow",
            80 => "Rain showers", 81 => "Rain showers", 82 => "Rain showers",
            95 => "Thunderstorm"
        ];
        return $conditions[$code] ?? "Unknown";
    }
}

function getAlertLevel($weathercode) {
    if ($weathercode == 95 || $weathercode == 82) return 'danger';
    if (in_array($weathercode, [61, 63, 65, 80, 81])) return 'warning';
    return 'normal';
}

function get_recommendation($user_soil, $user_water, $weathercode, $conn, $daily_weathercode = null) {

    // Normalize to lowercase so 'Loam', 'loamy', 'LOAM' all match
    $user_soil  = strtolower(trim($user_soil));
    $user_water = strtolower(trim($user_water));

    $season       = getSeason();
    $weather_desc = getWeatherCondition($weathercode);
    
    // Stability fix: Use the daily forecast (worst case) to determine alert level 
    // This prevents the recommendation from flipping if it's clear now but rain is expected today.
    $check_code  = ($daily_weathercode !== null) ? (int)$daily_weathercode : (int)$weathercode;
    $alert_level = getAlertLevel($check_code);
    
    $month_now    = (int) date('n');

    // SAFETY CHECK
    if (empty($user_soil) || empty($user_water)) {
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

    // DANGER
    if ($alert_level === 'danger') {
        return [
            "top"          => "none",
            "top_id"       => null,
            "alternatives" => [],
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "danger",
            "reason"       => "Storm detected in your area. Not safe to plant this week."
        ];
    }

    // WARNING
    if ($alert_level === 'warning') {
        $query = "
            SELECT DISTINCT c.crop_id, c.crop_name, c.description, c.image, c.planting_notes
            FROM crops c
            JOIN crop_planting_months cpm ON c.crop_id = cpm.crop_id
            LEFT JOIN crop_soil_requirements csr ON c.crop_id = csr.crop_id
            LEFT JOIN crop_water_requirements cwr ON c.crop_id = cwr.crop_id
            WHERE cpm.month_at = ?
            AND (csr.soil_type IS NULL OR LOWER(csr.soil_type) = ?)
            AND (cwr.water_source IS NULL OR LOWER(cwr.water_source) = ?)
            AND c.rain_tolerant = 1
            ORDER BY cpm.month_type ASC, c.crop_name ASC
        ";
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            return [
                "top" => "none", "top_id" => null, "alternatives" => [],
                "season" => $season, "weather" => $weather_desc,
                "alert_level" => "warning",
                "reason" => "Database error: " . $conn->error
            ];
        }
        $stmt->bind_param("iss", $month_now, $user_soil, $user_water);
        $stmt->execute();
        $result = $stmt->get_result();
        $recommended = [];
        while ($row = $result->fetch_assoc()) {
            $recommended[] = [
                'id'    => $row['crop_id'],
                'name'  => $row['crop_name'],
                'desc'  => $row['description'],
                'image' => $row['image'],
                'notes' => $row['planting_notes']
            ];
        }
        $stmt->close();

        if (!empty($recommended)) {
            return [
                "top"          => $recommended[0]['name'],
                "top_id"       => $recommended[0]['id'],
                "top_desc"     => $recommended[0]['desc'],
                "top_image"    => $recommended[0]['image'],
                "top_notes"    => $recommended[0]['notes'],
                "alternatives" => $recommended,
                "season"       => $season,
                "weather"      => $weather_desc,
                "alert_level"  => "warning",
                "match_soil"   => $user_soil,
                "match_water"  => $user_water,
                "reason"       => "Heavy rain expected — only rain-tolerant crops shown."
            ];
        } else {
            return [
                "top" => "none", "top_id" => null, "alternatives" => [],
                "season" => $season, "weather" => $weather_desc,
                "alert_level" => "warning",
                "reason" => "Heavy rain expected. We only recommend rain-tolerant crops during this time, but none currently match your farm's profile."
            ];
        }
    }

    // NORMAL
    $query = "
        SELECT DISTINCT c.crop_id, c.crop_name, c.description, c.image, c.planting_notes
        FROM crops c
        JOIN crop_planting_months cpm ON c.crop_id = cpm.crop_id
        LEFT JOIN crop_soil_requirements csr ON c.crop_id = csr.crop_id
        LEFT JOIN crop_water_requirements cwr ON c.crop_id = cwr.crop_id
        WHERE cpm.month_at = ?
        AND (csr.soil_type IS NULL OR LOWER(csr.soil_type) = ?)
        AND (cwr.water_source IS NULL OR LOWER(cwr.water_source) = ?)
        ORDER BY cpm.month_type ASC, c.crop_name ASC
    ";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        return [
            "top" => "none", "top_id" => null, "alternatives" => [],
            "season" => $season, "weather" => $weather_desc,
            "alert_level" => "normal",
            "reason" => "Database error: " . $conn->error
        ];
    }
    $stmt->bind_param("iss", $month_now, $user_soil, $user_water);
    $stmt->execute();
    $result = $stmt->get_result();
    $recommended = [];
    while ($row = $result->fetch_assoc()) {
        $recommended[] = [
            'id'    => $row['crop_id'],
            'name'  => $row['crop_name'],
            'desc'  => $row['description'],
            'image' => $row['image'],
            'notes' => $row['planting_notes']
        ];
    }
    $stmt->close();

    if (!empty($recommended)) {
        return [
            "top"          => $recommended[0]['name'],
            "top_id"       => $recommended[0]['id'],
            "top_desc"     => $recommended[0]['desc'],
            "top_image"    => $recommended[0]['image'],
            "top_notes"    => $recommended[0]['notes'],
            "alternatives" => $recommended,
            "season"       => $season,
            "weather"      => $weather_desc,
            "alert_level"  => "normal",
            "match_soil"   => $user_soil,
            "match_water"  => $user_water
        ];
    }

    return [
        "top"          => "none",
        "top_id"       => null,
        "alternatives" => [],
        "season"       => $season,
        "weather"      => $weather_desc,
        "alert_level"  => "normal",
        "reason"       => "No specific crops in our database match your soil, water, and seasonal profile for this month."
    ];
}
?>