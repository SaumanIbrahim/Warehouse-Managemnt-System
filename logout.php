<?php
session_start();
require_once 'includes/functions.php';
if (!empty($_SESSION['user_id'])) {
    log_action($_SESSION['user_id'], 'Logged out');
}
session_unset();
session_destroy();
header('Location: index.php');
exit;
?>