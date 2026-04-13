<?php

function getSeason() {
    $month = date("n");

    if ($month >= 5 && $month <= 10) {
        return "wet";
    } else {
        return "dry";
    }
}

function getWeatherCondition($weathercode) {

    if ($weathercode == 0) return "sunny";

    if ($weathercode >= 1 && $weathercode <= 3)
        return "partly cloudy";

    if ($weathercode == 45 || $weathercode == 48)
        return "foggy";

    if ($weathercode >= 51 && $weathercode <= 55)
        return "drizzle";

    if ($weathercode >= 61 && $weathercode <= 65)
        return "rain";

    if ($weathercode >= 80 && $weathercode <= 82)
        return "rain";

    if ($weathercode == 95)
        return "thunderstorm";

    return "unknown";
}

function get_recommendation($soil, $water, $weathercode) {

    $season = getSeason();
    $weather = getWeatherCondition($weathercode);

    $crops = [

        "Rice" => [
            "soil" => ["clay", "loam"],
            "season" => "wet",
            "water" => ["irrigation", "rainfall"],
            "weather" => ["rain", "drizzle"]
        ],

        "Corn" => [
            "soil" => ["loam", "sandy"],
            "season" => "dry",
            "water" => ["irrigation"],
            "weather" => ["sunny", "partly cloudy"]
        ],

        "Vegetables" => [
            "soil" => ["loam"],
            "season" => "dry",
            "water" => ["irrigation"],
            "weather" => ["sunny"]
        ],

        "Mungbean" => [
            "soil" => ["sandy", "loam"],
            "season" => "dry",
            "water" => ["rainfall"],
            "weather" => ["sunny", "partly cloudy"]
        ],

        "Sugarcane" => [
            "soil" => ["loam", "clay"],
            "season" => "wet",
            "water" => ["irrigation", "rainfall"],
            "weather" => ["rain", "drizzle"]
        ],

        "Kamote" => [
            "soil" => ["sandy", "loam"],
            "season" => "dry",
            "water" => ["rainfall"],
            "weather" => ["sunny"]
        ],

        "Peanut" => [
            "soil" => ["sandy"],
            "season" => "dry",
            "water" => ["rainfall"],
            "weather" => ["sunny", "partly cloudy"]
        ]
    ];

    $recommended = [];

    foreach ($crops as $crop => $rules) {
        if (
            in_array($soil, $rules["soil"]) &&
            in_array($water, $rules["water"]) &&
            in_array($weather, $rules["weather"]) &&
            $season == $rules["season"]
        ) {
            $recommended[] = $crop;
        }
    }

    if (!empty($recommended)) {
        return [
            "top" => $recommended[0],
            "alternatives" => $recommended,
            "season" => $season,
            "weather" => $weather
        ];
    } else {
        return [
            "top" => "No recommendation available",
            "alternatives" => [],
            "season" => $season,
            "weather" => $weather
        ];
    }
}
?>