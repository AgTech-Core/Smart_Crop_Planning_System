<?php
// includes/adminSideBar.php
// Set $active_page before including: 'dashboard' | 'crops' | 'prices' | 'farmers'
$active_page = $active_page ?? '';
?>
<aside class="sidebar">
  <div class="sidebar-logo">SmartCrop<span>Admin Panel</span></div>

  <a class="nav-link <?= $active_page === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <rect x="3" y="3" width="7" height="7"/>
      <rect x="14" y="3" width="7" height="7"/>
      <rect x="14" y="14" width="7" height="7"/>
      <rect x="3" y="14" width="7" height="7"/>
    </svg>
    Dashboard
  </a>

  <a class="nav-link <?= $active_page === 'crops' ? 'active' : '' ?>" href="manage_crops.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10"/>
      <path d="M12 8v8M9 12l3-4 3 4"/>
    </svg>
    Crop Data
  </a>

  <a class="nav-link <?= $active_page === 'prices' ? 'active' : '' ?>" href="manage_prices.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <line x1="12" y1="1" x2="12" y2="23"/>
      <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
    </svg>
    Market Prices
  </a>

  <a class="nav-link <?= $active_page === 'calendar' ? 'active' : '' ?>" href="manage_calendar.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
      <line x1="16" y1="2" x2="16" y2="6"></line>
      <line x1="8" y1="2" x2="8" y2="6"></line>
      <line x1="3" y1="10" x2="21" y2="10"></line>
    </svg>
    Planting Calendar
  </a>

  <a class="nav-link <?= $active_page === 'farmers' ? 'active' : '' ?>" href="manage_farmers.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
      <circle cx="9" cy="7" r="4"/>
      <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
      <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
    </svg>
    Farmers
  </a>

  <a class="nav-link nav-logout" href="../loginForm/logout.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
      <polyline points="16 17 21 12 16 7"/>
      <line x1="21" y1="12" x2="9" y2="12"/>
    </svg>
    Logout
  </a>
</aside>
