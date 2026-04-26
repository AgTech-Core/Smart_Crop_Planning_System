<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/validate.php';
session_start();

// Already logged in as farmer? Skip login.
if (isset($_SESSION['user_id'])) {
    header("Location: ../farmer/dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    include '../includes/db_connect.php';
    $login_input = sanitize_input($_POST['username']);
    $password    = $_POST['password'];

    $error = validate_login_input($login_input);

    if (!$error) {
        // Only query the users table (farmers only — admins have a separate table)
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? OR user_name=?");
        $stmt->bind_param("ss", $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($password, $user['password'])) {
                // Set FARMER session keys only
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name']    = $user['user_name'];
                $_SESSION['email']   = $user['email'];
                header("Location: ../farmer/dashboard.php");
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
    <style>
        /* ── Login Page Shell ─────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body.login-page {
            font-family: 'DM Sans', sans-serif;
            background: var(--content-bg, #eeeee6);
            min-height: 100vh;
            display: flex;
            align-items: stretch;
        }

        /* ── Two-column wrapper ───────────────────────────────── */
        .login-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* ── LEFT: Hero panel ─────────────────────────────────── */
        .login-left {
            flex: 0 0 50%;
            position: relative;
            overflow: hidden;
            background: var(--sidebar-bg, #1a2e1a);
            display: flex;
            flex-direction: column;
        }

        /* Full-bleed background image placeholder */
        .login-left-bg {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                160deg,
                rgba(26, 46, 26, 0.55) 0%,
                rgba(26, 46, 26, 0.25) 50%,
                rgba(26, 46, 26, 0.60) 100%
            );
            z-index: 1;
        }

        /* Replace this with your actual <img> tag when ready */
        .login-left-photo {
            position: absolute;
            inset: 0;
            background: #2a4a2a; /* fallback colour until image is added */
            background-size: cover;
            background-position: center;
            z-index: 0;
        }

        /* Logo row */
        .login-logo-box {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 28px 36px;
        }

        .login-logo-box img {
            height: 32px;
            width: auto;
        }

        .login-logo-name {
            font-family: 'DM Sans', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.3px;
        }

        /* Bottom text block */
        .login-hero-text {
            position: relative;
            z-index: 2;
            margin-top: auto;
            padding: 0 40px 48px;
        }

        .login-hero-text h2 {
            font-family: 'DM Serif Display', serif;
            font-size: 36px;
            font-weight: 400;
            color: #ffffff;
            line-height: 1.2;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .login-hero-text p {
            font-size: 15px;
            color: rgba(255, 255, 255, 0.78);
            line-height: 1.6;
            max-width: 380px;
        }

        /* ── RIGHT: Form panel ────────────────────────────────── */
        .login-right {
            flex: 0 0 50%;
            background: #f7f8f5;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
        }

        .login-form-container {
            width: 100%;
            max-width: 420px;
        }

        .login-title {
            font-family: 'DM Serif Display', serif;
            font-size: 34px;
            font-weight: 400;
            color: var(--text-primary, #1a2e1a);
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            font-size: 14px;
            color: var(--text-secondary, #6b7a6b);
            margin-bottom: 32px;
        }

        /* ── Form groups ──────────────────────────────────────── */
        .login-form-group {
            margin-bottom: 18px;
        }

        .login-form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary, #6b7a6b);
            margin-bottom: 7px;
        }

        /* ── Inputs ───────────────────────────────────────────── */
        .light-input {
            width: 100%;
            height: 48px;
            padding: 0 16px;
            border: 1.5px solid #dde2d9;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: var(--text-primary, #1a2e1a);
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .light-input::placeholder {
            color: #b5bfb5;
        }

        .light-input:focus {
            border-color: var(--sidebar-accent, #5db85a);
            box-shadow: 0 0 0 3px rgba(93, 184, 90, 0.14);
        }

        /* ── Checkbox row ─────────────────────────────────────── */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 24px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 17px;
            height: 17px;
            accent-color: var(--sidebar-accent, #5db85a);
            cursor: pointer;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .checkbox-group label {
            font-size: 13.5px;
            font-weight: 500;
            color: var(--text-secondary, #6b7a6b);
            margin: 0;
            cursor: pointer;
        }

        /* ── Submit button ────────────────────────────────────── */
        .light-btn {
            width: 100%;
            height: 50px;
            background: var(--sidebar-bg, #1a2e1a);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            font-family: 'DM Sans', sans-serif;
            letter-spacing: 0.2px;
            cursor: pointer;
            transition: background 0.18s, transform 0.12s, box-shadow 0.18s;
            box-shadow: 0 2px 10px rgba(26, 46, 26, 0.22);
            margin-bottom: 22px;
        }

        .light-btn:hover {
            background: #243d24;
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(26, 46, 26, 0.30);
        }

        .light-btn:active {
            transform: translateY(0);
        }

        /* ── Bottom links ─────────────────────────────────────── */
        .signup-link {
            text-align: center;
            font-size: 13.5px;
            color: var(--text-secondary, #6b7a6b);
            margin-bottom: 10px;
        }

        .signup-link a {
            color: var(--sidebar-accent, #5db85a);
            font-weight: 700;
            text-decoration: none;
        }

        .signup-link a:hover { text-decoration: underline; }

        .forgot-password {
            text-align: center;
            font-size: 13px;
        }

        .forgot-password a {
            color: var(--text-muted, #9aaa9a);
            font-weight: 500;
            text-decoration: none;
        }

        .forgot-password a:hover {
            color: var(--sidebar-accent, #5db85a);
            text-decoration: underline;
        }

        /* ── Alerts ───────────────────────────────────────────── */
        .login-alert {
            padding: 12px 16px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 22px;
            font-family: 'Poppins', sans-serif;
            transition: opacity 0.5s;
        }

        .login-alert.success {
            background: #eaf4ea;
            color: #1a6e18;
            border: 1px solid #c8e6c9;
        }

        .login-alert.error {
            background: #fdecea;
            color: #c62828;
            border: 1px solid #f5c6cb;
        }

        /* ── Responsive ───────────────────────────────────────── */
        @media (max-width: 820px) {
            .login-left { display: none; }
            .login-right {
                flex: 1;
                background: #f7f8f5;
                padding: 40px 24px;
            }
        }
    </style>
</head>
<body class="login-page">
<div class="login-wrapper">

    <!-- LEFT: Hero panel -->
    <div class="login-left">
        <!-- Swap this div for <img src="..." class="login-left-photo"> when your image is ready -->
        <div class="login-left-photo"></div>
        <div class="login-left-bg"></div>

        <div class="login-logo-box">
            <img src="../assets/images/logo.png" alt="SmartCrop"
                 onerror="this.style.display='none'">
            <span class="login-logo-name">SmartCrop</span>
        </div>

        <div class="login-hero-text">
            <h2>Welcome Back,<br>Farmer!</h2>
            <p>Your fields are waiting. Log in to check your recommendations and market updates.</p>
        </div>
    </div>

    <!-- RIGHT: Form panel -->
    <div class="login-right">
        <div class="login-form-container">

            <h1 class="login-title">Log In</h1>
            <p class="login-subtitle">Enter your credentials to continue</p>

            <?php if (isset($_GET['registered']) && $_GET['registered'] === 'success'): ?>
                <div id="loginAlert" class="login-alert success">
                    ✓ Account successfully registered!
                </div>
                <script>
                    setTimeout(function(){
                        var a = document.getElementById('loginAlert');
                        if(a){ a.style.opacity='0'; setTimeout(function(){ a.style.display='none'; }, 500); }
                    }, 5000);
                </script>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div id="loginAlert" class="login-alert error">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
                <script>
                    setTimeout(function(){
                        var a = document.getElementById('loginAlert');
                        if(a){ a.style.opacity='0'; setTimeout(function(){ a.style.display='none'; }, 500); }
                    }, 5000);
                </script>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="login-form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                           class="light-input" placeholder="Enter username" required>
                </div>

                <div class="login-form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           class="light-input" placeholder="Enter password" required>
                </div>

                <div class="login-form-group checkbox-group">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>

                <button type="submit" class="light-btn">Log In</button>

                <div class="signup-link">
                    Don't have an account? <a href="register.php">Sign Up</a>
                </div>
                <div class="forgot-password">
                    <a href="forgotPassword.php">Forgot password?</a>
                </div>
            </form>

        </div>
    </div>

</div>
</body>
</html>