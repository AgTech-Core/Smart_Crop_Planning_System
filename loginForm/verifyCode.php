<?php
session_start();
require_once __DIR__ . '/../config.php';

// Create mysqli connection using constants from config.php
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

$error = '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']); // Clear message after displaying

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Combine the 6 digits into one code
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
        $user = mysqli_fetch_assoc($result);

        if ($user) {
            if ($enteredCode === $user['reset_code']) {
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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Code - Smart Crop Planning System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .card {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            border: none;
        }

        .logo img {
            width: 70px;
            height: 70px;
            margin-bottom: 20px;
        }

        .btn-primary {
            background-color: #2d6a4f;
            border: none;
            padding: 12px;
            font-weight: 600;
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

        .otp-input {
            width: 45px;
            height: 55px;
            font-size: 24px;
            font-weight: bold;
            border: 2px solid #ced4da;
            transition: border-color 0.2s;
        }

        .otp-input:focus {
            border-color: #2d6a4f;
            box-shadow: none;
        }
    </style>
</head>

<body>
    <div class="card shadow p-4 w-100" style="max-width: 440px;">

        <div class="text-center mb-2 logo">
            <img src="../assets/img/id-card.png" alt="Logo">
        </div>

        <h3 class="text-center fw-bold mb-1">Verify Code</h3>
        <p class="text-center text-muted mb-4">
            We've sent a 6-digit code to <br><strong><?= htmlspecialchars($_SESSION['reset_email'] ?? 'your email') ?></strong>
        </p>

        <?php if ($success): ?>
            <div class="alert alert-success text-center py-2"><?= $success ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger text-center py-2"><?= $error ?></div>
        <?php endif; ?>

        <form action="verifyCode.php" method="POST" id="otp-form">
            <div class="mb-4">
                <div class="d-flex justify-content-between gap-1">
                    <input type="text" name="digit1" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-input text-center" required autofocus>
                    <input type="text" name="digit2" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-input text-center" required>
                    <input type="text" name="digit3" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-input text-center" required>
                    <input type="text" name="digit4" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-input text-center" required>
                    <input type="text" name="digit5" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-input text-center" required>
                    <input type="text" name="digit6" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-input text-center" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3">
                Verify Code
            </button>

            <div class="text-center">
                <a href="forgotPassword.php" class="text-decoration-none text-muted small">
                    Didn't receive the code? <span style="color: #2d6a4f; font-weight: 600;">Resend</span>
                </a>
            </div>
            
            <hr class="my-4">
            
            <a href="login.php" class="btn btn-outline-secondary w-100">
                Back to Login
            </a>
        </form>
    </div>

    <script>
        const inputs = document.querySelectorAll('.otp-input');
        
        inputs.forEach((input, index) => {
            // Handle paste
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const data = e.clipboardData.getData('text').slice(0, 6);
                if (/^\d+$/.test(data)) {
                    data.split('').forEach((char, i) => {
                        if (inputs[index + i]) inputs[index + i].value = char;
                    });
                    if (inputs[index + data.length - 1]) inputs[index + data.length - 1].focus();
                    else inputs[inputs.length - 1].focus();
                }
            });

            // Handle type
            input.addEventListener('input', (e) => {
                if (e.target.value.length === 1 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            });

            // Handle backspace
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                    inputs[index - 1].focus();
                }
            });
        });
    </script>
</body>
</html>

