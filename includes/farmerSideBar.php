<?php
// includes/farmerSideBar.php
if (!isset($active_page)) { $active_page = ''; }
?>

<nav class="sidebar-nav" id="sidebarNav">

    <!-- Header -->
    <div class="sidebar-header">
        <span class="logo-icon">🌿</span>
        <span class="logo-text"><span style="color:#2d6a4f;">Smart</span><span style="color:#f59e0b;">crop</span></span>
    </div>

    <!-- Menu -->
    <ul class="sidebar-menu">
        <li>
            <a href="<?= $base ?>farmer/dashboard.php" class="nav-item <?= $active_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Dashboard</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/profile.php" class="nav-item <?= $active_page === 'profile' ? 'active' : '' ?>">
                <span class="nav-icon">👤</span>
                <span class="nav-label">Farmer Profile</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/recommendations.php" class="nav-item <?= $active_page === 'recommendations' ? 'active' : '' ?>">
                <span class="nav-icon">🌱</span>
                <span class="nav-label">Recommendations</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/market_prices.php" class="nav-item <?= $active_page === 'market_prices' ? 'active' : '' ?>">
                <span class="nav-icon">📈</span>
                <span class="nav-label">Market Prices</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/planting_calendar.php" class="nav-item <?= $active_page === 'planting_calendar' ? 'active' : '' ?>">
                <span class="nav-icon">📅</span>
                <span class="nav-label">Planting Calendar</span>
            </a>
        </li>
        
        <li>
            <a href="<?= $base ?>farmer/report.php" class="nav-item <?= $active_page === 'report' ? 'active' : '' ?>">
                <span class="nav-icon">📋</span>
                <span class="nav-label">Reports</span>
            </a>
        </li>
    </ul>

    <!-- Footer (Logout at bottom) -->
    <div class="sidebar-footer">
        <a href="<?= $base ?>loginForm/logout.php" class="nav-item logout">
            <span class="nav-icon">🚪</span>
            <span class="nav-label">Logout</span>
        </a>
    </div>

</nav>