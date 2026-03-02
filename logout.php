<?php
/**
 * Logout Handler
 */
require_once 'includes/auth.php';
$auth->logout();
header('Location: login.php?logout=1');
exit;
