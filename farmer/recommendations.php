<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);


include "../includes/db_connect.php";
include "../api/crop_recommend.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include "../includes/header.php";
?>

<h2>Crop Recommendation</h2>

<p><strong>Soil:</strong> <?php echo $soil; ?></p>
<p><strong>Water:</strong> <?php echo $water; ?></p>
<p><strong>Weather:</strong> <?php echo $weather; ?></p>
<p><strong>Season:</strong> <?php echo $season; ?></p>

<h3>Top Recommendation:</h3>
<p><?php echo $top; ?></p>

<h3>Alternative Crops:</h3>
<ul>
<?php
foreach ($rec['alternatives'] as $alt) {
    echo "<li>$alt</li>";
}
?>
</ul>

<h3>History:</h3>
<?php
$query = "SELECT * FROM crop_history WHERE farmer_id = '$user_id' ORDER BY date_generated DESC LIMIT 5";
$result = mysqli_query($conn, $query);

while ($row = mysqli_fetch_assoc($result)) {
    echo "<p>{$row['recommended_crop']} - {$row['date_generated']}</p>";
}
?>

<?php include "../includes/footer.php"; ?>