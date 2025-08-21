<?php
/**
 * Logout Handler
 * Securely destroys user session
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$auth = new Auth();
$auth->logout();

// Redirect to login page
header('Location: login.php?message=logged_out');
exit;
?>
