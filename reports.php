<?php
require_once 'includes/functions.php';

// Vérifier l'authentification
requireLogin();

// Récupérer les données pour les rapports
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

// Statistiques générales
$stats = [];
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
} catch (Exception $e) {
    error_log('Error in reports statistics: ' . $e->getMessage());
}

// Top produits vendus
$top_produits = [];
try {
    $sql = "
        SELECT p.nom, SUM(vd.quantite) as total_vendu, SUM(vd.quantite * vd.prix_unitaire) as chiffre_affaires
        FROM ventes_details vd
        JOIN produits p ON vd.produit_id = p.id
        JOIN ventes v ON vd.vente_id = v.id
        WHERE DATE(v.date_vente) BETWEEN ? AND ?
        GROUP BY p.id, p.nom
        ORDER BY total_vendu DESC
        LIMIT 10
    ";
    $top_produits = fetchAll($sql, [$date_debut, $date_fin]);
} catch (Exception $e) {
    // Gérer l'erreur
}

// Ventes par jour - Données améliorées
$ventes_par_jour = [];
$stats_ventes_jour = [];
try {
    $sql = "
        SELECT 
            DATE(date_vente) as date,
            COUNT(*) as nb_ventes,
            SUM(total) as chiffre_affaires,
            SUM(remise) as total_remises,
            SUM(total_final) as chiffre_affaires_net,
            AVG(total) as moyenne_vente,
            MIN(total) as vente_min,
            MAX(total) as vente_max,
            COUNT(DISTINCT utilisateur_id) as nb_vendeurs
        FROM ventes
        WHERE DATE(date_vente) BETWEEN ? AND ?
        GROUP BY DATE(date_vente)
        ORDER BY date
    ";
    $ventes_par_jour = fetchAll($sql, [$date_debut, $date_fin]);
    
    // Statistiques globales des ventes par jour
    if (!empty($ventes_par_jour)) {
        $stats_ventes_jour = [
            'total_jours' => count($ventes_par_jour),
            'total_ventes' => array_sum(array_column($ventes_par_jour, 'nb_ventes')),
            'total_ca' => array_sum(array_column($ventes_par_jour, 'chiffre_affaires')),
            'total_remises' => array_sum(array_column($ventes_par_jour, 'total_remises')),
            'total_ca_net' => array_sum(array_column($ventes_par_jour, 'chiffre_affaires_net')),
            'moyenne_ventes_jour' => round(array_sum(array_column($ventes_par_jour, 'nb_ventes')) / count($ventes_par_jour), 2),
            'moyenne_ca_jour' => round(array_sum(array_column($ventes_par_jour, 'chiffre_affaires')) / count($ventes_par_jour), 2),
            'meilleur_jour' => max(array_column($ventes_par_jour, 'chiffre_affaires')),
            'meilleur_jour_date' => $ventes_par_jour[array_search(max(array_column($ventes_par_jour, 'chiffre_affaires')), array_column($ventes_par_jour, 'chiffre_affaires'))]['date'],
            'pire_jour' => min(array_column($ventes_par_jour, 'chiffre_affaires')),
            'pire_jour_date' => $ventes_par_jour[array_search(min(array_column($ventes_par_jour, 'chiffre_affaires')), array_column($ventes_par_jour, 'chiffre_affaires'))]['date']
        ];
    }
} catch (Exception $e) {
    error_log('Error in daily sales query: ' . $e->getMessage());
}

// Dépenses par catégorie
$depenses_par_categorie = [];
try {
    $sql = "
        SELECT categorie, SUM(montant) as total_montant, COUNT(*) as nombre
        FROM depenses
        WHERE DATE(date_depense) BETWEEN ? AND ?
        GROUP BY categorie
        ORDER BY total_montant DESC
    ";
    $depenses_par_categorie = fetchAll($sql, [$date_debut, $date_fin]);
} catch (Exception $e) {
    error_log('Error in expenses by category query: ' . $e->getMessage());
}

// Dépenses par jour
$depenses_par_jour = [];
try {
    $sql = "
        SELECT DATE(date_depense) as date, SUM(montant) as total_montant, COUNT(*) as nombre
        FROM depenses
        WHERE DATE(date_depense) BETWEEN ? AND ?
        GROUP BY DATE(date_depense)
        ORDER BY date
    ";
    $depenses_par_jour = fetchAll($sql, [$date_debut, $date_fin]);
} catch (Exception $e) {
    error_log('Error in daily expenses query: ' . $e->getMessage());
}

include 'includes/header.php';
?>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* Dark mode styles for reports page */
[data-theme="dark"] .card {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

[data-theme="dark"] .card-header {
    background-color: var(--bg-secondary);
    border-bottom: 1px solid var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .card-body {
    background-color: var(--card-bg);
    color: var(--text-primary);
}

[data-theme="dark"] .card-title {
    color: var(--text-primary);
}

[data-theme="dark"] .table {
    background-color: var(--card-bg);
    color: var(--text-primary);
    border-color: var(--border-color);
}

[data-theme="dark"] .table th {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
    font-weight: 600;
}

[data-theme="dark"] .table td {
    border-color: var(--border-color);
    color: var(--text-primary);
    background-color: var(--card-bg);
}

[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > td {
    background-color: var(--bg-tertiary);
}

[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(even) > td {
    background-color: var(--card-bg);
}

[data-theme="dark"] .table-hover > tbody > tr:hover > td {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-primary);
}

[data-theme="dark"] .badge {
    color: white !important;
}

[data-theme="dark"] .badge.bg-primary {
    background-color: var(--primary-color) !important;
}

[data-theme="dark"] .badge.bg-success {
    background-color: var(--success-color) !important;
}

[data-theme="dark"] .badge.bg-warning {
    background-color: var(--warning-color) !important;
}

[data-theme="dark"] .badge.bg-danger {
    background-color: var(--danger-color) !important;
}

[data-theme="dark"] .badge.bg-info {
    background-color: var(--info-color) !important;
}

[data-theme="dark"] .text-muted {
    color: var(--text-secondary) !important;
}

/* Styles pour les graphiques améliorés */
.chart-card {
    transition: all 0.3s ease;
}

.chart-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.btn-group .btn.active {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
}

/* Styles pour le tableau des ventes quotidiennes */
#dailySalesTable .badge {
    font-size: 0.75em;
}

#dailySalesTable td {
    vertical-align: middle;
}

#dailySalesTable .text-success {
    font-weight: 600;
}

