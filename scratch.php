<?php
$mysqli = new mysqli('localhost', 'root', '', 'smartcrop_db');
$result = $mysqli->query("SELECT crop_name, planting_notes FROM crops WHERE planting_notes IS NOT NULL AND planting_notes != '' LIMIT 5");
while($row = $result->fetch_assoc()) {
    print_r($row);
}
