<?php
session_start();
require_once '../includes/functions.php';

// Vérifier l'authentification - Temporarily disabled for navigation testing
// if (!isset($_SESSION['user_id'])) {
//     http_response_code(401);
//     echo json_encode(['success' => false, 'error' => 'Non autorisé']);
//     exit();
// }

header('Content-Type: application/json');

$sale_id = (int)($_GET['id'] ?? 0);

if (!$sale_id) {
    echo json_encode(['success' => false, 'error' => 'ID de vente manquant']);
    exit();
}

try {
    // Récupérer les informations de la vente
    $sql = "
        SELECT id, date_vente, total, remise
        FROM ventes 
        WHERE id = ?
    ";
    $vente = fetchOne($sql, [$sale_id]);
    
    if (!$vente) {
        echo json_encode(['success' => false, 'error' => 'Vente non trouvée']);
        exit();
    }
    
    // Récupérer les détails de la vente
    $sql = "
        SELECT vd.quantite, vd.prix_unitaire, p.nom as produit_nom, c.nom as categorie
        FROM ventes_details vd
        JOIN produits p ON vd.produit_id = p.id
        LEFT JOIN categories c ON p.categorie_id = c.id
        WHERE vd.vente_id = ?
    ";
    $details = fetchAll($sql, [$sale_id]);
    
    // Générer le HTML pour l'affichage
    $html = '
    <div class="row">
        <div class="col-md-6">
            <h6>Informations de la vente</h6>
            <table class="table table-sm">
                <tr>
                    <td><strong>ID Vente:</strong></td>
                    <td>#' . $vente['id'] . '</td>
                </tr>
                <tr>
                    <td><strong>Date:</strong></td>
                    <td>' . date('d/m/Y H:i', strtotime($vente['date_vente'])) . '</td>
                </tr>
                <tr>
                    <td><strong>Total:</strong></td>
                    <td>' . formatCurrency($vente['total']) . '</td>
                </tr>
                <tr>
                    <td><strong>Remise:</strong></td>
                    <td>' . formatCurrency($vente['remise']) . '</td>
                </tr>
            </table>
        </div>
        <div class="col-md-6">
            <h6>Produits vendus</h6>
            <div class="table-responsive">
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Catégorie</th>
                            <th>Quantité</th>
                            <th>Prix Unitaire</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>';
    
    foreach ($details as $detail) {
        $total_ligne = $detail['quantite'] * $detail['prix_unitaire'];
        $html .= '
                        <tr>
                            <td>' . htmlspecialchars($detail['produit_nom']) . '</td>
                            <td>' . htmlspecialchars($detail['categorie'] ?? 'Sans catégorie') . '</td>
                            <td>' . $detail['quantite'] . '</td>
                            <td>' . formatCurrency($detail['prix_unitaire']) . '</td>
                            <td>' . formatCurrency($total_ligne) . '</td>
                        </tr>';
    }
    
    $html .= '
                    </tbody>
                </table>
            </div>
        </div>
    </div>';
    
    echo json_encode([
        'success' => true,
        'html' => $html,
        'vente' => $vente,
        'details' => $details
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'error' => 'Erreur lors du chargement des détails: ' . $e->getMessage()
    ]);
}
?>
