<?php
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier l'authentification pour l'API
requireAPIAuth();

header('Content-Type: application/json');

try {
    // Get today's sales
    $todaySales = getTodaySales();
    
    // Get low stock count
    $sql = "SELECT COUNT(*) as total FROM produits WHERE stock <= seuil_alerte";
    $lowStockCount = fetchOne($sql)['total'];
    
    // Get total products
    $sql = "SELECT COUNT(*) as total FROM produits";
    $totalProducts = fetchOne($sql)['total'];
    
    // Get monthly sales
    $sql = "SELECT COALESCE(SUM(total_final), 0) as total FROM ventes WHERE MONTH(date_vente) = MONTH(CURDATE()) AND YEAR(date_vente) = YEAR(CURDATE())";
    $monthlySales = fetchOne($sql)['total'];
    
    // Get monthly expenses
    $sql = "SELECT COALESCE(SUM(montant), 0) as total FROM depenses WHERE MONTH(date_depense) = MONTH(CURDATE()) AND YEAR(date_depense) = YEAR(CURDATE())";
    $monthlyExpenses = fetchOne($sql)['total'];
    
    $monthlyProfit = $monthlySales - $monthlyExpenses;
    
    echo json_encode([
        'success' => true,
        'todaySales' => number_format($todaySales, 2),
        'monthlyProfit' => number_format($monthlyProfit, 2),
        'totalProducts' => $totalProducts,
        'lowStockCount' => $lowStockCount,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
