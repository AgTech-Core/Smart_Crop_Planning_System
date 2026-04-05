<?php
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgTech Core | Dashboard</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/farmer.css">
</head>
<body class="farmer-panel">

<div class="layout-container">

    <?php $active_page = 'dashboard'; require_once '../includes/farmerSideBar.php'; ?>

    <main class="main-content">
        <header class="header-row">
            <h1>Welcome!</h1>
            <div class="user-profile-icon">
                <span><?= htmlspecialchars($name) ?></span>
                <div class="circle-avatar"></div>
            </div>
        </header>

        <section class="grid-container">
            <div class="dashboard-card" style="height: 250px;"></div>
            <div class="dashboard-card" style="height: 250px;"></div>
            <div class="dashboard-card" style="height: 250px;"></div>
            <div class="dashboard-card" style="height: 250px;"></div>
        </section>
    </main>

</div>

</body>
</html>