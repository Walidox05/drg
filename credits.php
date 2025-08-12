<?php
require_once 'includes/functions.php';

// Vérifier l'authentification
requireLogin();

// Récupérer les statistiques des crédits par type
$stats_clients = [];
$stats_fournisseurs = [];

try {
    // Statistiques pour les clients
    $sql_clients = "
        SELECT 
            COUNT(*) as total_credits,
            SUM(CASE WHEN (montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = credits.id), 0)) > 0 THEN 1 ELSE 0 END) as credits_impayes,
            SUM(CASE WHEN (montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = credits.id), 0)) > 0 THEN (montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = credits.id), 0)) ELSE 0 END) as montant_impaye
        FROM credits
        WHERE type = 'client'
    ";
    $stats_clients = fetchOne($sql_clients);
    
    // Statistiques pour les fournisseurs
    $sql_fournisseurs = "
        SELECT 
            COUNT(*) as total_credits,
            SUM(CASE WHEN (montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = credits.id), 0)) > 0 THEN 1 ELSE 0 END) as credits_impayes,
            SUM(CASE WHEN (montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = credits.id), 0)) > 0 THEN (montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = credits.id), 0)) ELSE 0 END) as montant_impaye
        FROM credits 
        WHERE type = 'fournisseur'
    ";
    $stats_fournisseurs = fetchOne($sql_fournisseurs);
    
} catch (Exception $e) {
    // Gérer l'erreur
}

// Récupérer les crédits par type
$credits_clients = [];
$credits_fournisseurs = [];

try {
    // Crédits des clients
    $sql_clients = "
        SELECT c.id, c.nom, c.contact, c.montant_total, c.type,
               COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0) as montant_paye,
               (c.montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0)) as reste_a_payer,
               c.date_creation as date_credit,
               CASE WHEN (c.montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0)) > 0 THEN 'impayé' ELSE 'payé' END as statut,
               COALESCE(
                   (SELECT GROUP_CONCAT(DISTINCT mode_paiement ORDER BY mode_paiement SEPARATOR ', ') 
                    FROM paiements_credits WHERE credit_id = c.id),
                   c.mode_paiement
               ) as methodes_paiement
        FROM credits c
        WHERE c.type = 'client'
        ORDER BY c.date_creation DESC
    ";
    $credits_clients = fetchAll($sql_clients);
    
    // Crédits des fournisseurs
    $sql_fournisseurs = "
        SELECT c.id, c.nom, c.contact, c.montant_total, c.type,
               COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0) as montant_paye,
               (c.montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0)) as reste_a_payer,
               c.date_creation as date_credit,
               CASE WHEN (c.montant_total - COALESCE((SELECT SUM(montant) FROM paiements_credits WHERE credit_id = c.id), 0)) > 0 THEN 'impayé' ELSE 'payé' END as statut,
               COALESCE(
                   (SELECT GROUP_CONCAT(DISTINCT mode_paiement ORDER BY mode_paiement SEPARATOR ', ') 
                    FROM paiements_credits WHERE credit_id = c.id),
                   c.mode_paiement
               ) as methodes_paiement
        FROM credits c
        WHERE c.type = 'fournisseur'
        ORDER BY c.date_creation DESC
    ";
    $credits_fournisseurs = fetchAll($sql_fournisseurs);
    
} catch (Exception $e) {
    // Gérer l'erreur
}

// Calculer les totaux généraux
$total_credits = ($stats_clients['total_credits'] ?? 0) + ($stats_fournisseurs['total_credits'] ?? 0);
$total_credits_impayes = ($stats_clients['credits_impayes'] ?? 0) + ($stats_fournisseurs['credits_impayes'] ?? 0);
$total_montant_impaye = ($stats_clients['montant_impaye'] ?? 0) + ($stats_fournisseurs['montant_impaye'] ?? 0);

include 'includes/header.php';
?>

<style>
/* Dark mode styles for credits page */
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

/* Fix for statistics cards */
[data-theme="dark"] .card.bg-primary {
    background-color: var(--primary-color) !important;
    color: white !important;
}

[data-theme="dark"] .card.bg-warning {
    background-color: var(--warning-color) !important;
    color: white !important;
}

[data-theme="dark"] .card.bg-danger {
    background-color: var(--danger-color) !important;
    color: white !important;
}

