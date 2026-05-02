<?php
$mysqli = new mysqli('localhost', 'root', '', 'smartcrop_db');

// Add a test planting note to Rice
$mysqli->query("UPDATE crops SET planting_notes = 'Test Note: Make sure to maintain a water depth of 2-3 inches during the vegetative stage to suppress weeds and maximize growth.' WHERE crop_name = 'Rice'");

// Check if it worked
$result = $mysqli->query("SELECT crop_name, planting_notes FROM crops WHERE crop_name = 'Rice'");
if($row = $result->fetch_assoc()) {
    echo "Successfully updated " . $row['crop_name'] . "!\nNew Note: " . $row['planting_notes'];
}
