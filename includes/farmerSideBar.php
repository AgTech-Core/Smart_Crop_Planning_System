<?php
// includes/farmerSideBar.php
$active_page = $active_page ?? '';
?>
<aside class="sidebar">
    <h2>AgTech Core</h2>
    <nav class="menu">
        <a href="dashboard.php" class="<?= $active_page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="profile.php" class="<?= $active_page === 'profile' ? 'active' : '' ?>">Farmer Profile</a>
        <a href="recommendations.php" class="<?= $active_page === 'recommendations' ? 'active' : '' ?>">Recommendations</a>
        <a href="market_prices.php" class="<?= $active_page === 'market_prices' ? 'active' : '' ?>">Market Prices</a>
        <a href="planting_calendar.php" class="<?= $active_page === 'planting_calendar' ? 'active' : '' ?>">Planting Calendar</a>
        <a href="logout.php" style="margin-top: 50px;">Logout</a>
    </nav>
</aside>