[data-theme="dark"] .card.bg-success {
    background-color: var(--success-color) !important;
    color: white !important;
}

[data-theme="dark"] .card.bg-primary .card-title,
[data-theme="dark"] .card.bg-warning .card-title,
[data-theme="dark"] .card.bg-danger .card-title,
[data-theme="dark"] .card.bg-success .card-title {
    color: white !important;
}

[data-theme="dark"] .card.bg-primary h3,
[data-theme="dark"] .card.bg-warning h3,
[data-theme="dark"] .card.bg-danger h3,
[data-theme="dark"] .card.bg-success h3 {
    color: white !important;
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
[data-theme="dark"] .card.bg-warning i,
[data-theme="dark"] .card.bg-danger i,
[data-theme="dark"] .card.bg-success i {
    color: white !important;
}
</style>

<div class="container-fluid">
    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0"><?= 'Gestion des crédits' ?></h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCreditModal">
                    <i class="fas fa-plus"></i> <?= 'Nouveau crédit' ?>
                </button>
            </div>

            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                                            <h6 class="card-title"><?= 'Total crédits' ?></h6>
                                    <h3 class="mb-0"><?= $total_credits ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-credit-card fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                                            <h6 class="card-title"><?= 'Crédits impayés' ?></h6>
                        <h3 class="mb-0"><?= $total_credits_impayes ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-exclamation-triangle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                                            <h6 class="card-title"><?= 'Montant impayé' ?></h6>
                        <h3 class="mb-0"><?= formatCurrency($total_montant_impaye) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-money-bill-wave fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                                            <h6 class="card-title"><?= 'Taux de recouvrement' ?></h6>
                                    <h3 class="mb-0">
                                        <?php 
                                        $total_montant = array_sum(array_column($credits_clients, 'montant_total')) + array_sum(array_column($credits_fournisseurs, 'montant_total'));
                                        $total_paye = array_sum(array_column($credits_clients, 'montant_paye')) + array_sum(array_column($credits_fournisseurs, 'montant_paye'));
                                        echo $total_montant > 0 ? round(($total_paye / $total_montant) * 100, 1) : 0;
                                        ?>%
                                    </h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-chart-pie fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Clients -->
            <div class="card mb-4">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-users text-primary"></i> 
                            <?= 'Crédits clients' ?> 
                            <span class="badge bg-primary ms-2" id="clients-count"><?= count($credits_clients) ?></span>
                        </h5>
                        <div class="d-flex gap-2">
                            <div class="search-container">
                                <input type="search" class="form-control form-control-sm search-input" 
                                       placeholder="Rechercher des clients..." 
                                       style="width: 250px;">
                            </div>
                            <button class="btn btn-sm btn-outline-primary btn-refresh" title="Actualiser">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped" id="credits-table">
                            <thead>
                                <tr>
                                    <th><?= 'Client' ?></th>
                                    <th><?= 'Téléphone' ?></th>
                                    <th><?= 'Montant total' ?></th>
                                    <th><?= 'Montant payé' ?></th>
                                    <th><?= 'Montant restant' ?></th>
                                    <th><?= 'Date' ?></th>
                                    <th><?= 'Statut' ?></th>
                                    <th><?= 'Mode de paiement' ?></th>
                                    <th><?= 'Actions' ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($credits_clients)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted">
                                        <i class="fas fa-info-circle"></i>
                                        <p><?= 'Aucun crédit client' ?></p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($credits_clients as $credit): ?>
                                    <tr data-credit-id='<?= (int)$credit['id'] ?>' data-credit-nom='<?= htmlspecialchars(trim($credit['nom']), ENT_QUOTES, "UTF-8") ?>' data-credit-contact='<?= htmlspecialchars(trim($credit['contact']), ENT_QUOTES, "UTF-8") ?>' data-credit-type='<?= htmlspecialchars($credit['type'], ENT_QUOTES, "UTF-8") ?>' data-credit-montant='<?= number_format((float)$credit['montant_total'], 2, ".", "") ?>' data-credit-methode='<?= htmlspecialchars($credit['methodes_paiement'], ENT_QUOTES, "UTF-8") ?>'>
                                    <td><?= htmlspecialchars($credit['nom']) ?></td>
                                    <td><?= htmlspecialchars($credit['contact']) ?></td>
                                    <td><?= formatCurrency($credit['montant_total']) ?></td>
                                    <td><?= formatCurrency($credit['montant_paye']) ?></td>
                                    <td>
                                        <span class="badge <?= $credit['reste_a_payer'] > 0 ? 'bg-warning' : 'bg-success' ?>">
                                            <?= formatCurrency($credit['reste_a_payer']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($credit['date_credit'])) ?></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch($credit['statut']) {
                                            case 'payé': $status_class = 'bg-success'; break;
                                            case 'partiel': $status_class = 'bg-warning'; break;
                                            case 'impayé': $status_class = 'bg-danger'; break;
                                        }
                                        ?>
                                        <span class="badge <?= $status_class ?>">
                                            <?= t(ucfirst($credit['statut'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                            <?php if (!empty($credit['methodes_paiement'])): ?>
                                                <span class="badge bg-info">
                                                    <?= htmlspecialchars($credit['methodes_paiement']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="openCreditModal(this)" title="<?= 'Ajouter un paiement' ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteCredit(<?= $credit['id'] ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Fournisseurs -->
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-truck text-warning"></i> 
                            <?= 'Crédits fournisseurs' ?> 
                            <span class="badge bg-warning ms-2" id="fournisseurs-count"><?= count($credits_fournisseurs) ?></span>
                        </h5>
                        <div class="d-flex gap-2">
                            <div class="search-container">
                                <input type="search" class="form-control form-control-sm search-input" 
                                       placeholder="Rechercher des fournisseurs..." 
                                       style="width: 250px;">
                            </div>
                            <button class="btn btn-sm btn-outline-warning btn-refresh" title="Actualiser">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped" id="creditsFournisseursTable">
                            <thead>
                                <tr>
                                    <th><?= 'Fournisseur' ?></th>
                                    <th><?= 'Téléphone' ?></th>
                                    <th><?= 'Montant total' ?></th>
                                    <th><?= 'Montant payé' ?></th>
                                    <th><?= 'Montant restant' ?></th>
                                    <th><?= 'Date' ?></th>
                                    <th><?= 'Statut' ?></th>
                                    <th><?= 'Mode de paiement' ?></th>
                                    <th><?= 'Actions' ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($credits_fournisseurs)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted">
                                        <i class="fas fa-info-circle"></i>
                                        <p><?= 'Aucun crédit fournisseur' ?></p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($credits_fournisseurs as $credit): ?>
                                    <tr data-credit-id='<?= (int)$credit['id'] ?>' data-credit-nom='<?= htmlspecialchars(trim($credit['nom']), ENT_QUOTES, "UTF-8") ?>' data-credit-contact='<?= htmlspecialchars(trim($credit['contact']), ENT_QUOTES, "UTF-8") ?>' data-credit-type='<?= htmlspecialchars($credit['type'], ENT_QUOTES, "UTF-8") ?>' data-credit-montant='<?= number_format((float)$credit['montant_total'], 2, ".", "") ?>' data-credit-methode='<?= htmlspecialchars($credit['methodes_paiement'], ENT_QUOTES, "UTF-8") ?>'>
                                        <td><?= htmlspecialchars($credit['nom']) ?></td>
                                        <td><?= htmlspecialchars($credit['contact']) ?></td>
                                        <td><?= formatCurrency($credit['montant_total']) ?></td>
                                        <td><?= formatCurrency($credit['montant_paye']) ?></td>
                                        <td>
                                            <span class="badge <?= $credit['reste_a_payer'] > 0 ? 'bg-warning' : 'bg-success' ?>">
                                                <?= formatCurrency($credit['reste_a_payer']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($credit['date_credit'])) ?></td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            switch($credit['statut']) {
                                                case 'payé': $status_class = 'bg-success'; break;
                                                case 'partiel': $status_class = 'bg-warning'; break;
                                                case 'impayé': $status_class = 'bg-danger'; break;
                                            }
                                            ?>
                                            <span class="badge <?= $status_class ?>">
                                                <?= t(ucfirst($credit['statut'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($credit['methodes_paiement'])): ?>
                                                <span class="badge bg-info">
                                                    <?= htmlspecialchars($credit['methodes_paiement']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="openCreditModal(this)" title="<?= 'Ajouter un paiement' ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteCredit(<?= $credit['id'] ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajout Crédit -->
<div class="modal fade" id="addCreditModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= 'Nouveau crédit' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="creditForm" action="add_credit.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label"><?= 'Type' ?></label>
                        <select class="form-select" name="type" required>
                            <option value="client"><?= 'Client' ?></option>
                            <option value="fournisseur"><?= 'Fournisseur' ?></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= 'Nom' ?></label>
                        <input type="text" class="form-control" name="nom" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= 'Contact' ?></label>
                        <input type="text" class="form-control" name="contact" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= 'Montant dû' ?></label>
                        <input type="number" class="form-control" name="montant_du" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= 'Mode de paiement' ?></label>
                        <select class="form-select" name="methode_paiement" required>
                            <option value="espèces"><?= 'Espèces' ?></option>
                            <option value="chèque"><?= 'Chèque' ?></option>
                            <option value="virement"><?= 'Virement' ?></option>
                            <option value="carte"><?= 'Carte' ?></option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= 'Annuler' ?></button>
                <button type="submit" form="creditForm" class="btn btn-primary"><?= 'Enregistrer' ?></button>
            </div>
        </div>
    </div>
</div>





<!-- Modal Ajout Paiement -->
<div class="modal fade" id="editCreditModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= 'Ajouter un paiement' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="paymentForm" action="add_payment.php" method="POST">
                    <input type="hidden" name="credit_id" id="paymentCreditId">
                    
                    <!-- Informations du crédit -->
                    <div class="alert alert-info">
                        <strong><?= 'Crédit sélectionné' ?>:</strong> <span id="paymentCreditInfo">-</span>
                    </div>

                    <!-- Résumé paiement -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <div class="text-muted small"><?= 'Total' ?></div>
                                    <div id="paymentSummaryTotal" class="fw-bold">-</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <div class="text-muted small"><?= 'Montant payé' ?></div>
                                    <div id="paymentSummaryPaid" class="fw-bold">-</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <div class="text-muted small"><?= 'Montant restant' ?></div>
                                    <div id="paymentSummaryRemaining" class="fw-bold">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="progress" style="height: 10px;">
                            <div id="paymentProgressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mt-1">
                            <span>0%</span>
                            <span id="paymentProgressLabel">0%</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= 'Montant du paiement' ?> <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" name="montant" id="paymentAmount" step="0.01" min="0.01" required>
                            <span class="input-group-text">DH</span>
                        </div>
                        <div class="form-text"><?= 'Montant maximum autorisé' ?>: <span id="maxPaymentAmount">-</span></div>
                        <div class="mt-2 small">
                            <span class="text-muted"><?= 'Aperçu' ?>:</span>
                            <span class="ms-2"><?= 'Nouveau montant payé' ?>: <strong id="newPaidPreview">-</strong></span>
                            <span class="ms-3"><?= 'Nouveau montant restant' ?>: <strong id="newRemainingPreview">-</strong></span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= 'Date de paiement' ?> <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="date_paiement" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><?= 'Mode de paiement' ?> <span class="text-danger">*</span></label>
                        <select class="form-select" name="methode_paiement" required>
                            <option value=""><?= 'Sélectionner le mode de paiement' ?></option>
                            <option value="espèces"><?= 'Espèces' ?></option>
                            <option value="chèque"><?= 'Chèque' ?></option>
                            <option value="virement"><?= 'Virement' ?></option>
                            <option value="carte"><?= 'Carte' ?></option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><?= 'Notes' ?></label>
                                                        <textarea class="form-control" name="notes" rows="3" placeholder="<?= 'Notes' ?> optionnelles sur le paiement..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= 'Annuler' ?></button>
                <button type="submit" form="paymentForm" class="btn btn-success" id="savePaymentBtn">
                    <i class="fas fa-save"></i> <?= 'Enregistrer le paiement' ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Recherche dans les tableaux
document.addEventListener('DOMContentLoaded', function() {
    // Barre de recherche pour les clients
    const searchInputClients = document.createElement('input');
    searchInputClients.type = 'text';
    searchInputClients.className = 'form-control mb-3';
    searchInputClients.placeholder = '<?= t("search_client_credits") ?>';
    searchInputClients.addEventListener('keyup', function() {
        searchTable('creditsClientsTable', this.value);
    });
    
    const cardBodyClients = document.querySelector('#creditsClientsTable').closest('.card-body');
    cardBodyClients.insertBefore(searchInputClients, cardBodyClients.firstChild);
    
    // Barre de recherche pour les fournisseurs
    const searchInputFournisseurs = document.createElement('input');
    searchInputFournisseurs.type = 'text';
    searchInputFournisseurs.className = 'form-control mb-3';
    searchInputFournisseurs.placeholder = '<?= t("search_supplier_credits") ?>';
    searchInputFournisseurs.addEventListener('keyup', function() {
        searchTable('creditsFournisseursTable', this.value);
    });
    
    const cardBodyFournisseurs = document.querySelector('#creditsFournisseursTable').closest('.card-body');
    cardBodyFournisseurs.insertBefore(searchInputFournisseurs, cardBodyFournisseurs.firstChild);
});

// Fonction de recherche dans le tableau
function searchTable(tableId, searchTerm) {
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;
        
        for (let j = 0; j < cells.length; j++) {
            const cellText = cells[j].textContent || cells[j].innerText;
            if (cellText.toLowerCase().indexOf(searchTerm.toLowerCase()) > -1) {
                found = true;
                break;
            }
        }
        
        row.style.display = found ? '' : 'none';
    }
}



// Ouvrir le modal de paiement
function openCreditModal(button) {
    try {
        // Récupérer la ligne du tableau contenant le bouton
        const row = button.closest('tr');
        
        if (!row) {
            console.error('Could not find table row');
            return;
        }
        
        // Récupérer les données depuis les attributs data
        const creditId = row.getAttribute('data-credit-id');
        const creditNom = row.getAttribute('data-credit-nom');
        const creditContact = row.getAttribute('data-credit-contact');
        const creditType = row.getAttribute('data-credit-type');
        const creditMontant = row.getAttribute('data-credit-montant');
        
        console.log('Adding payment for credit:', { creditId, creditNom, creditContact, creditType, creditMontant });
        
        // Remplir l'ID du crédit pour le formulaire de paiement
        const paymentCreditId = document.getElementById('paymentCreditId');
        if (paymentCreditId) {
            paymentCreditId.value = creditId;
        }
        
        // Remplir les informations du crédit
        const paymentCreditInfo = document.getElementById('paymentCreditInfo');
        const maxPaymentAmount = document.getElementById('maxPaymentAmount');
        
        const montantTotal = parseFloat(creditMontant);
        const montantPaye = parseFloat(row.querySelector('td:nth-child(4)').textContent.replace(/[^\d.,]/g, '').replace(',', '.')) || 0;
        const resteAPayer = Math.max(0, montantTotal - montantPaye);

        if (paymentCreditInfo) {
            paymentCreditInfo.textContent = `${creditNom} (${creditType}) - <?= 'Montant total' ?>: ${montantTotal.toFixed(2)} DH`;
        }

        if (maxPaymentAmount) {
            maxPaymentAmount.textContent = resteAPayer.toFixed(2) + ' DH';
        }

        // Update summary widgets
        const summaryTotal = document.getElementById('paymentSummaryTotal');
        const summaryPaid = document.getElementById('paymentSummaryPaid');
        const summaryRemaining = document.getElementById('paymentSummaryRemaining');
        const progressBar = document.getElementById('paymentProgressBar');
        const progressLabel = document.getElementById('paymentProgressLabel');

        if (summaryTotal) summaryTotal.textContent = `${montantTotal.toFixed(2)} DH`;
        if (summaryPaid) summaryPaid.textContent = `${montantPaye.toFixed(2)} DH`;
        if (summaryRemaining) summaryRemaining.textContent = `${resteAPayer.toFixed(2)} DH`;

        const percent = montantTotal > 0 ? Math.min(100, Math.max(0, (montantPaye / montantTotal) * 100)) : 0;
        if (progressBar) {
            progressBar.style.width = `${percent.toFixed(0)}%`;
            progressBar.setAttribute('aria-valuenow', percent.toFixed(0));
        }
        if (progressLabel) progressLabel.textContent = `${percent.toFixed(0)}%`;

        // Set input constraints and previews
        const paymentAmountInput = document.getElementById('paymentAmount');
        if (paymentAmountInput) {
            paymentAmountInput.value = '';
            paymentAmountInput.max = resteAPayer;
            paymentAmountInput.placeholder = `<?= 'Montant maximum autorisé' ?>: ${resteAPayer.toFixed(2)} DH`;
            paymentAmountInput.dataset.total = montantTotal.toString();
            paymentAmountInput.dataset.paid = montantPaye.toString();
        }

        // Afficher le modal
        const modal = new bootstrap.Modal(document.getElementById('editCreditModal'));
        modal.show();
        
    } catch (error) {
        console.error('Error in openCreditModal function:', error);
        alert('Erreur lors de l\'ouverture du modal de paiement: ' + error.message);
    }
}



// Supprimer un crédit
function deleteCredit(creditId) {
    if (confirm('<?= t("delete_credit_confirmation") ?>')) {
        window.location.href = `delete_credit.php?id=${creditId}`;
    }
}



// Validation du formulaire de paiement
function validatePaymentForm() {
    const form = document.getElementById('paymentForm');
    const amount = document.getElementById('paymentAmount').value;
    const date = form.querySelector('input[name="date_paiement"]').value;
    const method = form.querySelector('select[name="methode_paiement"]').value;
    
    let isValid = true;
    let errorMessage = '';
    
    // Valider le montant
    if (!amount || parseFloat(amount) <= 0) {
        errorMessage += 'Le montant doit être supérieur à 0.\n';
        isValid = false;
    } else {
        // Vérifier que le montant ne dépasse pas le reste à payer
        const maxAmount = parseFloat(document.getElementById('maxPaymentAmount').textContent.replace(' DH', ''));
        if (parseFloat(amount) > maxAmount) {
            errorMessage += `Le montant ne peut pas dépasser ${maxAmount.toFixed(2)} DH (reste à payer).\n`;
            isValid = false;
        }
    }
    
    // Valider la date
    if (!date) {
        errorMessage += 'La date de paiement est obligatoire.\n';
        isValid = false;
    } else {
        // Vérifier que la date n'est pas dans le futur
        const selectedDate = new Date(date);
        const today = new Date();
        today.setHours(23, 59, 59, 999); // Fin de la journée
        if (selectedDate > today) {
            errorMessage += 'La date de paiement ne peut pas être dans le futur.\n';
            isValid = false;
        }
    }
    
    // Valider la méthode de paiement
    if (!method) {
        errorMessage += 'Veuillez sélectionner une méthode de paiement.\n';
        isValid = false;
    }
    
    if (!isValid) {
        alert('Erreurs de validation:\n' + errorMessage);
        return false;
    }
    
    return true;
}
function updatePaymentPreviews() {
    const amountInput = document.getElementById('paymentAmount');
    const newPaidEl = document.getElementById('newPaidPreview');
    const newRemainingEl = document.getElementById('newRemainingPreview');
    const saveBtn = document.getElementById('savePaymentBtn');

    if (!amountInput) return;

    const total = parseFloat(amountInput.dataset.total || '0');
    const alreadyPaid = parseFloat(amountInput.dataset.paid || '0');
    const maxAmountText = (document.getElementById('maxPaymentAmount')?.textContent || '0').replace(/[^\d.,]/g, '').replace(',', '.');
    const maxAmount = parseFloat(maxAmountText) || Math.max(0, total - alreadyPaid);
    const entered = parseFloat((amountInput.value || '0').replace(',', '.')) || 0;

    const newPaid = alreadyPaid + (entered > 0 ? entered : 0);
    const newRemaining = Math.max(0, total - newPaid);

    if (newPaidEl) newPaidEl.textContent = `${newPaid.toFixed(2)} DH`;
    if (newRemainingEl) newRemainingEl.textContent = `${newRemaining.toFixed(2)} DH`;

    // Disable save if invalid
    const invalid = entered <= 0 || entered > maxAmount;
    if (saveBtn) saveBtn.disabled = invalid;
}





document.addEventListener('DOMContentLoaded', function() {
    const amountInput = document.getElementById('paymentAmount');
    if (amountInput) {
        amountInput.addEventListener('input', updatePaymentPreviews);
        amountInput.addEventListener('change', updatePaymentPreviews);
    }
});

async function loadPaymentHistory(creditId) {
    try {
        const res = await fetch(`api/credit_payments.php?credit_id=${encodeURIComponent(creditId)}`);
        if (!res.ok) throw new Error('Network error');
        const data = await res.json();
        const container = document.getElementById('payment-tab-pane');
        if (!container) return;

        // Remove existing history if any
        const existing = container.querySelector('#paymentHistoryContainer');
        if (existing) existing.remove();

        const historyWrap = document.createElement('div');
        historyWrap.id = 'paymentHistoryContainer';
        historyWrap.className = 'mt-4';

        const title = document.createElement('h6');
        title.innerHTML = `<i class="fas fa-list me-2"></i>${'<?= 'Historique des paiements' ?>'}`;
        historyWrap.appendChild(title);

        if (!data?.success || !Array.isArray(data?.data) || data.data.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'text-muted small';
            empty.textContent = '<?= t("no_payments_recorded") ?>';
            historyWrap.appendChild(empty);
        } else {
            const table = document.createElement('table');
            table.className = 'table table-sm table-striped';
            table.innerHTML = `
                <thead>
                    <tr>
                        <th><?= 'Date' ?></th>
                        <th><?= 'Montant' ?></th>
                        <th><?= 'Mode de paiement' ?></th>
                        <th><?= 'Notes' ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            `;
            const tbody = table.querySelector('tbody');
            data.data.forEach(p => {
                const tr = document.createElement('tr');
                const date = new Date(p.date_paiement.replace(' ', 'T'));
                tr.innerHTML = `
                    <td>${date.toLocaleDateString()}</td>
                    <td>${Number(p.montant).toFixed(2)} DH</td>
                    <td>${p.mode_paiement}</td>
                    <td>${p.commentaire ? p.commentaire : ''}</td>
                `;
                tbody.appendChild(tr);
            });
            historyWrap.appendChild(table);
        }

        container.appendChild(historyWrap);
    } catch (e) {
        console.error('Failed to load payment history', e);
    }
}

// Ajouter la validation au formulaire de paiement
document.addEventListener('DOMContentLoaded', function() {
    const paymentForm = document.getElementById('paymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            if (!validatePaymentForm()) {
                e.preventDefault();
                return false;
            }
            
            // Demander confirmation avant l'envoi
            const amount = document.getElementById('paymentAmount').value;
            const method = paymentForm.querySelector('select[name="methode_paiement"]').value;
            const creditInfo = document.getElementById('paymentCreditInfo').textContent;
            
            const confirmMessage = `<?= 'Confirmer le paiement' ?>?\n\n` +
                                 `<?= 'Crédit sélectionné' ?>: ${creditInfo}\n` +
                                 `<?= 'Montant' ?>: ${parseFloat(amount).toFixed(2)} DH\n` +
                                 `<?= 'Mode de paiement' ?>: ${method}`;
            
            if (!confirm(confirmMessage)) {
                e.preventDefault();
                return false;
            }
            
            // Afficher un indicateur de chargement
            const saveBtn = document.getElementById('savePaymentBtn');
            if (saveBtn) {
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?= 'Enregistrer' ?>...';
                saveBtn.disabled = true;
            }
        });
    }
    
    // Réinitialiser le formulaire de paiement quand le modal se ferme
    const editModal = document.getElementById('editCreditModal');
    if (editModal) {
        editModal.addEventListener('hidden.bs.modal', function() {
            if (paymentForm) {
                paymentForm.reset();
                // Réinitialiser les informations affichées
                const paymentCreditInfo = document.getElementById('paymentCreditInfo');
                const maxPaymentAmount = document.getElementById('maxPaymentAmount');
                if (paymentCreditInfo) paymentCreditInfo.textContent = '-';
                if (maxPaymentAmount) maxPaymentAmount.textContent = '-';
                
                // Réactiver le bouton de sauvegarde
                const saveBtn = document.getElementById('savePaymentBtn');
                if (saveBtn) {
                    saveBtn.innerHTML = '<i class="fas fa-save"></i> <?= t("save_payment") ?>';
                    saveBtn.disabled = false;
                }
            }
        });
    }
    
    // Vérifier s'il y a des messages de succès ou d'erreur et rafraîchir la page si nécessaire
    if (document.querySelector('.alert-success') || document.querySelector('.alert-danger')) {
        setTimeout(function() {
            location.reload();
        }, 3000); // Rafraîchir après 3 secondes
    }
});


</script>

<?php include 'includes/footer.php'; ?>
