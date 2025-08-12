<?php
require_once '../includes/functions.php';

// Vérifier l'authentification
requireLogin();

// Vérifier que c'est une requête GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Méthode non autorisée', 405);
}

// Vérifier que l'ID est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    jsonError('ID de contact requis', 400);
}

$contactId = (int)$_GET['id'];

try {
    // Récupérer les données du contact
    $contact = getContactById($contactId);
    
    if (!$contact) {
        jsonError('Contact non trouvé', 404);
    }
    
    // Retourner les données du contact
    jsonSuccess('Contact récupéré avec succès', $contact);
    
} catch (Exception $e) {
    logError('Erreur lors de la récupération du contact: ' . $e->getMessage(), [
        'contact_id' => $contactId,
        'user_id' => $_SESSION['user_id'] ?? null
    ]);
    
    jsonError('Erreur lors de la récupération du contact', 500);
}
