<?php
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Logger la déconnexion
if (isset($_SESSION['user_id'])) {
    logSecurityEvent('logout', ['user_id' => $_SESSION['user_id']]);
}

// Déconnexion
logout();
?>
