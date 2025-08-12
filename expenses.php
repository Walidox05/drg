<?php
require_once 'includes/functions.php';

// Vérifier l'authentification
requireLogin();

// Récupérer les statistiques des dépenses
$total_depenses = 0;
$depenses_mois = 0;
$depenses_payees = 0;
$depenses_en_attente = 0;

try {
    $sql = "
        SELECT 
            COUNT(*) as total_depenses,
            SUM(CASE WHEN MONTH(date_depense) = MONTH(CURDATE()) AND YEAR(date_depense) = YEAR(CURDATE()) THEN montant ELSE 0 END) as depenses_mois,
            SUM(CASE WHEN statut = 'payé' THEN montant ELSE 0 END) as depenses_payees,
            SUM(CASE WHEN statut = 'en_attente' THEN montant ELSE 0 END) as depenses_en_attente
        FROM depenses
    ";
    $stats = fetchOne($sql);
    $total_depenses = $stats['total_depenses'] ?? 0;
    $depenses_mois = $stats['depenses_mois'] ?? 0;
    $depenses_payees = $stats['depenses_payees'] ?? 0;
    $depenses_en_attente = $stats['depenses_en_attente'] ?? 0;
} catch (Exception $e) {
    // Gérer l'erreur
}

// Récupérer les dépenses
$depenses = [];
try {
    $sql = "
        SELECT id, categorie, montant, date_depense, statut, description
        FROM depenses 
        ORDER BY date_depense DESC
    ";
    $depenses = fetchAll($sql);
} catch (Exception $e) {
    // Gérer l'erreur
}

include 'includes/header.php';
?>

<style>
/* Dark mode styles for expenses page */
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

[data-theme="dark"] .card.bg-info {
    background-color: var(--info-color) !important;
    color: white !important;
}

[data-theme="dark"] .card.bg-success {
    background-color: var(--success-color) !important;
    color: white !important;
}

[data-theme="dark"] .card.bg-warning {
    background-color: var(--warning-color) !important;
    color: white !important;
}

[data-theme="dark"] .card.bg-primary .card-title,
[data-theme="dark"] .card.bg-info .card-title,
[data-theme="dark"] .card.bg-success .card-title,
[data-theme="dark"] .card.bg-warning .card-title {
    color: white !important;
}

