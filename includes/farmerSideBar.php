<?php
// Ensure active_page is set
$active_page = isset($active_page) ? $active_page : '';
?>

<aside class="sidebar-nav">
    <div class="sidebar-header">
        <a href="../farmer/dashboard.php" class="logo-link">
            <span class="logo-icon">🌾</span>
            <span class="logo-text">SmartCrop</span>
        </a>
    </div>
    
    <nav class="sidebar-menu">
        <a href="../farmer/dashboard.php" class="nav-item <?php echo $active_page == 'dashboard' ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span>
            <span class="nav-label">Dashboard</span>
        </a>
        
        <a href="../farmer/profile.php" class="nav-item <?php echo $active_page == 'profile' ? 'active' : ''; ?>">
            <span class="nav-icon">👤</span>
            <span class="nav-label">Farmer Profile</span>
        </a>
        
        <a href="../farmer/recommendations.php" class="nav-item <?php echo $active_page == 'recommendations' ? 'active' : ''; ?>">
            <span class="nav-icon">🌱</span>
            <span class="nav-label">Recommendations</span>
        </a>
        
        <a href="../farmer/market_prices.php" class="nav-item <?php echo $active_page == 'market_prices' ? 'active' : ''; ?>">
            <span class="nav-icon">📈</span>
            <span class="nav-label">Market Prices</span>
        </a>
        
        <a href="../farmer/planting_calendar.php" class="nav-item <?php echo $active_page == 'planting_calendar' ? 'active' : ''; ?>">
            <span class="nav-icon">📅</span>
            <span class="nav-label">Planting Calendar</span>
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <a href="../loginForm/logout.php" class="nav-item logout">
            <span class="nav-icon">🚪</span>
            <span class="nav-label">Logout</span>
        </a>
    </div>
</aside>

