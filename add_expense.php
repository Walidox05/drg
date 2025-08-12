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
    $expense_id = isset($_POST['expense_id']) ? (int)$_POST['expense_id'] : 0;
    $categorie = sanitizeInput($_POST['categorie']);
    $description = sanitizeInput($_POST['description']);
    $montant = (float)$_POST['montant'];
    $date_depense = sanitizeInput($_POST['date_depense']);
    $statut = sanitizeInput($_POST['statut']);
    
    // Validation
    $errors = [];
    
    if (empty(trim($categorie))) {
        $errors[] = 'La catégorie est requise';
    }
    
    if ($montant <= 0) {
        $errors[] = 'Le montant doit être positif';
    }
    
    if (empty($date_depense)) {
        $errors[] = 'La date de dépense est requise';
    }
    
    if (empty($statut)) {
        $errors[] = 'Le statut est requis';
    }
    
    // Vérifier que le statut est valide
    $statutsAutorises = ['payé', 'en_attente', 'en_retard'];
    if (!in_array($statut, $statutsAutorises, true)) {
        $errors[] = 'Statut invalide';
    }
    
    // Vérifier que la catégorie est valide
    $categoriesAutorisees = ['loyer', 'factures', 'salaires', 'taxes', 'fournitures', 'maintenance', 'marketing', 'autres'];
    if (!in_array($categorie, $categoriesAutorisees, true)) {
        $errors[] = 'Catégorie invalide';
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = 'Erreurs de validation: ' . implode(', ', $errors);
        header('Location: expenses.php');
        exit();
    }
    
    try {
        if ($expense_id > 0) {
            // Mise à jour d'une dépense existante
            $sql = "
                UPDATE depenses 
                SET categorie = ?, description = ?, montant = ?, date_depense = ?, statut = ?
                WHERE id = ?
            ";
            
            executeQuery($sql, [$categorie, $description, $montant, $date_depense, $statut, $expense_id]);
            
            $_SESSION['success'] = 'Dépense mise à jour avec succès';
        } else {
            // Ajout d'une nouvelle dépense
            $sql = "
                INSERT INTO depenses (categorie, description, montant, date_depense, statut)
                VALUES (?, ?, ?, ?, ?)
            ";
            
            executeQuery($sql, [$categorie, $description, $montant, $date_depense, $statut]);
            
            $_SESSION['success'] = 'Dépense ajoutée avec succès';
        }
        
    } catch (Exception $e) {
        error_log('Error adding/updating expense: ' . $e->getMessage());
        $_SESSION['error'] = 'Erreur lors de l\'ajout/mise à jour de la dépense: ' . $e->getMessage();
    }
}

// Always redirect back to expenses page
header('Location: expenses.php');
exit();
?>
