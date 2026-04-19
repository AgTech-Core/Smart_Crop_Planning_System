<?php
session_start();

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../config.php';

// Create mysqli connection using constants from config.php
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email exists in users table
        $check = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        $result = mysqli_stmt_get_result($check);
        $user = mysqli_fetch_assoc($result);

        if ($user) {
            $reset_code = rand(100000, 999999);

            // Store reset code in DB
            $update = mysqli_prepare($conn, "UPDATE users SET reset_code = ? WHERE email = ?");
            mysqli_stmt_bind_param($update, "ss", $reset_code, $email);
            mysqli_stmt_execute($update);

            // Save email in session for verify-code page
            $_SESSION['reset_email'] = $email;

            // Send email via PHPMailer
            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'christianglanz1234@gmail.com';   // <-- replace
                $mail->Password = 'yrhyyghivgkbceeh';     // <-- replace (use Gmail App Password)
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('christianglanz1234@gmail.com', 'Smart Crop Planning System');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Code';
                $mail->Body    = '
                    <div style="font-family: Arial, sans-serif; max-width: 480px; margin: auto;">
                        <h2 style="color: #2d6a4f;">Smart Crop Planning System</h2>
                        <p>You requested a password reset. Use the code below:</p>
                        <div style="font-size: 32px; font-weight: bold; letter-spacing: 8px;
                                    color: #2d6a4f; text-align: center; padding: 20px 0;">
                            ' . $reset_code . '
                        </div>
                        <p style="color: #888;">This code expires in 15 minutes. If you did not request this, ignore this email.</p>
                    </div>
                ';

                $mail->send();
                $_SESSION['success'] = 'A reset code has been sent to your email.';
                header("Location: verifyCode.php");
                exit();

            } catch (Exception $e) {
                $error = 'Could not send email. Mailer error: ' . $mail->ErrorInfo;
            }

        } else {
            // Vague on purpose — don't reveal if email exists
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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .card {
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .logo img {
            width: 80px;
            height: 80px;
            margin-bottom: 15px;
        }

        .btn-primary {
            background-color: #2d6a4f;
            border: none;
        }

        .btn-primary:hover {
            background-color: #1b4332;
        }

        .btn-outline-secondary {
            border-color: #2d6a4f;
            color: #2d6a4f;
        }

        .btn-outline-secondary:hover {
            background-color: #2d6a4f;
            color: #ffffff;
        }
    </style>
</head>

<body>
    <div class="card shadow p-4 w-100" style="max-width: 420px;">

        <div class="text-center mb-3 logo">
            <img src="assets/img/id-card.png" alt="logo">
        </div>

        <h3 class="text-center fw-bold">Forgot Password</h3>
        <br>
        <p class="text-center text-muted mb-4">
            Enter your email address and we'll send you a code to reset your password.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success py-2"><?= $success ?></div>
        <?php endif; ?>

        <form action="forgotpassword.php" method="POST">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter your email address"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    required
                >
            </div>
            <br>
            <button type="submit" class="btn btn-primary w-100">
                Send Code
            </button>
            <a href="login.php" class="btn btn-outline-secondary w-100 mt-2">
                Back
            </a>
        </form>

    </div>
</body>
</html>