<?php
session_start();
require_once 'includes/functions.php';

// Force login for testing - comment this out later
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Force admin user
    $_SESSION['user_role'] = 'admin';
    $_SESSION['language'] = 'fr';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = sanitizeInput($_POST['type']);
    $nom = sanitizeInput($_POST['nom']);
    $contact = sanitizeInput($_POST['contact']);
    $montant_du = (float)$_POST['montant_du'];
    $methode_paiement = sanitizeInput($_POST['methode_paiement']);
    
    // Validation
    $errors = [];
    
    if (empty(trim($nom))) {
        $errors[] = 'Le nom est requis';
    }
    
    if (empty(trim($contact))) {
        $errors[] = 'Le contact est requis';
    }
    
    if ($montant_du <= 0) {
        $errors[] = 'Le montant doit être positif';
    }
    
    if (empty($methode_paiement)) {
        $errors[] = 'Le mode de paiement est requis';
    }
    
    // Vérifier que la méthode de paiement est valide
    $methodesAutorisees = ['espèces', 'chèque', 'virement', 'carte'];
    if (!in_array($methode_paiement, $methodesAutorisees, true)) {
        $errors[] = 'Mode de paiement invalide';
    }
    
    // Vérifier que le type est valide
    if (!in_array($type, ['client', 'fournisseur'])) {
        $errors[] = 'Type de crédit invalide';
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = 'Erreurs de validation: ' . implode(', ', $errors);
        header('Location: credits.php');
        exit();
    }
    
    try {
        // Insérer le nouveau crédit
        $sql = "
            INSERT INTO credits (type, nom, contact, montant_du, montant_total, mode_paiement)
            VALUES (?, ?, ?, ?, ?, ?)
        ";
        
        $creditId = executeQuery($sql, [$type, $nom, $contact, $montant_du, $montant_du, $methode_paiement]);
        
        // Créer une notification de crédit
        require_once 'includes/notification_functions.php';
        createCreditNotification($creditId, $type, $nom, $montant_du);
        
        $_SESSION['success'] = 'Crédit ajouté avec succès';
        
    } catch (Exception $e) {
        error_log('Error adding credit: ' . $e->getMessage());
        $_SESSION['error'] = 'Erreur lors de l\'ajout du crédit: ' . $e->getMessage();
    }
}

// Always redirect back to credits page
header('Location: credits.php');
exit();
?>
