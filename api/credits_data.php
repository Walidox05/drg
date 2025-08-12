<?php
session_start();
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Get credits with payment details
    $sql = "SELECT c.*,
            COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0) as montant_paye,
            (c.montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0)) as reste_a_payer,
            CASE WHEN (c.montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0)) > 0 THEN 'impayé' ELSE 'payé' END as statut
            FROM credits c 
            ORDER BY c.date_creation DESC";
    
    $credits = fetchAll($sql);
    
    // Format credits data
    $formattedCredits = [];
    foreach ($credits as $credit) {
        $formattedCredits[] = [
            'id' => $credit['id'],
            'nom' => $credit['nom'],
            'contact' => $credit['contact'],
            'type' => $credit['type'],
            'montant_total' => number_format($credit['montant_total'], 2),
            'montant_paye' => number_format($credit['montant_paye'], 2),
            'reste_a_payer' => number_format($credit['reste_a_payer'], 2),
            'statut' => $credit['statut'],
            'mode_paiement' => $credit['mode_paiement'],
            'date_creation' => date('d/m/Y', strtotime($credit['date_creation']))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'credits' => $formattedCredits,
        'total' => count($formattedCredits),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
