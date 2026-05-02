<?php
// admin/adminRegister.php — Create a new admin account. Inserts into `admins` table.
if (session_status() === PHP_SESSION_NONE) session_start();

// Already logged in as admin? No need to register.
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once '../includes/db_connect.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_name      = trim($_POST['admin_name']      ?? '');
    $email           = trim($_POST['email']           ?? '');
    $password        = $_POST['password']             ?? '';
    $confirm_password = $_POST['confirm_password']    ?? '';

    // Basic validation
    if ($admin_name === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if admin_name or email already exists
        $check = $conn->prepare("SELECT admin_id FROM admins WHERE admin_name = ? OR email = ? LIMIT 1");
        $check->bind_param('ss', $admin_name, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = 'Admin name or email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt   = $conn->prepare("INSERT INTO admins (admin_name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $admin_name, $email, $hashed);

            if ($stmt->execute()) {
                $success = 'Admin account created successfully!';
            } else {
                $error = 'Database error: ' . $conn->error;
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account — SmartCrop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body.admin-login-page {
            font-family: 'DM Sans', sans-serif;
            background: #eeeee6;
            min-height: 100vh;
            display: flex;
            align-items: stretch;
        }

        .login-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* ── LEFT hero panel ── */
        .login-left {
            flex: 0 0 42%;
            position: relative;
            overflow: hidden;
            background: #1a2e1a;
            display: flex;
            flex-direction: column;
        }

        .login-left-photo {
            position: absolute;
            inset: 0;
            background: #1e3a1e url('../assets/images/farm.png');
            background-size: cover;
            background-position: center;
            z-index: 0;
            transition: transform 10s linear;
        }

        .admin-login-page:hover .login-left-photo {
            transform: scale(1.1);
        }

        .login-left-bg {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                160deg,
                rgba(10, 22, 10, 0.70) 0%,
                rgba(10, 22, 10, 0.30) 50%,
                rgba(10, 22, 10, 0.75) 100%
            );
            z-index: 1;
        }

        .login-logo-box {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 28px 36px;
        }

        .login-logo-box img { height: 32px; width: auto; }

        .login-logo-name {
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.3px;
        }

        .admin-badge {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 3px 10px;
            border-radius: 20px;
            text-transform: uppercase;
        }

        /* Steps on left panel */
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
            background: #5db85a;
            border-color: #5db85a;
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

        .login-hero-text {
            position: relative;
            z-index: 2;
            margin-top: auto;
            padding: 0 40px 48px;
        }

        .login-hero-text h2 {
            font-family: 'DM Serif Display', serif;
            font-size: 30px;
            font-weight: 400;
            color: #ffffff;
            line-height: 1.2;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .login-hero-text p {
            font-size: 14px;
            color: rgba(255,255,255,0.75);
            line-height: 1.6;
        }

        /* ── RIGHT form panel ── */
        .login-right {
            flex: 1;
            background: #f7f8f5;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
            overflow-y: auto;
        }

        .login-form-container {
            width: 100%;
            max-width: 440px;
        }

        /* Back link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: #9aaa9a;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 24px;
            transition: color 0.15s;
        }

        .back-link:hover { color: #5db85a; }

        .login-title {
            font-family: 'DM Serif Display', serif;
            font-size: 34px;
            font-weight: 400;
            color: #1a2e1a;
            margin-bottom: 4px;
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            font-size: 14px;
            color: #6b7a6b;
            margin-bottom: 28px;
        }

        .login-form-group {
            margin-bottom: 18px;
        }

        .login-form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #6b7a6b;
            margin-bottom: 7px;
        }

        .light-input {
            width: 100%;
            height: 48px;
            padding: 0 16px;
            border: 1.5px solid #dde2d9;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: #1a2e1a;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .light-input::placeholder { color: #b5bfb5; }

        .light-input:focus {
            border-color: #5db85a;
            box-shadow: 0 0 0 3px rgba(93,184,90,0.14);
        }

        .pw-hint {
            font-size: 11.5px;
            color: #9aaa9a;
            margin-top: 5px;
        }

        .form-divider {
            height: 1px;
            background: #e8ebe4;
            margin: 20px 0;
        }

        .light-btn {
            width: 100%;
            height: 50px;
            background: #1a2e1a;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            font-family: 'DM Sans', sans-serif;
            letter-spacing: 0.2px;
            cursor: pointer;
            transition: background 0.18s, transform 0.12s, box-shadow 0.18s;
            box-shadow: 0 2px 10px rgba(26,46,26,0.22);
            margin-bottom: 18px;
        }

        .light-btn:hover {
            background: #243d24;
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(26,46,26,0.30);
        }

        .light-btn:active { transform: translateY(0); }

        .farmer-link {
            text-align: center;
            font-size: 13.5px;
            color: #6b7a6b;
        }

        .farmer-link a {
            color: #5db85a;
            font-weight: 700;
            text-decoration: none;
        }

        .farmer-link a:hover { text-decoration: underline; }

        .login-alert {
            padding: 12px 16px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 22px;
            font-family: 'Poppins', sans-serif;
            transition: opacity 0.5s;
        }

        .login-alert.error {
            background: #fdecea;
            color: #c62828;
            border: 1px solid #f5c6cb;
        }

        .login-alert.success {
            background: #eaf4ea;
            color: #1a6e18;
            border: 1px solid #c8e6c9;
        }

        @media (max-width: 820px) {
            .login-left { display: none; }
            .login-right { padding: 40px 24px; }
        }
    </style>
</head>
<body class="admin-login-page">
<div class="login-wrapper">

    <!-- LEFT: Hero panel -->
    <div class="login-left">
        <div class="login-left-photo" style="background-image: url('../assets/images/farm.png'); background-size: cover; background-position: center;"></div>
        <div class="login-left-bg"></div>

        <div class="login-logo-box">
            <img src="../assets/images/logo.png" alt="SmartCrop" onerror="this.style.display='none'">
            <span class="login-logo-name">SmartCrop</span>
            <span class="admin-badge">Admin</span>
        </div>

        <div class="register-steps">
            <div class="register-step">
                <div class="step-num active">1</div>
                <div class="step-text">
                    <h4>Create admin account</h4>
                    <p>Set your admin name, email and a secure password.</p>
                </div>
            </div>
            <div class="register-step">
                <div class="step-num">2</div>
                <div class="step-text">
                    <h4>Log in</h4>
                    <p>Use your credentials to access the admin panel.</p>
                </div>
            </div>
            <div class="register-step">
                <div class="step-num">3</div>
                <div class="step-text">
                    <h4>Manage the system</h4>
                    <p>Add crops, update prices, and oversee farmers.</p>
                </div>
            </div>
        </div>

        <div class="login-hero-text">
            <h2>Set Up Your<br>Admin Account</h2>
            <p>Secure access for system administrators only.</p>
        </div>
    </div>

    <!-- RIGHT: Form panel -->
    <div class="login-right">
        <div class="login-form-container">

            <a href="adminLogin.php" class="back-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Back to login
            </a>

            <h1 class="login-title">Create Admin</h1>
            <p class="login-subtitle">Register a new SmartCrop admin account.</p>

            <?php if ($error): ?>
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

            <?php if ($success): ?>
                <div id="loginAlert" class="login-alert success">
                    ✓ <?= htmlspecialchars($success) ?> <a href="adminLogin.php" style="color:#1a6e18; font-weight:700;">Log in now →</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="login-form-group">
                    <label for="admin_name">Admin Name</label>
                    <input type="text" id="admin_name" name="admin_name"
                           class="light-input" placeholder="e.g. superadmin" required
                           value="<?= htmlspecialchars($_POST['admin_name'] ?? '') ?>">
                </div>

                <div class="login-form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email"
                           class="light-input" placeholder="admin@smartcrop.com" required
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-divider"></div>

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

                <button type="submit" class="light-btn">Create Admin Account</button>

                <div class="farmer-link">
                    Already have an account? <a href="adminLogin.php">Log in</a>
                </div>

            </form>

        </div>
    </div>

</div>
</body>
</html>
