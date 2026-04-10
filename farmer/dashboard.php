<?php
require_once '../includes/header.php';
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User'; 
?>
<div class="farmer-panel">

<div class="layout-container">

    <?php $active_page = 'dashboard'; require_once '../includes/farmerSideBar.php'; ?>

    <main class="main-content">
        <header class="header-row">
            <h1>Welcome!</h1>

        </header>

        <section class="grid-container">
            <div class="dashboard-card" style="height: 250px;"></div>
            <div class="dashboard-card" style="height: 250px;"></div>
            <div class="dashboard-card" style="height: 250px;"></div>
            <div class="dashboard-card" style="height: 250px;"></div>
        </section>
    </main>

</div>

</div>
<?php require_once '../includes/footer.php'; ?>