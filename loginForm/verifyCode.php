<?php
session_start();
require_once __DIR__ . '/../config.php';

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

$error   = '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredCode = ($_POST['digit1'] ?? '') . ($_POST['digit2'] ?? '') . ($_POST['digit3'] ?? '') .
                   ($_POST['digit4'] ?? '') . ($_POST['digit5'] ?? '') . ($_POST['digit6'] ?? '');

    $email = $_SESSION['reset_email'] ?? '';

    if (empty($email)) {
        $_SESSION['error'] = "Please enter your email first.";
        header("Location: forgotPassword.php");
        exit();
    }

    if (strlen($enteredCode) < 6) {
        $error = "Please enter the full 6-digit code.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT reset_code FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);

        if ($user) {
            // Cast both sides to string for safe comparison
            if ($enteredCode === (string)$user['reset_code']) {
                $_SESSION['reset_code_verified'] = true;
                header("Location: resetPassword.php");
                exit();
            } else {
                $error = "Invalid verification code. Please try again.";
            }
        } else {
            $_SESSION['error'] = "No user found with that email.";
            header("Location: forgotPassword.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code — SmartCrop</title>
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
        .login-subtitle { font-size:14px; color:#6b7a6b; margin-bottom:32px; line-height:1.6; }
        .login-subtitle strong { color:#1a2e1a; }

        .login-alert { padding:12px 16px; border-radius:9px; font-size:13.5px; margin-bottom:22px; }
        .login-alert.error { animation:shake .4s ease-in-out; background:#fdecea; color:#c62828; border:1px solid #f5c6cb; }
        .login-alert.success { background:#edf7ed; color:#1b5e20; border:1px solid #a5d6a7; }

        /* OTP boxes */
        .otp-row {
            display: flex; gap: 10px; justify-content: center;
            margin-bottom: 28px;
        }
        .otp-input {
            width: 52px; height: 60px;
            text-align: center; font-size: 24px; font-weight: 700;
            font-family: 'DM Sans', sans-serif; color: #1a2e1a;
            border: 1.5px solid #dde2d9; border-radius: 10px;
            background: #ffffff; outline: none;
            transition: all .25s ease;
        }
        .otp-input:focus {
            border-color: #5db85a;
            box-shadow: 0 0 0 4px rgba(93,184,90,.15);
            transform: scale(1.05);
        }

        .light-btn {
            width:100%; height:50px; background:#1a2e1a; color:#fff;
            border:none; border-radius:10px; font-size:15px; font-weight:700;
            font-family:'DM Sans',sans-serif; letter-spacing:.2px; cursor:pointer;
            transition:all .3s ease; box-shadow:0 2px 10px rgba(26,46,26,.22);
            margin-bottom:14px;
        }
        .light-btn:hover { background:#243d24; transform:translateY(-2px) scale(1.02); box-shadow:0 8px 20px rgba(26,46,26,.25); }

        .light-btn-outline {
            width:100%; height:50px; background:transparent;
            border:1.5px solid #dde2d9; border-radius:10px; font-size:14px;
            font-weight:600; font-family:'DM Sans',sans-serif; color:#6b7a6b;
            cursor:pointer; transition:all .3s ease;
        }
        .light-btn-outline:hover { border-color:#5db85a; color:#1a2e1a; background:#f0f7f0; }

        .resend-link {
            text-align: center; font-size:13.5px; color:#6b7a6b; margin-bottom:20px;
        }
        .resend-link a { color:#5db85a; font-weight:700; text-decoration:none; }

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
            <h2>Check Your<br>Inbox!</h2>
            <p>We've sent a 6-digit code to your email. Enter it on the right to continue.</p>
        </div>
    </div>

    <!-- RIGHT: Form panel -->
    <div class="login-right">
        <div class="login-form-container">

            <h1 class="login-title">Verify Code</h1>
            <p class="login-subtitle">
                We've sent a 6-digit code to<br>
                <strong><?= htmlspecialchars($_SESSION['reset_email'] ?? 'your email') ?></strong>
            </p>

            <?php if ($success): ?>
                <div id="loginAlert" class="login-alert success">✓ <?= htmlspecialchars($success) ?></div>
                <script>
                    setTimeout(function(){
                        var a=document.getElementById('loginAlert');
                        if(a){a.style.opacity='0';setTimeout(function(){a.style.display='none';},500);}
                    },6000);
                </script>
            <?php endif; ?>

            <?php if ($error): ?>
                <div id="loginAlertErr" class="login-alert error">⚠️ <?= htmlspecialchars($error) ?></div>
                <script>
                    setTimeout(function(){
                        var a=document.getElementById('loginAlertErr');
                        if(a){a.style.opacity='0';setTimeout(function(){a.style.display='none';},500);}
                    },6000);
                </script>
            <?php endif; ?>

            <form method="POST" action="verifyCode.php" id="otp-form">
                <div class="otp-row">
                    <input type="text" name="digit1" maxlength="1" inputmode="numeric" pattern="[0-9]" class="otp-input" required autofocus>
                    <input type="text" name="digit2" maxlength="1" inputmode="numeric" pattern="[0-9]" class="otp-input" required>
                    <input type="text" name="digit3" maxlength="1" inputmode="numeric" pattern="[0-9]" class="otp-input" required>
                    <input type="text" name="digit4" maxlength="1" inputmode="numeric" pattern="[0-9]" class="otp-input" required>
                    <input type="text" name="digit5" maxlength="1" inputmode="numeric" pattern="[0-9]" class="otp-input" required>
                    <input type="text" name="digit6" maxlength="1" inputmode="numeric" pattern="[0-9]" class="otp-input" required>
                </div>

                <button type="submit" class="light-btn">Verify Code</button>

                <div class="resend-link">
                    Didn't receive it? <a href="forgotPassword.php">Resend code</a>
                </div>

                <a href="login.php"><button type="button" class="light-btn-outline">← Back to Login</button></a>
            </form>

        </div>
    </div>

</div>

<script>
    const inputs = document.querySelectorAll('.otp-input');

    inputs.forEach((input, index) => {
        input.addEventListener('paste', (e) => {
            e.preventDefault();
            const data = e.clipboardData.getData('text').slice(0, 6);
            if (/^\d+$/.test(data)) {
                data.split('').forEach((char, i) => {
                    if (inputs[index + i]) inputs[index + i].value = char;
                });
                const last = inputs[Math.min(index + data.length - 1, inputs.length - 1)];
                if (last) last.focus();
            }
        });

        input.addEventListener('input', (e) => {
            if (e.target.value.length === 1 && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                inputs[index - 1].focus();
            }
        });
    });
</script>
</body>
</html>
