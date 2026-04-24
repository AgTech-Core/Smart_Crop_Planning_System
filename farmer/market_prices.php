<?php
include '../includes/db_connect.php';
session_start();

// Farmer Auth Guard — only farmer session (user_id) allowed here
if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginForm/login.php");
    exit();
}

$name = $_SESSION['name'] ?? 'User';

/* =========================
   FETCH MARKET PRICES
========================= */
$sql = "SELECT c.crop_name, cp.price_per_kg, cp.updated_at
        FROM prices cp
        JOIN crops c ON cp.crop_id = c.crop_id
        ORDER BY cp.updated_at DESC";

$result = mysqli_query($conn, $sql);

$prices = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $prices[] = $row;
    }
}

/* =========================
   FALLBACK DATA
========================= */
if (empty($prices)) {
    $prices = [
        ["crop_name" => "Rice (Well-milled)", "price_per_kg" => 42.00, "updated_at" => "2026-04-08"],
        ["crop_name" => "Corn (Yellow)",       "price_per_kg" => 18.50, "updated_at" => "2026-04-08"],
        ["crop_name" => "Eggplant",            "price_per_kg" => 55.00, "updated_at" => "2026-04-07"],
        ["crop_name" => "Tomato",              "price_per_kg" => 48.00, "updated_at" => "2026-04-07"],
        ["crop_name" => "Mung Bean",           "price_per_kg" => 70.00, "updated_at" => "2026-04-06"],
        ["crop_name" => "Sweet Potato",        "price_per_kg" => 30.00, "updated_at" => "2026-04-08"],
        ["crop_name" => "Banana (Lakatan)",    "price_per_kg" => 35.00, "updated_at" => "2026-04-07"],
        ["crop_name" => "Coconut (Copra)",     "price_per_kg" => 28.00, "updated_at" => "2026-04-06"],
    ];
}

$active_page = 'market_prices';
require_once '../includes/header.php';
?>

        <!-- PAGE CONTENT -->
        <main class="page-content">

            <h1 class="page-title">Market Prices</h1>

            <div class="content-card">
                <h3>Latest Crop Prices</h3>

                <div class="table-wrapper">
                    <table class="market-table">
                        <thead>
                            <tr>
                                <th>Crop Name</th>
                                <th>Price per kg</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $row_num = 0;
                            foreach ($prices as $price):
                                $row_class = ($row_num % 2 == 0) ? 'row-even' : 'row-odd';
                            ?>
                                <tr class="<?= $row_class ?>">
                                    <td class="cell-crop">
                                        <?= htmlspecialchars($price['crop_name']) ?>
                                    </td>
                                    <td class="cell-price">
                                        ₱<?= number_format($price['price_per_kg'], 2) ?>
                                    </td>
                                    <td class="cell-updated">
                                        <?= date('M d, Y', strtotime($price['updated_at'])) ?>
                                    </td>
                                </tr>
                            <?php
                                $row_num++;
                            endforeach;
                            ?>
                        </tbody>

                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebarNav').classList.toggle('collapsed');
}
</script>

<?php require_once '../includes/footer.php'; ?>