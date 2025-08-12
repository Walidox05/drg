<?php
session_start();
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Get sales with details
    $sql = "SELECT v.*, u.nom as utilisateur_nom,
            (SELECT COUNT(*) FROM ventes_details WHERE vente_id = v.id) as nb_produits
            FROM ventes v 
            LEFT JOIN utilisateurs u ON v.utilisateur_id = u.id 
            ORDER BY v.date_vente DESC";
    
    $sales = fetchAll($sql);
    
    // Format sales data
    $formattedSales = [];
    foreach ($sales as $sale) {
        $formattedSales[] = [
            'id' => $sale['id'],
            'numero_vente' => $sale['numero_vente'],
            'total' => number_format($sale['total'], 2),
            'remise' => number_format($sale['remise'], 2),
            'total_final' => number_format($sale['total_final'], 2),
            'mode_paiement' => $sale['mode_paiement'],
            'nb_produits' => $sale['nb_produits'],
            'utilisateur' => $sale['utilisateur_nom'],
            'date_vente' => date('d/m/Y H:i', strtotime($sale['date_vente']))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'sales' => $formattedSales,
        'total' => count($formattedSales),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