#dailySalesTable .text-primary {
    font-weight: 600;
}

/* Animation pour les statistiques rapides */
.h6 {
    transition: all 0.3s ease;
}

.h6:hover {
    transform: scale(1.1);
}

/* Styles pour le conteneur du graphique */
.chart-container {
    position: relative;
    height: 300px;
    width: 100%;
}

/* Amélioration de l'affichage des boutons de graphique */
.btn-group .btn {
    transition: all 0.2s ease;
}

.btn-group .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.btn-group .btn.active {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

[data-theme="dark"] .btn-outline-primary {
    color: var(--primary-color);
    border-color: var(--primary-color);
}

[data-theme="dark"] .btn-outline-primary:hover {
    background-color: var(--primary-color);
    color: white;
}

[data-theme="dark"] .btn-outline-secondary {
    color: var(--text-secondary);
    border-color: var(--border-color);
}

[data-theme="dark"] .btn-outline-secondary:hover {
    background-color: var(--bg-tertiary);
    color: var(--text-primary);
}

[data-theme="dark"] .btn-outline-danger {
    color: var(--danger-color);
    border-color: var(--danger-color);
}

[data-theme="dark"] .btn-outline-danger:hover {
    background-color: var(--danger-color);
    color: white;
}

[data-theme="dark"] .btn-outline-warning {
    color: var(--warning-color);
    border-color: var(--warning-color);
}

[data-theme="dark"] .btn-outline-warning:hover {
    background-color: var(--warning-color);
    color: white;
}

[data-theme="dark"] .btn-outline-success {
    color: var(--success-color);
    border-color: var(--success-color);
}

[data-theme="dark"] .btn-outline-success:hover {
    background-color: var(--success-color);
    color: white;
}

[data-theme="dark"] .btn-outline-info {
    color: var(--info-color);
    border-color: var(--info-color);
}

[data-theme="dark"] .btn-outline-info:hover {
    background-color: var(--info-color);
    color: white;
}

[data-theme="dark"] .modal-content {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
}

[data-theme="dark"] .modal-header {
    background-color: var(--bg-secondary);
    border-bottom: 1px solid var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .modal-body {
    background-color: var(--card-bg);
    color: var(--text-primary);
}

[data-theme="dark"] .modal-footer {
    background-color: var(--bg-secondary);
    border-top: 1px solid var(--border-color);
}

[data-theme="dark"] .form-label {
    color: var(--text-primary);
}

[data-theme="dark"] .form-control,
[data-theme="dark"] .form-select {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .form-control:focus,
[data-theme="dark"] .form-select:focus {
    background-color: var(--bg-secondary);
    border-color: var(--primary-color);
    color: var(--text-primary);
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

[data-theme="dark"] .btn-close {
    filter: invert(1);
}

[data-theme="dark"] .text-center.text-muted {
    color: var(--text-secondary) !important;
}

[data-theme="dark"] .text-center.text-muted i {
    color: var(--text-secondary) !important;
}

[data-theme="dark"] .text-center.text-muted p {
    color: var(--text-secondary) !important;
}

/* Fix for statistics cards - More compact and better dark mode */
[data-theme="dark"] .card.bg-primary {
    background: linear-gradient(135deg, var(--primary-color) 0%, #5a6fd8 100%) !important;
    color: white !important;
    border: none !important;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3) !important;
}

[data-theme="dark"] .card.bg-info {
    background: linear-gradient(135deg, var(--info-color) 0%, #138496 100%) !important;
    color: white !important;
    border: none !important;
    box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3) !important;
}

[data-theme="dark"] .card.bg-success {
    background: linear-gradient(135deg, var(--success-color) 0%, #1e7e34 100%) !important;
    color: white !important;
    border: none !important;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3) !important;
}

[data-theme="dark"] .card.bg-warning {
    background: linear-gradient(135deg, var(--warning-color) 0%, #e0a800 100%) !important;
    color: white !important;
    border: none !important;
    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3) !important;
}

[data-theme="dark"] .card.bg-primary .card-title,
[data-theme="dark"] .card.bg-info .card-title,
[data-theme="dark"] .card.bg-success .card-title,
[data-theme="dark"] .card.bg-warning .card-title {
    color: white !important;
    font-size: 0.875rem !important;
    font-weight: 600 !important;
    margin-bottom: 0.5rem !important;
}

[data-theme="dark"] .card.bg-primary h3,
[data-theme="dark"] .card.bg-info h3,
[data-theme="dark"] .card.bg-success h3,
[data-theme="dark"] .card.bg-warning h3 {
    color: white !important;
    font-size: 1.5rem !important;
    font-weight: 700 !important;
    margin-bottom: 0 !important;
}

/* Compact card body for statistics */
[data-theme="dark"] .card.bg-primary .card-body,
[data-theme="dark"] .card.bg-info .card-body,
[data-theme="dark"] .card.bg-success .card-body,
[data-theme="dark"] .card.bg-warning .card-body {
    padding: 1rem !important;
    min-height: auto !important;
}

/* Statistics cards icons */
[data-theme="dark"] .card.bg-primary i,
[data-theme="dark"] .card.bg-info i,
[data-theme="dark"] .card.bg-success i,
[data-theme="dark"] .card.bg-warning i {
    opacity: 0.9 !important;
    font-size: 1.5rem !important;
}

/* Hover effects for statistics cards */
[data-theme="dark"] .card.bg-primary:hover,
[data-theme="dark"] .card.bg-info:hover,
[data-theme="dark"] .card.bg-success:hover,
[data-theme="dark"] .card.bg-warning:hover {
    transform: translateY(-2px) !important;
    transition: all 0.3s ease !important;
}

/* General statistics cards styling */
.stats-card {
    border: none !important;
    border-radius: 12px !important;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
    transition: all 0.3s ease !important;
    overflow: hidden !important;
}

.stats-card:hover {
    transform: translateY(-3px) !important;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
}

.stats-card .card-body {
    padding: 1.25rem !important;
    min-height: auto !important;
}

.stats-card .card-title {
    font-size: 0.875rem !important;
    font-weight: 600 !important;
    margin-bottom: 0.5rem !important;
    opacity: 0.9 !important;
}

.stats-card h3 {
    font-size: 1.5rem !important;
    font-weight: 700 !important;
    margin-bottom: 0 !important;
}

.stats-icon {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 50px !important;
    height: 50px !important;
    border-radius: 50% !important;
    background: rgba(255, 255, 255, 0.2) !important;
    backdrop-filter: blur(10px) !important;
}

.stats-icon i {
    font-size: 1.25rem !important;
    opacity: 0.9 !important;
}

/* Light mode statistics cards */
.stats-card.bg-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
}

.stats-card.bg-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
}

.stats-card.bg-warning {
    background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%) !important;
}

.stats-card.bg-info {
    background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%) !important;
}

