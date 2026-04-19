<?php
session_start();

if (!isset($_SESSION['reset_code_verified']) || $_SESSION['reset_code_verified'] !== true) {
    header("Location: forgotPassword.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password) || strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        require_once __DIR__ . '/../config.php';
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$email = $_SESSION['reset_email'];

$stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, reset_code = NULL WHERE email = ?");
mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $email);
mysqli_stmt_execute($stmt);

$success = "Password has been reset successfully! You can now login.";
        unset($_SESSION['reset_email']);
        unset($_SESSION['reset_code_verified']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password - Smart Crop Planning System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background-color: #ffffff; border-radius: 12px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12); border: none; max-width: 440px; width: 100%; }
        .btn-primary { background-color: #2d6a4f; border: none; padding: 12px; font-weight: 600; }
        .btn-primary:hover { background-color: #1b4332; }
    </style>
</head>
<body class="p-3">
    <div class="card p-4">
        <h3 class="text-center fw-bold mb-4">Reset Password</h3>
        
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success py-2"><?= $success ?></div>
            <a href="login.php" class="btn btn-primary w-100 mt-3">Go to Login</a>
        <?php else: ?>
            <form action="resetPassword.php" method="POST">
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary w-100">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
