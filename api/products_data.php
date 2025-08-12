<?php
session_start();
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Get products with categories
    $sql = "SELECT p.*, c.nom as categorie_nom 
            FROM produits p 
            LEFT JOIN categories c ON p.categorie_id = c.id 
            ORDER BY p.date_creation DESC";
    
    $products = fetchAll($sql);
    
    // Format products data
    $formattedProducts = [];
    foreach ($products as $product) {
        $formattedProducts[] = [
            'id' => $product['id'],
            'nom' => $product['nom'],
            'categorie' => $product['categorie_nom'],
            'prix_achat' => number_format($product['prix_achat'], 2),
            'prix_vente' => number_format($product['prix_vente'], 2),
            'stock' => $product['stock'],
            'seuil_alerte' => $product['seuil_alerte'],
            'statut' => $product['stock'] <= $product['seuil_alerte'] ? 'Rupture' : 'En stock',
            'date_creation' => date('d/m/Y', strtotime($product['date_creation']))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'products' => $formattedProducts,
        'total' => count($formattedProducts),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
