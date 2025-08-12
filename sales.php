<?php
require_once 'includes/functions.php';

// Vérifier l'authentification
requireLogin();

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du token CSRF
    requireCSRFToken();
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_sale') {
        // Vérifier si la requête a déjà été traitée (protection contre la resoumission)
        $requestToken = md5(serialize($_POST));
        if (isset($_SESSION['last_sale_token']) && $_SESSION['last_sale_token'] === $requestToken) {
            $error = 'Cette vente a déjà été traitée.';
        } else {
            $produits_json = $_POST['produits'] ?? '[]';
            $remise = floatval($_POST['remise'] ?? 0);
            $mode_paiement = sanitizeInput($_POST['mode_paiement'] ?? 'espèces');
            
            // Debug: log des données reçues
            error_log("Vente rapide - Données reçues: " . print_r($_POST, true));
            
            // Décoder les produits JSON
            $produits = json_decode($produits_json, true);
            if (!is_array($produits)) {
                $produits = [];
            }
            
            error_log("Vente rapide - Produits décodés: " . print_r($produits, true));
            
            if (!empty($produits)) {
                try {
                    // Début de transaction
                    $db = getDatabase();
                    $db->getConnection()->beginTransaction();
                    
                    // Génération du numéro de vente
                    $numero_vente = generateVenteNumber();
                    
                    // Calcul du total
                    $total = 0;
                    foreach ($produits as $produit) {
                        if (isset($produit['prix_unitaire']) && isset($produit['quantite'])) {
                            $total += $produit['prix_unitaire'] * $produit['quantite'];
                        }
                    }
                    $total_final = $total - $remise;
                    
                    // Insertion de la vente
                    $sql = "INSERT INTO ventes (numero_vente, total, remise, total_final, mode_paiement, utilisateur_id) 
                            VALUES (?, ?, ?, ?, ?, ?)";
                    $vente_id = executeQuery($sql, [
                        $numero_vente, $total, $remise, $total_final, $mode_paiement, 1
                    ]);
                    
                    // Insertion des détails et mise à jour du stock
                    foreach ($produits as $produit) {
                        if (isset($produit['produit_id']) && isset($produit['quantite']) && isset($produit['prix_unitaire'])) {
                            $sql = "INSERT INTO ventes_details (vente_id, produit_id, quantite, prix_unitaire, total_ligne) 
                                    VALUES (?, ?, ?, ?, ?)";
                            executeQuery($sql, [
                                $vente_id, $produit['produit_id'], $produit['quantite'], 
                                $produit['prix_unitaire'], $produit['prix_unitaire'] * $produit['quantite']
                            ]);
                            
                            // Mise à jour du stock
                            $sql = "UPDATE produits SET stock = stock - ? WHERE id = ?";
                            executeQuery($sql, [$produit['quantite'], $produit['produit_id']]);
                        }
                    }
                    
                    $db->getConnection()->commit();
                    $success = 'Vente enregistrée avec succès. Numéro: ' . $numero_vente;
                    
                    // Créer une notification de vente si le montant est important (> 1000 DH)
                    if ($total_final > 1000) {
                        require_once 'includes/notification_functions.php';
                        $clientName = $_POST['client_name'] ?? '';
                        createSalesNotification($vente_id, $total_final, $clientName);
                    }
                    
                    // Stocker le token pour éviter la resoumission
                    $_SESSION['last_sale_token'] = $requestToken;
                    
                    // Rediriger pour éviter la resoumission du formulaire
                    $_SESSION['success_message'] = $success;
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
                    
                } catch (Exception $e) {
                    $db->getConnection()->rollBack();
                    $error = 'Erreur lors de l\'enregistrement de la vente: ' . $e->getMessage();
                }
            } else {
                $error = 'Aucun produit sélectionné.';
            }
        }
    } elseif ($action === 'delete_sale') {
        $sale_id = intval($_POST['sale_id'] ?? 0);
        
        if ($sale_id) {
            try {
                // Début de transaction
                $db = getDatabase();
                $db->getConnection()->beginTransaction();
                
                // Récupérer les détails de la vente pour restaurer le stock
                $sql = "SELECT produit_id, quantite FROM ventes_details WHERE vente_id = ?";
                $saleDetails = fetchAll($sql, [$sale_id]);
                
                // Restaurer le stock pour chaque produit
                foreach ($saleDetails as $detail) {
                    $sql = "UPDATE produits SET stock = stock + ? WHERE id = ?";
                    executeQuery($sql, [$detail['quantite'], $detail['produit_id']]);
                }
                
                // Supprimer les détails de la vente
                $sql = "DELETE FROM ventes_details WHERE vente_id = ?";
                executeQuery($sql, [$sale_id]);
                
                // Supprimer la vente
                $sql = "DELETE FROM ventes WHERE id = ?";
                executeQuery($sql, [$sale_id]);
                
                $db->getConnection()->commit();
                $success = 'Vente supprimée avec succès.';
                
                // Rediriger pour éviter la resoumission
                $_SESSION['success_message'] = $success;
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit();
                
            } catch (Exception $e) {
                $db->getConnection()->rollBack();
                $error = 'Erreur lors de la suppression de la vente: ' . $e->getMessage();
            }
        } else {
            $error = 'ID de vente invalide.';
        }
    }
}

// Récupération des produits pour la vente rapide
$sql = "SELECT p.*, c.nom as categorie_nom 
        FROM produits p 
        JOIN categories c ON p.categorie_id = c.id 
        WHERE p.stock > 0 
        ORDER BY p.nom";
$products = fetchAll($sql);

// Récupération de tout l'historique des ventes avec calcul du profit
$sql = "SELECT v.*, 
               COUNT(vd.id) as items_count,
               COALESCE(SUM(vd.total_ligne), 0) as total_vente,
               COALESCE(SUM(vd.quantite * p.prix_achat), 0) as total_achat,
               COALESCE(SUM(vd.total_ligne), 0) - v.remise - COALESCE(SUM(vd.quantite * p.prix_achat), 0) as profit
        FROM ventes v
        LEFT JOIN ventes_details vd ON v.id = vd.vente_id
        LEFT JOIN produits p ON vd.produit_id = p.id
        GROUP BY v.id, v.numero_vente, v.date_vente, v.total, v.remise, v.total_final, v.mode_paiement, v.utilisateur_id
        ORDER BY v.date_vente DESC";
$recentSales = fetchAll($sql);

include 'includes/header.php';
?>

<style>
/* Dark mode styles for sales page */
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

[data-theme="dark"] .table-hover > tbody > tr:hover > td {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-primary);
}

