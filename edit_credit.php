<?php
session_start();
require_once 'includes/functions.php';

// Vérifier l'authentification - Temporarily disabled for navigation testing
// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit();
// }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $credit_id = (int)$_POST['credit_id'];
    $type = sanitizeInput($_POST['type']);
    $nom = sanitizeInput($_POST['nom']);
    $contact = sanitizeInput($_POST['contact']);
    $montant_du = (float)$_POST['montant_du'];
    $methode_paiement = sanitizeInput($_POST['methode_paiement']);
    
    // Validation améliorée
    $errors = [];
    
    if ($credit_id <= 0) {
        $errors[] = t('invalid_credit_id');
    }
    
    if (empty(trim($nom))) {
        $errors[] = t('name_required');
    }
    
    if (empty(trim($contact))) {
        $errors[] = t('contact_required');
    }
    
    if ($montant_du <= 0) {
        $errors[] = t('amount_must_be_positive');
    }
    
    if (empty($methode_paiement)) {
        $errors[] = t('payment_method_required');
    }
    
    // Vérifier que la méthode de paiement est valide
    $methodesAutorisees = ['espèces', 'chèque', 'virement', 'carte'];
    if (!in_array($methode_paiement, $methodesAutorisees, true)) {
        $errors[] = t('invalid_payment_method');
    }
    
    // Vérifier que le type est valide
    if (!in_array($type, ['client', 'fournisseur'])) {
        $errors[] = t('invalid_credit_type');
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = 'Erreurs de validation: ' . implode(', ', $errors);
        header('Location: credits.php');
        exit();
    }
    
    try {
        // Vérifier si le crédit existe et récupérer le total payé
        $sql = "SELECT c.id, c.montant_total,
                       COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0) as total_paye
                FROM credits c WHERE c.id = ?";
        $credit = fetchOne($sql, [$credit_id]);
        
        if (!$credit) {
            $_SESSION['error'] = t('credit_not_found');
            header('Location: credits.php');
            exit();
        }

        // Empêcher de fixer un total inférieur au déjà payé
        if ($montant_du < (float)$credit['total_paye']) {
            $_SESSION['error'] = t('amount_cannot_be_less_than_paid') . ' (' . number_format((float)$credit['total_paye'], 2) . ' DH)';
            header('Location: credits.php');
            exit();
        }
        
        // Mettre à jour le crédit
        $sql = "
            UPDATE credits 
            SET type = ?, nom = ?, contact = ?, montant_du = ?, montant_total = ?, mode_paiement = ?
            WHERE id = ?
        ";
        
        executeQuery($sql, [$type, $nom, $contact, $montant_du, $montant_du, $methode_paiement, $credit_id]);
        
        $_SESSION['success'] = t('credit_updated_successfully');
        
    } catch (Exception $e) {
        error_log('Error updating credit: ' . $e->getMessage());
        $_SESSION['error'] = t('error_updating_credit') . ': ' . $e->getMessage();
    }
}

header('Location: credits.php');
exit();
?>
