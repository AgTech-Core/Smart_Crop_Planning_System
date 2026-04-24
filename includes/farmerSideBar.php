<?php
// includes/farmerSideBar.php
if (!isset($active_page)) { $active_page = ''; }
?>

<nav class="sidebar-nav" id="sidebarNav">

    <!-- Header -->
    <div class="sidebar-header">
        <span class="logo-icon">🌾</span>
        <span class="logo-text">SmartCrop</span>
    </div>

    <!-- Menu -->
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" class="nav-item <?= $active_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Dashboard</span>
            </a>
        </li>

        <li>
            <a href="profile.php" class="nav-item <?= $active_page === 'profile' ? 'active' : '' ?>">
                <span class="nav-icon">👤</span>
                <span class="nav-label">Farmer Profile</span>
            </a>
        </li>

        <li>
            <a href="recommendations.php" class="nav-item <?= $active_page === 'recommendations' ? 'active' : '' ?>">
                <span class="nav-icon">🌱</span>
                <span class="nav-label">Recommendations</span>
            </a>
        </li>

        <li>
            <a href="market_prices.php" class="nav-item <?= $active_page === 'market_prices' ? 'active' : '' ?>">
                <span class="nav-icon">📈</span>
                <span class="nav-label">Market Prices</span>
            </a>
        </li>

        <li>
            <a href="planting_calendar.php" class="nav-item <?= $active_page === 'planting_calendar' ? 'active' : '' ?>">
                <span class="nav-icon">📅</span>
                <span class="nav-label">Planting Calendar</span>
            </a>
        </li>
    </ul>

    <!-- Footer (Logout at bottom) -->
    <div class="sidebar-footer">
        <a href="../loginForm/logout.php" class="nav-item logout">
            <span class="nav-icon">🚪</span>
            <span class="nav-label">Logout</span>
        </a>
    </div>

</nav>