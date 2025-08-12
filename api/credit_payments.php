<?php
require_once '../includes/functions.php';

try {
    $creditId = isset($_GET['credit_id']) ? (int)$_GET['credit_id'] : 0;
    if ($creditId <= 0) {
        jsonError('Paramètre invalide', 400);
    }

    $sql = "SELECT id, montant, date_paiement, mode_paiement, commentaire
            FROM paiements_credits
            WHERE credit_id = ?
            ORDER BY date_paiement DESC, id DESC";
    $rows = fetchAll($sql, [$creditId]);

    jsonSuccess('Historique des paiements', $rows);
} catch (Exception $e) {
    logError('API credit_payments failed', ['error' => $e->getMessage()]);
    jsonError('Erreur serveur', 500);
}
?>


