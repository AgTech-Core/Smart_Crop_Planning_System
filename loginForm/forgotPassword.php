<?php
session_start();

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../config.php';

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $check = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        $result = mysqli_stmt_get_result($check);
        $user   = mysqli_fetch_assoc($result);

        if ($user) {
            // Generate and store as string (important for strict === comparison later)
            $reset_code = (string) rand(100000, 999999);

            $update = mysqli_prepare($conn, "UPDATE users SET reset_code = ? WHERE email = ?");
            mysqli_stmt_bind_param($update, "ss", $reset_code, $email);
            mysqli_stmt_execute($update);

            $_SESSION['reset_email'] = $email;

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'christianglanz1234soso@gmail.com';
                $mail->Password   = 'yrhyyghivgkbceeh';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('christianglanz1234@gmail.com', 'Smart Crop Planning System');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Code — SmartCrop';
                $mail->Body    = '
                    <div style="font-family: DM Sans, Arial, sans-serif; max-width: 480px; margin: auto; background:#f7f8f5; padding:32px; border-radius:12px;">
                        <h2 style="color:#1a2e1a; margin-bottom:8px;">
                            <span style="color:#5db85a;">Smart</span><span style="color:#f59e0b;">crop</span>
                        </h2>
                        <p style="color:#6b7a6b; margin-bottom:24px;">You requested a password reset. Use the 6-digit code below:</p>
                        <div style="font-size:36px; font-weight:bold; letter-spacing:10px; color:#1a2e1a;
                                    text-align:center; padding:24px; background:#ffffff;
                                    border-radius:10px; border:1.5px solid #dde2d9; margin-bottom:24px;">
                            ' . $reset_code . '
                        </div>
                        <p style="color:#9aab9a; font-size:13px;">This code expires in 15 minutes. If you did not request this, you can safely ignore this email.</p>
                    </div>
                ';

                $mail->send();
                $_SESSION['success'] = 'A reset code has been sent to your email.';
                header("Location: verifyCode.php");
                exit();

            } catch (Exception $e) {
                $error = 'Could not send email. Error: ' . $mail->ErrorInfo;
            }

        } else {
            // Vague on purpose
            $_SESSION['success'] = 'If that email is registered, a reset code has been sent.';
            header("Location: verifyCode.php");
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
    <title>Forgot Password — SmartCrop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            cursor:pointer; transition:all .3s ease; margin-bottom:22px;
        }
        .light-btn-outline:hover { border-color:#5db85a; color:#1a2e1a; background:#f0f7f0; }

        .login-alert {
            padding:12px 16px; border-radius:9px; font-size:13.5px; margin-bottom:22px;
        }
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
            <h2>Forgot Your<br>Password?</h2>
            <p>No worries — enter your registered email and we'll send you a code to reset it.</p>
        </div>
    </div>

    <!-- RIGHT: Form panel -->
    <div class="login-right">
        <div class="login-form-container">

            <h1 class="login-title">Forgot Password</h1>
            <p class="login-subtitle">Enter your email and we'll send you a reset code</p>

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
                <div id="loginAlert" class="login-alert success">✓ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="forgotPassword.php">
                <div class="login-form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                           class="light-input" placeholder="Enter your registered email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <button type="submit" class="light-btn">Send Reset Code</button>
                <a href="login.php"><button type="button" class="light-btn-outline">← Back to Login</button></a>
            </form>

        </div>
    </div>

</div>
</body>
</html>