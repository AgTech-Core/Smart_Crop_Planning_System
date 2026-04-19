<?php
include '../includes/validate.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    include '../includes/db_connect.php';
    $username         = sanitize_input($_POST['username']);
    $email            = sanitize_input($_POST['email']);
    $password         = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role             = isset($_POST['role']) ? sanitize_input($_POST['role']) : 'farmer';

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
                    $uid   = $stmt->insert_id;
                    $pstmt = $conn->prepare("INSERT INTO farmer_profiles (user_id) VALUES (?)");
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
    <style>
        /* ── Reset & Shell ─────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body.login-page {
            font-family: 'DM Sans', sans-serif;
            background: var(--content-bg, #eeeee6);
            min-height: 100vh;
            display: flex;
            align-items: stretch;
        }

        /* ── Two-column wrapper ────────────────────────────────── */
        .register-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* ── LEFT: Hero panel ──────────────────────────────────── */
        .register-left {
            flex: 0 0 42%;
            position: relative;
            overflow: hidden;
            background: var(--sidebar-bg, #1a2e1a);
            display: flex;
            flex-direction: column;
        }

        .register-left-photo {
            position: absolute;
            inset: 0;
            background: #2a4a2a; /* swap for your image */
            background-size: cover;
            background-position: center;
            z-index: 0;
        }

        .register-left-bg {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                160deg,
                rgba(26, 46, 26, 0.60) 0%,
                rgba(26, 46, 26, 0.25) 55%,
                rgba(26, 46, 26, 0.65) 100%
            );
            z-index: 1;
        }

        .register-logo-box {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 28px 36px;
        }

        .register-logo-box img { height: 32px; width: auto; }

        .register-logo-name {
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.3px;
        }

        /* Step indicators on left panel */
        .register-steps {
            position: relative;
            z-index: 2;
            padding: 0 40px;
            margin-top: 32px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .register-step {
            display: flex;
            align-items: flex-start;
            gap: 16px;
        }

        .step-num {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
            border: 1.5px solid rgba(255,255,255,0.30);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .step-num.active {
            background: var(--sidebar-accent, #5db85a);
            border-color: var(--sidebar-accent, #5db85a);
        }

        .step-text h4 {
            font-size: 14px;
            font-weight: 600;
            color: #fff;
            margin-bottom: 2px;
        }

        .step-text p {
            font-size: 12.5px;
            color: rgba(255,255,255,0.60);
        }

        .register-hero-text {
            position: relative;
            z-index: 2;
            margin-top: auto;
            padding: 0 40px 48px;
        }

        .register-hero-text h2 {
            font-family: 'DM Serif Display', serif;
            font-size: 30px;
            font-weight: 400;
            color: #ffffff;
            line-height: 1.25;
            margin-bottom: 10px;
            letter-spacing: -0.4px;
        }

        .register-hero-text p {
            font-size: 14px;
            color: rgba(255,255,255,0.70);
            line-height: 1.6;
        }

        /* ── RIGHT: Form panel ─────────────────────────────────── */
        .register-right {
            flex: 1;
            background: #f7f8f5;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 36px;
            overflow-y: auto;
        }

        .register-form-container {
            width: 100%;
            max-width: 480px;
        }

        /* Back link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: var(--text-muted, #9aaa9a);
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 24px;
            transition: color 0.15s;
        }

        .back-link:hover { color: var(--sidebar-accent, #5db85a); }

        .register-title {
            font-family: 'DM Serif Display', serif;
            font-size: 34px;
            font-weight: 400;
            color: var(--text-primary, #1a2e1a);
            margin-bottom: 4px;
            letter-spacing: -0.5px;
        }

        .register-subtitle {
            font-size: 14px;
            color: var(--text-secondary, #6b7a6b);
            margin-bottom: 28px;
        }

        /* ── Two-column field grid ──────────────────────────────── */
        .fields-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .fields-grid .field-full {
            grid-column: 1 / -1;
        }

        /* ── Form groups ────────────────────────────────────────── */
        .login-form-group {
            margin-bottom: 16px;
        }

        .login-form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary, #6b7a6b);
            margin-bottom: 7px;
        }

        /* ── Inputs ─────────────────────────────────────────────── */
        .light-input {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border: 1.5px solid #dde2d9;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: var(--text-primary, #1a2e1a);
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .light-input::placeholder { color: #b5bfb5; }

        .light-input:focus {
            border-color: var(--sidebar-accent, #5db85a);
            box-shadow: 0 0 0 3px rgba(93, 184, 90, 0.14);
        }

        /* ── Role pills ─────────────────────────────────────────── */
        .role-group {
            display: flex;
            gap: 10px;
        }

        .role-option {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 46px;
            border: 1.5px solid #dde2d9;
            border-radius: 10px;
            background: #ffffff;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary, #6b7a6b);
            transition: border-color 0.15s, background 0.15s, color 0.15s, box-shadow 0.15s;
            user-select: none;
        }

        .role-option:has(input:checked) {
            border-color: var(--sidebar-accent, #5db85a);
            background: #eaf4ea;
            color: #1a6e18;
            font-weight: 600;
            box-shadow: 0 0 0 3px rgba(93, 184, 90, 0.14);
        }

        .role-option input[type="radio"] {
            accent-color: var(--sidebar-accent, #5db85a);
        }

        /* ── Divider ────────────────────────────────────────────── */
        .form-divider {
            height: 1px;
            background: #e8ebe4;
            margin: 20px 0;
        }

        /* ── Submit button ──────────────────────────────────────── */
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
            margin-bottom: 18px;
        }

        .light-btn:hover {
            background: #243d24;
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(26, 46, 26, 0.30);
        }

        .light-btn:active { transform: translateY(0); }

        /* ── Bottom link ────────────────────────────────────────── */
        .register-login-link {
            text-align: center;
            font-size: 13.5px;
            color: var(--text-secondary, #6b7a6b);
        }

        .register-login-link a {
            color: var(--sidebar-accent, #5db85a);
            font-weight: 700;
            text-decoration: none;
        }

        .register-login-link a:hover { text-decoration: underline; }

        /* ── Alert ──────────────────────────────────────────────── */
        .login-alert {
            padding: 12px 16px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 20px;
            font-family: 'Poppins', sans-serif;
            transition: opacity 0.5s;
        }

        .login-alert.error {
            background: #fdecea;
            color: #c62828;
            border: 1px solid #f5c6cb;
        }

        /* ── Password strength hint ─────────────────────────────── */
        .pw-hint {
            font-size: 11.5px;
            color: var(--text-muted, #9aaa9a);
            margin-top: 5px;
        }

        /* ── Responsive ─────────────────────────────────────────── */
        @media (max-width: 900px) {
            .register-left { display: none; }
            .register-right { padding: 32px 24px; }
        }

        @media (max-width: 520px) {
            .fields-grid { grid-template-columns: 1fr; }
            .fields-grid .field-full { grid-column: 1; }
        }
    </style>
</head>
<body class="login-page">
<div class="register-wrapper">

    <!-- LEFT: Hero panel -->
    <div class="register-left">
        <div class="register-left-photo"></div>
        <div class="register-left-bg"></div>

        <div class="register-logo-box">
            <img src="../assets/images/logo.png" alt="SmartCrop"
                 onerror="this.style.display='none'">
            <span class="register-logo-name">SmartCrop</span>
        </div>

        <div class="register-steps">
            <div class="register-step">
                <div class="step-num active">1</div>
                <div class="step-text">
                    <h4>Create your account</h4>
                    <p>Set up your username, email, and a secure password.</p>
                </div>
            </div>
            <div class="register-step">
                <div class="step-num">2</div>
                <div class="step-text">
                    <h4>Complete your profile</h4>
                    <p>Tell us about your farm and growing conditions.</p>
                </div>
            </div>
            <div class="register-step">
                <div class="step-num">3</div>
                <div class="step-text">
                    <h4>Get recommendations</h4>
                    <p>Receive crop advice tailored to your land.</p>
                </div>
            </div>
        </div>

        <div class="register-hero-text">
            <h2>Join SmartCrop,<br>Grow Smarter.</h2>
            <p>Smarter decisions for every harvest 🌾</p>
        </div>
    </div>

    <!-- RIGHT: Form panel -->
    <div class="register-right">
        <div class="register-form-container">

            <a href="login.php" class="back-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Back to login
            </a>

            <h1 class="register-title">Sign Up</h1>
            <p class="register-subtitle">Create your SmartCrop account — it's free.</p>

            <?php if (!empty($error)): ?>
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

                <!-- Row 1: Username + Email -->
                <div class="fields-grid">
                    <div class="login-form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username"
                               class="light-input" placeholder="e.g. jdelacruz" required>
                    </div>
                    <div class="login-form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email"
                               class="light-input" placeholder="you@email.com" required>
                    </div>

                    <!-- Row 2: Password + Confirm -->
                    <div class="login-form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password"
                               class="light-input" placeholder="Min. 8 characters" required>
                        <p class="pw-hint">Use letters, numbers, and symbols.</p>
                    </div>
                    <div class="login-form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="light-input" placeholder="Repeat password" required>
                    </div>

                    <!-- Role — full width -->
                    <div class="login-form-group field-full">
                        <label>I am registering as a…</label>
                        <div class="role-group">
                            <label class="role-option">
                                <input type="radio" name="role" value="farmer" checked>
                                🌾 Farmer
                            </label>
                            <label class="role-option">
                                <input type="radio" name="role" value="admin">
                                🛠️ Admin
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-divider"></div>

                <button type="submit" class="light-btn">Create Account</button>

                <div class="register-login-link">
                    Already have an account? <a href="login.php">Log in</a>
                </div>

            </form>
        </div>
    </div>

</div>
</body>
</html>