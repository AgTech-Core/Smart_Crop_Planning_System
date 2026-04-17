<?php
include '../includes/validate.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    include '../includes/db_connect.php';
    $username         = sanitize_input($_POST['username']);
    $email            = sanitize_input($_POST['email']);
    $password         = $_POST['password'];         // raw — needed for hashing
    $confirm_password = $_POST['confirm_password']; // raw — needed for comparison
    $role             = isset($_POST['role']) ? sanitize_input($_POST['role']) : 'farmer';

    // Run all validations; stop at the first error
    $error = "";
    if (($err = validate_username($username)) !== null)             $error = $err;
    elseif (($err = validate_email($email)) !== null)               $error = $err;
    elseif (($err = validate_password($password)) !== null)         $error = $err;
    elseif (($err = validate_passwords_match($password, $confirm_password)) !== null) $error = $err;

    if (!$error) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? OR user_name=?");
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $error = "Username or Email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt   = $conn->prepare("INSERT INTO users (user_name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed, $role);

            if ($stmt->execute()) {
                if ($role === 'farmer') {
                    $uid    = $stmt->insert_id;
                    $pstmt  = $conn->prepare("INSERT INTO farmer_profiles (user_id) VALUES (?)");
                    $pstmt->bind_param("i", $uid);
                    $pstmt->execute();
                }
                header("Location: login.php?registered=success");
                exit();
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — SmartCrop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/farmer.css">
</head>
<body class="login-page">
    <div class="register-wrapper">
        <div class="register-container">

            <div class="register-header">
                <a href="login.php" class="back-link" aria-label="Back to login">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"/>
                        <polyline points="12 19 5 12 12 5"/>
                    </svg>
                </a>
                <div class="register-logo-box">
                    <img src="../assets/images/logo.png" alt="SmartCrop" height="28"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
                    <span style="display:none;">SmartCrop</span>
                </div>
            </div>

            <h1 class="register-title">Sign up</h1>

            <div class="register-greetings">
                Join SmartCrop — smarter decisions for every harvest 🌾
            </div>

            <?php if (!empty($error)): ?>
                <div id="errorPopup" style="background:#ff4c4c;color:#fff;text-align:center;padding:12px;margin-bottom:20px;border-radius:4px;font-weight:600;font-family:'Poppins',sans-serif;box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
                <script>
                    // Auto-hide the error popup after 5 seconds to match the success popup style
                    setTimeout(function(){
                        var p = document.getElementById('errorPopup');
                        if(p){ 
                            p.style.transition='opacity 0.5s ease'; 
                            p.style.opacity='0';
                            setTimeout(function(){ p.style.display='none'; }, 500); 
                        }
                    }, 5000);
                </script>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="login-form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="light-input" required>
                </div>
                <div class="login-form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="light-input" required>
                </div>
                <div class="login-form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="light-input" required>
                </div>
                <div class="login-form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="light-input" required>
                </div>

                <div class="login-form-group">
                    <label>Are you?</label>
                    <div class="role-group">
                        <label class="role-option">
                            <input type="radio" name="role" value="farmer" checked> A Farmer
                        </label>
                        <label class="role-option">
                            <input type="radio" name="role" value="admin"> An Admin
                        </label>
                    </div>
                </div>

                <button type="submit" class="light-btn" style="margin-top:10px;">Submit</button>

                <div class="register-login-link">
                    Already have an account? <a href="login.php">Login</a>
                </div>
            </form>

        </div>
    </div>
</body>
</html>