<?php
session_start();

if (!isset($_SESSION['reset_code_verified']) || $_SESSION['reset_code_verified'] !== true) {
    header("Location: forgotPassword.php");
    exit();
}

require_once __DIR__ . '/../config.php';

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password) || strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $email           = $_SESSION['reset_email'];

        $stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, reset_code = NULL WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $email);
        mysqli_stmt_execute($stmt);

        $success = "Password has been reset successfully! You can now log in.";
        unset($_SESSION['reset_email'], $_SESSION['reset_code_verified']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — SmartCrop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body.login-page {
            font-family: 'DM Sans', sans-serif;
            background: var(--content-bg, #eeeee6);
            min-height: 100vh;
            display: flex;
            align-items: stretch;
        }

        .login-wrapper { display: flex; width: 100%; min-height: 100vh; }

        /* LEFT */
        .login-left {
            flex: 0 0 50%;
            position: relative;
            overflow: hidden;
            background: var(--sidebar-bg, #1a2e1a);
            display: flex;
            flex-direction: column;
        }
        .login-left-bg {
            position: absolute; inset: 0;
            background: linear-gradient(160deg, rgba(26,46,26,.55) 0%, rgba(26,46,26,.25) 50%, rgba(26,46,26,.60) 100%);
            z-index: 1;
        }
        .login-left-photo {
            position: absolute; inset: 0;
            background: url("../assets/images/farm.png") center/cover no-repeat;
            z-index: 0;
            transition: transform 10s linear;
        }
        .login-page:hover .login-left-photo { transform: scale(1.1); }

        .login-logo-box {
            position: relative; z-index: 2;
            display: flex; align-items: center; gap: 10px;
            padding: 28px 36px;
        }
        .login-logo-name { font-family:'DM Sans',sans-serif; font-size:20px; font-weight:700; color:#fff; letter-spacing:-0.3px; }

        .login-hero-text {
            position: relative; z-index: 2;
            margin-top: auto; padding: 0 40px 48px;
        }
        .login-hero-text h2 {
            font-family:'DM Serif Display',serif; font-size:36px; font-weight:400;
            color:#fff; line-height:1.2; margin-bottom:12px; letter-spacing:-0.5px;
        }
        .login-hero-text p { font-size:15px; color:rgba(255,255,255,.78); line-height:1.6; max-width:380px; }

        /* RIGHT */
        .login-right {
            flex: 0 0 50%;
            background: #f7f8f5;
            display: flex; align-items: center; justify-content: center;
            padding: 48px 40px;
        }

        @keyframes popIn {
            0%   { opacity:0; transform:translateY(20px); }
            100% { opacity:1; transform:translateY(0); }
        }
        @keyframes shake {
            0%,100% { transform:translateX(0); }
            25% { transform:translateX(-5px); }
            75% { transform:translateX(5px); }
        }

        .login-form-container { width:100%; max-width:420px; animation:popIn .8s cubic-bezier(.16,1,.3,1); }

        .login-title { font-family:'DM Serif Display',serif; font-size:34px; font-weight:400; color:#1a2e1a; margin-bottom:6px; letter-spacing:-0.5px; }
        .login-subtitle { font-size:14px; color:#6b7a6b; margin-bottom:32px; }

        .login-form-group { margin-bottom: 18px; }
        .login-form-group label { display:block; font-size:13px; font-weight:600; color:#6b7a6b; margin-bottom:7px; }

        .light-input {
            width:100%; height:48px; padding:0 16px;
            border:1.5px solid #dde2d9; border-radius:10px;
            font-size:14px; font-family:'DM Sans',sans-serif;
            color:#1a2e1a; background:#fff; outline:none;
            transition:all .3s ease;
        }
        .light-input::placeholder { color:#b5bfb5; }
        .light-input:focus { border-color:#5db85a; box-shadow:0 0 0 4px rgba(93,184,90,.15); transform:scale(1.01); }

        /* Password strength bar */
        .strength-bar-wrap { margin-top:6px; height:4px; background:#eee; border-radius:4px; overflow:hidden; }
        .strength-bar { height:100%; width:0%; border-radius:4px; transition:width .4s, background .4s; }

        .light-btn {
            width:100%; height:50px; background:#1a2e1a; color:#fff;
            border:none; border-radius:10px; font-size:15px; font-weight:700;
            font-family:'DM Sans',sans-serif; letter-spacing:.2px; cursor:pointer;
            transition:all .3s ease; box-shadow:0 2px 10px rgba(26,46,26,.22);
            margin-bottom:22px;
        }
        .light-btn:hover { background:#243d24; transform:translateY(-2px) scale(1.02); box-shadow:0 8px 20px rgba(26,46,26,.25); }

        .light-btn-success {
            width:100%; height:50px; background:#5db85a; color:#fff;
            border:none; border-radius:10px; font-size:15px; font-weight:700;
            font-family:'DM Sans',sans-serif; cursor:pointer;
            transition:all .3s ease; box-shadow:0 2px 10px rgba(93,184,90,.22);
            text-decoration:none; display:flex; align-items:center; justify-content:center;
        }
        .light-btn-success:hover { background:#4ca64a; transform:translateY(-2px); }

        .login-alert { padding:12px 16px; border-radius:9px; font-size:13.5px; margin-bottom:22px; }
        .login-alert.error { animation:shake .4s ease-in-out; background:#fdecea; color:#c62828; border:1px solid #f5c6cb; }
        .login-alert.success { background:#edf7ed; color:#1b5e20; border:1px solid #a5d6a7; }

        @media (max-width: 820px) {
            .login-left { display:none; }
            .login-right { flex:1; padding:40px 24px; }
        }
    </style>
</head>
<body class="login-page">
<div class="login-wrapper">

    <!-- LEFT: Hero panel -->
    <div class="login-left">
        <div class="login-left-photo"></div>
        <div class="login-left-bg"></div>

        <div class="login-logo-box">
            <span class="login-logo-name"><span style="color:#5db85a;">Smart</span><span style="color:#f59e0b;">crop</span></span>
        </div>

        <div class="login-hero-text">
            <h2>Create a New<br>Password</h2>
            <p>Choose a strong password to keep your account safe.</p>
        </div>
    </div>

    <!-- RIGHT: Form panel -->
    <div class="login-right">
        <div class="login-form-container">

            <h1 class="login-title">Reset Password</h1>
            <p class="login-subtitle">Set a new password for your account</p>

            <?php if ($error): ?>
                <div id="loginAlert" class="login-alert error">⚠️ <?= htmlspecialchars($error) ?></div>
                <script>
                    setTimeout(function(){
                        var a=document.getElementById('loginAlert');
                        if(a){a.style.opacity='0';setTimeout(function(){a.style.display='none';},500);}
                    },6000);
                </script>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="login-alert success">✓ <?= htmlspecialchars($success) ?></div>
                <a href="login.php" class="light-btn-success">Go to Login →</a>
            <?php else: ?>
                <form method="POST" action="resetPassword.php">
                    <div class="login-form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password"
                               class="light-input" placeholder="At least 6 characters"
                               required minlength="6" oninput="updateStrength(this.value)">
                        <div class="strength-bar-wrap">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                    </div>

                    <div class="login-form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="light-input" placeholder="Re-enter your password"
                               required minlength="6">
                    </div>

                    <button type="submit" class="light-btn">Reset Password</button>
                </form>
            <?php endif; ?>

        </div>
    </div>

</div>

<script>
function updateStrength(val) {
    const bar = document.getElementById('strengthBar');
    if (!bar) return;
    let strength = 0;
    if (val.length >= 6)  strength++;
    if (val.length >= 10) strength++;
    if (/[A-Z]/.test(val)) strength++;
    if (/[0-9]/.test(val)) strength++;
    if (/[^A-Za-z0-9]/.test(val)) strength++;

    const colors = ['#ef5350','#ff7043','#ffa726','#66bb6a','#2e7d32'];
    const widths = ['20%','40%','60%','80%','100%'];
    bar.style.width = widths[strength - 1] || '0%';
    bar.style.background = colors[strength - 1] || 'transparent';
}
</script>
</body>
</html>