/* Fix for table responsive */
[data-theme="dark"] .table-responsive {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
}

/* Fix for search input */
[data-theme="dark"] .form-control[placeholder] {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .form-control[placeholder]::placeholder {
    color: var(--text-secondary);
}

/* Fix for modal title */
[data-theme="dark"] .modal-title {
    color: var(--text-primary);
}

[data-theme="dark"] .modal .form-control::placeholder {
    color: var(--text-secondary);
}

[data-theme="dark"] .modal .form-select option {
    background-color: var(--bg-secondary);
    color: var(--text-primary);
}

[data-theme="dark"] .modal .form-select option:hover {
    background-color: var(--bg-tertiary);
}

/* Fix for small text in modal */
[data-theme="dark"] .modal small.text-muted {
    color: var(--text-secondary) !important;
}

/* Fix for strong text */
[data-theme="dark"] strong {
    color: var(--text-primary);
}

/* Fix for small text */
[data-theme="dark"] small {
    color: var(--text-secondary);
}

/* Fix for form validation */
[data-theme="dark"] .form-control.is-valid {
    border-color: var(--success-color);
}

[data-theme="dark"] .form-control.is-invalid {
    border-color: var(--danger-color);
}

/* Fix for textarea */
[data-theme="dark"] textarea.form-control {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] textarea.form-control:focus {
    background-color: var(--bg-secondary);
    border-color: var(--primary-color);
    color: var(--text-primary);
}

/* Fix for dynamically created content */
[data-theme="dark"] .table-sm {
    background-color: var(--card-bg);
    color: var(--text-primary);
}

[data-theme="dark"] .table-sm th {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .table-sm td {
    border-color: var(--border-color);
    color: var(--text-primary);
    background-color: var(--card-bg);
}

[data-theme="dark"] .table-sm tbody tr:nth-of-type(odd) td {
    background-color: var(--bg-tertiary);
}

[data-theme="dark"] .table-sm tbody tr:nth-of-type(even) td {
    background-color: var(--card-bg);
}

/* Fix for dynamically created content */
[data-theme="dark"] .row {
    color: var(--text-primary);
}

[data-theme="dark"] .row h6 {
    color: var(--text-primary);
}

[data-theme="dark"] .row p {
    color: var(--text-primary);
}

[data-theme="dark"] .row strong {
    color: var(--text-primary);
}

/* Fix for text-center elements */
[data-theme="dark"] .text-center {
    color: var(--text-primary);
}

/* Fix for text-muted elements */
[data-theme="dark"] .text-muted {
    color: var(--text-secondary) !important;
}

/* Fix for position-absolute elements */
[data-theme="dark"] .position-absolute {
    background-color: var(--card-bg) !important;
    border: 1px solid var(--border-color) !important;
    box-shadow: var(--shadow) !important;
}

/* Fix for list-group elements */
[data-theme="dark"] .list-group {
    background-color: var(--card-bg) !important;
    border-color: var(--border-color) !important;
}

[data-theme="dark"] .list-group-item {
    background-color: var(--card-bg) !important;
    border-color: var(--border-color) !important;
    color: var(--text-primary) !important;
}

[data-theme="dark"] .list-group-item:hover {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-primary) !important;
}

/* Fix for dynamically created text-end elements */
[data-theme="dark"] .text-end {
    color: var(--text-primary) !important;
}

/* Fix for dynamically created strong elements */
[data-theme="dark"] strong {
    color: var(--text-primary) !important;
}

/* Fix for dynamically created small elements */
[data-theme="dark"] small {
    color: var(--text-secondary) !important;
}

/* Fix for dynamically created h6 elements */
[data-theme="dark"] h6 {
    color: var(--text-primary) !important;
}

/* Fix for dynamically created h5 elements */
[data-theme="dark"] h5 {
    color: var(--text-primary) !important;
}

/* Fix for dynamically created p elements */
[data-theme="dark"] p {
    color: var(--text-primary) !important;
}

/* Fix for dynamically created text-muted elements */
[data-theme="dark"] .text-muted {
    color: var(--text-secondary) !important;
}

/* Fix for dynamically created text-center elements */
[data-theme="dark"] .text-center {
    color: var(--text-primary) !important;
}

/* Fix for dynamically created text-center.text-muted elements */
[data-theme="dark"] .text-center.text-muted {
    color: var(--text-secondary) !important;
}

/* Fix for dynamically created text-center.text-muted p elements */
[data-theme="dark"] .text-center.text-muted p {
    color: var(--text-secondary) !important;
}

/* Fix for dynamically created text-center.text-muted i elements */
[data-theme="dark"] .text-center.text-muted i {
    color: var(--text-secondary) !important;
}

/* Fix for table header icons */
[data-theme="dark"] .card-header i {
    color: var(--text-primary);
}

/* Styles pour les filtres avancés */
.filter-card {
    border: 2px solid var(--border-color);
    transition: all 0.3s ease;
}

.filter-card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
}

