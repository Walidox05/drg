<?php
session_start();
require_once 'includes/functions.php';

// Vérifier l'authentification - Temporarily disabled for navigation testing
// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit();
// }

$expense_id = (int)($_GET['id'] ?? 0);

if ($expense_id <= 0) {
    $_SESSION['error'] = 'ID de dépense invalide';
    header('Location: expenses.php');
    exit();
}

try {
    // Vérifier si la dépense existe
    $sql = "SELECT id FROM depenses WHERE id = ?";
    $expense = fetchOne($sql, [$expense_id]);
    
    if (!$expense) {
        $_SESSION['error'] = 'Dépense non trouvée';
        header('Location: expenses.php');
        exit();
    }
    
    // Supprimer la dépense
    $sql = "DELETE FROM depenses WHERE id = ?";
    executeQuery($sql, [$expense_id]);
    
    $_SESSION['success'] = 'Dépense supprimée avec succès';
} catch (Exception $e) {
    $_SESSION['error'] = 'Erreur lors de la suppression de la dépense';
}

header('Location: expenses.php');
exit();
?>
