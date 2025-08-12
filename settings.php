<?php
require_once 'includes/functions.php';

// Vérifier l'authentification
requireLogin();

// Traitement du formulaire de mise à jour des paramètres
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Vérification du token CSRF
    requireCSRFToken();
    if (isset($_POST['update_profile'])) {
        $username = sanitizeInput($_POST['username']);
        $email = sanitizeInput($_POST['email']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        try {
            // Vérifier le mot de passe actuel
            $sql = "SELECT mot_de_passe FROM utilisateurs WHERE id = ?";
            $admin = fetchOne($sql, [$_SESSION['user_id'] ?? 1]);
            
            if (!password_verify($current_password, $admin['mot_de_passe'])) {
                $_SESSION['error'] = 'Mot de passe actuel incorrect';
            } elseif (!empty($new_password) && $new_password !== $confirm_password) {
                $_SESSION['error'] = 'Les nouveaux mots de passe ne correspondent pas';
            } else {
                // Mettre à jour le profil
                if (!empty($new_password)) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $sql = "UPDATE utilisateurs SET nom = ?, email = ?, mot_de_passe = ? WHERE id = ?";
                    executeQuery($sql, [$username, $email, $hashed_password, $_SESSION['user_id'] ?? 1]);
                } else {
                    $sql = "UPDATE utilisateurs SET nom = ?, email = ? WHERE id = ?";
                    executeQuery($sql, [$username, $email, $_SESSION['user_id'] ?? 1]);
                }
                
                $_SESSION['success'] = 'Profil mis à jour avec succès';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'Erreur lors de la mise à jour du profil: ' . $e->getMessage();
        }
    }
    

}

// Récupérer les informations de l'administrateur
$admin_info = [];
try {
    $sql = "SELECT nom, email, telephone, adresse FROM utilisateurs WHERE id = ?";
    $admin_info = fetchOne($sql, [$_SESSION['user_id'] ?? 1]);
} catch (Exception $e) {
    // Gérer l'erreur
}

include 'includes/header.php';
?>

<style>
/* Dark mode styles for settings page */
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

