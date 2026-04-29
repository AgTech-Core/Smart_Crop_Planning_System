<?php
// includes/recommendation_logic.php - Updated for new schema

/**
 * Get current season based on month
 */
function getSeason()
{
    $month = (int) date("n");
    return ($month >= 5 && $month <= 10) ? "wet" : "dry";
}

/**
 * Map Open-Meteo weather codes to conditions
 * NOTE: Removed emojis from strings to match the SQL ENUM constraints in 'crop_history'
 */
if (!function_exists('getWeatherCondition')) {
    function getWeatherCondition($code)
    {
        $conditions = [
            0 => "Clear sky",
            1 => "Partly cloudy",
            2 => "Partly cloudy",
            3 => "Partly cloudy",
            45 => "Foggy",
            48 => "Foggy",
            51 => "Drizzle",
            53 => "Drizzle",
            55 => "Drizzle",
            61 => "Rain",
            63 => "Rain",
            65 => "Rain",
            71 => "Snow",
            73 => "Snow",
            75 => "Snow",
            80 => "Rain showers",
            81 => "Rain showers",
            82 => "Rain showers",
            95 => "Thunderstorm"
        ];
        return $conditions[$code] ?? "Unknown";
    }
}

/**
 * Core Recommendation Engine
 */
function get_recommendation($conn, $user_id, $weather_code = 0)
{
    global $conn;
    // 1. Fetch User Profile (New Schema: data is directly in 'users')
    $user_query = "SELECT soil_type, water_source FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($user_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $user_soil = $user['soil_type'] ?? '';
    $user_water = $user['water_source'] ?? '';

    // 2. Setup environment variables
    $month_now = (int) date("n");
    $season = getSeason();
    $weather_desc = getWeatherCondition($weather_code);

    /**
     * 3. NEW SQL QUERY:
     * - Joins 'crop_planting_months' (replacing the old calendar tables)
     * - Matches soil/water based on VARCHAR strings (new schema requirement)
     */
    $query = "
        SELECT DISTINCT c.crop_id, c.crop_name, c.description, c.image
        FROM crops c
        JOIN crop_planting_months cpm ON c.crop_id = cpm.crop_id
        LEFT JOIN crop_soil_requirements csr ON c.crop_id = csr.crop_id
        LEFT JOIN crop_water_requirements cwr ON c.crop_id = cwr.crop_id
        WHERE cpm.month_at = ? 
        AND (csr.soil_type IS NULL OR csr.soil_type = ?)
        AND (cwr.water_source IS NULL OR cwr.water_source = ?)
        ORDER BY cpm.month_type ASC, c.crop_name ASC
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $month_now, $user_soil, $user_water);
    $stmt->execute();
    $result = $stmt->get_result();

    $recommended = [];
    while ($row = $result->fetch_assoc()) {
        $recommended[] = [
            'id' => $row['crop_id'],
            'name' => $row['crop_name'],
            'desc' => $row['description'],
            'image' => $row['image']
        ];
    }

    if (!empty($recommended)) {
        return [
            "top" => $recommended[0]['name'],
            "top_id" => $recommended[0]['id'],
            "top_desc" => $recommended[0]['desc'],
            "top_image" => $recommended[0]['image'],
            "alternatives" => $recommended,
            "season" => $season,
            "weather" => $weather_desc,
            "match_soil" => $user_soil,
            "match_water" => $user_water
        ];
    }

    return [
        "top" => "none",
        "alternatives" => [],
        "season" => $season,
        "weather" => $weather_desc
    ];
}
?>