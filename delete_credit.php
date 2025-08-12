<?php
session_start();
require_once 'includes/functions.php';

// Vérifier l'authentification - Temporarily disabled for navigation testing
// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit();
// }

$credit_id = (int)($_GET['id'] ?? 0);

if ($credit_id <= 0) {
    $_SESSION['error'] = 'ID de crédit invalide';
    header('Location: credits.php');
    exit();
}

try {
    // Vérifier si le crédit existe
    $sql = "SELECT id FROM credits WHERE id = ?";
    $credit = fetchOne($sql, [$credit_id]);
    
    if (!$credit) {
        $_SESSION['error'] = 'Crédit non trouvé';
        header('Location: credits.php');
        exit();
    }
    
    // Supprimer le crédit
    $sql = "DELETE FROM credits WHERE id = ?";
    executeQuery($sql, [$credit_id]);
    
    $_SESSION['success'] = 'Crédit supprimé avec succès';
} catch (Exception $e) {
    $_SESSION['error'] = 'Erreur lors de la suppression du crédit';
}

header('Location: credits.php');
exit();
?>