.filter-card .card-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    border-bottom: none;
}

.filter-card .form-label {
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.filter-card .form-select,
.filter-card .form-control {
    border: 2px solid var(--border-color);
    transition: all 0.3s ease;
}

.filter-card .form-select:focus,
.filter-card .form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.filter-card .btn {
    transition: all 0.3s ease;
}

.filter-card .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.15);
}

/* Animation pour les champs de date */
#dateDebutGroup,
#dateFinGroup {
    transition: all 0.3s ease;
}

/* Dark mode pour les filtres */
[data-theme="dark"] .filter-card {
    border-color: var(--border-color);
}

[data-theme="dark"] .filter-card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.3);
}

[data-theme="dark"] .filter-card .form-label {
    color: var(--text-primary);
}

[data-theme="dark"] .filter-card .form-select,
[data-theme="dark"] .filter-card .form-control {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .filter-card .form-select:focus,
[data-theme="dark"] .filter-card .form-control:focus {
    background-color: var(--bg-secondary);
    border-color: var(--primary-color);
    color: var(--text-primary);
}

/* Styles pour les graphiques */
.chart-card {
    border: 2px solid var(--border-color);
    transition: all 0.3s ease;
    overflow: hidden;
}

.chart-card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.chart-card .card-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    border-bottom: none;
}

.chart-card .card-body {
    padding: 1.5rem;
    position: relative;
}

.chart-container {
    position: relative;
    height: 300px;
    width: 100%;
}

/* Animation pour les graphiques */
.chart-card canvas {
    transition: all 0.3s ease;
}

.chart-card:hover canvas {
    transform: scale(1.02);
}

/* Boutons de contrôle des graphiques */
.chart-controls .btn {
    transition: all 0.2s ease;
    border-radius: 20px;
    padding: 0.375rem 0.75rem;
}

.chart-controls .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.15);
}

.chart-controls .btn.active {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
}

/* Dark mode pour les graphiques */
[data-theme="dark"] .chart-card {
    border-color: var(--border-color);
    background-color: var(--card-bg);
}

[data-theme="dark"] .chart-card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.4);
}

[data-theme="dark"] .chart-card .card-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
}

/* Responsive pour les graphiques */
@media (max-width: 768px) {
    .chart-container {
        height: 250px;
    }
    
    .chart-card .card-body {
        padding: 1rem;
    }
}

/* Fix for table body icons */
[data-theme="dark"] .table i {
    color: var(--text-primary);
}

/* Fix for button icons */
[data-theme="dark"] .btn i {
    color: inherit;
}

/* Fix for modal icons */
[data-theme="dark"] .modal i {
    color: var(--text-primary);
}

/* Fix for statistics icons */
[data-theme="dark"] .card.bg-primary i,
[data-theme="dark"] .card.bg-info i,
[data-theme="dark"] .card.bg-success i,
[data-theme="dark"] .card.bg-warning i {
    color: white !important;
}



/* Additional fixes for chart containers */
[data-theme="dark"] .card .card-body {
    background-color: var(--card-bg) !important;
}

[data-theme="dark"] .card .card-header {
    background-color: var(--bg-secondary) !important;
    border-bottom: 1px solid var(--border-color) !important;
}

/* Fix for chart canvas elements */
[data-theme="dark"] canvas {
    filter: none !important;
}

/* Fix for chart container height */
[data-theme="dark"] .card-body {
    min-height: 300px;
}

/* Fix for chart responsiveness */
[data-theme="dark"] .chart-container {
    position: relative;
    height: 300px;
    width: 100%;
}

