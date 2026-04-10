<?php
// Database connection

$host     = "localhost";
$dbname   = "smartcrop_db";
$username = "root";
$password = "";

// Suppress mysqli from throwing uncaught exceptions on connection failure
mysqli_report(MYSQLI_REPORT_OFF);

// Attempt connection
$conn = @mysqli_connect($host, $username, $password, $dbname);

// Handle connection failure gracefully
if (!$conn) {
    $is_api = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');

    if ($is_api) {
        // Return JSON error for API routes
        header('Content-Type: application/json');
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable. Please try again later.']);
    } else {
        // Show a friendly HTML error page for browser requests
        http_response_code(503);
        echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Unavailable — SmartCrop</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Poppins", sans-serif;
            background: #f4f7f0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            color: #2d4a1e;
        }
        .error-box {
            background: #fff;
            border-radius: 12px;
            padding: 48px 40px;
            max-width: 440px;
            width: 90%;
            text-align: center;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            border-top: 5px solid #a6d841;
        }
        .error-icon { font-size: 52px; margin-bottom: 16px; }
        h1 { font-size: 22px; font-weight: 600; margin-bottom: 10px; }
        p  { font-size: 14px; color: #556b3a; line-height: 1.6; margin-bottom: 24px; }
        a  {
            display: inline-block;
            padding: 10px 24px;
            background: #a6d841;
            color: #1a3300;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            font-size: 14px;
        }
        a:hover { background: #96c439; }
    </style>
</head>
<body>
    <div class="error-box">
        <div class="error-icon">🌿</div>
        <h1>We\'ll be right back</h1>
        <p>SmartCrop is temporarily unable to connect to the database.<br>
           Please make sure MySQL is running, then try again.</p>
        <a href="javascript:location.reload()">Retry</a>
    </div>
</body>
</html>';
    }
    exit();
}
?>