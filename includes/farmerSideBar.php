<?php
// includes/farmerSideBar.php
// Set $active_page before including: 'dashboard' | 'my_crops' | 'prices' | 'recommendations' | 'profile'
$active_page = $active_page ?? '';
?>
<aside class="sidebar">
  <div class="sidebar-logo">SmartCrop<span>Farmer Panel</span></div>

  <a class="nav-link <?= $active_page === 'dashboard' ? 'active' : '' ?>" href="farmer_dashboard.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <rect x="3" y="3" width="7" height="7"/>
      <rect x="14" y="3" width="7" height="7"/>
      <rect x="14" y="14" width="7" height="7"/>
      <rect x="3" y="14" width="7" height="7"/>
    </svg>
    Dashboard
  </a>

  <a class="nav-link <?= $active_page === 'my_crops' ? 'active' : '' ?>" href="my_crops.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10"/>
      <path d="M12 8v8M9 12l3-4 3 4"/>
    </svg>
    My Crops
  </a>

  <a class="nav-link <?= $active_page === 'prices' ? 'active' : '' ?>" href="market_prices.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <line x1="12" y1="1" x2="12" y2="23"/>
      <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
    </svg>
    Market Prices
  </a>

  <a class="nav-link <?= $active_page === 'recommendations' ? 'active' : '' ?>" href="recommendations.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="10"/>
      <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
      <line x1="12" y1="17" x2="12.01" y2="17"/>
    </svg>
    Recommendations
  </a>

  <a class="nav-link <?= $active_page === 'profile' ? 'active' : '' ?>" href="farmer_profile.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
      <circle cx="12" cy="7" r="4"/>
    </svg>
    My Profile
  </a>

  <a class="nav-link nav-logout" href="../logout.php">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
      <polyline points="16 17 21 12 16 7"/>
      <line x1="21" y1="12" x2="9" y2="12"/>
    </svg>
    Logout
  </a>
</aside>