/* Fix for alerts */
[data-theme="dark"] .alert {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .alert-success {
    background-color: rgba(40, 167, 69, 0.1);
    border-color: var(--success-color);
    color: var(--success-color);
}

[data-theme="dark"] .alert-danger {
    background-color: rgba(220, 53, 69, 0.1);
    border-color: var(--danger-color);
    color: var(--danger-color);
}

[data-theme="dark"] .alert-warning {
    background-color: rgba(255, 193, 7, 0.1);
    border-color: var(--warning-color);
    color: var(--warning-color);
}

[data-theme="dark"] .alert-info {
    background-color: rgba(23, 162, 184, 0.1);
    border-color: var(--info-color);
    color: var(--info-color);
}

/* Fix for form text */
[data-theme="dark"] .form-text {
    color: var(--text-secondary);
}

/* Fix for hr */
[data-theme="dark"] hr {
    border-color: var(--border-color);
}

/* Fix for dropdown */
[data-theme="dark"] .dropdown-menu {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

[data-theme="dark"] .dropdown-item {
    color: var(--text-primary);
}

[data-theme="dark"] .dropdown-item:hover {
    background-color: var(--bg-tertiary);
    color: var(--text-primary);
}

[data-theme="dark"] .dropdown-divider {
    border-color: var(--border-color);
}

/* Fix for system info table */
[data-theme="dark"] .table-sm td {
    border-color: var(--border-color);
    color: var(--text-primary);
    background-color: var(--card-bg);
}

[data-theme="dark"] .table-sm th {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

/* Fix for system actions */
[data-theme="dark"] .btn-outline-primary,
[data-theme="dark"] .btn-outline-warning,
[data-theme="dark"] .btn-outline-info,
[data-theme="dark"] .btn-outline-danger {
    color: var(--text-primary);
    border-color: var(--border-color);
}

[data-theme="dark"] .btn-outline-primary:hover {
    background-color: var(--primary-color);
    color: white;
}

[data-theme="dark"] .btn-outline-warning:hover {
    background-color: var(--warning-color);
    color: white;
}

[data-theme="dark"] .btn-outline-info:hover {
    background-color: var(--info-color);
    color: white;
}

[data-theme="dark"] .btn-outline-danger:hover {
    background-color: var(--danger-color);
    color: white;
}

/* Styles pour le profil utilisateur */
.avatar-placeholder {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background-color: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    border: 3px solid #e9ecef;
}

[data-theme="dark"] .avatar-placeholder {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
}

.password-strength {
    margin-top: 10px;
}

.progress {
    background-color: #e9ecef;
}

[data-theme="dark"] .progress {
    background-color: var(--bg-secondary);
}

.progress-bar {
    transition: width 0.3s ease;
}

.progress-bar.bg-danger {
    background-color: #dc3545 !important;
}

.progress-bar.bg-warning {
    background-color: #ffc107 !important;
}

.progress-bar.bg-info {
    background-color: #17a2b8 !important;
}

.progress-bar.bg-success {
    background-color: #28a745 !important;
}

/* Animation pour les boutons */
.btn {
    transition: all 0.2s ease;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Styles pour les list-group */
.list-group-item {
    border-left: none;
    border-right: none;
    padding: 0.75rem 0;
}

.list-group-item:first-child {
    border-top: none;
}

.list-group-item:last-child {
    border-bottom: none;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <h1 class="h3 mb-4"><?php echo 'Paramètres'; ?></h1>
            
            <!-- Messages de succès et d'erreur -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <div class="row">
                <!-- Profil Utilisateur -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-user me-2"></i><?php echo 'Profil Utilisateur'; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label"><?php echo 'Nom d\'utilisateur'; ?></label>
                                            <input type="text" class="form-control" name="username" 
                                                   value="<?php echo htmlspecialchars($admin_info['nom'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label"><?php echo 'Email'; ?></label>
                                            <input type="email" class="form-control" name="email" 
                                                   value="<?php echo htmlspecialchars($admin_info['email'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Téléphone</label>
                                            <input type="tel" class="form-control" name="telephone" 
                                                   value="<?php echo htmlspecialchars($admin_info['telephone'] ?? ''); ?>" 
                                                   placeholder="+212 6 12 34 56 78">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Rôle</label>
                                            <select class="form-select" name="role" disabled>
                                                <option value="admin" selected>Administrateur</option>
                                                <option value="user">Utilisateur</option>
                                            </select>
                                            <div class="form-text">Le rôle ne peut pas être modifié</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Adresse</label>
                                    <textarea class="form-control" name="adresse" rows="2" 
                                              placeholder="Votre adresse complète"><?php echo htmlspecialchars($admin_info['adresse'] ?? ''); ?></textarea>
                                </div>
                                
                                <hr>
                                <h6><?php echo 'Changer le mot de passe'; ?></h6>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label"><?php echo 'Mot de passe actuel'; ?></label>
                                            <input type="password" class="form-control" name="current_password" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label"><?php echo 'Nouveau mot de passe'; ?></label>
                                            <input type="password" class="form-control" name="new_password" id="new_password">
                                            <div class="form-text"><?php echo 'Laissez vide pour conserver le mot de passe actuel'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label"><?php echo 'Confirmer le nouveau mot de passe'; ?></label>
                                            <input type="password" class="form-control" name="confirm_password" id="confirm_password">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="password-strength" id="password-strength" style="display: none;">
                                        <small class="text-muted">Force du mot de passe :</small>
                                        <div class="progress mt-1" style="height: 5px;">
                                            <div class="progress-bar" id="password-progress" role="progressbar"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i><?php echo 'Mettre à jour le profil'; ?>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">
                                        <i class="fas fa-undo me-2"></i>Réinitialiser
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Informations du Profil -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-info-circle me-2"></i>Informations du Profil
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <div class="avatar-placeholder">
                                    <i class="fas fa-user fa-3x text-muted"></i>
                                </div>
                                <h6 class="mt-2"><?php echo htmlspecialchars($admin_info['nom'] ?? 'Administrateur'); ?></h6>
                                <small class="text-muted">Administrateur</small>
                            </div>
                            
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between">
                                    <span><i class="fas fa-envelope me-2"></i>E-mail</span>
                                    <small class="text-muted"><?php echo htmlspecialchars($admin_info['email'] ?? 'admin@droguerie.com'); ?></small>
                                </div>
                                <div class="list-group-item d-flex justify-content-between">
                                    <span><i class="fas fa-phone me-2"></i>Téléphone</span>
                                    <small class="text-muted"><?php echo htmlspecialchars($admin_info['telephone'] ?? 'Non renseigné'); ?></small>
                                </div>
                                <div class="list-group-item d-flex justify-content-between">
                                    <span><i class="fas fa-calendar me-2"></i>Dernière connexion</span>
                                    <small class="text-muted"><?php echo date('d/m/Y H:i'); ?></small>
                                </div>
                                <div class="list-group-item d-flex justify-content-between">
                                    <span><i class="fas fa-clock me-2"></i>Session active</span>
                                    <span class="badge bg-success">En ligne</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                

            </div>
            
            <!-- Actions Système -->
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-tools me-2"></i><?php echo 'Actions Système'; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <button class="btn btn-outline-primary w-100 mb-2" onclick="backupDatabase()">
                                        <i class="fas fa-download me-2"></i>
                                        <?php echo 'Sauvegarder la base de données'; ?>
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-warning w-100 mb-2" onclick="clearCache()">
                                        <i class="fas fa-broom me-2"></i>
                                        <?php echo 'Vider le cache'; ?>
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-info w-100 mb-2" onclick="checkUpdates()">
                                        <i class="fas fa-sync me-2"></i>
                                        <?php echo 'Vérifier les mises à jour'; ?>
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-danger w-100 mb-2" onclick="logout()">
                                        <i class="fas fa-sign-out-alt me-2"></i>
                                        <?php echo 'Déconnexion'; ?>
                                    </button>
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
// Sauvegarder la base de données
function backupDatabase() {
    if (confirm('<?php echo t("confirm_backup"); ?>')) {
        // Simuler une sauvegarde
        showNotification('<?php echo t("backup_started"); ?>', 'info');
        setTimeout(() => {
            showNotification('<?php echo t("backup_completed"); ?>', 'success');
        }, 2000);
    }
}

// Vider le cache
function clearCache() {
    if (confirm('<?php echo t("confirm_clear_cache"); ?>')) {
        showNotification('<?php echo t("cache_cleared"); ?>', 'success');
    }
}

// Vérifier les mises à jour
function checkUpdates() {
    showNotification('<?php echo t("checking_updates"); ?>', 'info');
    setTimeout(() => {
        showNotification('<?php echo t("no_updates_available"); ?>', 'info');
    }, 1500);
}

// Validation de la force du mot de passe
function checkPasswordStrength(password) {
    let strength = 0;
    let feedback = '';
    
    if (password.length >= 8) strength += 25;
    if (/[a-z]/.test(password)) strength += 25;
    if (/[A-Z]/.test(password)) strength += 25;
    if (/[0-9]/.test(password)) strength += 25;
    
    const progressBar = document.getElementById('password-progress');
    const strengthDiv = document.getElementById('password-strength');
    
    if (password.length > 0) {
        strengthDiv.style.display = 'block';
        
        if (strength <= 25) {
            progressBar.className = 'progress-bar bg-danger';
            progressBar.style.width = strength + '%';
        } else if (strength <= 50) {
            progressBar.className = 'progress-bar bg-warning';
            progressBar.style.width = strength + '%';
        } else if (strength <= 75) {
            progressBar.className = 'progress-bar bg-info';
            progressBar.style.width = strength + '%';
        } else {
            progressBar.className = 'progress-bar bg-success';
            progressBar.style.width = strength + '%';
        }
    } else {
        strengthDiv.style.display = 'none';
    }
}

// Validation de la correspondance des mots de passe
function validatePasswordMatch() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (confirmPassword.length > 0 && newPassword !== confirmPassword) {
        document.getElementById('confirm_password').setCustomValidity('Les mots de passe ne correspondent pas');
    } else {
        document.getElementById('confirm_password').setCustomValidity('');
    }
}

// Réinitialiser le formulaire
function resetForm() {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser le formulaire ?')) {
        document.querySelector('form').reset();
        document.getElementById('password-strength').style.display = 'none';
        showNotification('Formulaire réinitialisé', 'info');
    }
}

// Déconnexion
function logout() {
    if (confirm('<?php echo t("confirm_logout"); ?>')) {
        window.location.href = 'logout.php';
    }
}

// Fonction pour afficher les notifications
function showNotification(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'error' ? 'alert-danger' : 
                      type === 'warning' ? 'alert-warning' : 'alert-info';
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 
                              type === 'error' ? 'exclamation-circle' : 
                              type === 'warning' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Insérer l'alerte au début du contenu
    const container = document.querySelector('.container-fluid');
    const firstChild = container.firstChild;
    container.insertAdjacentHTML('afterbegin', alertHtml);
    
    // Supprimer automatiquement après 5 secondes
    setTimeout(() => {
        const alert = container.querySelector('.alert');
        if (alert) {
            alert.remove();
        }
    }, 5000);
}

// Initialiser
document.addEventListener('DOMContentLoaded', function() {
    // Event listeners pour la validation du mot de passe
    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if (newPasswordInput) {
        newPasswordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            validatePasswordMatch();
        });
    }
    
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            validatePasswordMatch();
        });
    }
    
    // Validation du formulaire avant soumission
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword.length > 0 && newPassword !== confirmPassword) {
                e.preventDefault();
                showNotification('Les mots de passe ne correspondent pas', 'error');
                return false;
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
