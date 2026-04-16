<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/validate.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    include '../includes/db_connect.php';
    $login_input = sanitize_input($_POST['username']);
    $password    = $_POST['password']; // not sanitized — password_verify needs the raw value

    $error = validate_login_input($login_input);

    if (!$error) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? OR user_name=?");
        $stmt->bind_param("ss", $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name']    = $user['user_name'];
                $_SESSION['role']    = $user['role'];
                header("Location: " . ($user['role'] === 'admin' ? '../admin/dashboard.php' : 'dashboard.php'));
                exit();
            } else {
                $error = "Invalid credentials.";
            }
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SmartCrop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/farmer.css">
</head>
<body class="login-page">
    <div class="login-wrapper">

        <!-- LEFT: branding panel -->
        <div class="login-left">
            <div class="login-logo-box">
                <img src="../assets/images/logo.png" alt="SmartCrop" height="36"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                <span style="display:none;font-family:var(--font-head);font-size:22px;font-weight:700;color:#1a3300;">SmartCrop</span>
            </div>

            <div class="login-greetings">
                Grow Smarter, Harvest Better 🌱
            </div>

           <div class="login-image-box">
                Image/s
            </div>
        </div>

        <!-- RIGHT: form panel -->
        <div class="login-right">
            <div class="login-form-container">
                <h1 class="login-title">Log In</h1>

                <?php if (isset($_GET['registered']) && $_GET['registered'] === 'success'): ?>
                    <div id="successPopup" class="success-popup"
                         style="background:#a6d841;color:#111;text-align:center;padding:12px;
                                margin-bottom:20px;border-radius:4px;font-weight:600;
                                border:1px solid #96c439;font-family:'Poppins',sans-serif;">
                        Account successfully registered!
                    </div>
                    <script>
                        setTimeout(function(){
                            var p = document.getElementById('successPopup');
                            if(p){ p.style.transition='opacity .5s'; p.style.opacity='0';
                                   setTimeout(function(){ p.style.display='none'; }, 500); }
                        }, 5000);
                    </script>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div id="errorPopup" style="background:#ff4c4c;color:#fff;text-align:center;padding:12px;margin-bottom:20px;border-radius:4px;font-weight:600;font-family:'Poppins',sans-serif;box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        ⚠️ <?= htmlspecialchars($error) ?>
                    </div>
                    <script>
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
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="light-input" required>
                    </div>
                    <div class="login-form-group checkbox-group">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Remember Me</label>
                    </div>

                    <button type="submit" class="light-btn">Login</button>

                    <div class="signup-link">
                        Don't have an account? <a href="register.php">Sign up</a>
                    </div>
                    <div class="forgot-password">
                        <a href="../loginForm/forgotPassword.php">Forgot password?</a>
                    </div>
                </form>
            </div>
        </div>

    </div>
</body>
</html>