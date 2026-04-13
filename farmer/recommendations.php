<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "../includes/db_connect.php";
include "../api/crop_recommend.php";

// TEMPORARY (for testing if session not working)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Crop Recommendation</title>
</head>
<body>

<h1>🌾 Crop Recommendation</h1>

<h3>Current Conditions</h3>
<p><strong>Soil:</strong> <?php echo $soil; ?></p>
<p><strong>Water:</strong> <?php echo $water; ?></p>
<p><strong>Weather:</strong> <?php echo $recommendation['weather']; ?></p>
<p><strong>Season:</strong> <?php echo $recommendation['season']; ?></p>

<hr>

<h2>🌟 Top Recommendation</h2>
<p><strong><?php echo $recommendation['top']; ?></strong></p>

<hr>

<h3>🌱 Alternative Crops</h3>
<ul>
<?php 
if (!empty($recommendation['alternatives'])) {
    foreach ($recommendation['alternatives'] as $alt) {
        echo "<li>$alt</li>";
    }
} else {
    echo "<li>No alternative crops available</li>";
}
?>
</ul>

<hr>

<h3>📜 Recommendation History</h3>

<?php
$result = mysqli_query($conn, "
SELECT * FROM crop_history 
WHERE farmer_id = '$user_id'
ORDER BY date_generated DESC
LIMIT 5
");

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<p>".$row['recommended_crop']." - ".$row['date_generated']."</p>";
    }
} else {
    echo "<p>No history yet</p>";
}
?>

</body>
</html>