[data-theme="dark"] .table-hover > tbody > tr:hover > th {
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

[data-theme="dark"] .badge.bg-secondary {
    background-color: var(--bg-tertiary) !important;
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

/* Styles pour la recherche améliorée dans les modals */
.modal .search-container {
    position: relative;
}

.modal .search-container input:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.modal .search-container input.has-results {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

.modal .search-container .btn {
    transition: all 0.2s ease;
}

.modal .search-container .btn:hover {
    background-color: #6c757d;
    border-color: #6c757d;
    color: white;
}

/* Animation pour les suggestions */
.modal-product-suggestions,
.invoice-product-suggestions {
    animation: fadeInUp 0.3s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Styles pour les éléments de suggestion */
.modal-product-suggestions .list-group-item,
.invoice-product-suggestions .list-group-item {
    cursor: pointer;
    border-left: 3px solid transparent;
}

.modal-product-suggestions .list-group-item:hover,
.invoice-product-suggestions .list-group-item:hover {
    border-left-color: #007bff;
    background-color: #f8f9fa;
}

/* Badge de stock amélioré */
.badge.small {
    font-size: 0.7em;
    padding: 0.25em 0.5em;
}

[data-theme="dark"] .btn-outline-danger {
    color: var(--danger-color);
    border-color: var(--danger-color);
}

[data-theme="dark"] .btn-outline-danger:hover {
    background-color: var(--danger-color);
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

/* Fix for product suggestions */
[data-theme="dark"] .product-suggestions,
[data-theme="dark"] .modal-product-suggestions {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

[data-theme="dark"] .product-suggestions .list-group-item,
[data-theme="dark"] .modal-product-suggestions .list-group-item {
    background-color: var(--card-bg);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .product-suggestions .list-group-item:hover,
[data-theme="dark"] .modal-product-suggestions .list-group-item:hover {
    background-color: var(--bg-tertiary);
    color: var(--text-primary);
}

[data-theme="dark"] .product-suggestions .list-group-item strong,
[data-theme="dark"] .modal-product-suggestions .list-group-item strong {
    color: var(--text-primary);
}

[data-theme="dark"] .product-suggestions .list-group-item small,
[data-theme="dark"] .modal-product-suggestions .list-group-item small {
    color: var(--text-secondary);
}

/* Fix for selected products cards */
[data-theme="dark"] .card.mb-2 {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
}

[data-theme="dark"] .card.mb-2 .card-body {
    background-color: var(--card-bg);
    color: var(--text-primary);
}

[data-theme="dark"] .card.mb-2 strong {
    color: var(--text-primary);
}

[data-theme="dark"] .card.mb-2 small {
    color: var(--text-secondary);
}

/* Fix for alert info */
[data-theme="dark"] .alert-info {
    background-color: rgba(23, 162, 184, 0.1);
    border-color: var(--info-color);
    color: var(--info-color);
}

[data-theme="dark"] .alert-info strong {
    color: var(--info-color);
}

/* Fix for alert success */
[data-theme="dark"] .alert-success {
    background-color: rgba(40, 167, 69, 0.1);
    border-color: var(--success-color);
    color: var(--success-color);
}

[data-theme="dark"] .alert-success strong {
    color: var(--success-color);
}

/* Fix for alert danger */
[data-theme="dark"] .alert-danger {
    background-color: rgba(220, 53, 69, 0.1);
    border-color: var(--danger-color);
    color: var(--danger-color);
}

[data-theme="dark"] .alert-danger strong {
    color: var(--danger-color);
}

/* Fix for table responsive */
[data-theme="dark"] .table-responsive {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
}

/* Fix for search and filter card */
[data-theme="dark"] .card.mb-4 {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
}

[data-theme="dark"] .card.mb-4 .card-body {
    background-color: var(--card-bg);
    color: var(--text-primary);
}

/* Additional modal fixes */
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

/* Fix for button groups */
[data-theme="dark"] .btn-group .btn {
    border-color: var(--border-color);
}

[data-theme="dark"] .btn-group .btn:hover {
    background-color: var(--bg-tertiary);
}

/* Fix for table header icons */
[data-theme="dark"] .card-header i {
    color: var(--text-primary);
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

/* Fix for disabled buttons */
[data-theme="dark"] .btn.disabled {
    background-color: var(--bg-tertiary);
    color: var(--text-secondary);
    border-color: var(--border-color);
}

/* Fix for sale summary card */
[data-theme="dark"] .card .card-header h6 {
    color: var(--text-primary);
}

[data-theme="dark"] .card .card-body h5 {
    color: var(--text-primary);
}

[data-theme="dark"] .card .card-body h6 {
    color: var(--text-primary);
}

/* Fix for product search suggestions */
[data-theme="dark"] .position-absolute {
    background-color: var(--card-bg);
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

/* Fix for list group items */
[data-theme="dark"] .list-group-item-action {
    background-color: var(--card-bg);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .list-group-item-action:hover {
    background-color: var(--bg-tertiary);
    color: var(--text-primary);
}

[data-theme="dark"] .list-group-item-action:focus {
    background-color: var(--bg-tertiary);
    color: var(--text-primary);
}

/* Fix for text end alignment */
[data-theme="dark"] .text-end {
    color: var(--text-primary);
}

/* Fix for mx-2 spacing */
[data-theme="dark"] .mx-2 {
    color: var(--text-primary);
}

/* Fix for me-2 spacing */
[data-theme="dark"] .me-2 {
    color: var(--text-primary);
}

/* Fix for mb-1 spacing */
[data-theme="dark"] .mb-1 {
    color: var(--text-primary);
}

/* Fix for mb-0 spacing */
[data-theme="dark"] .mb-0 {
    color: var(--text-primary);
}

/* Fix for JavaScript-generated content */
[data-theme="dark"] .product-suggestions {
    background-color: var(--card-bg) !important;
    border: 1px solid var(--border-color) !important;
    box-shadow: var(--shadow) !important;
}

[data-theme="dark"] .modal-product-suggestions {
    background-color: var(--card-bg) !important;
    border: 1px solid var(--border-color) !important;
    box-shadow: var(--shadow) !important;
}

[data-theme="dark"] .product-suggestions .list-group-item,
[data-theme="dark"] .modal-product-suggestions .list-group-item {
    background-color: var(--card-bg) !important;
    border-color: var(--border-color) !important;
    color: var(--text-primary) !important;
}

[data-theme="dark"] .product-suggestions .list-group-item:hover,
[data-theme="dark"] .modal-product-suggestions .list-group-item:hover {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-primary) !important;
}

[data-theme="dark"] .product-suggestions .list-group-item strong,
[data-theme="dark"] .modal-product-suggestions .list-group-item strong {
    color: var(--text-primary) !important;
}

[data-theme="dark"] .product-suggestions .list-group-item small,
[data-theme="dark"] .modal-product-suggestions .list-group-item small {
    color: var(--text-secondary) !important;
}

/* Fix for dynamically created cards */
[data-theme="dark"] .card.mb-2 {
    background-color: var(--card-bg) !important;
    border: 1px solid var(--border-color) !important;
}

[data-theme="dark"] .card.mb-2 .card-body {
    background-color: var(--card-bg) !important;
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mb-2 strong {
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mb-2 small {
    color: var(--text-secondary) !important;
}

/* Fix for dynamically created alerts */
[data-theme="dark"] .alert-info {
    background-color: rgba(23, 162, 184, 0.1) !important;
    border-color: var(--info-color) !important;
    color: var(--info-color) !important;
}

[data-theme="dark"] .alert-info strong {
    color: var(--info-color) !important;
}

/* Fix for dynamically created buttons */
[data-theme="dark"] .btn-group .btn {
    border-color: var(--border-color) !important;
}

[data-theme="dark"] .btn-group .btn:hover {
    background-color: var(--bg-tertiary) !important;
}

[data-theme="dark"] .btn-group .btn.disabled {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-secondary) !important;
    border-color: var(--border-color) !important;
}

/* Fix for dynamically created spans */
[data-theme="dark"] .btn-group .btn.disabled {
    color: var(--text-primary) !important;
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

/* Fix for dynamically created total cards */
[data-theme="dark"] .card.mt-3 {
    background-color: var(--card-bg) !important;
    border: 1px solid var(--border-color) !important;
}

[data-theme="dark"] .card.mt-3 .card-body {
    background-color: var(--card-bg) !important;
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mt-3 h5 {
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mt-3 strong {
    color: var(--text-primary) !important;
}

/* Fix for dynamically created product cards */
[data-theme="dark"] .card.mb-2 .card-body .d-flex {
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mb-2 .card-body .d-flex strong {
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mb-2 .card-body .d-flex small {
    color: var(--text-secondary) !important;
}

/* Fix for dynamically created buttons in cards */
[data-theme="dark"] .card.mb-2 .btn-group .btn {
    background-color: var(--bg-secondary) !important;
    border-color: var(--border-color) !important;
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mb-2 .btn-group .btn:hover {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-primary) !important;
}

[data-theme="dark"] .card.mb-2 .btn-group .btn.disabled {
    background-color: var(--bg-tertiary) !important;
    color: var(--text-secondary) !important;
    border-color: var(--border-color) !important;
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

/* Styles pour la liste des produits vendus */
.sale-products-list {
    max-height: 150px;
    overflow-y: auto;
    padding: 4px 0;
}

.sale-product-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 2px 0;
    border-bottom: 1px solid rgba(0,0,0,0.1);
    font-size: 0.8rem;
    line-height: 1.2;
}

.sale-product-item:last-child {
    border-bottom: none;
}

.sale-product-item .product-name {
    font-weight: 500;
    flex: 1;
    margin-right: 8px;
    color: var(--text-primary);
}

.sale-product-item .product-quantity {
    margin-right: 8px;
    font-size: 0.7rem;
    padding: 2px 6px;
    background-color: var(--primary-color);
    color: white;
    border-radius: 12px;
    font-weight: 600;
}

.sale-product-item .product-price {
    font-weight: 600;
    color: var(--primary-color);
    min-width: 70px;
    text-align: right;
    font-size: 0.8rem;
}

[data-theme="dark"] .sale-product-item {
    border-bottom-color: rgba(255,255,255,0.1);
}

[data-theme="dark"] .sale-product-item .product-name {
    color: var(--text-primary);
}

[data-theme="dark"] .sale-product-item .product-price {
    color: var(--primary-color);
}

[data-theme="dark"] .sale-product-item .product-quantity {
    background-color: var(--primary-color);
    color: white;
}

/* Responsive pour les petits écrans */
@media (max-width: 768px) {
    .sale-product-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
        padding: 4px 0;
    }
    
    .sale-product-item .product-quantity {
        margin-right: 0;
        align-self: flex-start;
    }
    
    .sale-product-item .product-price {
        text-align: left;
        align-self: flex-end;
    }
}
</style>

<!-- Messages de succès et d'erreur -->
<?php 
// Récupérer le message de succès depuis la session
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Supprimer le message après l'avoir affiché
}
?>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- En-tête avec actions -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><?php echo 'Ventes'; ?></h1>
        <p class="text-muted"><?php echo 'Gérer les ventes'; ?></p>
    </div>
    <div>
        <button type="button" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addSaleModal">
            <i class="fas fa-plus me-2"></i>Ajouter une vente
        </button>
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createInvoiceModal">
            <i class="fas fa-file-invoice me-2"></i>Création de facture
        </button>
    </div>
</div>

<!-- Statistiques rapides -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon sales me-3">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Ventes du jour'; ?></h6>
                    <h4 class="mb-0"><?php echo formatCurrency(getTodaySales()); ?></h4>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon profit me-3">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Ventes mensuelles'; ?></h6>
                    <?php
                    $sql = "SELECT COALESCE(SUM(total_final), 0) as total FROM ventes WHERE MONTH(date_vente) = MONTH(CURDATE()) AND YEAR(date_vente) = YEAR(CURDATE())";
                    $monthlySales = fetchOne($sql)['total'];
                    ?>
                    <h4 class="mb-0"><?php echo formatCurrency($monthlySales); ?></h4>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon stock me-3">
                    <i class="fas fa-box"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Total produits'; ?></h6>
                    <?php
                    $sql = "SELECT COUNT(*) as total FROM produits WHERE stock > 0";
                    $totalProducts = fetchOne($sql)['total'];
                    ?>
                    <h4 class="mb-0"><?php echo $totalProducts; ?></h4>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon credits me-3">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1"><?php echo 'Total ventes'; ?></h6>
                    <?php
                    $sql = "SELECT COUNT(*) as total FROM ventes";
                    $totalSales = fetchOne($sql)['total'];
                    ?>
                    <h4 class="mb-0"><?php echo $totalSales; ?></h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tableau des ventes développé -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>
                    Historique complet des ventes
                    <span class="badge bg-primary ms-2" id="sales-count"><?php echo count($recentSales); ?></span>
                </h5>
            <div class="d-flex gap-2">
                <div class="search-container">
                    <input type="search" class="form-control form-control-sm search-input" 
                           placeholder="Rechercher des ventes..." 
                           style="width: 250px;">
                </div>
                <button class="btn btn-sm btn-outline-primary btn-refresh" title="Actualiser">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($recentSales)): ?>
            <div class="text-center text-muted py-4">
                <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                <p><?php echo 'Aucune vente'; ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="sales-table">
                    <thead>
                        <tr>
                            <th><?php echo 'Date'; ?></th>
                            <th><?php echo 'Numéro'; ?></th>
                            <th>Produits vendus</th>
                            <th>Total Vente</th>
                            <th>Remise</th>
                            <th>Total Final</th>
                            <th>Profit</th>
                            <th>Marge %</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSales as $sale): ?>
                            <?php 
                            // Récupérer les détails des produits de cette vente
                            $saleProducts = getSaleProducts($sale['id']);
                            ?>
                            <tr>
                                <td><?php echo formatDateTime($sale['date_vente']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($sale['numero_vente']); ?></strong>
                                </td>
                                <td>
                                    <?php if (!empty($saleProducts)): ?>
                                        <div class="sale-products-list">
                                            <?php foreach ($saleProducts as $product): ?>
                                                <div class="sale-product-item">
                                                    <span class="product-name"><?php echo htmlspecialchars($product['produit_nom']); ?></span>
                                                    <span class="product-quantity badge bg-primary">x<?php echo $product['quantite']; ?></span>
                                                    <span class="product-price"><?php echo formatCurrency($product['total_ligne']); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Aucun produit</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatCurrency($sale['total_vente'] ?? $sale['total']); ?></td>
                                <td><?php echo formatCurrency($sale['remise']); ?></td>
                                <td><strong><?php echo formatCurrency($sale['total_final']); ?></strong></td>
                                <td>
                                    <?php 
                                    $profit = $sale['profit'] ?? 0;
                                    $profitClass = $profit >= 0 ? 'text-success' : 'text-danger';
                                    ?>
                                    <span class="<?php echo $profitClass; ?>">
                                        <strong><?php echo formatCurrency($profit); ?></strong>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $marge = 0;
                                    if (($sale['total_vente'] ?? $sale['total']) > 0) {
                                        $marge = ($profit / ($sale['total_vente'] ?? $sale['total'])) * 100;
                                    }
                                    $margeClass = $marge >= 0 ? 'text-success' : 'text-danger';
                                    ?>
                                    <span class="<?php echo $margeClass; ?>">
                                        <strong><?php echo number_format($marge, 1); ?>%</strong>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-danger" 
                                                onclick="deleteSale(<?php echo $sale['id']; ?>, '<?php echo htmlspecialchars($sale['numero_vente']); ?>')"
                                                title="Supprimer cette vente">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Ajouter une Vente -->
<div class="modal fade" id="addSaleModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus me-2"></i>Ajouter une vente
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addSaleForm">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="modal_product_search" class="form-label">Rechercher un produit</label>
                                <div class="position-relative">
                                    <input type="text" class="form-control" id="modal_product_search" 
                                           placeholder="Rechercher par nom ou code-barres"
                                           style="padding-right: 35px;">
                                    <button type="button" class="btn btn-sm btn-outline-secondary position-absolute" 
                                            style="right: 5px; top: 50%; transform: translateY(-50%); z-index: 10;"
                                            onclick="clearModalSearch(this)" title="Effacer la recherche">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <small class="text-muted" id="modal-search-info" style="display: none;">
                                    <i class="fas fa-search"></i> <span id="modal-search-count">0</span> produit(s) trouvé(s)
                                </small>
                            </div>
                            
                            <div id="modal_selected_products" class="mb-3">
                                <!-- Produits sélectionnés -->
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Résumé de la vente</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="modal_remise" class="form-label">Remise</label>
                                        <input type="number" step="0.01" class="form-control currency-input" id="modal_remise" value="0">
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="button" class="btn btn-success" id="finalizeSaleButton">
                                            <i class="fas fa-check me-2"></i>Finaliser la vente
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Création de Facture -->
<div class="modal fade" id="createInvoiceModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-file-invoice me-2"></i>Création de facture
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="createInvoiceForm">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="invoice_product_search" class="form-label">Rechercher un produit</label>
                                <div class="position-relative">
                                    <input type="text" class="form-control" id="invoice_product_search" 
                                           placeholder="Rechercher par nom ou code-barres"
                                           style="padding-right: 35px;">
                                    <button type="button" class="btn btn-sm btn-outline-secondary position-absolute" 
                                            style="right: 5px; top: 50%; transform: translateY(-50%); z-index: 10;"
                                            onclick="clearInvoiceSearch(this)" title="Effacer la recherche">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <small class="text-muted" id="invoice-search-info" style="display: none;">
                                    <i class="fas fa-search"></i> <span id="invoice-search-count">0</span> produit(s) trouvé(s)
                                </small>
                            </div>
                            
                            <div id="invoice_selected_products" class="mb-3">
                                <!-- Produits sélectionnés pour la facture -->
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Résumé de la facture</h6>
                                </div>
                                <div class="card-body">
                                    <!-- Informations du client -->
                                    <div class="mb-3">
                                        <label for="invoice_client_name" class="form-label">Nom du client (optionnel)</label>
                                        <input type="text" class="form-control" id="invoice_client_name" 
                                               placeholder="Nom et prénom du client">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="invoice_client_phone" class="form-label">Téléphone du client (optionnel)</label>
                                        <input type="tel" class="form-control" id="invoice_client_phone" 
                                               placeholder="Numéro de téléphone">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="invoice_remise" class="form-label">Remise</label>
                                        <input type="number" step="0.01" class="form-control currency-input" id="invoice_remise" value="0">
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-success" onclick="generateInvoicePDF()">
                                            <i class="fas fa-file-pdf me-2"></i>Générer PDF
                                        </button>
                                        <button type="button" class="btn btn-primary" onclick="previewInvoice()">
                                            <i class="fas fa-eye me-2"></i>Aperçu
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Form de vente -->
<form id="saleForm" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="add_sale">
    <input type="hidden" name="produits" id="produitsData">
    <input type="hidden" name="remise" id="remiseData">
</form>

<!-- Form de suppression de vente -->
<form id="deleteSaleForm" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="delete_sale">
    <input type="hidden" name="sale_id" id="deleteSaleId">
</form>

<script>
// Variables globales
let modalSelectedProducts = [];
let invoiceSelectedProducts = [];

// Recherche de produits pour le modal
document.addEventListener('DOMContentLoaded', function() {
    const modalProductSearch = document.getElementById('modal_product_search');
    if (modalProductSearch) {
        modalProductSearch.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const products = <?php echo json_encode($products); ?>;
            
            // Supprimer les suggestions existantes
            const existingSuggestions = document.querySelector('.modal-product-suggestions');
            if (existingSuggestions) {
                existingSuggestions.remove();
            }
            
            // Mettre à jour les informations de recherche
            updateModalSearchInfo(searchTerm, products);
            
            // Afficher les suggestions seulement si on a au moins 1 caractère
            if (searchTerm.length >= 1) {
                const filteredProducts = products.filter(product => 
                    product.nom.toLowerCase().includes(searchTerm) ||
                    (product.code_barres && product.code_barres.toLowerCase().includes(searchTerm))
                );
                
                if (filteredProducts.length > 0) {
                    showModalProductSuggestions(filteredProducts);
                }
            }
            
            // Ajouter des effets visuels
            addSearchVisualEffects(this, searchTerm);
        });
        
        // Ajouter les raccourcis clavier
        modalProductSearch.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.dispatchEvent(new Event('input'));
                this.blur();
            }
        });
        
        // Ajouter les effets de focus
        modalProductSearch.addEventListener('focus', function() {
            this.style.borderColor = '#007bff';
            this.style.boxShadow = '0 0 0 0.2rem rgba(0, 123, 255, 0.25)';
        });
        
        modalProductSearch.addEventListener('blur', function() {
            if (this.value.length === 0) {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            }
        });
    }
    
    // Recherche de produits pour le modal de facture
    const invoiceProductSearch = document.getElementById('invoice_product_search');
    if (invoiceProductSearch) {
        invoiceProductSearch.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const products = <?php echo json_encode($products); ?>;
            
            // Supprimer les suggestions existantes
            const existingSuggestions = document.querySelector('.invoice-product-suggestions');
            if (existingSuggestions) {
                existingSuggestions.remove();
            }
            
            // Mettre à jour les informations de recherche
            updateInvoiceSearchInfo(searchTerm, products);
            
            // Afficher les suggestions seulement si on a au moins 1 caractère
            if (searchTerm.length >= 1) {
                const filteredProducts = products.filter(product => 
                    product.nom.toLowerCase().includes(searchTerm) ||
                    (product.code_barres && product.code_barres.toLowerCase().includes(searchTerm))
                );
                
                if (filteredProducts.length > 0) {
                    showInvoiceProductSuggestions(filteredProducts);
                }
            }
            
            // Ajouter des effets visuels
            addSearchVisualEffects(this, searchTerm);
        });
        
        // Ajouter les raccourcis clavier
        invoiceProductSearch.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.dispatchEvent(new Event('input'));
                this.blur();
            }
        });
        
        // Ajouter les effets de focus
        invoiceProductSearch.addEventListener('focus', function() {
            this.style.borderColor = '#007bff';
            this.style.boxShadow = '0 0 0 0.2rem rgba(0, 123, 255, 0.25)';
        });
        
        invoiceProductSearch.addEventListener('blur', function() {
            if (this.value.length === 0) {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            }
        });
    }
    
    // Réinitialiser le modal quand il s'ouvre
    const addSaleModal = document.getElementById('addSaleModal');
    if (addSaleModal) {
        addSaleModal.addEventListener('show.bs.modal', function() {
            modalSelectedProducts = [];
            updateModalSelectedProductsDisplay();
            document.getElementById('modal_product_search').value = '';
            document.getElementById('modal_remise').value = '0';
            
            // Réinitialiser les informations de recherche
            const searchInfo = document.getElementById('modal-search-info');
            if (searchInfo) {
                searchInfo.style.display = 'none';
            }
        });
    }
    
    // Réinitialiser le modal de facture quand il s'ouvre
    const createInvoiceModal = document.getElementById('createInvoiceModal');
    if (createInvoiceModal) {
        createInvoiceModal.addEventListener('show.bs.modal', function() {
            invoiceSelectedProducts = [];
            updateInvoiceSelectedProductsDisplay();
            document.getElementById('invoice_product_search').value = '';
            document.getElementById('invoice_client_name').value = '';
            document.getElementById('invoice_client_phone').value = '';
            document.getElementById('invoice_remise').value = '0';
            
            // Réinitialiser les informations de recherche
            const searchInfo = document.getElementById('invoice-search-info');
            if (searchInfo) {
                searchInfo.style.display = 'none';
            }
        });
    }

    // Gérer le bouton Finaliser la vente
    const finalizeSaleButton = document.getElementById('finalizeSaleButton');
    if (finalizeSaleButton) {
        finalizeSaleButton.addEventListener('click', function() {
            processModalSale();
        });
    }
});

function showModalProductSuggestions(products) {
    const existingSuggestions = document.querySelector('.modal-product-suggestions');
    if (existingSuggestions) {
        existingSuggestions.remove();
    }
    
    const suggestions = document.createElement('div');
    suggestions.className = 'modal-product-suggestions list-group position-absolute';
    suggestions.style.zIndex = '1000';
    suggestions.style.width = '100%';
    suggestions.style.maxHeight = '300px';
    suggestions.style.overflowY = 'auto';
    suggestions.style.borderRadius = '0.375rem';
    suggestions.style.boxShadow = '0 0.5rem 1rem rgba(0, 0, 0, 0.15)';
    suggestions.style.border = '1px solid #dee2e6';
    
    products.forEach(product => {
        const item = document.createElement('a');
        item.href = '#';
        item.className = 'list-group-item list-group-item-action';
        item.style.transition = 'all 0.2s ease';
        item.style.border = 'none';
        item.style.borderBottom = '1px solid #f8f9fa';
        
        // Déterminer la classe de stock
        let stockClass = 'bg-success';
        if (product.stock <= product.seuil_alerte) {
            stockClass = product.stock == 0 ? 'bg-danger' : 'bg-warning';
        }
        
        item.innerHTML = `
            <div class="d-flex justify-content-between align-items-center">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center">
                        <strong class="me-2">${product.nom}</strong>
                        <span class="badge ${stockClass} small">${product.stock}</span>
                    </div>
                    <small class="text-muted d-block">
                        <i class="fas fa-tag me-1"></i>${product.categorie_nom || 'Sans catégorie'}
                        ${product.code_barres ? `<br><i class="fas fa-barcode me-1"></i>${product.code_barres}` : ''}
                    </small>
                </div>
                <div class="text-end ms-3">
                    <strong class="text-primary">${formatCurrency(product.prix_vente)}</strong>
                </div>
            </div>
        `;
        
        item.addEventListener('click', function(e) {
            e.preventDefault();
            addProductToModalSale(product);
            suggestions.remove();
            document.getElementById('modal_product_search').value = '';
            document.getElementById('modal_product_search').dispatchEvent(new Event('input'));
        });
        
        item.addEventListener('mouseenter', function() {
            this.style.backgroundColor = '#f8f9fa';
            this.style.transform = 'translateX(2px)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
            this.style.transform = '';
        });
        
        suggestions.appendChild(item);
    });
    
    const searchContainer = document.getElementById('modal_product_search').parentNode;
    searchContainer.style.position = 'relative';
    searchContainer.appendChild(suggestions);
}

function addProductToModalSale(product) {
    const existingIndex = modalSelectedProducts.findIndex(p => p.produit_id === product.id);
    
    if (existingIndex >= 0) {
        const newQuantity = modalSelectedProducts[existingIndex].quantite + 1;
        if (newQuantity <= product.stock) {
            modalSelectedProducts[existingIndex].quantite = newQuantity;
            modalSelectedProducts[existingIndex].total = modalSelectedProducts[existingIndex].prix_unitaire * newQuantity;
        } else {
            alert('Stock insuffisant pour ce produit');
            return;
        }
    } else {
        modalSelectedProducts.push({
            produit_id: product.id,
            nom: product.nom,
            prix_unitaire: parseFloat(product.prix_vente),
            quantite: 1,
            total: parseFloat(product.prix_vente),
            stock: product.stock
        });
    }
    
    updateModalSelectedProductsDisplay();
}

function updateModalSelectedProductsDisplay() {
    const container = document.getElementById('modal_selected_products');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (modalSelectedProducts.length === 0) {
        container.innerHTML = '<p class="text-muted text-center">Aucun produit sélectionné</p>';
        return;
    }
    
    let total = 0;
    
    modalSelectedProducts.forEach((product, index) => {
        total += product.total;
        
        const productDiv = document.createElement('div');
        productDiv.className = 'card mb-2';
        productDiv.innerHTML = `
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${product.nom}</h6>
                        <small class="text-muted">${formatCurrency(product.prix_unitaire)} x <input type="number" class="form-control form-control-sm d-inline-block" style="width: 60px;" value="${product.quantite}" min="1" max="${product.stock}" onchange="updateModalQuantityInput(${index}, this.value)"></small>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="text-end me-2">
                            <strong>${formatCurrency(product.total)}</strong>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeModalProduct(${index})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        container.appendChild(productDiv);
    });
    
    // Afficher le total
    const totalDiv = document.createElement('div');
    totalDiv.className = 'card mt-3';
    totalDiv.innerHTML = `
        <div class="card-body">
            <h5 class="text-end mb-0">Total: <strong>${formatCurrency(total)}</strong></h5>
        </div>
    `;
    container.appendChild(totalDiv);
}

function updateModalQuantityInput(index, newQuantity) {
    const product = modalSelectedProducts[index];
    const quantity = parseInt(newQuantity);
    
    if (quantity > 0 && quantity <= product.stock) {
        product.quantite = quantity;
        product.total = product.prix_unitaire * quantity;
        updateModalSelectedProductsDisplay();
    } else if (quantity <= 0) {
        removeModalProduct(index);
    } else {
        alert('Stock insuffisant pour ce produit');
        // Remettre la quantité précédente
        updateModalSelectedProductsDisplay();
    }
}

function removeModalProduct(index) {
    modalSelectedProducts.splice(index, 1);
    updateModalSelectedProductsDisplay();
}

function processModalSale() {
    // Empêcher la resoumission
    const submitButton = document.getElementById('finalizeSaleButton');
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Traitement...';
    }
    
    if (modalSelectedProducts.length === 0) {
        alert('Aucun produit sélectionné');
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="fas fa-check me-2"></i>Finaliser la vente';
        }
        return;
    }
    
    const remise = parseFloat(document.getElementById('modal_remise').value) || 0;
    
    let total = 0;
    modalSelectedProducts.forEach(product => {
        total += product.total;
    });
    
    if (remise > total) {
        alert('La remise ne peut pas dépasser le total');
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="fas fa-check me-2"></i>Finaliser la vente';
        }
        return;
    }
    
    const produitsData = JSON.stringify(modalSelectedProducts);
    document.getElementById('produitsData').value = produitsData;
    document.getElementById('remiseData').value = remise;
    
    // Soumettre le formulaire
    document.getElementById('saleForm').submit();
}

function printSale(saleId) {
    const printWindow = window.open(`print_sale.php?id=${saleId}`, '_blank');
    printWindow.print();
}

function deleteSale(saleId, saleNumber) {
    if (confirm('Êtes-vous sûr de vouloir supprimer la vente "' + saleNumber + '" ?\n\nCette action est irréversible et restaurera le stock des produits vendus.')) {
        document.getElementById('deleteSaleId').value = saleId;
        document.getElementById('deleteSaleForm').submit();
    }
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-MA', {
        style: 'currency',
        currency: 'MAD'
    }).format(amount);
}

// Fermer les suggestions quand on clique ailleurs
document.addEventListener('click', function(e) {
    if (!e.target.closest('.modal-product-suggestions') && !e.target.closest('#modal_product_search')) {
        const suggestions = document.querySelector('.modal-product-suggestions');
        if (suggestions) {
            suggestions.remove();
        }
    }
    if (!e.target.closest('.invoice-product-suggestions') && !e.target.closest('#invoice_product_search')) {
        const suggestions = document.querySelector('.invoice-product-suggestions');
        if (suggestions) {
            suggestions.remove();
        }
    }
});

// Fonctions pour la création de facture
function showInvoiceProductSuggestions(products) {
    const existingSuggestions = document.querySelector('.invoice-product-suggestions');
    if (existingSuggestions) {
        existingSuggestions.remove();
    }
    
    const suggestions = document.createElement('div');
    suggestions.className = 'invoice-product-suggestions list-group position-absolute';
    suggestions.style.zIndex = '1000';
    suggestions.style.width = '100%';
    suggestions.style.maxHeight = '300px';
    suggestions.style.overflowY = 'auto';
    suggestions.style.borderRadius = '0.375rem';
    suggestions.style.boxShadow = '0 0.5rem 1rem rgba(0, 0, 0, 0.15)';
    suggestions.style.border = '1px solid #dee2e6';
    
    products.forEach(product => {
        const item = document.createElement('a');
        item.href = '#';
        item.className = 'list-group-item list-group-item-action';
        item.style.transition = 'all 0.2s ease';
        item.style.border = 'none';
        item.style.borderBottom = '1px solid #f8f9fa';
        
        // Déterminer la classe de stock
        let stockClass = 'bg-success';
        if (product.stock <= product.seuil_alerte) {
            stockClass = product.stock == 0 ? 'bg-danger' : 'bg-warning';
        }
        
        item.innerHTML = `
            <div class="d-flex justify-content-between align-items-center">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center">
                        <strong class="me-2">${product.nom}</strong>
                        <span class="badge ${stockClass} small">${product.stock}</span>
                    </div>
                    <small class="text-muted d-block">
                        <i class="fas fa-tag me-1"></i>${product.categorie_nom || 'Sans catégorie'}
                        ${product.code_barres ? `<br><i class="fas fa-barcode me-1"></i>${product.code_barres}` : ''}
                    </small>
                </div>
                <div class="text-end ms-3">
                    <strong class="text-primary">${formatCurrency(product.prix_vente)}</strong>
                </div>
            </div>
        `;
        
        item.addEventListener('click', function(e) {
            e.preventDefault();
            addProductToInvoice(product);
            suggestions.remove();
            document.getElementById('invoice_product_search').value = '';
            document.getElementById('invoice_product_search').dispatchEvent(new Event('input'));
        });
        
        item.addEventListener('mouseenter', function() {
            this.style.backgroundColor = '#f8f9fa';
            this.style.transform = 'translateX(2px)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
            this.style.transform = '';
        });
        
        suggestions.appendChild(item);
    });
    
    const searchContainer = document.getElementById('invoice_product_search').parentNode;
    searchContainer.style.position = 'relative';
    searchContainer.appendChild(suggestions);
}

function addProductToInvoice(product) {
    const existingIndex = invoiceSelectedProducts.findIndex(p => p.produit_id === product.id);
    
    if (existingIndex >= 0) {
        const newQuantity = invoiceSelectedProducts[existingIndex].quantite + 1;
        invoiceSelectedProducts[existingIndex].quantite = newQuantity;
        invoiceSelectedProducts[existingIndex].total = invoiceSelectedProducts[existingIndex].prix_unitaire * newQuantity;
    } else {
        invoiceSelectedProducts.push({
            produit_id: product.id,
            nom: product.nom,
            prix_unitaire: parseFloat(product.prix_vente),
            quantite: 1,
            total: parseFloat(product.prix_vente)
        });
    }
    
    updateInvoiceSelectedProductsDisplay();
}

function updateInvoiceSelectedProductsDisplay() {
    const container = document.getElementById('invoice_selected_products');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (invoiceSelectedProducts.length === 0) {
        container.innerHTML = '<p class="text-muted text-center">Aucun produit sélectionné</p>';
        return;
    }
    
    let total = 0;
    
    invoiceSelectedProducts.forEach((product, index) => {
        total += product.total;
        
        const productDiv = document.createElement('div');
        productDiv.className = 'card mb-2';
        productDiv.innerHTML = `
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${product.nom}</h6>
                        <div class="row">
                            <div class="col-4">
                                <label class="form-label small">Quantité:</label>
                                <input type="number" class="form-control form-control-sm" value="${product.quantite}" min="1" onchange="updateInvoiceQuantityInput(${index}, this.value)">
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Prix unitaire:</label>
                                <input type="number" step="0.01" class="form-control form-control-sm" value="${product.prix_unitaire}" min="0" onchange="updateInvoicePriceInput(${index}, this.value)">
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Total:</label>
                                <div class="form-control form-control-sm bg-light">${formatCurrency(product.total)}</div>
                            </div>
                        </div>
                    </div>
                    <div class="ms-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeInvoiceProduct(${index})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        container.appendChild(productDiv);
    });
    
    // Afficher le total
    const totalDiv = document.createElement('div');
    totalDiv.className = 'card mt-3';
    totalDiv.innerHTML = `
        <div class="card-body">
            <h5 class="text-end mb-0">Total: <strong>${formatCurrency(total)}</strong></h5>
        </div>
    `;
    container.appendChild(totalDiv);
}

function updateInvoiceQuantityInput(index, newQuantity) {
    const product = invoiceSelectedProducts[index];
    const quantity = parseInt(newQuantity);
    
    if (quantity > 0) {
        product.quantite = quantity;
        product.total = product.prix_unitaire * quantity;
        updateInvoiceSelectedProductsDisplay();
    } else if (quantity <= 0) {
        removeInvoiceProduct(index);
    }
}

function updateInvoicePriceInput(index, newPrice) {
    const product = invoiceSelectedProducts[index];
    const price = parseFloat(newPrice);
    
    if (price >= 0) {
        product.prix_unitaire = price;
        product.total = price * product.quantite;
        updateInvoiceSelectedProductsDisplay();
    }
}

function removeInvoiceProduct(index) {
    invoiceSelectedProducts.splice(index, 1);
    updateInvoiceSelectedProductsDisplay();
}

function generateInvoicePDF() {
    if (invoiceSelectedProducts.length === 0) {
        alert('Aucun produit sélectionné');
        return;
    }
    
    const remise = parseFloat(document.getElementById('invoice_remise').value) || 0;
    let total = 0;
    invoiceSelectedProducts.forEach(product => {
        total += product.total;
    });
    
    if (remise > total) {
        alert('La remise ne peut pas dépasser le total');
        return;
    }
    
    const invoiceData = {
        produits: invoiceSelectedProducts,
        remise: remise,
        total: total,
        total_final: total - remise,
        date: new Date().toISOString().split('T')[0],
        numero_facture: 'FACT-' + Date.now().toString().slice(-6),
        client_name: document.getElementById('invoice_client_name').value.trim(),
        client_phone: document.getElementById('invoice_client_phone').value.trim()
    };
    
    // Déterminer l'espacement en fonction du nombre de produits
    const productCount = invoiceSelectedProducts.length;
    const spacingClass = productCount <= 3 ? 'spacing-large' : productCount <= 8 ? 'spacing-medium' : 'spacing-small';
    
    // Ouvrir une nouvelle fenêtre pour générer le PDF
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Facture ${invoiceData.numero_facture}</title>
            <style>
                @media print {
                    body { margin: 0; }
                    .no-print { display: none !important; }
                }
                
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                body {
                    font-family: Arial, sans-serif;
                    margin: 10px;
                    font-size: 10px;
                    line-height: 1.2;
                    color: #333;
                    background-color: white;
                }
                
                .container {
                    max-width: 100%;
                    margin: 0 auto;
                    background: white;
                    border: 1px solid #ddd;
                }
                
                .header {
                    background: #667eea;
                    color: white;
                    padding: 8px;
                    text-align: center;
                }
                
                .company-name {
                    font-size: 16px;
                    font-weight: bold;
                    margin-bottom: 2px;
                }
                
                .company-info {
                    font-size: 8px;
                    opacity: 0.9;
                }
                
                .company-description {
                    font-size: 7px;
                    margin-top: 2px;
                    opacity: 0.8;
                }
                
                .content {
                    padding: 8px;
                }
                
                .sale-info {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 12px;
                    background: #f8f9fa;
                    padding: 8px;
                    border-left: 2px solid #667eea;
                }
                
                .sale-details {
                    flex: 1;
                }
                
                .sale-number {
                    font-size: 6px;
                    font-weight: bold;
                    margin-bottom: 3px;
                    color: #667eea;
                }
                
                .sale-details div {
                    margin-bottom: 2px;
                    color: #666;
                    font-size: 8px;
                }
                
                .sale-details strong {
                    color: #333;
                }
                
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 12px;
                    background: white;
                    font-size: 8px;
                }
                
                th {
                    background: #667eea;
                    color: white;
                    padding: 6px 8px;
                    text-align: left;
                    font-weight: 600;
                    font-size: 8px;
                }
                
                td {
                    padding: 4px 8px;
                    border-bottom: 1px solid #eee;
                    color: #333;
                }
                
                tr:nth-child(even) {
                    background-color: #f8f9fa;
                }
                
                .total-row {
                    font-weight: bold;
                    background: #28a745 !important;
                    color: white;
                }
                
                .total-row td {
                    color: white;
                }
                
                .footer {
                    background: #f8f9fa;
                    padding: 8px;
                    text-align: center;
                    border-top: 1px solid #dee2e6;
                }
                
                .footer p {
                    margin-bottom: 3px;
                    color: #666;
                    font-size: 7px;
                }
                
                .footer strong {
                    color: #667eea;
                }
                
                .invoice-title {
                    font-size: 12px;
                    font-weight: bold;
                    color: #667eea;
                    text-align: center;
                    margin-bottom: 8px;
                    text-transform: uppercase;
                }
                
                .amount-cell {
                    text-align: right;
                    font-weight: 600;
                }
                
                .quantity-cell {
                    text-align: center;
                }
                
                /* Espacement adaptatif */
                .spacing-large .content {
                    padding: 20px;
                }
                
                .spacing-large .sale-info {
                    margin-bottom: 20px;
                    padding: 12px;
                }
                
                .spacing-large table {
                    margin-bottom: 20px;
                }
                
                .spacing-large th,
                .spacing-large td {
                    padding: 8px 10px;
                }
                
                .spacing-large .footer {
                    padding: 12px;
                }
                
                .spacing-medium .content {
                    padding: 12px;
                }
                
                .spacing-medium .sale-info {
                    margin-bottom: 15px;
                    padding: 10px;
                }
                
                .spacing-medium table {
                    margin-bottom: 15px;
                }
                
                .spacing-medium th,
                .spacing-medium td {
                    padding: 6px 8px;
                }
                
                .spacing-medium .footer {
                    padding: 10px;
                }
                
                .spacing-small .content {
                    padding: 8px;
                }
                
                .spacing-small .sale-info {
                    margin-bottom: 8px;
                    padding: 6px;
                }
                
                .spacing-small table {
                    margin-bottom: 8px;
                }
                
                .spacing-small th,
                .spacing-small td {
                    padding: 3px 6px;
                }
                
                .spacing-small .footer {
                    padding: 6px;
                }
                
                @media print {
                    body {
                        background: white;
                    }
                    .container {
                        box-shadow: none;
                        border: none;
                    }
                    .header {
                        background: #667eea !important;
                        -webkit-print-color-adjust: exact;
                        color-adjust: exact;
                    }
                    .total-row {
                        background: #28a745 !important;
                        -webkit-print-color-adjust: exact;
                        color-adjust: exact;
                    }
                }
            </style>
        </head>
        <body>
            <div class="container ${spacingClass}">
            <div class="header">
                    <div class="company-name">Droguerie El MAHDI</div>
                    <div class="company-description">Vente de matériel de construction, Menuiserie, Électricité, Plomberie</div>
                    <div class="company-info">
                        📞 Téléphone: 0662261947
                    </div>
            </div>
            
                <div class="content">
                    <div class="invoice-title">Facture</div>
                    
                    <div class="sale-info">
                        <div class="sale-details">
                            <div class="sale-number">N° ${invoiceData.numero_facture}</div>
                            <div><strong>Date:</strong> ${invoiceData.date}</div>
                            ${invoiceData.client_name ? `<div><strong>Client:</strong> ${invoiceData.client_name}</div>` : ''}
                            ${invoiceData.client_phone ? `<div><strong>Téléphone:</strong> ${invoiceData.client_phone}</div>` : ''}
                        </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    ${invoiceData.produits.map(product => `
                        <tr>
                                    <td><strong>${product.nom}</strong></td>
                                    <td class="quantity-cell">${product.quantite}</td>
                                    <td class="amount-cell">${formatCurrency(product.prix_unitaire)}</td>
                                    <td class="amount-cell"><strong>${formatCurrency(product.total)}</strong></td>
                        </tr>
                    `).join('')}
                </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                                <td class="amount-cell"><strong>${formatCurrency(invoiceData.total)}</strong></td>
                            </tr>
                            ${invoiceData.remise > 0 ? `
                                <tr>
                                    <td colspan="3" style="text-align: right;"><strong>Remise:</strong></td>
                                    <td class="amount-cell"><strong>-${formatCurrency(invoiceData.remise)}</strong></td>
                                </tr>
                            ` : ''}
                            <tr class="total-row">
                                <td colspan="3" style="text-align: right;"><strong>Total final:</strong></td>
                                <td class="amount-cell"><strong>${formatCurrency(invoiceData.total_final)}</strong></td>
                            </tr>
                        </tfoot>
            </table>
            </div>
            
            <div class="footer">
                    <p><strong>Merci pour votre confiance !</strong></p>
                    <p>Pour toute question, contactez-nous au <strong>0662261947</strong></p>
                </div>
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

function previewInvoice() {
    if (invoiceSelectedProducts.length === 0) {
        alert('Aucun produit sélectionné');
        return;
    }
    
    const remise = parseFloat(document.getElementById('invoice_remise').value) || 0;
    let total = 0;
    invoiceSelectedProducts.forEach(product => {
        total += product.total;
    });
    
    if (remise > total) {
        alert('La remise ne peut pas dépasser le total');
        return;
    }
    
    const invoiceData = {
        produits: invoiceSelectedProducts,
        remise: remise,
        total: total,
        total_final: total - remise,
        date: new Date().toISOString().split('T')[0],
        numero_facture: 'FACT-' + Date.now().toString().slice(-6),
        client_name: document.getElementById('invoice_client_name').value.trim(),
        client_phone: document.getElementById('invoice_client_phone').value.trim()
    };
    
    // Afficher l'aperçu dans une modal
    const previewModal = document.createElement('div');
    previewModal.className = 'modal fade';
    previewModal.id = 'previewInvoiceModal';
    previewModal.innerHTML = `
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Aperçu de la facture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <h3 style="font-size: 18px; color: #667eea;">Droguerie El MAHDI</h3>
                        <p style="font-size: 11px; margin-bottom: 2px;">Vente de matériel de construction, Menuiserie, Électricité, Plomberie</p>
                        <p style="font-size: 10px; margin-bottom: 5px;">Téléphone: 0662261947</p>
                        <h4 style="font-size: 14px; color: #667eea;">FACTURE ${invoiceData.numero_facture}</h4>
                        <p style="font-size: 10px;"><strong>Date:</strong> ${invoiceData.date}</p>
                        ${invoiceData.client_name ? `<p style="font-size: 10px;"><strong>Client:</strong> ${invoiceData.client_name}</p>` : ''}
                        ${invoiceData.client_phone ? `<p style="font-size: 10px;"><strong>Téléphone:</strong> ${invoiceData.client_phone}</p>` : ''}
                    </div>
                    
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th style="font-size: 11px;">Produit</th>
                                <th style="font-size: 11px;">Quantité</th>
                                <th style="font-size: 11px;">Prix unitaire</th>
                                <th style="font-size: 11px;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${invoiceData.produits.map(product => `
                                <tr>
                                    <td style="font-size: 10px;"><strong>${product.nom}</strong></td>
                                    <td style="font-size: 10px; text-align: center;">${product.quantite}</td>
                                    <td style="font-size: 10px; text-align: right;">${formatCurrency(product.prix_unitaire)}</td>
                                    <td style="font-size: 10px; text-align: right;"><strong>${formatCurrency(product.total)}</strong></td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    
                    <div class="text-end">
                        <p style="font-size: 11px; margin-bottom: 2px;">Total: ${formatCurrency(invoiceData.total)}</p>
                        ${invoiceData.remise > 0 ? `<p style="font-size: 11px; margin-bottom: 2px;">Remise: ${formatCurrency(invoiceData.remise)}</p>` : ''}
                        <p style="font-size: 12px; font-weight: bold; color: #28a745;">Total Final: ${formatCurrency(invoiceData.total_final)}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="button" class="btn btn-success" onclick="generateInvoicePDF()">
                        <i class="fas fa-file-pdf me-2"></i>Générer PDF
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(previewModal);
    const modal = new bootstrap.Modal(previewModal);
    modal.show();
    
    // Nettoyer la modal après fermeture
    previewModal.addEventListener('hidden.bs.modal', function() {
        document.body.removeChild(previewModal);
    });
}

// Fonctions utilitaires pour la recherche améliorée
function updateModalSearchInfo(searchTerm, products) {
    const searchInfo = document.getElementById('modal-search-info');
    const searchCount = document.getElementById('modal-search-count');
    
    if (searchInfo && searchCount) {
        if (searchTerm.length > 0) {
            const filteredProducts = products.filter(product => 
                product.nom.toLowerCase().includes(searchTerm) ||
                (product.code_barres && product.code_barres.toLowerCase().includes(searchTerm))
            );
            searchCount.textContent = filteredProducts.length;
            searchInfo.style.display = 'inline';
        } else {
            searchInfo.style.display = 'none';
        }
    }
}

function updateInvoiceSearchInfo(searchTerm, products) {
    const searchInfo = document.getElementById('invoice-search-info');
    const searchCount = document.getElementById('invoice-search-count');
    
    if (searchInfo && searchCount) {
        if (searchTerm.length > 0) {
            const filteredProducts = products.filter(product => 
                product.nom.toLowerCase().includes(searchTerm) ||
                (product.code_barres && product.code_barres.toLowerCase().includes(searchTerm))
            );
            searchCount.textContent = filteredProducts.length;
            searchInfo.style.display = 'inline';
        } else {
            searchInfo.style.display = 'none';
        }
    }
}

function addSearchVisualEffects(input, searchTerm) {
    if (searchTerm.length > 0) {
        input.style.borderColor = '#28a745';
        input.style.boxShadow = '0 0 0 0.2rem rgba(40, 167, 69, 0.25)';
    } else {
        input.style.borderColor = '';
        input.style.boxShadow = '';
    }
}

function clearModalSearch(button) {
    const searchInput = button.parentNode.querySelector('input');
    if (searchInput) {
        searchInput.value = '';
        searchInput.dispatchEvent(new Event('input'));
        searchInput.focus();
    }
}

function clearInvoiceSearch(button) {
    const searchInput = button.parentNode.querySelector('input');
    if (searchInput) {
        searchInput.value = '';
        searchInput.dispatchEvent(new Event('input'));
        searchInput.focus();
    }
}
</script>

<?php include 'includes/footer.php'; ?>
