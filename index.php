<?php
require_once 'includes/functions.php';

$pageTitle = 'Tableau de bord';

// Récupération des statistiques
$todaySales = getTodaySales();
$lowStockProducts = getLowStockProducts(5);
$totalCredits = getTotalCredits();

// Calcul des statistiques supplémentaires
$sql = "SELECT COUNT(*) as total FROM produits WHERE stock <= seuil_alerte";
$lowStockCount = fetchOne($sql)['total'];

$sql = "SELECT COUNT(*) as total FROM produits";
$totalProducts = fetchOne($sql)['total'];

$sql = "SELECT COALESCE(SUM(total_final), 0) as total FROM ventes WHERE MONTH(date_vente) = MONTH(CURDATE()) AND YEAR(date_vente) = YEAR(CURDATE())";
$monthlySales = fetchOne($sql)['total'];

$sql = "SELECT COALESCE(SUM(montant), 0) as total FROM depenses WHERE MONTH(date_depense) = MONTH(CURDATE()) AND YEAR(date_depense) = YEAR(CURDATE())";
$monthlyExpenses = fetchOne($sql)['total'];

$monthlyProfit = $monthlySales - $monthlyExpenses;

include 'includes/header.php';
?>

<style>
/* Styles spécifiques pour le dashboard en mode sombre */
[data-theme="dark"] .stats-card {
    background: linear-gradient(135deg, var(--card-bg) 0%, var(--bg-secondary) 100%);
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

[data-theme="dark"] .stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
}

[data-theme="dark"] .stats-icon {
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.3);
}

