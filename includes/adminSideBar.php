<?php
// includes/adminSideBar.php
if (!isset($active_page)) { $active_page = ''; }
?>

<nav class="sidebar-nav" id="sidebarNav">

    <!-- Header -->
    <div class="sidebar-header">
        <span class="logo-text"><span style="color:#2d6a4f;">Smart</span><span style="color:#f59e0b;">crop</span> Admin</span>
    </div>

    <!-- Menu -->
    <ul class="sidebar-menu">
        <li>
            <a href="<?= $base ?>admin/dashboard.php" class="nav-item <?= $active_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg></span>
                <span class="nav-label">Dashboard</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_crops.php" class="nav-item <?= $active_page === 'crops' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path></svg></span>
                <span class="nav-label">Manage Crops</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_prices.php" class="nav-item <?= $active_page === 'prices' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></span>
                <span class="nav-label">Market Prices</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_calendar.php" class="nav-item <?= $active_page === 'calendar' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></span>
                <span class="nav-label">Planting Calendar</span>
            </a>
        </li>

        <li>
            <a href="<?= $base ?>admin/manage_farmers.php" class="nav-item <?= $active_page === 'farmers' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span>
                <span class="nav-label">Farmers</span>
            </a>
        </li>
    </ul>

    <!-- Footer (Logout at bottom) -->
    <div class="sidebar-footer">
        <a href="<?= $base ?>admin/adminLogout.php" class="nav-item logout">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg></span>
            <span class="nav-label">Logout</span>
        </a>
    </div>

</nav>
