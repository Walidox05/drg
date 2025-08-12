<?php
session_start();
require_once '../includes/functions.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit();
}

header('Content-Type: application/json');

try {
    $sql = "
        SELECT SUM(vd.quantite) as total
        FROM ventes_details vd
        JOIN ventes v ON vd.vente_id = v.id
        WHERE DATE(v.date_vente) = CURDATE()
    ";
    $result = fetchOne($sql);
    
    echo json_encode([
        'total' => $result['total'] ?? 0
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}
?>
