<?php
/**
 * Email diagnostic script — run via browser at:
 * http://localhost/Smart_Crop_Planning_System/test_email.php
 * DELETE this file after testing!
 */
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 1. Check DB connection + reset_code column
echo "<h2>1. Database Check</h2>";
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    echo "<p style='color:red'>❌ DB connect failed: " . mysqli_connect_error() . "</p>";
} else {
    echo "<p style='color:green'>✅ Connected to <b>" . DB_NAME . "</b></p>";

    $cols = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'reset_code'");
    if (mysqli_num_rows($cols) > 0) {
        $col = mysqli_fetch_assoc($cols);
        echo "<p style='color:green'>✅ reset_code column exists — type: <b>" . $col['Type'] . "</b>, null: <b>" . $col['Null'] . "</b></p>";
    } else {
        echo "<p style='color:red'>❌ reset_code column MISSING from users table! Run ALTER TABLE:</p>";
        echo "<pre>ALTER TABLE users ADD COLUMN reset_code VARCHAR(6) NULL DEFAULT NULL;</pre>";
    }
}

// 2. Test PHPMailer SMTP
echo "<h2>2. SMTP / PHPMailer Test</h2>";
$mail = new PHPMailer(true);
try {
    $mail->SMTPDebug  = 2; // verbose output
    $mail->Debugoutput = function($str, $level) {
        echo "<pre style='font-size:12px;background:#f4f4f4;padding:4px;'>" . htmlspecialchars($str) . "</pre>";
    };

    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'christianglanz1234@gmail.com';
    $mail->Password   = 'yrhyyghivgkbceeh';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom('christianglanz1234@gmail.com', 'SmartCrop Test');
    $mail->addAddress('christianglanz1234@gmail.com'); // send to yourself as test

    $mail->isHTML(true);
    $mail->Subject = 'SmartCrop SMTP Test';
    $mail->Body    = '<b>SMTP is working!</b> This is a test email from the SmartCrop system.';

    $mail->send();
    echo "<p style='color:green;font-size:18px;'><b>✅ Email sent successfully!</b></p>";
} catch (Exception $e) {
    echo "<p style='color:red;'><b>❌ SMTP Error:</b> " . htmlspecialchars($mail->ErrorInfo) . "</p>";
    echo "<p style='color:red;'><b>Exception:</b> " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr><p style='color:orange'><b>⚠️ Delete test_email.php after testing!</b></p>";
?>
