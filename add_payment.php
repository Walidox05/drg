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
    $montant = (float)$_POST['montant'];
    $date_paiement = $_POST['date_paiement'];
    $methode_paiement = sanitizeInput($_POST['methode_paiement']);
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    // Validation améliorée
    $errors = [];
    
    if ($credit_id <= 0) {
        $errors[] = t('invalid_credit_id');
    }
    
    if ($montant <= 0) {
        $errors[] = t('amount_must_be_positive');
    }
    
    if (empty($date_paiement)) {
        $errors[] = t('payment_date_required');
    }
    
    if (empty($methode_paiement)) {
        $errors[] = t('payment_method_required');
    }
    
    // Vérifier que la méthode de paiement est valide
    if (!in_array($methode_paiement, ['espèces', 'chèque', 'virement', 'carte'])) {
        $errors[] = t('invalid_payment_method');
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = 'Erreurs de validation: ' . implode(', ', $errors);
        header('Location: credits.php');
        exit();
    }
    
    try {
        // Récupérer les informations du crédit
        $sql = "
            SELECT montant_total, montant_du, type, nom
            FROM credits WHERE id = ?
        ";
        $credit = fetchOne($sql, [$credit_id]);
        
        if (!$credit) {
            $_SESSION['error'] = t('credit_not_found');
            header('Location: credits.php');
            exit();
        }
        
        // Calculer le montant déjà payé
        $sql = "SELECT COALESCE(SUM(montant), 0) as total_paye FROM paiements_credits WHERE credit_id = ?";
        $paiements = fetchOne($sql, [$credit_id]);
        $total_paye = $paiements['total_paye'];
        
        $reste_a_payer = $credit['montant_total'] - $total_paye;
        
        // Vérifier si le crédit est déjà entièrement payé
        if ($reste_a_payer <= 0) {
            $_SESSION['error'] = t('credit_already_paid') . '. <?= t("total_amount") ?>: ' . number_format($credit['montant_total'], 2) . ' DH, <?= t("paid_amount") ?>: ' . number_format($total_paye, 2) . ' DH';
            header('Location: credits.php');
            exit();
        }
        
        if ($montant > $reste_a_payer) {
            $_SESSION['error'] = t('amount_exceeds_remaining') . ' (' . number_format($montant, 2) . ' DH > ' . number_format($reste_a_payer, 2) . ' DH)';
            header('Location: credits.php');
            exit();
        }
        
        // Insérer le paiement dans la table paiements_credits
        $sql = "
            INSERT INTO paiements_credits (credit_id, montant, date_paiement, mode_paiement, commentaire)
            VALUES (?, ?, ?, ?, ?)
        ";
        
        executeQuery($sql, [$credit_id, $montant, $date_paiement, $methode_paiement, $notes]);
        
        // Calculer le nouveau statut
        $nouveau_total_paye = $total_paye + $montant;
        $nouveau_reste = $credit['montant_total'] - $nouveau_total_paye;
        
        // Déterminer le statut du crédit après le paiement
        $status = '';
        if ($nouveau_reste <= 0) {
            $status = ' - ' . t('credit_fully_paid');
        } elseif ($nouveau_reste <= ($credit['montant_total'] * 0.1)) { // Moins de 10% restant
            $status = ' - ' . t('credit_almost_paid');
        } else {
            $status = ' - ' . t('remaining_to_pay') . ': ' . number_format($nouveau_reste, 2) . ' DH';
        }
        
        $_SESSION['success'] = t('payment_success_message') . $status;
        
    } catch (Exception $e) {
        error_log('Error adding payment: ' . $e->getMessage());
        $_SESSION['error'] = t('error_adding_payment') . ': ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = t('invalid_request_method');
}

header('Location: credits.php');
exit();
?>
