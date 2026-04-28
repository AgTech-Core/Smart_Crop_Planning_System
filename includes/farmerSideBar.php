<?php
// includes/farmerSideBar.php
if (!isset($active_page)) { $active_page = ''; }
?>

<nav class="sidebar-nav" id="sidebarNav">

    <!-- Header -->
    <div class="sidebar-header">
        <span class="logo-text"><span style="color:#2d6a4f;">Smart</span><span style="color:#f59e0b;">crop</span></span>
    </div>

    <!-- Menu -->
    <ul class="sidebar-menu">
        <li>
            <a href="<?= $base ?>farmer/dashboard.php" class="nav-item <?= $active_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg></span>
                <span class="nav-label">Dashboard</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/profile.php" class="nav-item <?= $active_page === 'profile' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span>
                <span class="nav-label">Farmer Profile</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/recommendations.php" class="nav-item <?= $active_page === 'recommendations' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path></svg></span>
                <span class="nav-label">Recommendations</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/market_prices.php" class="nav-item <?= $active_page === 'market_prices' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M23 6l-9.5 9.5-5-5L1 18"></path><path d="M17 6h6v6"></path></svg></span>
                <span class="nav-label">Market Prices</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>farmer/planting_calendar.php" class="nav-item <?= $active_page === 'planting_calendar' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></span>
                <span class="nav-label">Planting Calendar</span>
            </a>
        </li>
        
        <li>
            <a href="<?= $base ?>farmer/report.php" class="nav-item <?= $active_page === 'report' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span>
                <span class="nav-label">Reports</span>
            </a>
        </li>
    </ul>

    <!-- Footer (Logout at bottom) -->
    <div class="sidebar-footer">
        <a href="<?= $base ?>loginForm/logout.php" class="nav-item logout">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg></span>
            <span class="nav-label">Logout</span>
        </a>
    </div>

</nav>