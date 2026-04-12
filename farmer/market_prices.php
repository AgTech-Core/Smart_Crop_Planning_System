<?php
<<<<<<< HEAD
=======
// farmer/market_prices.php
require_once '../includes/header.php';
>>>>>>> d9035f0e39bee497d871892867e73f90482157c9
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}

$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';

$sql = "SELECT * FROM market_prices ORDER BY date_updated DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    $result = null;
}
?>
<<<<<<< HEAD
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgTech Core | Market Prices</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/farmer.css">
</head>
<body class="farmer-panel">
=======
<div class="farmer-panel">

>>>>>>> d9035f0e39bee497d871892867e73f90482157c9
<div class="layout-container">
    <?php $active_page = 'market_prices'; require_once '../includes/farmerSideBar.php'; ?>
    <main class="main-content">
        <header class="header-row">
            <h1>Market Prices</h1>

        </header>
        <section class="grid-container">
            <div class="dashboard-card" style="padding: 20px; grid-column: span 2;">
                <h3>💰 Current Market Prices</h3>
                <table style="width:100%; border-collapse:collapse; margin-top:15px;">
                    <tr style="background-color:#4a7c59; color:white;">
                        <th style="padding:10px; text-align:left;">Crop</th>
                        <th style="padding:10px; text-align:left;">Price</th>
                        <th style="padding:10px; text-align:left;">Unit</th>
                        <th style="padding:10px; text-align:left;">Date Updated</th>
                    </tr>
                    <?php
                    if ($result && mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            echo "<tr style='border-bottom:1px solid #ccc;'>
                                <td style='padding:10px;'>{$row['crop_name']}</td>
                                <td style='padding:10px;'>₱{$row['price']}</td>
                                <td style='padding:10px;'>{$row['unit']}</td>
                                <td style='padding:10px;'>{$row['date_updated']}</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='padding:10px; text-align:center;'>No market prices available yet</td></tr>";
                    }
                    ?>
                </table>
            </div>
        </section>
    </main>
</div>
<<<<<<< HEAD
</body>
</html>
=======

</div>
<?php require_once '../includes/footer.php'; ?>
>>>>>>> d9035f0e39bee497d871892867e73f90482157c9
