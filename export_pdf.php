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
    
} catch (Exception $e) {
    die('Erreur lors de la récupération des données: ' . $e->getMessage());
}

// Créer le contenu HTML pour le PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Rapport Financier</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .stats-grid { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .stat-card { border: 1px solid #ddd; padding: 15px; text-align: center; flex: 1; margin: 0 10px; }
        .stat-value { font-size: 24px; font-weight: bold; color: #007bff; }
        .stat-label { font-size: 14px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .section { margin-bottom: 30px; }
        .section-title { font-size: 18px; font-weight: bold; margin-bottom: 15px; border-bottom: 1px solid #ddd; padding-bottom: 5px; }
        .summary { background-color: #f8f9fa; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rapport Financier</h1>
        <p>Période: ' . date('d/m/Y', strtotime($date_debut)) . ' - ' . date('d/m/Y', strtotime($date_fin)) . '</p>
        <p>Généré le: ' . date('d/m/Y H:i') . '</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value">' . formatCurrency($stats['chiffre_affaires'] ?? 0) . '</div>
            <div class="stat-label">Chiffre d\'Affaires</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">' . ($stats['total_ventes'] ?? 0) . '</div>
            <div class="stat-label">Nombre de Ventes</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">' . formatCurrency($stats['total_depenses_montant'] ?? 0) . '</div>
            <div class="stat-label">Total Dépenses</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">' . formatCurrency(($stats['chiffre_affaires'] ?? 0) - ($stats['total_depenses_montant'] ?? 0)) . '</div>
            <div class="stat-label">Marge Nette</div>
        </div>
    </div>
    
    <div class="section">
        <div class="section-title">Résumé Financier</div>
        <div class="summary">
            <table>
                <tr>
                    <td><strong>Chiffre d\'Affaires:</strong></td>
                    <td>' . formatCurrency($stats['chiffre_affaires'] ?? 0) . '</td>
                </tr>
                <tr>
                    <td><strong>Total Remises:</strong></td>
                    <td>' . formatCurrency($stats['total_remises'] ?? 0) . '</td>
                </tr>
                <tr>
                    <td><strong>Total Dépenses:</strong></td>
                    <td>' . formatCurrency($stats['total_depenses_montant'] ?? 0) . '</td>
                </tr>
                <tr>
                    <td><strong>Crédits Impayés:</strong></td>
                    <td>' . formatCurrency($stats['credits_impayes'] ?? 0) . '</td>
                </tr>
                <tr>
                    <td><strong>Marge Nette:</strong></td>
                    <td><strong>' . formatCurrency(($stats['chiffre_affaires'] ?? 0) - ($stats['total_depenses_montant'] ?? 0)) . '</strong></td>
                </tr>
            </table>
        </div>
    </div>
    
    <div class="section">
        <div class="section-title">Top 10 Produits Vendus</div>
        <table>
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Chiffre d\'Affaires</th>
                </tr>
            </thead>
            <tbody>';

if (!empty($top_produits)) {
    foreach ($top_produits as $produit) {
        $html .= '
                <tr>
                    <td>' . htmlspecialchars($produit['nom']) . '</td>
                    <td>' . $produit['total_vendu'] . '</td>
                    <td>' . formatCurrency($produit['chiffre_affaires']) . '</td>
                </tr>';
    }
} else {
    $html .= '
                <tr>
                    <td colspan="3" style="text-align: center;">Aucune vente enregistrée pour cette période</td>
                </tr>';
}

$html .= '
            </tbody>
        </table>
    </div>
    
    <div class="section">
        <div class="section-title">Dépenses par Catégorie</div>
        <table>
            <thead>
                <tr>
                    <th>Catégorie</th>
                    <th>Nombre</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>';

if (!empty($depenses_par_categorie)) {
    foreach ($depenses_par_categorie as $depense) {
        $html .= '
                <tr>
                    <td>' . htmlspecialchars(ucfirst($depense['categorie'])) . '</td>
                    <td>' . $depense['nombre'] . '</td>
                    <td>' . formatCurrency($depense['total_montant']) . '</td>
                </tr>';
    }
} else {
    $html .= '
                <tr>
                    <td colspan="3" style="text-align: center;">Aucune dépense enregistrée pour cette période</td>
                </tr>';
}

$html .= '
            </tbody>
        </table>
    </div>
</body>
</html>';

// Configuration pour le PDF
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="rapport_financier_' . date('Y-m-d') . '.html"');

// Afficher le HTML qui peut être converti en PDF par le navigateur
echo $html;
?>
