<?php
// admin/adminLogout.php — Destroys admin session and redirects to admin login.
if (session_status() === PHP_SESSION_NONE) session_start();
session_destroy();
header('Location: adminLogin.php');
exit;
?>
