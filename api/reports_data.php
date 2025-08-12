<?php
session_start();
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Get monthly sales data for charts
    $sql = "SELECT 
                MONTH(date_vente) as mois,
                SUM(total_final) as total_ventes,
                COUNT(*) as nb_ventes
            FROM ventes 
            WHERE YEAR(date_vente) = YEAR(CURDATE())
            GROUP BY MONTH(date_vente)
            ORDER BY mois";
    
    $monthlySales = fetchAll($sql);
    
    // Get monthly expenses data
    $sql = "SELECT 
                MONTH(date_depense) as mois,
                SUM(montant) as total_depenses
            FROM depenses 
            WHERE YEAR(date_depense) = YEAR(CURDATE())
            GROUP BY MONTH(date_depense)
            ORDER BY mois";
    
    $monthlyExpenses = fetchAll($sql);
    
    // Get top selling products
    $sql = "SELECT 
                p.nom,
                SUM(vd.quantite) as total_vendu,
                SUM(vd.quantite * vd.prix_unitaire) as chiffre_affaires
            FROM ventes_details vd
            JOIN produits p ON vd.produit_id = p.id
            JOIN ventes v ON vd.vente_id = v.id
            WHERE YEAR(v.date_vente) = YEAR(CURDATE())
            GROUP BY p.id, p.nom
            ORDER BY total_vendu DESC
            LIMIT 10";
    
    $topProducts = fetchAll($sql);
    
    // Format data for charts
    $chartData = [
        'monthlySales' => [
            'labels' => [],
            'data' => []
        ],
        'monthlyExpenses' => [
            'labels' => [],
            'data' => []
        ],
        'topProducts' => [
            'labels' => [],
            'data' => []
        ]
    ];
    
    // Process monthly sales
    foreach ($monthlySales as $sale) {
        $monthName = date('M', mktime(0, 0, 0, $sale['mois'], 1));
        $chartData['monthlySales']['labels'][] = $monthName;
        $chartData['monthlySales']['data'][] = floatval($sale['total_ventes']);
    }
    
    // Process monthly expenses
    foreach ($monthlyExpenses as $expense) {
        $monthName = date('M', mktime(0, 0, 0, $expense['mois'], 1));
        $chartData['monthlyExpenses']['labels'][] = $monthName;
        $chartData['monthlyExpenses']['data'][] = floatval($expense['total_depenses']);
    }
    
    // Process top products
    foreach ($topProducts as $product) {
        $chartData['topProducts']['labels'][] = $product['nom'];
        $chartData['topProducts']['data'][] = intval($product['total_vendu']);
    }
    
    echo json_encode([
        'success' => true,
        'charts' => $chartData,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
