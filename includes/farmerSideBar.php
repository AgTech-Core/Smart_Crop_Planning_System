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
        <a href="../farmer/logout.php" class="nav-item logout">
            <span class="nav-icon">🚪</span>
            <span class="nav-label">Logout</span>
        </a>
    </div>
</aside>

<style>
.sidebar-nav {
    width: 260px;
    background: #fff;
    border-right: 1px solid #e0e0e0;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    display: flex;
    flex-direction: column;
    z-index: 100;
}
.sidebar-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
}
.logo-link {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: #2e7d32;
    font-weight: bold;
    font-size: 20px;
}
.logo-icon {
    font-size: 24px;
}
.sidebar-menu {
    flex: 1;
    padding: 15px 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    border-radius: 8px;
    text-decoration: none;
    color: #555;
    transition: all 0.2s;
}
.nav-item:hover {
    background: #f5f5f5;
    color: #333;
}
.nav-item.active {
    background: #e8f5e9;
    color: #2e7d32;
    font-weight: 500;
}
.nav-icon {
    font-size: 18px;
    width: 24px;
    text-align: center;
}
.sidebar-footer {
    padding: 15px 10px;
    border-top: 1px solid #e0e0e0;
}
.nav-item.logout {
    color: #c62828;
}
.nav-item.logout:hover {
    background: #ffebee;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar-nav {
        width: 60px;
    }
    .logo-text, .nav-label {
        display: none;
    }
    .sidebar-header {
        padding: 15px 10px;
        text-align: center;
    }
    .nav-item {
        justify-content: center;
        padding: 15px;
    }
}
</style>