/* Fix for chart canvas positioning */
[data-theme="dark"] canvas {
    display: block !important;
    max-width: 100% !important;
    height: auto !important;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0"><?= t('Rapports et Statistiques') ?></h1>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary" onclick="exportPDF()" title="<?= t('Exporter en PDF') ?>">
                        <i class="fas fa-file-pdf"></i> <?= t('Export PDF') ?>
                    </button>
                    <button type="button" class="btn btn-outline-success" onclick="exportExcel()" title="<?= t('Exporter en Excel') ?>">
                        <i class="fas fa-file-excel"></i> <?= t('Export Excel') ?>
                    </button>
                    <button type="button" class="btn btn-outline-info" onclick="refreshData()" title="<?= t('Actualiser les données') ?>">
                        <i class="fas fa-sync-alt"></i> <?= t('Actualiser') ?>
                    </button>
                </div>
            </div>

            <!-- Filtres -->
            <!-- Filtres avancés pour les rapports -->
            <div class="card mb-4 filter-card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>
                        <?= t('Filtres de Rapports') ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" id="reportsFilterForm">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold"><?= t('Période') ?></label>
                                <select class="form-select" name="periode" id="periodeSelect" onchange="toggleCustomDates()">
                                    <option value="semaine" <?= $periode == 'semaine' ? 'selected' : '' ?>><?= t('Cette semaine') ?></option>
                                    <option value="mois" <?= $periode == 'mois' ? 'selected' : '' ?>><?= t('Ce mois') ?></option>
                                    <option value="trimestre" <?= $periode == 'trimestre' ? 'selected' : '' ?>><?= t('Ce trimestre') ?></option>
                                    <option value="annee" <?= $periode == 'annee' ? 'selected' : '' ?>><?= t('Cette année') ?></option>
                                    <option value="personnalise" <?= $periode == 'personnalise' ? 'selected' : '' ?>><?= t('Période personnalisée') ?></option>
                                </select>
                            </div>
                            <div class="col-md-3" id="dateDebutGroup" style="display: <?= $periode == 'personnalise' ? 'block' : 'none' ?>;">
                                <label class="form-label fw-bold"><?= t('Date de début') ?></label>
                                <input type="date" class="form-control" name="date_debut" id="dateDebut" value="<?= $date_debut ?>">
                            </div>
                            <div class="col-md-3" id="dateFinGroup" style="display: <?= $periode == 'personnalise' ? 'block' : 'none' ?>;">
                                <label class="form-label fw-bold"><?= t('Date de fin') ?></label>
                                <input type="date" class="form-control" name="date_fin" id="dateFin" value="<?= $date_fin ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold"><?= t('Type de Rapport') ?></label>
                                <select class="form-select" name="type_rapport" id="typeRapport">
                                    <option value="complet" <?= ($_GET['type_rapport'] ?? 'complet') == 'complet' ? 'selected' : '' ?>><?= t('Rapport Complet') ?></option>
                                    <option value="ventes" <?= ($_GET['type_rapport'] ?? '') == 'ventes' ? 'selected' : '' ?>><?= t('Ventes Seulement') ?></option>
                                    <option value="depenses" <?= ($_GET['type_rapport'] ?? '') == 'depenses' ? 'selected' : '' ?>><?= t('Dépenses Seulement') ?></option>
                                    <option value="credits" <?= ($_GET['type_rapport'] ?? '') == 'credits' ? 'selected' : '' ?>><?= t('Crédits Seulement') ?></option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row g-3 mt-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold"><?= t('Tri par') ?></label>
                                <select class="form-select" name="tri" id="triSelect">
                                    <option value="date" <?= ($_GET['tri'] ?? 'date') == 'date' ? 'selected' : '' ?>><?= t('Date') ?></option>
                                    <option value="montant" <?= ($_GET['tri'] ?? '') == 'montant' ? 'selected' : '' ?>><?= t('Montant') ?></option>
                                    <option value="quantite" <?= ($_GET['tri'] ?? '') == 'quantite' ? 'selected' : '' ?>><?= t('Quantité') ?></option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold"><?= t('Ordre') ?></label>
                                <select class="form-select" name="ordre" id="ordreSelect">
                                    <option value="desc" <?= ($_GET['ordre'] ?? 'desc') == 'desc' ? 'selected' : '' ?>><?= t('Décroissant') ?></option>
                                    <option value="asc" <?= ($_GET['ordre'] ?? '') == 'asc' ? 'selected' : '' ?>><?= t('Croissant') ?></option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold"><?= t('Limite') ?></label>
                                <select class="form-select" name="limite" id="limiteSelect">
                                    <option value="10" <?= ($_GET['limite'] ?? '10') == '10' ? 'selected' : '' ?>>10</option>
                                    <option value="25" <?= ($_GET['limite'] ?? '') == '25' ? 'selected' : '' ?>>25</option>
                                    <option value="50" <?= ($_GET['limite'] ?? '') == '50' ? 'selected' : '' ?>>50</option>
                                    <option value="100" <?= ($_GET['limite'] ?? '') == '100' ? 'selected' : '' ?>>100</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary flex-fill">
                                        <i class="fas fa-search me-1"></i> <?= t('Appliquer') ?>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()">
                                        <i class="fas fa-undo me-1"></i> <?= t('Réinitialiser') ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Statistiques générales -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="flex-grow-1">
                                    <h6 class="card-title mb-1"><?= t('Chiffre d\'Affaires') ?></h6>
                                    <h3 class="mb-0"><?= formatCurrency($stats['chiffre_affaires'] ?? 0) ?></h3>
                                </div>
                                <div class="stats-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="flex-grow-1">
                                    <h6 class="card-title mb-1"><?= t('Nombre de Ventes') ?></h6>
                                    <h3 class="mb-0"><?= $stats['total_ventes'] ?? 0 ?></h3>
                                </div>
                                <div class="stats-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="flex-grow-1">
                                    <h6 class="card-title mb-1"><?= t('Total Remises') ?></h6>
                                    <h3 class="mb-0"><?= formatCurrency($stats['total_remises'] ?? 0) ?></h3>
                                </div>
                                <div class="stats-icon">
                                    <i class="fas fa-percentage"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white stats-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="flex-grow-1">
                                    <h6 class="card-title mb-1"><?= t('Marge Nette') ?></h6>
                                    <h3 class="mb-0">
                                        <?php 
                                        $chiffre_affaires = $stats['chiffre_affaires'] ?? 0;
                                        $total_depenses = $stats['total_depenses_montant'] ?? 0;
                                        echo formatCurrency($chiffre_affaires - $total_depenses);
                                        ?>
                                    </h3>
                                </div>
                                <div class="stats-icon">
                                    <i class="fas fa-coins"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphiques et Visualisations -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card chart-card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-line me-2"></i>
                                    <?= t('Évolution des Ventes et Dépenses') ?>
                                </h5>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-primary" onclick="toggleChartType('line')">
                                        <i class="fas fa-chart-line"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" onclick="toggleChartType('bar')">
                                        <i class="fas fa-chart-bar"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary btn-refresh" title="Actualiser">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="salesExpensesChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card chart-card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-pie me-2"></i>
                                    <?= t('Répartition des Dépenses') ?>
                                </h5>
                                <button class="btn btn-sm btn-outline-secondary btn-refresh" title="Actualiser">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="expensesPieChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphiques supplémentaires -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card chart-card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-bar me-2"></i>
                                    <?= t('Top Produits Vendus') ?>
                                </h5>
                                <button class="btn btn-sm btn-outline-secondary btn-refresh" title="Actualiser">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="topProductsChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card chart-card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-area me-2"></i>
                                    <?= t('Ventes par Jour') ?>
                                </h5>
                                <div class="d-flex gap-2">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-primary" onclick="toggleDailyChartType('line')" id="btn-line">
                                            <i class="fas fa-chart-line"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-primary" onclick="toggleDailyChartType('bar')" id="btn-bar">
                                            <i class="fas fa-chart-bar"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-primary" onclick="toggleDailyChartType('area')" id="btn-area">
                                            <i class="fas fa-chart-area"></i>
                                        </button>
                                    </div>
                                    <button class="btn btn-sm btn-outline-secondary btn-refresh" title="Actualiser">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Statistiques rapides -->
                            <?php if (!empty($stats_ventes_jour)): ?>
                            <div class="row mb-3">
                                <div class="col-6 col-md-3">
                                    <div class="text-center">
                                        <div class="h6 text-primary mb-0"><?= $stats_ventes_jour['total_ventes'] ?></div>
                                        <small class="text-muted"><?= t('Ventes') ?></small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-center">
                                        <div class="h6 text-success mb-0"><?= formatCurrency($stats_ventes_jour['total_ca']) ?></div>
                                        <small class="text-muted"><?= t('CA Total') ?></small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-center">
                                        <div class="h6 text-info mb-0"><?= $stats_ventes_jour['moyenne_ventes_jour'] ?></div>
                                        <small class="text-muted"><?= t('Moy/jour') ?></small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-center">
                                        <div class="h6 text-warning mb-0"><?= formatCurrency($stats_ventes_jour['moyenne_ca_jour']) ?></div>
                                        <small class="text-muted"><?= t('CA Moy/jour') ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="chart-container">
                                <canvas id="dailySalesChart"></canvas>
                            </div>
                            
                            <!-- Informations supplémentaires -->
                            <?php if (!empty($stats_ventes_jour)): ?>
                            <div class="mt-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-success">
                                            <i class="fas fa-arrow-up"></i> <?= t('Meilleur jour') ?>: 
                                            <?= date('d/m/Y', strtotime($stats_ventes_jour['meilleur_jour_date'])) ?> 
                                            (<?= formatCurrency($stats_ventes_jour['meilleur_jour']) ?>)
                                        </small>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-danger">
                                            <i class="fas fa-arrow-down"></i> <?= t('Plus faible') ?>: 
                                            <?= date('d/m/Y', strtotime($stats_ventes_jour['pire_jour_date'])) ?> 
                                            (<?= formatCurrency($stats_ventes_jour['pire_jour']) ?>)
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rapports détaillés -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?= t('Top 10 Produits Vendus') ?></h5>
                                <button class="btn btn-sm btn-outline-primary btn-refresh" title="Actualiser">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th><?= t('Produit') ?></th>
                                            <th><?= t('Quantité') ?></th>
                                            <th><?= t('CA') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($top_produits)): ?>
                                            <?php foreach ($top_produits as $produit): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($produit['nom']) ?></td>
                                                <td><?= $produit['total_vendu'] ?></td>
                                                <td><?= formatCurrency($produit['chiffre_affaires']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">
                                                    <i class="fas fa-info-circle"></i>
                                                    <p><?= t('Aucune vente enregistrée pour cette période') ?></p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?= t('Dépenses par Catégorie') ?></h5>
                                <button class="btn btn-sm btn-outline-primary btn-refresh" title="Actualiser">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th><?= t('Catégorie') ?></th>
                                            <th><?= t('Nombre') ?></th>
                                            <th><?= t('Total') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($depenses_par_categorie)): ?>
                                            <?php foreach ($depenses_par_categorie as $depense): ?>
                                            <tr>
                                                <td><?= htmlspecialchars(ucfirst($depense['categorie'])) ?></td>
                                                <td><?= $depense['nombre'] ?></td>
                                                <td><?= formatCurrency($depense['total_montant']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">
                                                    <i class="fas fa-info-circle"></i>
                                                    <p><?= t('Aucune dépense enregistrée pour cette période') ?></p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>



            <!-- Résumé financier détaillé -->
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?= t('Résumé Financier Détaillé') ?></h5>
                                <button class="btn btn-sm btn-outline-primary btn-refresh" title="Actualiser">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong><?= t('Chiffre d\'Affaires:') ?></strong></td>
                                            <td class="text-end"><?= formatCurrency($stats['chiffre_affaires'] ?? 0) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong><?= t('Total Remises:') ?></strong></td>
                                            <td class="text-end text-warning">-<?= formatCurrency($stats['total_remises'] ?? 0) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong><?= t('Total Dépenses:') ?></strong></td>
                                            <td class="text-end text-danger">-<?= formatCurrency($stats['total_depenses_montant'] ?? 0) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong><?= t('Crédits Impayés:') ?></strong></td>
                                            <td class="text-end text-warning"><?= formatCurrency($stats['credits_impayes'] ?? 0) ?></td>
                                        </tr>
                                        <tr class="table-primary">
                                            <td><strong><?= t('Marge Nette:') ?></strong></td>
                                            <td class="text-end"><strong><?= formatCurrency(($stats['chiffre_affaires'] ?? 0) - ($stats['total_depenses_montant'] ?? 0)) ?></strong></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong><?= t('Nombre de Ventes:') ?></strong></td>
                                            <td class="text-end"><?= $stats['total_ventes'] ?? 0 ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong><?= t('Nombre de Crédits:') ?></strong></td>
                                            <td class="text-end"><?= $stats['total_credits'] ?? 0 ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong><?= t('Nombre de Dépenses:') ?></strong></td>
                                            <td class="text-end"><?= $stats['total_depenses'] ?? 0 ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong><?= t('Période:') ?></strong></td>
                                            <td class="text-end"><?= date('d/m/Y', strtotime($date_debut)) ?> - <?= date('d/m/Y', strtotime($date_fin)) ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Fonctions pour les filtres avancés
function toggleCustomDates() {
    const periodeSelect = document.getElementById('periodeSelect');
    const dateDebutGroup = document.getElementById('dateDebutGroup');
    const dateFinGroup = document.getElementById('dateFinGroup');
    
    if (periodeSelect.value === 'personnalise') {
        dateDebutGroup.style.display = 'block';
        dateFinGroup.style.display = 'block';
    } else {
        dateDebutGroup.style.display = 'none';
        dateFinGroup.style.display = 'none';
        
        // Auto-submit pour les périodes prédéfinies
        document.getElementById('reportsFilterForm').submit();
    }
}

function resetFilters() {
    // Réinitialiser tous les filtres aux valeurs par défaut
    document.getElementById('periodeSelect').value = 'mois';
    document.getElementById('typeRapport').value = 'complet';
    document.getElementById('triSelect').value = 'date';
    document.getElementById('ordreSelect').value = 'desc';
    document.getElementById('limiteSelect').value = '10';
    
    // Masquer les champs de date personnalisée
    document.getElementById('dateDebutGroup').style.display = 'none';
    document.getElementById('dateFinGroup').style.display = 'none';
    
    // Soumettre le formulaire
    document.getElementById('reportsFilterForm').submit();
}

// Validation des dates
document.getElementById('dateDebut').addEventListener('change', function() {
    const dateDebut = this.value;
    const dateFin = document.getElementById('dateFin').value;
    
    if (dateFin && dateDebut > dateFin) {
        alert('<?= t("La date de début ne peut pas être postérieure à la date de fin") ?>');
        this.value = dateFin;
    }
});

document.getElementById('dateFin').addEventListener('change', function() {
    const dateFin = this.value;
    const dateDebut = document.getElementById('dateDebut').value;
    
    if (dateDebut && dateFin < dateDebut) {
        alert('<?= t("La date de fin ne peut pas être antérieure à la date de début") ?>');
        this.value = dateDebut;
    }
});

// Auto-submit pour certains changements
document.getElementById('typeRapport').addEventListener('change', function() {
    document.getElementById('reportsFilterForm').submit();
});

document.getElementById('triSelect').addEventListener('change', function() {
    document.getElementById('reportsFilterForm').submit();
});

document.getElementById('ordreSelect').addEventListener('change', function() {
    document.getElementById('reportsFilterForm').submit();
});

document.getElementById('limiteSelect').addEventListener('change', function() {
    document.getElementById('reportsFilterForm').submit();
});

// Variables globales pour les graphiques
let salesExpensesChart;
let expensesPieChart;
let topProductsChart;
let dailySalesChart;
let currentChartType = 'line';

// Initialisation des graphiques
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    
    // Initialiser le bouton actif pour le graphique des ventes quotidiennes
    if (document.getElementById('btn-line')) {
        document.getElementById('btn-line').classList.add('active');
    }
});

