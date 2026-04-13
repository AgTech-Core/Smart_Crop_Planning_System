<?php
include '../includes/db_connect.php';
session_start();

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
<?php require_once '../includes/header.php'; ?>

<div class="layout-container">
    <?php $active_page = 'market_prices'; require_once '../includes/farmerSideBar.php'; ?>
    <main class="main-content">
        <header class="header-row">
            <h1>Market Prices</h1>
        </header>

        <section class="grid-container">
            <div class="dashboard-card" style="grid-column: 1 / -1;">
                <div class="dashboard-card-header">💰 Current Market Prices</div>
                <div class="dashboard-card-body">
                    <table style="width:100%; border-collapse:collapse; margin-top:5px;">
                        <thead>
                            <tr style="background-color:#4a7c59; color:white;">
                                <th style="padding:12px 10px; text-align:left;">Crop</th>
                                <th style="padding:12px 10px; text-align:left;">Price</th>
                                <th style="padding:12px 10px; text-align:left;">Unit</th>
                                <th style="padding:12px 10px; text-align:left;">Date Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result && mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<tr style='border-bottom:1px solid #eee;'>
                                        <td style='padding:12px 10px;'>{$row['crop_name']}</td>
                                        <td style='padding:12px 10px; font-weight: 600; color: #2e7d32;'>₱" . number_format($row['price'], 2) . "</td>
                                        <td style='padding:12px 10px;'>{$row['unit']}</td>
                                        <td style='padding:12px 10px; color: #666; font-size: 0.9em;'>{$row['date_updated']}</td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='padding:20px; text-align:center;'>No market prices available yet</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>