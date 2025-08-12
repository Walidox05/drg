<?php
session_start();
require_once 'includes/functions.php';

// Vérifier l'authentification - Temporarily disabled for navigation testing
// if (!isset($_SESSION['user_id'])) {
//     http_response_code(401);
//     echo json_encode(['success' => false, 'error' => 'Non autorisé']);
//     exit();
// }

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'error' => 'Données invalides']);
        exit();
    }
    
    $items = $input['items'] ?? [];
    $discount = (float)($input['discount'] ?? 0);
    $total = (float)($input['total'] ?? 0);
    
    if (empty($items)) {
        echo json_encode(['success' => false, 'error' => 'Aucun produit sélectionné']);
        exit();
    }
    
    try {
        $db = getDatabase();
        $db->getConnection()->beginTransaction();
        
        // Insérer la vente
        $sql = "
            INSERT INTO ventes (date_vente, total, remise) 
            VALUES (NOW(), ?, ?)
        ";
        executeQuery($sql, [$total, $discount]);
        $vente_id = getLastInsertId();
        
        // Insérer les détails de la vente et mettre à jour le stock
        foreach ($items as $item) {
            $produit_id = (int)$item['productId'];
            $quantite = (int)$item['quantity'];
            $prix_unitaire = (float)$item['unitPrice'];
            
            // Vérifier le stock disponible
            $sql = "SELECT stock FROM produits WHERE id = ?";
            $produit = fetchOne($sql, [$produit_id]);
            
            if (!$produit) {
                throw new Exception("Produit non trouvé");
            }
            
            if ($produit['stock'] < $quantite) {
                throw new Exception("Stock insuffisant pour le produit ID: " . $produit_id);
            }
            
            // Insérer le détail de vente
            $sql = "
                INSERT INTO ventes_details (vente_id, produit_id, quantite, prix_unitaire) 
                VALUES (?, ?, ?, ?)
            ";
            executeQuery($sql, [$vente_id, $produit_id, $quantite, $prix_unitaire]);
            
            // Mettre à jour le stock
            $sql = "
                UPDATE produits 
                SET stock = stock - ? 
                WHERE id = ?
            ";
            executeQuery($sql, [$quantite, $produit_id]);
        }
        
        $db->getConnection()->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Vente enregistrée avec succès',
            'vente_id' => $vente_id
        ]);
        
    } catch (Exception $e) {
        $db->getConnection()->rollBack();
        echo json_encode([
            'success' => false, 
            'error' => 'Erreur lors de l\'enregistrement: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
}
?>