[data-theme="dark"] .card.bg-primary h3,
[data-theme="dark"] .card.bg-info h3,
[data-theme="dark"] .card.bg-success h3,
[data-theme="dark"] .card.bg-warning h3 {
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
[data-theme="dark"] .card.bg-info i,
[data-theme="dark"] .card.bg-success i,
[data-theme="dark"] .card.bg-warning i {
    color: white !important;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0"><?= t('Gestion des Dépenses') ?></h1>
                <?php if (!empty($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show ms-3 mb-0" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($_SESSION['success']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show ms-3 mb-0" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?= htmlspecialchars($_SESSION['error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                    <i class="fas fa-plus"></i> <?= t('Nouvelle Dépense') ?>
                </button>
            </div>

            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title"><?= t('Total Dépenses') ?></h6>
                                    <h3 class="mb-0"><?= $total_depenses ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-receipt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title"><?= t('Dépenses du Mois') ?></h6>
                                    <h3 class="mb-0"><?= formatCurrency($depenses_mois) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-calendar-alt fa-2x"></i>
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
                                    <h6 class="card-title"><?= t('Dépenses Payées') ?></h6>
                                    <h3 class="mb-0"><?= formatCurrency($depenses_payees) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x"></i>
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
                                    <h6 class="card-title"><?= t('Dépenses en Attente') ?></h6>
                                    <h3 class="mb-0"><?= $depenses_en_attente > 0 ? formatCurrency($depenses_en_attente) : '0,00 DH' ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liste des dépenses -->
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <?= t('Liste des Dépenses') ?>
                            <span class="badge bg-primary ms-2" id="expenses-count"><?= count($depenses) ?></span>
                        </h5>
                        <div class="d-flex gap-2">
                            <div class="search-container">
                                <input type="search" class="form-control form-control-sm search-input" 
                                       placeholder="Rechercher des dépenses..." 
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
                        <table class="table table-striped" id="expenses-table">
                            <thead>
                                <tr data-expense-id='<?= (int)$depense['id'] ?>' data-expense-categorie='<?= htmlspecialchars($depense['categorie'], ENT_QUOTES, "UTF-8") ?>' data-expense-description='<?= htmlspecialchars($depense['description'] ?? '', ENT_QUOTES, "UTF-8") ?>' data-expense-montant='<?= number_format((float)$depense['montant'], 2, ".", "") ?>' data-expense-date='<?= htmlspecialchars($depense['date_depense'], ENT_QUOTES, "UTF-8") ?>' data-expense-statut='<?= htmlspecialchars($depense['statut'], ENT_QUOTES, "UTF-8") ?>'>
                                    <th><?= t('Catégorie') ?></th>
                                    <th><?= t('Description') ?></th>
                                    <th><?= t('Montant') ?></th>
                                    <th><?= t('Date') ?></th>
                                    <th><?= t('Statut') ?></th>
                                    <th><?= t('Actions') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($depenses as $depense): ?>
                                <tr data-expense-id='<?= (int)$depense['id'] ?>' data-expense-categorie='<?= htmlspecialchars($depense['categorie'], ENT_QUOTES, "UTF-8") ?>' data-expense-description='<?= htmlspecialchars($depense['description'] ?? '', ENT_QUOTES, "UTF-8") ?>' data-expense-montant='<?= number_format((float)$depense['montant'], 2, ".", "") ?>' data-expense-date='<?= htmlspecialchars($depense['date_depense'], ENT_QUOTES, "UTF-8") ?>' data-expense-statut='<?= htmlspecialchars($depense['statut'], ENT_QUOTES, "UTF-8") ?>'>
                                    <td><?= htmlspecialchars($depense['categorie']) ?></td>
                                    <td><?= htmlspecialchars($depense['description'] ?? '') ?></td>
                                    <td><?= formatCurrency($depense['montant']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($depense['date_depense'])) ?></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch($depense['statut']) {
                                            case 'payé': $status_class = 'bg-success'; break;
                                            case 'en_attente': $status_class = 'bg-warning'; break;
                                            case 'en_retard': $status_class = 'bg-danger'; break;
                                        }
                                        ?>
                                        <span class="badge <?= $status_class ?>">
                                            <?= t(ucfirst($depense['statut'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                         <button class="btn btn-sm btn-warning" onclick="openEditExpense(this)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteExpense(<?= $depense['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajout Dépense -->
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="expenseModalTitle"><?= t('Nouvelle Dépense') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="expenseForm" action="add_expense.php" method="POST">
                    <input type="hidden" name="expense_id" id="expenseId">
                    <div class="mb-3">
                        <label class="form-label"><?= t('Catégorie') ?></label>
                        <select class="form-select" name="categorie" id="expenseCategorie" required>
                            <option value=""><?= t('Sélectionner une catégorie') ?></option>
                            <option value="loyer"><?= t('Loyer') ?></option>
                            <option value="factures"><?= t('Factures') ?></option>
                            <option value="salaires"><?= t('Salaires') ?></option>
                            <option value="taxes"><?= t('Taxes') ?></option>
                            <option value="fournitures"><?= t('Fournitures') ?></option>
                            <option value="maintenance"><?= t('Maintenance') ?></option>
                            <option value="marketing"><?= t('Marketing') ?></option>
                            <option value="autres"><?= t('Autres') ?></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= t('Description') ?></label>
                        <textarea class="form-control" name="description" id="expenseDescription" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= t('Montant') ?></label>
                        <input type="number" class="form-control" name="montant" id="expenseMontant" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= t('Date de la Dépense') ?></label>
                        <input type="date" class="form-control" name="date_depense" id="expenseDate" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= t('Statut') ?></label>
                        <select class="form-select" name="statut" id="expenseStatut" required>
                            <option value="en_attente"><?= t('En Attente') ?></option>
                            <option value="payé"><?= t('Payé') ?></option>
                            <option value="en_retard"><?= t('En Retard') ?></option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= t('Annuler') ?></button>
                <button type="submit" form="expenseForm" class="btn btn-primary"><?= t('Enregistrer') ?></button>
            </div>
        </div>
    </div>
</div>

<script>


// Ouvrir modal pour éditer
function openEditExpense(button) {
    const row = button.closest('tr');
    if (!row) return;
    
    const id = row.getAttribute('data-expense-id');
    const categorie = row.getAttribute('data-expense-categorie');
    const description = row.getAttribute('data-expense-description');
    const montant = row.getAttribute('data-expense-montant');
    const date = row.getAttribute('data-expense-date');
    const statut = row.getAttribute('data-expense-statut');



    document.getElementById('expenseModalTitle').textContent = '<?= t('Modifier Dépense') ?>';
    document.getElementById('expenseId').value = id;
    document.getElementById('expenseCategorie').value = categorie;
    document.getElementById('expenseDescription').value = description || '';
    document.getElementById('expenseMontant').value = montant;
    document.getElementById('expenseDate').value = date;
    
    // Ensure status is properly set
    const statusSelect = document.getElementById('expenseStatut');
    statusSelect.value = statut;
    
    // If the status value doesn't exist in options, add it
    if (statut && !Array.from(statusSelect.options).some(opt => opt.value === statut)) {
        const option = document.createElement('option');
        option.value = statut;
        option.textContent = statut.charAt(0).toUpperCase() + statut.slice(1);
        statusSelect.appendChild(option);
        statusSelect.value = statut;
    }

    const modal = new bootstrap.Modal(document.getElementById('addExpenseModal'));
    modal.show();
}

// Réinitialiser le modal pour ajout
document.getElementById('addExpenseModal').addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    // Reset when the modal is opened via the Add button
    const isAddButton = trigger && trigger.matches('button.btn.btn-primary[data-bs-target="#addExpenseModal"]');
    if (isAddButton) {
        document.getElementById('expenseModalTitle').textContent = '<?= t('Nouvelle Dépense') ?>';
        document.getElementById('expenseForm').reset();
        document.getElementById('expenseId').value = '';
    }
});

// Supprimer une dépense
function deleteExpense(expenseId) {
    if (confirm('<?= t("Êtes-vous sûr de vouloir supprimer cette dépense ?") ?>')) {
        window.location.href = `delete_expense.php?id=${expenseId}`;
    }
}

// Update status badge in table row
function updateStatusBadge(row, newStatus) {
    const statusCell = row.querySelector('td:nth-child(5)'); // Status is in 5th column
    if (statusCell) {
        let statusClass = '';
        switch(newStatus) {
            case 'payé': statusClass = 'bg-success'; break;
            case 'en_attente': statusClass = 'bg-warning'; break;
            case 'en_retard': statusClass = 'bg-danger'; break;
        }
        
        statusCell.innerHTML = `<span class="badge ${statusClass}">${newStatus.charAt(0).toUpperCase() + newStatus.slice(1)}</span>`;
        row.setAttribute('data-expense-statut', newStatus);
    }
}

// Handle form submission to update status immediately
document.getElementById('expenseForm').addEventListener('submit', function(e) {
    const expenseId = document.getElementById('expenseId').value;
    const newStatus = document.getElementById('expenseStatut').value;
    

    
    if (expenseId) { // This is an edit operation
        const row = document.querySelector(`tr[data-expense-id="${expenseId}"]`);
        if (row) {
            // Update the status badge immediately for better UX
            updateStatusBadge(row, newStatus);
        }
    }
    
    // Let the form submit normally
    return true;
});
</script>

<?php include 'includes/footer.php'; ?>
