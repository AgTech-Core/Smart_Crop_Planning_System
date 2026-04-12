<?php
// farmer/recommendations.php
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

    <?php $active_page = 'recommendations'; require_once '../includes/farmerSideBar.php'; ?>

    <main class="main-content">
         <header class="header-row">
            <h1>Recommendations</h1>

        </header>

        <!-- Main content here -->
        <p>Recommendations content goes here.</p>
        
    </main>

</div>

</div>
<?php require_once '../includes/footer.php'; ?>
