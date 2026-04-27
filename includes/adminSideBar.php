<?php
// includes/adminSideBar.php
if (!isset($active_page)) { $active_page = ''; }
?>

<nav class="sidebar-nav" id="sidebarNav">

    <!-- Header -->
    <div class="sidebar-header">
        <span class="logo-icon">🌿</span>
        <span class="logo-text"><span style="color:#2d6a4f;">Smart</span><span style="color:#f59e0b;">crop</span> Admin</span>
    </div>

    <!-- Menu -->
    <ul class="sidebar-menu">
        <li>
            <a href="<?= $base ?>admin/dashboard.php" class="nav-item <?= $active_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Dashboard</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_crops.php" class="nav-item <?= $active_page === 'crops' ? 'active' : '' ?>">
                <span class="nav-icon">🌱</span>
                <span class="nav-label">Manage Crops</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_prices.php" class="nav-item <?= $active_page === 'prices' ? 'active' : '' ?>">
                <span class="nav-icon">💰</span>
                <span class="nav-label">Market Prices</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_calendar.php" class="nav-item <?= $active_page === 'calendar' ? 'active' : '' ?>">
                <span class="nav-icon">📅</span>
                <span class="nav-label">Planting Calendar</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_farmers.php" class="nav-item <?= $active_page === 'farmers' ? 'active' : '' ?>">
                <span class="nav-icon">👥</span>
                <span class="nav-label">Farmers</span>
            </a>
        </li>
    </ul>

    <!-- Footer (Logout at bottom) -->
    <div class="sidebar-footer">
        <a href="<?= $base ?>admin/adminLogout.php" class="nav-item logout" style="color: #c62828;">
            <span class="nav-icon">🚪</span>
            <span class="nav-label">Logout</span>
        </a>
    </div>

</nav>