// Initialiser tous les graphiques
function initializeCharts() {
    createSalesExpensesChart();
    createExpensesPieChart();
    createTopProductsChart();
    createDailySalesChart();
}

// Graphique des ventes et dépenses
function createSalesExpensesChart() {
    const ctx = document.getElementById('salesExpensesChart').getContext('2d');
    
    // Données des ventes par jour
    const salesData = <?= json_encode($ventes_par_jour) ?>;
    const expensesData = <?= json_encode($depenses_par_jour) ?>;
    
    const labels = salesData.map(item => item.date);
    const salesValues = salesData.map(item => parseFloat(item.total_ventes));
    const expensesValues = expensesData.map(item => parseFloat(item.total_depenses));
    
    salesExpensesChart = new Chart(ctx, {
        type: currentChartType,
        data: {
            labels: labels,
            datasets: [{
                label: '<?= t("Ventes") ?>',
                data: salesValues,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1,
                fill: false
            }, {
                label: '<?= t("Dépenses") ?>',
                data: expensesValues,
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                tension: 0.1,
                fill: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: '<?= t("Évolution des Ventes et Dépenses") ?>'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return formatCurrency(value);
                        }
                    }
                }
            }
        }
    });
}

// Graphique circulaire des dépenses
function createExpensesPieChart() {
    const ctx = document.getElementById('expensesPieChart').getContext('2d');
    
    // Données des dépenses par catégorie
    const expensesData = <?= json_encode($depenses_par_categorie) ?>;
    
    const labels = expensesData.map(item => item.categorie);
    const values = expensesData.map(item => parseFloat(item.total_montant));
    const colors = generateColors(values.length);
    
    expensesPieChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                title: {
                    display: true,
                    text: '<?= t("Répartition des Dépenses") ?>'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return label + ': ' + formatCurrency(value) + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
}

// Graphique des top produits
function createTopProductsChart() {
    const ctx = document.getElementById('topProductsChart').getContext('2d');
    
    // Données des top produits
    const productsData = <?= json_encode($top_produits) ?>;
    
    const labels = productsData.map(item => item.nom);
    const values = productsData.map(item => parseInt(item.total_vendu));
    
    topProductsChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: '<?= t("Quantité Vendue") ?>',
                data: values,
                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: '<?= t("Top Produits Vendus") ?>'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Variables globales pour les graphiques
let currentDailyChartType = 'line';

// Graphique des ventes quotidiennes
function createDailySalesChart() {
    const ctx = document.getElementById('dailySalesChart').getContext('2d');
    
    // Données des ventes par jour
    const salesData = <?= json_encode($ventes_par_jour) ?>;
    
    if (!salesData || salesData.length === 0) {
        // Afficher un message si aucune donnée
        ctx.font = '16px Arial';
        ctx.fillStyle = '#666';
        ctx.textAlign = 'center';
        ctx.fillText('Aucune donnée disponible', ctx.canvas.width / 2, ctx.canvas.height / 2);
        return;
    }
    
    const labels = salesData.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
    });
    const caValues = salesData.map(item => parseFloat(item.chiffre_affaires));
    const nbVentesValues = salesData.map(item => parseInt(item.nb_ventes));
    
    // Configuration des datasets selon le type de graphique
    let datasets = [];
    
    if (currentDailyChartType === 'line' || currentDailyChartType === 'area') {
        datasets = [
            {
                label: '<?= t("Chiffre d\'affaires") ?>',
                data: caValues,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: currentDailyChartType === 'area' ? 'rgba(75, 192, 192, 0.3)' : 'rgba(75, 192, 192, 0.1)',
                tension: 0.4,
                fill: currentDailyChartType === 'area',
                yAxisID: 'y'
            },
            {
                label: '<?= t("Nombre de ventes") ?>',
                data: nbVentesValues,
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: currentDailyChartType === 'area' ? 'rgba(255, 99, 132, 0.3)' : 'rgba(255, 99, 132, 0.1)',
                tension: 0.4,
                fill: currentDailyChartType === 'area',
                yAxisID: 'y1'
            }
        ];
    } else {
        // Graphique en barres
        datasets = [
            {
                label: '<?= t("Chiffre d\'affaires") ?>',
                data: caValues,
                backgroundColor: 'rgba(75, 192, 192, 0.8)',
                borderColor: 'rgb(75, 192, 192)',
                borderWidth: 1,
                yAxisID: 'y'
            },
            {
                label: '<?= t("Nombre de ventes") ?>',
                data: nbVentesValues,
                backgroundColor: 'rgba(255, 99, 132, 0.8)',
                borderColor: 'rgb(255, 99, 132)',
                borderWidth: 1,
                yAxisID: 'y1'
            }
        ];
    }
    
    dailySalesChart = new Chart(ctx, {
        type: currentDailyChartType === 'area' ? 'line' : currentDailyChartType,
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: '<?= t("Ventes par Jour") ?>'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.dataset.label || '';
                            const value = context.parsed.y;
                            if (context.dataset.yAxisID === 'y') {
                                return label + ': ' + formatCurrency(value);
                            } else {
                                return label + ': ' + value + ' ventes';
                            }
                        }
                    }
                }
            },
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: '<?= t("Date") ?>'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: '<?= t("Chiffre d\'affaires (DH)") ?>'
                    },
                    ticks: {
                        callback: function(value) {
                            return formatCurrency(value);
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: '<?= t("Nombre de ventes") ?>'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            }
        }
    });
}

