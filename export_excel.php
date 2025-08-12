<?php
session_start();
require_once 'includes/functions.php';

// Vérifier l'authentification - Temporarily disabled for export testing
// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit();
// }

// Récupérer les paramètres
$periode = $_GET['periode'] ?? 'mois';

// Calculer les dates selon la période
switch ($periode) {
    case 'semaine':
        $date_debut = date('Y-m-d', strtotime('monday this week'));
        $date_fin = date('Y-m-d', strtotime('sunday this week'));
        break;
    case 'mois':
        $date_debut = date('Y-m-01');
        $date_fin = date('Y-m-t');
        break;
    case 'trimestre':
        $quarter = ceil(date('n') / 3);
        $date_debut = date('Y-m-01', strtotime(date('Y') . '-' . (($quarter - 1) * 3 + 1) . '-01'));
        $date_fin = date('Y-m-t', strtotime(date('Y') . '-' . ($quarter * 3) . '-01'));
        break;
    case 'annee':
        $date_debut = date('Y-01-01');
        $date_fin = date('Y-12-31');
        break;
    case 'personnalise':
        $date_debut = $_GET['date_debut'] ?? date('Y-m-01');
        $date_fin = $_GET['date_fin'] ?? date('Y-m-t');
        break;
    default:
        $date_debut = date('Y-m-01');
        $date_fin = date('Y-m-t');
}

// Récupérer les données
try {
    // Statistiques des ventes
    $sql_ventes = "
        SELECT 
            COUNT(*) as total_ventes,
            SUM(total) as chiffre_affaires,
            SUM(remise) as total_remises
        FROM ventes 
        WHERE DATE(date_vente) BETWEEN ? AND ?
    ";
    $stats_ventes = fetchOne($sql_ventes, [$date_debut, $date_fin]);
    
    // Statistiques des crédits
    $sql_credits = "
        SELECT 
            COUNT(*) as total_credits,
            SUM(montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = credits.id), 0)) as credits_impayes
        FROM credits 
        WHERE DATE(date_creation) BETWEEN ? AND ?
    ";
    $stats_credits = fetchOne($sql_credits, [$date_debut, $date_fin]);
    
    // Statistiques des dépenses
    $sql_depenses = "
        SELECT 
            COUNT(*) as total_depenses,
            SUM(montant) as total_depenses_montant
        FROM depenses 
        WHERE DATE(date_depense) BETWEEN ? AND ?
    ";
    $stats_depenses = fetchOne($sql_depenses, [$date_debut, $date_fin]);
    
    // Combiner les statistiques
    $stats = array_merge($stats_ventes, $stats_credits, $stats_depenses);
    
    // Top produits
    $sql_top_produits = "
        SELECT p.nom, SUM(vd.quantite) as total_vendu, SUM(vd.quantite * vd.prix_unitaire) as chiffre_affaires
        FROM ventes_details vd
        JOIN produits p ON vd.produit_id = p.id
        JOIN ventes v ON vd.vente_id = v.id
        WHERE DATE(v.date_vente) BETWEEN ? AND ?
        GROUP BY p.id, p.nom
        ORDER BY total_vendu DESC
        LIMIT 10
    ";
    $top_produits = fetchAll($sql_top_produits, [$date_debut, $date_fin]);
    
    // Dépenses par catégorie
    $sql_depenses_cat = "
        SELECT categorie, SUM(montant) as total_montant, COUNT(*) as nombre
        FROM depenses
        WHERE DATE(date_depense) BETWEEN ? AND ?
        GROUP BY categorie
        ORDER BY total_montant DESC
    ";
    $depenses_par_categorie = fetchAll($sql_depenses_cat, [$date_debut, $date_fin]);
    
    // Ventes par jour
    $sql_ventes_jour = "
        SELECT DATE(date_vente) as date, COUNT(*) as nb_ventes, SUM(total) as chiffre_affaires
        FROM ventes
        WHERE DATE(date_vente) BETWEEN ? AND ?
        GROUP BY DATE(date_vente)
        ORDER BY date
    ";
    $ventes_par_jour = fetchAll($sql_ventes_jour, [$date_debut, $date_fin]);
    
} catch (Exception $e) {
    die('Erreur lors de la récupération des données: ' . $e->getMessage());
}

// Créer le contenu CSV pour Excel
$filename = 'rapport_financier_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Créer le fichier CSV
$output = fopen('php://output', 'w');

// En-tête du rapport
fputcsv($output, ['RAPPORT FINANCIER']);
fputcsv($output, ['Période: ' . date('d/m/Y', strtotime($date_debut)) . ' - ' . date('d/m/Y', strtotime($date_fin))]);
fputcsv($output, ['Généré le: ' . date('d/m/Y H:i')]);
fputcsv($output, []);

// Statistiques générales
fputcsv($output, ['STATISTIQUES GÉNÉRALES']);
fputcsv($output, ['Chiffre d\'Affaires', formatCurrency($stats['chiffre_affaires'] ?? 0)]);
fputcsv($output, ['Nombre de Ventes', $stats['total_ventes'] ?? 0]);
fputcsv($output, ['Total Remises', formatCurrency($stats['total_remises'] ?? 0)]);
fputcsv($output, ['Total Dépenses', formatCurrency($stats['total_depenses_montant'] ?? 0)]);
fputcsv($output, ['Crédits Impayés', formatCurrency($stats['credits_impayes'] ?? 0)]);
fputcsv($output, ['Marge Nette', formatCurrency(($stats['chiffre_affaires'] ?? 0) - ($stats['total_depenses_montant'] ?? 0))]);
fputcsv($output, []);

// Top produits vendus
fputcsv($output, ['TOP 10 PRODUITS VENDUS']);
fputcsv($output, ['Produit', 'Quantité', 'Chiffre d\'Affaires']);

if (!empty($top_produits)) {
    foreach ($top_produits as $produit) {
        fputcsv($output, [
            $produit['nom'],
            $produit['total_vendu'],
            formatCurrency($produit['chiffre_affaires'])
        ]);
    }
} else {
    fputcsv($output, ['Aucune vente enregistrée pour cette période']);
}
fputcsv($output, []);

// Dépenses par catégorie
fputcsv($output, ['DÉPENSES PAR CATÉGORIE']);
fputcsv($output, ['Catégorie', 'Nombre', 'Total']);

if (!empty($depenses_par_categorie)) {
    foreach ($depenses_par_categorie as $depense) {
        fputcsv($output, [
            ucfirst($depense['categorie']),
            $depense['nombre'],
            formatCurrency($depense['total_montant'])
        ]);
    }
} else {
    fputcsv($output, ['Aucune dépense enregistrée pour cette période']);
}
fputcsv($output, []);

// Ventes par jour
fputcsv($output, ['VENTES PAR JOUR']);
fputcsv($output, ['Date', 'Nombre de Ventes', 'Chiffre d\'Affaires']);

if (!empty($ventes_par_jour)) {
    foreach ($ventes_par_jour as $vente) {
        fputcsv($output, [
            date('d/m/Y', strtotime($vente['date'])),
            $vente['nb_ventes'],
            formatCurrency($vente['chiffre_affaires'])
        ]);
    }
} else {
    fputcsv($output, ['Aucune vente enregistrée pour cette période']);
}

fclose($output);
?>
