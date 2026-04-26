<?php
if (!isset($conn)) require_once __DIR__ . '/db_connect.php';
$profile_data = [];

if (!empty($_SESSION['user_id']) && isset($conn) && $conn) {
    $has_soil_join = false;
    $has_water_join = false;

    $soil_col = $conn->query("SHOW COLUMNS FROM farmer_profiles LIKE 'soil_type_id'");
    $water_col = $conn->query("SHOW COLUMNS FROM farmer_profiles LIKE 'water_source_id'");
    $soil_tbl = $conn->query("SHOW TABLES LIKE 'soil_types'");
    $water_tbl = $conn->query("SHOW TABLES LIKE 'water_sources'");

    if ($soil_col && $soil_col->num_rows > 0 && $water_col && $water_col->num_rows > 0
        && $soil_tbl && $soil_tbl->num_rows > 0 && $water_tbl && $water_tbl->num_rows > 0) {
        $has_soil_join = true;
        $has_water_join = true;
    }

    if ($has_soil_join && $has_water_join) {
        $query = "SELECT fp.*, st.type_name as soil_type, ws.source_name as water_source, u.email "
               . "FROM users u "
               . "LEFT JOIN farmer_profiles fp ON u.user_id = fp.user_id "
               . "LEFT JOIN soil_types st ON fp.soil_type_id = st.id "
               . "LEFT JOIN water_sources ws ON fp.water_source_id = ws.id "
               . "WHERE u.user_id = ?";
    } else {
        $query = "SELECT fp.*, fp.soil_type as soil_type, fp.water_source as water_source, u.email "
               . "FROM users u "
               . "LEFT JOIN farmer_profiles fp ON u.user_id = fp.user_id "
               . "WHERE u.user_id = ?";
    }

    $p_stmt = $conn->prepare($query);
    if ($p_stmt) {
        $p_stmt->bind_param("i", $_SESSION['user_id']);
        $p_stmt->execute();
        $result = $p_stmt->get_result();
        $profile_data = $result ? $result->fetch_assoc() : [];
        $p_stmt->close();
    }
}

?>

<!-- Farmer Profile Modal -->
<div id="farmerProfileModal" class="profile-modal-overlay" style="display: none;">
    <div class="profile-modal-content">
        <button type="button" class="profile-modal-close" onclick="toggleProfileModal()">×</button>
        
        <h2 class="profile-modal-title">👤 <?= htmlspecialchars($username) ?></h2>
        
        <div class="profile-header-info">
            <p>📧 <?= htmlspecialchars($profile_data['email'] ?? $_SESSION['email'] ?? 'N/A') ?></p>
            <p>🔑 Farmer</p>
        </div>
        
        <hr class="profile-divider">
        
        <h3 class="profile-section-title">🌾 Farm Information</h3>
        <div class="profile-info-grid">
            <p>📍 Location: <strong><?= htmlspecialchars($profile_data['location'] ?? 'Not set') ?></strong></p>
            <p>🌱 Soil: <strong><?= ucfirst(htmlspecialchars($profile_data['soil_type'] ?? 'Not set')) ?></strong></p>
            <p>💧 Water: <strong><?= ucfirst(htmlspecialchars($profile_data['water_source'] ?? 'Not set')) ?></strong></p>
            <p>📐 Land: <strong><?= htmlspecialchars($profile_data['land_area_hectares'] ?? 'Not set') ?> ha</strong></p>
        </div>
        
        <div class="modal-actions">
            <a href="/Smart_Crop_Planning_System/farmer/profile.php" class="btn-primary edit-btn">✏️ Edit Profile</a>
            <a href="/Smart_Crop_Planning_System/loginForm/logout.php" class="btn-secondary logout-btn">🚪 Logout</a>
        </div>
    </div>
</div>

<style>
/* Modal Overlay with Blur */
.profile-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(0, 0, 0, 0.4);
    backdrop-filter: blur(8px);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 5vh 2in; /* 2 inch space both sides */
    box-sizing: border-box;
}

/* Modal Box with breathing space */
.profile-modal-content {
    background: #fff;
    border-radius: 16px;
    padding: 48px 64px;
    width: 100%;
    min-height: 60vh;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    position: relative;
    font-family: 'DM Sans', sans-serif;
    animation: modalPopIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    display: flex;
    flex-direction: column;
}

@media (max-width: 768px) {
    .profile-modal-overlay {
        padding: 5vh 5vw;
    }
    .profile-modal-content {
        padding: 32px 24px;
    }
}

@keyframes modalPopIn {
    0% { transform: scale(0.9); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}

.profile-modal-close {
    position: absolute;
    top: 20px;
    right: 24px;
    background: transparent;
    border: none;
    font-size: 28px;
    line-height: 1;
    color: #888;
    cursor: pointer;
    transition: color 0.2s;
}

.profile-modal-close:hover {
    color: #333;
}

.profile-modal-title {
    margin: 0 0 16px 0;
    font-family: 'Outfit', sans-serif;
    font-size: 24px;
    color: #111;
}

.profile-header-info p {
    margin: 4px 0;
    color: #555;
    font-size: 15px;
}

.profile-divider {
    border: none;
    border-top: 1px solid #eaeaea;
    margin: 20px 0;
}

.profile-section-title {
    font-size: 18px;
    margin: 0 0 16px 0;
    color: #222;
}

.profile-info-grid {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 24px;
}

.profile-info-grid p {
    margin: 0;
    color: #444;
    font-size: 15px;
    background: #f9fdfa;
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid #eef4f0;
}

.modal-actions {
    display: flex;
    gap: 12px;
    margin-top: auto;
    padding-top: 32px;
}

.modal-actions .btn-primary,
.modal-actions .btn-secondary {
    flex: 1;
    text-align: center;
    padding: 12px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    text-decoration: none;
    transition: background 0.2s;
    cursor: pointer;
}

.modal-actions .btn-primary {
    background: #2d6a4f;
    color: white;
}

.modal-actions .btn-primary:hover {
    background: #1b4332;
}

.modal-actions .btn-secondary {
    background: #f3f4f6;
    color: #c62828;
    border: 1px solid #e5e7eb;
}

.modal-actions .btn-secondary:hover {
    background: #e5e7eb;
}
</style>

<script>
function toggleProfileModal() {
    const modal = document.getElementById('farmerProfileModal');
    if (modal.style.display === 'none') {
        modal.style.display = 'flex';
        // Hide the topbar popup dropdown if it's open (for admin)
        const popup = document.getElementById('userPopup');
        if (popup) popup.style.display = 'none';
    } else {
        modal.style.display = 'none';
    }
}
</script>