// Basculer le type de graphique
function toggleChartType(type) {
    currentChartType = type;
    
    if (salesExpensesChart) {
        salesExpensesChart.destroy();
        createSalesExpensesChart();
    }
}

// Basculer le type de graphique des ventes quotidiennes
function toggleDailyChartType(type) {
    currentDailyChartType = type;
    
    // Mettre à jour les boutons
    document.querySelectorAll('.btn-group .btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.getElementById('btn-' + type).classList.add('active');
    
    if (dailySalesChart) {
        dailySalesChart.destroy();
        createDailySalesChart();
    }
}



// Générer des couleurs pour les graphiques
function generateColors(count) {
    const colors = [
        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
        '#FF9F40', '#FF6384', '#C9CBCF', '#4BC0C0', '#FF6384'
    ];
    
    const result = [];
    for (let i = 0; i < count; i++) {
        result.push(colors[i % colors.length]);
    }
    return result;
}

// Formater la monnaie pour les graphiques
function formatCurrency(value) {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'MAD',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(value);
}

// Actualiser les graphiques
function refreshCharts() {
    if (salesExpensesChart) salesExpensesChart.destroy();
    if (expensesPieChart) expensesPieChart.destroy();
    if (topProductsChart) topProductsChart.destroy();
    if (dailySalesChart) dailySalesChart.destroy();
    
    initializeCharts();
}

// Fonctions d'export
function exportPDF() {
    // Créer une URL avec les paramètres actuels
    const currentUrl = new URL(window.location);
    const exportUrl = 'export_pdf.php' + currentUrl.search;
    
    // Créer un lien temporaire et cliquer dessus
    const link = document.createElement('a');
    link.href = exportUrl;
    link.target = '_blank';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Afficher une notification
    showNotification('<?= t("Export PDF en cours...") ?>', 'info');
}

function exportExcel() {
    // Créer une URL avec les paramètres actuels
    const currentUrl = new URL(window.location);
    const exportUrl = 'export_excel.php' + currentUrl.search;
    
    // Créer un lien temporaire et cliquer dessus
    const link = document.createElement('a');
    link.href = exportUrl;
    link.target = '_blank';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Afficher une notification
    showNotification('<?= t("Export Excel en cours...") ?>', 'info');
}

function refreshData() {
    // Recharger la page pour actualiser les données
    window.location.reload();
}

// Fonction pour afficher les notifications
function showNotification(message, type = 'info') {
    // Créer une notification Bootstrap
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Auto-supprimer après 5 secondes
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}
</script>

<?php include 'includes/footer.php'; ?>