[data-theme="dark"] .card {
    background: linear-gradient(135deg, var(--card-bg) 0%, var(--bg-secondary) 100%);
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

[data-theme="dark"] .card-header {
    background: var(--bg-secondary);
    border-bottom: 1px solid var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .card-body {
    background: var(--card-bg);
    color: var(--text-primary);
}

[data-theme="dark"] .list-group-item {
    background: var(--card-bg);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .list-group-item:hover {
    background: var(--bg-tertiary);
}

[data-theme="dark"] .table {
    background: var(--card-bg);
    color: var(--text-primary);
}

[data-theme="dark"] .table th {
    background: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .table td {
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .table-hover > tbody > tr:hover > td {
    background: var(--bg-tertiary);
}

[data-theme="dark"] .badge {
    color: white;
}

[data-theme="dark"] .text-muted {
    color: var(--text-secondary) !important;
}

[data-theme="dark"] .btn-outline-primary {
    color: var(--primary-color);
    border-color: var(--primary-color);
}

[data-theme="dark"] .btn-outline-primary:hover {
    background: var(--primary-color);
    color: white;
}

[data-theme="dark"] .btn-outline-warning {
    color: var(--warning-color);
    border-color: var(--warning-color);
}

[data-theme="dark"] .btn-outline-warning:hover {
    background: var(--warning-color);
    color: white;
}

[data-theme="dark"] .btn-sm {
    font-size: 0.875rem;
    padding: 0.25rem 0.5rem;
}

/* Amélioration des icônes et des statistiques */
.stats-card {
    transition: all 0.3s ease;
    border-radius: 0.75rem;
    overflow: hidden;
}

.stats-icon {
    transition: all 0.3s ease;
}

.stats-card:hover .stats-icon {
    transform: scale(1.1);
}

/* Amélioration des cartes */
.card {
    transition: all 0.3s ease;
    border-radius: 0.75rem;
    overflow: hidden;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

[data-theme="dark"] .card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
}

/* Amélioration des tableaux */
.table-responsive {
    border-radius: 0.5rem;
    overflow: hidden;
}

/* Amélioration des badges */
.badge {
    font-weight: 500;
    padding: 0.375rem 0.75rem;
}

/* Amélioration des boutons */
.btn {
    border-radius: 0.5rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-1px);
}

/* Amélioration des listes */
.list-group-item {
    border-radius: 0.5rem;
    margin-bottom: 0.25rem;
    transition: all 0.3s ease;
}

/* Amélioration des graphiques */
[data-theme="dark"] canvas {
    filter: invert(0.9) hue-rotate(180deg);
}

/* Amélioration des icônes dans les cartes */
.card-header i {
    color: var(--primary-color);
}

[data-theme="dark"] .card-header i {
    color: var(--primary-color);
}

/* Amélioration des textes */
h4, h5, h6 {
    color: var(--text-primary);
}

[data-theme="dark"] h4, [data-theme="dark"] h5, [data-theme="dark"] h6 {
    color: var(--text-primary);
}

/* Amélioration des liens */
a {
    color: var(--primary-color);
    text-decoration: none;
    transition: all 0.3s ease;
}

[data-theme="dark"] a {
    color: var(--primary-color);
}

a:hover {
    color: var(--primary-color);
    opacity: 0.8;
}

/* Amélioration des alertes et messages */
.alert {
    border-radius: 0.5rem;
    border: none;
}

/* Amélioration des tooltips */
[data-theme="dark"] .tooltip-inner {
    background: var(--card-bg);
    color: var(--text-primary);
    border: 1px solid var(--border-color);
}

/* Amélioration des popovers */
[data-theme="dark"] .popover {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
}

[data-theme="dark"] .popover-header {
    background: var(--bg-secondary);
    border-bottom: 1px solid var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .popover-body {
    color: var(--text-primary);
}

/* Styles spécifiques pour les statistiques */
.stats-card {
    background: linear-gradient(135deg, var(--card-bg) 0%, var(--bg-secondary) 100%);
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

[data-theme="dark"] .stats-card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
}

/* Styles pour les graphiques en mode sombre */
[data-theme="dark"] .chart-container {
    background: var(--card-bg);
    border-radius: 0.5rem;
    padding: 1rem;
}

/* Styles pour les tableaux en mode sombre */
[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > td {
    background-color: var(--bg-tertiary);
}

[data-theme="dark"] .table-hover > tbody > tr:hover > td {
    background-color: var(--bg-tertiary);
}

/* Styles pour les badges en mode sombre */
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

/* Styles pour les boutons en mode sombre */
[data-theme="dark"] .btn-outline-primary {
    color: var(--primary-color);
    border-color: var(--primary-color);
}

[data-theme="dark"] .btn-outline-primary:hover {
    background-color: var(--primary-color);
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

/* Styles pour les textes en mode sombre */
[data-theme="dark"] .text-muted {
    color: var(--text-secondary) !important;
}

[data-theme="dark"] .text-primary {
    color: var(--primary-color) !important;
}

[data-theme="dark"] .text-success {
    color: var(--success-color) !important;
}

[data-theme="dark"] .text-warning {
    color: var(--warning-color) !important;
}

[data-theme="dark"] .text-danger {
    color: var(--danger-color) !important;
}

[data-theme="dark"] .text-info {
    color: var(--info-color) !important;
}

/* Styles spécifiques pour les tableaux en mode sombre */
[data-theme="dark"] .table {
    background: var(--card-bg);
    color: var(--text-primary);
    border-color: var(--border-color);
}

[data-theme="dark"] .table th {
    background: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
    font-weight: 600;
}

[data-theme="dark"] .table td {
    border-color: var(--border-color);
    color: var(--text-primary);
    background: var(--card-bg);
}

[data-theme="dark"] .table-hover > tbody > tr:hover > td {
    background: var(--bg-tertiary) !important;
    color: var(--text-primary);
}

[data-theme="dark"] .table-hover > tbody > tr:hover > th {
    background: var(--bg-tertiary) !important;
    color: var(--text-primary);
}

/* Styles pour les badges dans les tableaux */
[data-theme="dark"] .badge.bg-info {
    background-color: var(--info-color) !important;
    color: white !important;
}

[data-theme="dark"] .badge.bg-success {
    background-color: var(--success-color) !important;
    color: white !important;
}

[data-theme="dark"] .badge.bg-warning {
    background-color: var(--warning-color) !important;
    color: white !important;
}

[data-theme="dark"] .badge.bg-danger {
    background-color: var(--danger-color) !important;
    color: white !important;
}

[data-theme="dark"] .badge.bg-primary {
    background-color: var(--primary-color) !important;
    color: white !important;
}

/* Styles pour les tableaux responsive */
[data-theme="dark"] .table-responsive {
    background: var(--card-bg);
    border-radius: 0.5rem;
    overflow: hidden;
}

/* Styles pour les en-têtes de tableaux */
[data-theme="dark"] .table thead th {
    background: var(--bg-secondary);
    border-bottom: 2px solid var(--border-color);
    color: var(--text-primary);
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.875rem;
    letter-spacing: 0.5px;
}

/* Styles pour les cellules de tableaux */
[data-theme="dark"] .table tbody td {
    border-color: var(--border-color);
    color: var(--text-primary);
    background: var(--card-bg);
    padding: 0.75rem 0.5rem;
    vertical-align: middle;
}

/* Styles pour les lignes alternées */
[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > td {
    background-color: var(--bg-tertiary);
}

[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(even) > td {
    background-color: var(--card-bg);
}

/* Styles pour les survols de tableaux */
[data-theme="dark"] .table-hover > tbody > tr:hover {
    background-color: var(--bg-tertiary);
    transition: all 0.3s ease;
}

[data-theme="dark"] .table-hover > tbody > tr:hover > td {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-primary);
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Styles pour les liens dans les tableaux */
[data-theme="dark"] .table a {
    color: var(--primary-color);
    text-decoration: none;
    transition: all 0.3s ease;
}

[data-theme="dark"] .table a:hover {
    color: var(--primary-color);
    opacity: 0.8;
    text-decoration: underline;
}

/* Styles pour les boutons dans les tableaux */
[data-theme="dark"] .table .btn {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
}

[data-theme="dark"] .table .btn:hover {
    background: var(--primary-color);
    opacity: 0.9;
    transform: translateY(-1px);
}

/* Styles pour les icônes dans les tableaux */
[data-theme="dark"] .table i {
    color: var(--text-primary);
}

[data-theme="dark"] .table .badge i {
    color: white;
}

/* Styles pour les messages vides */
[data-theme="dark"] .text-center.text-muted {
    color: var(--text-secondary) !important;
}

[data-theme="dark"] .text-center.text-muted i {
    color: var(--text-secondary);
}

[data-theme="dark"] .text-center.text-muted p {
    color: var(--text-secondary);
}

/* Styles pour les cartes contenant les tableaux */
[data-theme="dark"] .card .card-body {
    background: var(--card-bg);
    color: var(--text-primary);
}

[data-theme="dark"] .card .card-header {
    background: var(--bg-secondary);
    border-bottom: 1px solid var(--border-color);
    color: var(--text-primary);
}

/* Styles pour les boutons d'action */
[data-theme="dark"] .btn-outline-primary {
    color: var(--primary-color);
    border-color: var(--primary-color);
    background: transparent;
}

[data-theme="dark"] .btn-outline-primary:hover {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}

[data-theme="dark"] .btn-outline-warning {
    color: var(--warning-color);
    border-color: var(--warning-color);
    background: transparent;
}

[data-theme="dark"] .btn-outline-warning:hover {
    background: var(--warning-color);
    color: white;
    border-color: var(--warning-color);
}

/* Styles supplémentaires pour les tableaux */
[data-theme="dark"] .table {
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 0.5rem;
    overflow: hidden;
}

[data-theme="dark"] .table thead {
    background: var(--bg-secondary);
}

[data-theme="dark"] .table thead th {
    border: none;
    padding: 1rem 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.875rem;
    letter-spacing: 0.5px;
    color: var(--text-primary);
    background: var(--bg-secondary);
}

[data-theme="dark"] .table tbody tr {
    transition: all 0.3s ease;
    border-bottom: 1px solid var(--border-color);
}

[data-theme="dark"] .table tbody tr:last-child {
    border-bottom: none;
}

[data-theme="dark"] .table tbody td {
    padding: 1rem 0.75rem;
    border: none;
    border-bottom: 1px solid var(--border-color);
    color: var(--text-primary);
    background: var(--card-bg);
    transition: all 0.3s ease;
}

[data-theme="dark"] .table tbody tr:hover {
    background: var(--bg-tertiary);
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

[data-theme="dark"] .table tbody tr:hover td {
    background: var(--bg-tertiary);
    color: var(--text-primary);
}

/* Styles pour les badges dans les tableaux */
[data-theme="dark"] .table .badge {
    font-weight: 500;
    padding: 0.5rem 0.75rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

[data-theme="dark"] .table .badge.bg-info {
    background: linear-gradient(135deg, var(--info-color) 0%, #0dcaf0 100%) !important;
    color: white !important;
    box-shadow: 0 2px 4px rgba(13, 202, 240, 0.3);
}

[data-theme="dark"] .table .badge.bg-success {
    background: linear-gradient(135deg, var(--success-color) 0%, #20c997 100%) !important;
    color: white !important;
    box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
}

[data-theme="dark"] .table .badge.bg-warning {
    background: linear-gradient(135deg, var(--warning-color) 0%, #fd7e14 100%) !important;
    color: white !important;
    box-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
}

[data-theme="dark"] .table .badge.bg-danger {
    background: linear-gradient(135deg, var(--danger-color) 0%, #e83e8c 100%) !important;
    color: white !important;
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
}

[data-theme="dark"] .table .badge.bg-primary {
    background: linear-gradient(135deg, var(--primary-color) 0%, #764ba2 100%) !important;
    color: white !important;
    box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
}

/* Styles pour les messages vides améliorés */
[data-theme="dark"] .text-center.text-muted {
    color: var(--text-secondary) !important;
    padding: 3rem 1rem;
}

[data-theme="dark"] .text-center.text-muted i {
    color: var(--text-secondary);
    opacity: 0.5;
    margin-bottom: 1rem;
}

[data-theme="dark"] .text-center.text-muted p {
    color: var(--text-secondary);
    font-size: 1.1rem;
    margin: 0;
}

/* Styles pour les cartes contenant les tableaux */
[data-theme="dark"] .card {
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
}

[data-theme="dark"] .card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
    transform: translateY(-2px);
}

[data-theme="dark"] .card .card-header {
    background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%);
    border-bottom: 1px solid var(--border-color);
    color: var(--text-primary);
    padding: 1.25rem 1.5rem;
}

[data-theme="dark"] .card .card-header h5 {
    margin: 0;
    font-weight: 600;
    color: var(--text-primary);
}

[data-theme="dark"] .card .card-header i {
    color: var(--primary-color);
}

[data-theme="dark"] .card .card-body {
    background: var(--card-bg);
    color: var(--text-primary);
    padding: 1.5rem;
}

/* Styles pour les boutons d'action améliorés */
[data-theme="dark"] .btn-outline-primary,
[data-theme="dark"] .btn-outline-warning {
    border-radius: 0.5rem;
    font-weight: 500;
    padding: 0.5rem 1rem;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

[data-theme="dark"] .btn-outline-primary:hover,
[data-theme="dark"] .btn-outline-warning:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

/* Styles pour les tableaux responsive */
[data-theme="dark"] .table-responsive {
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Animation pour les tableaux */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

[data-theme="dark"] .table tbody tr {
    animation: fadeInUp 0.5s ease forwards;
}

[data-theme="dark"] .table tbody tr:nth-child(1) { animation-delay: 0.1s; }
[data-theme="dark"] .table tbody tr:nth-child(2) { animation-delay: 0.2s; }
[data-theme="dark"] .table tbody tr:nth-child(3) { animation-delay: 0.3s; }
[data-theme="dark"] .table tbody tr:nth-child(4) { animation-delay: 0.4s; }
[data-theme="dark"] .table tbody tr:nth-child(5) { animation-delay: 0.5s; }
</style>

<div class="row">
    <!-- Statistiques principales -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon sales me-3">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Ventes du jour'; ?></h6>
                    <h4 class="mb-0"><?php echo formatCurrency($todaySales); ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon stock me-3">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Stock bas'; ?></h6>
                    <h4 class="mb-0"><?php echo $lowStockCount; ?> <?php echo 'Produits'; ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon credits me-3">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Total crédits'; ?></h6>
                    <h4 class="mb-0"><?php echo formatCurrency($totalCredits['clients'] + $totalCredits['fournisseurs']); ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon profit me-3">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Bénéfice mensuel'; ?></h6>
                    <h4 class="mb-0"><?php echo formatCurrency($monthlyProfit); ?></h4>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Crédits récents -->
    <div class="col-xl-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-credit-card me-2"></i>
                    <?php echo 'Crédits récents'; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php
                $sql = "SELECT * FROM credits ORDER BY date_modification DESC LIMIT 5";
                $recentCredits = fetchAll($sql);
                ?>
                
                <?php if (empty($recentCredits)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-credit-card fa-3x mb-3"></i>
                        <p><?php echo 'Aucun crédit récent'; ?></p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th><?php echo 'Nom'; ?></th>
                                    <th><?php echo 'Type'; ?></th>
                                    <th><?php echo 'Montant dû'; ?></th>
                                    <th><?php echo 'Date'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentCredits as $credit): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($credit['nom']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $credit['type'] === 'client' ? 'success' : 'warning'; ?>">
                                                <?php echo t($credit['type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatCurrency($credit['montant_du']); ?></td>
                                        <td><?php echo formatDate($credit['date_modification']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <a href="credits.php" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-eye me-1"></i>
                            <?php echo t('view_all_credits'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Produits en rupture de stock -->
    <div class="col-xl-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo 'Produits en rupture de stock'; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($lowStockProducts)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-check-circle fa-3x mb-3"></i>
                        <p><?php echo 'Aucun produit en rupture de stock'; ?></p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($lowStockProducts as $product): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($product['nom']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($product['categorie_nom']); ?></small>
                                </div>
                                <span class="badge bg-warning rounded-pill">
                                    <?php echo $product['stock']; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3">
                        <a href="products.php?filter=low_stock" class="btn btn-sm btn-outline-warning">
                            <i class="fas fa-eye me-1"></i>
                            <?php echo t('view_all'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Dernières ventes -->
    <div class="col-xl-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>
                    <?php echo 'Ventes récentes'; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php
                $sql = "SELECT v.*, COUNT(vd.id) as items_count 
                        FROM ventes v 
                        LEFT JOIN ventes_details vd ON v.id = vd.vente_id 
                        GROUP BY v.id 
                        ORDER BY v.date_vente DESC 
                        LIMIT 5";
                $recentSales = fetchAll($sql);
                ?>
                
                <?php if (empty($recentSales)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                        <p><?php echo 'Aucune vente récente'; ?></p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th><?php echo 'Date'; ?></th>
                                    <th><?php echo 'Total'; ?></th>
                                    <th><?php echo t('items'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentSales as $sale): ?>
                                    <tr>
                                        <td><?php echo formatDateTime($sale['date_vente']); ?></td>
                                        <td><?php echo formatCurrency($sale['total_final']); ?></td>
                                        <td><?php echo $sale['items_count']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <a href="sales.php" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-eye me-1"></i>
                            <?php echo t('view_all_sales'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>



<script>
// Fonction de formatage de la devise
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-MA', {
        style: 'currency',
        currency: 'MAD'
    }).format(amount);
}

// Mettre à jour le graphique quand le thème change
document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            // Theme toggle functionality can be added here if needed
        });
    }
});

// Amélioration de l'expérience utilisateur
document.addEventListener('DOMContentLoaded', function() {
    // Ajouter des animations aux cartes de statistiques
    const statsCards = document.querySelectorAll('.stats-card');
    statsCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });

    // Ajouter des animations aux cartes
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, (index + statsCards.length) * 100);
    });
});
</script>

<?php include 'includes/footer.php'; ?>
