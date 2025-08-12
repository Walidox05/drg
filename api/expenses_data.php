<?php
session_start();
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Get expenses with categories
    $sql = "SELECT e.*, c.nom as categorie_nom, u.nom as utilisateur_nom
            FROM depenses e 
            LEFT JOIN categories_depenses c ON e.categorie_id = c.id 
            LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id 
            ORDER BY e.date_depense DESC";
    
    $expenses = fetchAll($sql);
    
    // Format expenses data
    $formattedExpenses = [];
    foreach ($expenses as $expense) {
        $formattedExpenses[] = [
            'id' => $expense['id'],
            'description' => $expense['description'],
            'montant' => number_format($expense['montant'], 2),
            'categorie' => $expense['categorie_nom'],
            'utilisateur' => $expense['utilisateur_nom'],
            'date_depense' => date('d/m/Y', strtotime($expense['date_depense'])),
            'statut' => $expense['statut']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'expenses' => $formattedExpenses,
        'total' => count($formattedExpenses),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
