<?php
// admin/adminLogin.php — Admin-only login. Queries the `admins` table.
if (session_status() === PHP_SESSION_NONE) session_start();

// Already logged in as admin? Go straight to dashboard.
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once '../includes/db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['username'] ?? '');
    $password    = $_POST['password'] ?? '';

    if ($login_input === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        // Verify reCAPTCHA
        $is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1']);
        $recaptcha_secret = $is_localhost 
            ? '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe'  // Test Secret
            : '6LcLVNUsAAAAAM88AAzfmG9NcEriWRMGMWVtszNP'; // Live Secret
            
        $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
        
        if (empty($recaptcha_response)) {
            $error = "Please complete the CAPTCHA.";
        } else {
            $verify_response = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . $recaptcha_secret . '&response=' . $recaptcha_response);
            $response_data = json_decode($verify_response);
            if (!$response_data->success) {
                $error = "CAPTCHA verification failed. Please try again.";
            }
        }

        if (!$error) {
            // Query the admins table (separate from users)
            $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ? OR admin_name = ? LIMIT 1");
        $stmt->bind_param('ss', $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                // Set admin session — note: admin_id, NOT user_id
                $_SESSION['admin_id']   = $admin['admin_id'];
                $_SESSION['admin_name'] = $admin['admin_name'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid credentials.';
            }
        } else {
            $error = 'No admin account found with those credentials.';
        }
        $stmt->close();
        } // close if (!$error)
    }
}

// Determine which site key to use for the HTML widget
$is_localhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1', '::1']);
$recaptcha_site_key = $is_localhost 
    ? '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI'  // Test Site Key
    : '6LcLVNUsAAAAAE6dwl074ZlVCgMtuiI9kW2m56AL'; // Live Site Key
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — SmartCrop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Google reCAPTCHA -->
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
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
            flex: 0 0 50%;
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
            color: rgba(255,255,255,0.75);
            line-height: 1.6;
            max-width: 380px;
        }

        /* ── RIGHT form panel ── */
        .login-right {
            flex: 0 0 50%;
            background: #f7f8f5;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
        }

        @keyframes popIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .login-form-container {
            width: 100%;
            max-width: 420px;
            animation: popIn 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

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
            margin-bottom: 32px;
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
            transition: all 0.3s ease;
        }

        .light-input::placeholder { color: #b5bfb5; }

        .light-input:focus {
            border-color: #5db85a;
            box-shadow: 0 0 0 4px rgba(93, 184, 90, 0.15);
            transform: scale(1.01);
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
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(26,46,26,0.22);
            margin-top: 8px;
            margin-bottom: 22px;
        }

        .light-btn:hover {
            background: #243d24;
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 8px 20px rgba(26,46,26,0.30);
        }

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
            animation: shake 0.4s ease-in-out;
            background: #fdecea;
            color: #c62828;
            border: 1px solid #f5c6cb;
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

        @media (max-width: 820px) {
            .login-left { display: none; }
            .login-right { flex: 1; padding: 40px 24px; }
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
            <span class="login-logo-name"><span style="color:#2d6a4f;">Smart</span><span style="color:#f59e0b;">crop</span></span>
            <span class="admin-badge">Admin</span>
        </div>

        <div class="login-hero-text">
            <h2>Admin Control<br>Center</h2>
            <p>Manage crops, prices, farmers, and planting calendars from one place.</p>
        </div>
    </div>

    <!-- RIGHT: Form panel -->
    <div class="login-right">
        <div class="login-form-container">

            <h1 class="login-title">Admin Login</h1>
            <p class="login-subtitle">Sign in with your admin credentials</p>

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

            <form method="POST" action="">
                <div class="login-form-group">
                    <label for="username">Admin Name or Email</label>
                    <input type="text" id="username" name="username"
                           class="light-input" placeholder="Enter admin name or email" required
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="login-form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           class="light-input" placeholder="Enter password" required>
                </div>

                <div class="login-form-group" style="display: flex; justify-content: center; margin-bottom: 24px;">
                    <!-- Google reCAPTCHA widget (Dynamic for Localhost/Live) -->
                    <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars($recaptcha_site_key) ?>"></div>
                </div>

                <button type="submit" class="light-btn">Sign In as Admin</button>

                <div class="farmer-link">
                    Not an admin? <a href="../loginForm/login.php">Go to Farmer Login</a>
                </div>
                <div class="farmer-link" style="margin-top: 10px;">
                    No admin account yet? <a href="adminRegister.php">Create one</a>
                </div>
            </form>

        </div>
    </div>

</div>
</body>
</html>
