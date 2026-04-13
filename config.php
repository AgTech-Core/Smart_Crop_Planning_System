<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Settings
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'smartcrop_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Open-Meteo Settings
define('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast');

// System Settings
define('SYSTEM_NAME', 'SmartCrop');
define('BASE_URL', 'http://localhost/Smart_Crop_Planning_System');