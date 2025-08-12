<?php
require_once 'includes/functions.php';

// Vérifier l'authentification
requireLogin();

$pageTitle = 'Produits';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du token CSRF
    requireCSRFToken();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $data = [
            'nom' => sanitizeInput($_POST['nom'] ?? ''),
            'nom_ar' => sanitizeInput($_POST['nom_ar'] ?? ''),
            'categorie_id' => intval($_POST['categorie_id'] ?? 0),
            'prix_achat' => floatval($_POST['prix_achat'] ?? 0),
            'prix_vente' => floatval($_POST['prix_vente'] ?? 0),
            'stock' => intval($_POST['stock'] ?? 0),
            'seuil_alerte' => intval($_POST['seuil_alerte'] ?? 0),
            'description' => sanitizeInput($_POST['description'] ?? ''),
            'code_barres' => sanitizeInput($_POST['code_barres'] ?? '')
        ];
        
        $errors = validateProductData($data);
        
        if (empty($errors)) {
            // Gestion de l'upload de photo
            $photo = null;
            
            // Option 1: Fichier uploadé
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadFile($_FILES['photo']);
                if ($uploadResult['success']) {
                    $photo = $uploadResult['filename'];
                }
            }
            // Option 2: Lien URL
            elseif (!empty($_POST['photo_url'])) {
                $photoUrl = sanitizeInput($_POST['photo_url']);
                if (filter_var($photoUrl, FILTER_VALIDATE_URL)) {
                    // Télécharger l'image depuis l'URL
                    $photo = downloadImageFromUrl($photoUrl);
                }
            }
            // Option 3: Photo de la caméra (base64)
            elseif (!empty($_POST['photo_camera'])) {
                $photoData = $_POST['photo_camera'];
                if (strpos($photoData, 'data:image') === 0) {
                    $photo = saveBase64Image($photoData);
                }
            }
            
            if ($action === 'add') {
                // Génération automatique du code-barres si vide
                if (empty($data['code_barres'])) {
                    $data['code_barres'] = generateBarcode($data['categorie_id']);
                }
                
                $sql = "INSERT INTO produits (nom, nom_ar, categorie_id, prix_achat, prix_vente, stock, seuil_alerte, description, code_barres, photo) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                executeQuery($sql, [
                    $data['nom'], $data['nom_ar'], $data['categorie_id'], $data['prix_achat'], 
                    $data['prix_vente'], $data['stock'], $data['seuil_alerte'], $data['description'], 
                    $data['code_barres'], $photo
                ]);
                
                $success = 'Produit ajouté avec succès.';
            } else {
                $id = intval($_POST['id']);
                
                // Récupération de l'ancienne photo
                $oldPhoto = null;
                if ($id) {
                    $sql = "SELECT photo FROM produits WHERE id = ?";
                    $result = fetchOne($sql, [$id]);
                    $oldPhoto = $result['photo'];
                }
                
                $sql = "UPDATE produits SET nom = ?, nom_ar = ?, categorie_id = ?, prix_achat = ?, prix_vente = ?, 
                        stock = ?, seuil_alerte = ?, description = ?, code_barres = ?";
                $params = [
                    $data['nom'], $data['nom_ar'], $data['categorie_id'], $data['prix_achat'], 
                    $data['prix_vente'], $data['stock'], $data['seuil_alerte'], $data['description'], 
                    $data['code_barres']
                ];
                
                if ($photo) {
                    $sql .= ", photo = ?";
                    $params[] = $photo;
                    
                    // Suppression de l'ancienne photo
                    if ($oldPhoto) {
                        deleteFile($oldPhoto);
                    }
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $id;
                
                executeQuery($sql, $params);
                $success = 'Produit modifié avec succès.';
                
                // Vérifier les alertes de stock bas après modification
                if ($data['stock'] <= $data['seuil_alerte']) {
                    require_once 'includes/notification_functions.php';
                    checkLowStockAlerts();
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id) {
            try {
                // Vérifier si le produit existe
                $sql = "SELECT id, nom, photo FROM produits WHERE id = ?";
                $product = fetchOne($sql, [$id]);
                
                if (!$product) {
                    $error = 'Produit non trouvé.';
                } else {
                    // Vérifier s'il y a des ventes pour ce produit
                    $sql = "SELECT COUNT(*) as count FROM ventes_details WHERE produit_id = ?";
                    $salesCount = fetchOne($sql, [$id]);
                    $hasSales = $salesCount && $salesCount['count'] > 0;
                    
                    if ($hasSales) {
                        // Le produit a des ventes, on le désactive au lieu de le supprimer
                        $sql = "UPDATE produits SET actif = FALSE WHERE id = ?";
                        $stmt = $db->getConnection()->prepare($sql);
                        $result = $stmt->execute([$id]);
                        
                        if ($result && $stmt->rowCount() > 0) {
                            $success = 'Produit "' . htmlspecialchars($product['nom']) . '" désactivé avec succès (il a des ventes associées).';
                            
                            // Log the deactivation for audit purposes
                            logError('Product deactivated', [
                                'product_id' => $id,
                                'product_name' => $product['nom'],
                                'deactivated_by' => $_SESSION['user_id'] ?? 'unknown',
                                'timestamp' => date('Y-m-d H:i:s'),
                                'reason' => 'Has sales records'
                            ]);
                        } else {
                            throw new Exception('Aucun produit désactivé.');
                        }
                    } else {
                        // Le produit n'a pas de ventes, on peut le supprimer complètement
                        // Début de transaction
                        $db = getDatabase();
                        $db->getConnection()->beginTransaction();
                        
                        try {
                            // Supprimer la photo si elle existe
                            if ($product['photo']) {
                                deleteFile($product['photo']);
                            }
                            
                            // Supprimer les références dans l'historique des prix (si la table existe)
                            try {
                                $sql = "DELETE FROM historique_prix WHERE produit_id = ?";
                                executeQuery($sql, [$id]);
                            } catch (Exception $e) {
                                // La table historique_prix n'existe pas, on continue
                            }
                            
                            // Supprimer le produit
                            $sql = "DELETE FROM produits WHERE id = ?";
                            $stmt = $db->getConnection()->prepare($sql);
                            $result = $stmt->execute([$id]);
                            
                            if ($result && $stmt->rowCount() > 0) {
                                $db->getConnection()->commit();
                                $success = 'Produit "' . htmlspecialchars($product['nom']) . '" supprimé avec succès.';
                                
                                // Log the deletion for audit purposes
                                logError('Product deleted', [
                                    'product_id' => $id,
                                    'product_name' => $product['nom'],
                                    'deleted_by' => $_SESSION['user_id'] ?? 'unknown',
                                    'timestamp' => date('Y-m-d H:i:s')
                                ]);
                            } else {
                                throw new Exception('Aucun produit supprimé.');
                            }
                        } catch (Exception $e) {
                            $db->getConnection()->rollBack();
                            throw $e;
                        }
                    }
                }
                
            } catch (Exception $e) {
                if (isset($db) && $db->getConnection()->inTransaction()) {
                    $db->getConnection()->rollBack();
                }
                $error = 'Erreur lors de la suppression du produit: ' . $e->getMessage();
                logError('Product deletion error', ['product_id' => $id, 'error' => $e->getMessage()]);
            }
        } else {
            $error = 'ID de produit invalide.';
        }
    }
}

// Récupération des catégories
$sql = "SELECT * FROM categories ORDER BY nom";
$categories = fetchAll($sql);

// Filtres
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// Construction de la requête
$sql = "SELECT p.*, c.nom as categorie_nom, c.couleur 
        FROM produits p 
        LEFT JOIN categories c ON p.categorie_id = c.id 
        WHERE p.actif = TRUE";
$params = [];

if ($search) {
    $sql .= " AND (p.nom LIKE ? OR p.nom_ar LIKE ? OR p.code_barres LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if ($category) {
    $sql .= " AND p.categorie_id = ?";
    $params[] = $category;
}

if ($filter === 'low_stock') {
    $sql .= " AND p.stock <= p.seuil_alerte";
}

$sql .= " ORDER BY p.nom";

$products = fetchAll($sql, $params);

include 'includes/header.php';
?>

<style>
/* Dark mode styles for product page */
[data-theme="dark"] .product-placeholder {
    background-color: var(--bg-tertiary) !important;
    border: 1px solid var(--border-color);
}

[data-theme="dark"] .product-placeholder i {
    color: var(--text-secondary) !important;
}

[data-theme="dark"] .table {
    background-color: var(--card-bg);
    color: var(--text-primary);
    border-color: var(--border-color);
}

/* Styles pour les options d'upload de photos */
.photo-upload-options .card {
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.photo-upload-options .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    border-color: var(--primary-color);
}

.photo-upload-options .card-body {
    padding: 1.5rem 1rem;
}

.photo-upload-options .card i {
    margin-bottom: 0.5rem;
}

.photo-upload-options .card h6 {
    margin-bottom: 1rem;
    font-weight: 600;
}

.photo-upload-options .btn {
    width: 100%;
    margin-top: 0.5rem;
}

/* Styles pour les photos de produits cliquables */
.product-photo {
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.product-photo:hover {
    transform: scale(1.05);
    border-color: var(--primary-color);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    z-index: 10;
    position: relative;
}

/* Styles pour le modal de visualisation des photos */
#viewPhotoModal .modal-body {
    padding: 1rem;
    background-color: var(--bg-secondary);
}

/* Styles pour la recherche améliorée */
.search-container {
    position: relative;
}

.search-input:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.search-input.has-results {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

.search-container .btn {
    transition: all 0.2s ease;
}

.search-container .btn:hover {
    background-color: #6c757d;
    border-color: #6c757d;
    color: white;
}

/* Animation pour les résultats de recherche */
.table tbody tr {
    transition: all 0.3s ease;
}

.table tbody tr:hover {
    background-color: var(--bg-tertiary);
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

#viewPhotoModal .modal-body img {
    border-radius: 8px;
    box-shadow: 0 8px 16px rgba(0,0,0,0.2);
}

/* Dark mode pour les photos */
[data-theme="dark"] .product-photo:hover {
    border-color: var(--primary-color);
    box-shadow: 0 4px 8px rgba(0,0,0,0.4);
}

/* Styles pour la prévisualisation */
#photo_preview {
    text-align: center;
    padding: 1rem;
    background-color: var(--bg-secondary);
    border: 1px solid var(--border-color);
    border-radius: 0.375rem;
}

#photo_preview img {
    max-width: 100%;
    height: auto;
    border-radius: 0.25rem;
}

/* Dark mode styles pour les options d'upload */
[data-theme="dark"] .photo-upload-options .card {
    background-color: var(--card-bg);
    border-color: var(--border-color);
}

[data-theme="dark"] .photo-upload-options .card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 4px 8px rgba(0,0,0,0.3);
}

[data-theme="dark"] #photo_preview {
    background-color: var(--bg-secondary);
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

[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > td {
    background-color: var(--bg-tertiary);
}

[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(even) > td {
    background-color: var(--card-bg);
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

/* Fix for product image placeholder */
[data-theme="dark"] .bg-light {
    background-color: var(--bg-tertiary) !important;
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

/* Fix for file input */
[data-theme="dark"] .form-control[type="file"] {
    background-color: var(--bg-secondary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .form-control[type="file"]::file-selector-button {
    background-color: var(--bg-tertiary);
    border-color: var(--border-color);
    color: var(--text-primary);
}

[data-theme="dark"] .form-control[type="file"]::file-selector-button:hover {
    background-color: var(--border-color);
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
</style>

<!-- En-tête avec actions -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><?php echo 'Produits'; ?></h1>
        <p class="text-muted"><?php echo 'Gérer les produits'; ?></p>
    </div>
    <div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fas fa-plus me-2"></i><?php echo 'Ajouter un produit'; ?>
        </button>
    </div>
</div>



<!-- Liste des produits -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-box me-2"></i>
                <?php echo 'Liste des produits'; ?> 
                <span class="badge bg-primary ms-2" id="products-count"><?php echo count($products); ?></span>
                <small class="text-muted ms-2" id="search-results-info" style="display: none;">
                    <i class="fas fa-search"></i> <span id="search-results-count">0</span> produit(s) trouvé(s)
                </small>
            </h5>
            <div class="d-flex gap-2">
                <div class="search-container position-relative">
                    <input type="search" class="form-control form-control-sm search-input" 
                           placeholder="<?php echo 'Rechercher des produits...'; ?>" 
                           style="width: 250px; padding-right: 35px;">
                    <button type="button" class="btn btn-sm btn-outline-secondary position-absolute" 
                            style="right: 5px; top: 50%; transform: translateY(-50%); z-index: 10;"
                            onclick="clearSearch(this)" title="Effacer la recherche">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <button class="btn btn-sm btn-outline-primary btn-refresh" title="<?php echo 'Actualiser'; ?>">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($products)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-box fa-3x mb-3"></i>
                <h5><?php echo 'Aucun produit'; ?></h5>
                <p><?php echo 'Aucun produit trouvé'; ?></p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="fas fa-plus me-2"></i><?php echo 'Ajouter le premier produit'; ?>
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="products-table">
                    <thead>
                        <tr>
                            <th><?php echo 'Photo'; ?></th>
                            <th><?php echo 'Nom'; ?></th>
                            <th><?php echo 'Catégorie'; ?></th>
                            <th><?php echo 'Prix d\'achat'; ?></th>
                            <th><?php echo 'Prix de vente'; ?></th>
                            <th><?php echo 'Stock'; ?></th>
                            <th><?php echo 'Code-barres'; ?></th>
                            <th><?php echo 'Actions'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <?php if ($product['photo']): ?>
                                        <img src="<?php echo UPLOAD_DIR . $product['photo']; ?>" 
                                             alt="<?php echo htmlspecialchars($product['nom']); ?>"
                                             class="rounded product-photo" 
                                             style="width: 50px; height: 50px; object-fit: cover; cursor: pointer;"
                                             title="Cliquez pour voir la photo en grand"
                                             onclick="viewPhoto('<?php echo UPLOAD_DIR . $product['photo']; ?>', '<?php echo htmlspecialchars($product['nom']); ?>')">
                                    <?php else: ?>
                                        <div class="product-placeholder rounded d-flex align-items-center justify-content-center" 
                                             style="width: 50px; height: 50px;">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($product['nom']); ?></strong>
                                        <?php if ($product['nom_ar']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($product['nom_ar']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($product['categorie_nom']): ?>
                                        <span class="badge" style="background-color: <?php echo $product['couleur'] ?? '#6c757d'; ?>">
                                            <?php echo htmlspecialchars($product['categorie_nom']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning" title="Catégorie manquante">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Sans catégorie
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatCurrency($product['prix_achat']); ?></td>
                                <td><?php echo formatCurrency($product['prix_vente']); ?></td>
                                <td>
                                    <?php
                                    $stockClass = 'bg-success';
                                    if ($product['stock'] <= $product['seuil_alerte']) {
                                        $stockClass = $product['stock'] == 0 ? 'bg-danger' : 'bg-warning';
                                    }
                                    ?>
                                    <span class="badge <?php echo $stockClass; ?>">
                                        <?php echo $product['stock']; ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($product['code_barres']); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" 
                                                onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-delete" 
                                                onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['nom']); ?>')">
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

<!-- Modal Ajout/Modification Produit -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle"><?php echo 'Ajouter un produit'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="productId">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nom" class="form-label"><?php echo 'Nom'; ?> *</label>
                                <input type="text" class="form-control" id="nom" name="nom" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nom_ar" class="form-label"><?php echo 'Nom (Arabe)'; ?></label>
                                <input type="text" class="form-control" id="nom_ar" name="nom_ar">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="categorie_id" class="form-label"><?php echo 'Catégorie'; ?> *</label>
                                <select class="form-select" id="categorie_id" name="categorie_id" required>
                                    <option value=""><?php echo 'Sélectionner une catégorie'; ?></option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="code_barres" class="form-label"><?php echo 'Code-barres'; ?></label>
                                <input type="text" class="form-control" id="code_barres" name="code_barres">
                                <small class="text-muted"><?php echo 'Le code-barres sera généré automatiquement si laissé vide'; ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="prix_achat" class="form-label"><?php echo 'Prix d\'achat'; ?> *</label>
                                <input type="number" step="0.01" class="form-control currency-input" id="prix_achat" name="prix_achat" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="prix_vente" class="form-label"><?php echo 'Prix de vente'; ?> *</label>
                                <input type="number" step="0.01" class="form-control currency-input" id="prix_vente" name="prix_vente" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="stock" class="form-label"><?php echo 'Stock'; ?> *</label>
                                <input type="number" class="form-control number-input" id="stock" name="stock" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="seuil_alerte" class="form-label"><?php echo 'Seuil d\'alerte'; ?></label>
                                <input type="number" class="form-control number-input" id="seuil_alerte" name="seuil_alerte" value="10">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label"><?php echo 'Description'; ?></label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><?php echo 'Photo'; ?></label>
                        <div class="row photo-upload-options">
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-upload fa-2x text-primary mb-2"></i>
                                        <h6>Fichier</h6>
                                        <input type="file" class="form-control" id="photo_file" name="photo" accept="image/*" style="display: none;">
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="document.getElementById('photo_file').click()">
                                            <i class="fas fa-folder-open"></i> Choisir fichier
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-link fa-2x text-success mb-2"></i>
                                        <h6>Lien URL</h6>
                                        <input type="url" class="form-control" id="photo_url" name="photo_url" placeholder="https://...">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-camera fa-2x text-warning mb-2"></i>
                                        <h6>Caméra</h6>
                                        <button type="button" class="btn btn-outline-warning btn-sm" onclick="openCamera()">
                                            <i class="fas fa-camera"></i> Prendre photo
                                        </button>
                                        <input type="hidden" id="photo_camera" name="photo_camera">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="photo_preview" class="mt-3" style="display: none;">
                            <img id="preview_image" src="" alt="Aperçu" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo 'Annuler'; ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo 'Enregistrer'; ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form de suppression -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script>
function editProduct(product) {
    document.getElementById('modalTitle').textContent = '<?php echo t("edit_product"); ?>';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('productId').value = product.id;
    document.getElementById('nom').value = product.nom;
    document.getElementById('nom_ar').value = product.nom_ar || '';
    document.getElementById('categorie_id').value = product.categorie_id;
    document.getElementById('code_barres').value = product.code_barres;
    document.getElementById('prix_achat').value = product.prix_achat;
    document.getElementById('prix_vente').value = product.prix_vente;
    document.getElementById('stock').value = product.stock;
    document.getElementById('seuil_alerte').value = product.seuil_alerte;
    document.getElementById('description').value = product.description || '';
    
    const modal = new bootstrap.Modal(document.getElementById('addProductModal'));
    modal.show();
}

function deleteProduct(id, name) {
    // Create a more detailed confirmation dialog
    const confirmMessage = `Êtes-vous sûr de vouloir supprimer/désactiver le produit "${name}" ?

⚠️  ATTENTION: Cette action est irréversible !

Si le produit a des ventes associées :
• Il sera désactivé (masqué de la liste)
• Les données de vente seront conservées

Si le produit n'a pas de ventes :
• Il sera complètement supprimé
• Toutes les données seront effacées

Voulez-vous vraiment continuer ?`;

    if (confirm(confirmMessage)) {
        // Show loading state
        const deleteBtn = event.target.closest('.btn-delete');
        const originalContent = deleteBtn.innerHTML;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        deleteBtn.disabled = true;
        
        // Add a small delay to show the loading state
        setTimeout(() => {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }, 100);
    }
}

// Gestion des uploads de photos
document.getElementById('photo_file').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview_image').src = e.target.result;
            document.getElementById('photo_preview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById('photo_url').addEventListener('input', function(e) {
    const url = e.target.value;
    if (url) {
        document.getElementById('preview_image').src = url;
        document.getElementById('photo_preview').style.display = 'block';
    } else {
        document.getElementById('photo_preview').style.display = 'none';
    }
});

// Fonction pour ouvrir la caméra
function openCamera() {
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: true })
            .then(function(stream) {
                // Créer un modal pour la caméra
                const cameraModal = `
                    <div class="modal fade" id="cameraModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Prendre une photo</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-center">
                                    <video id="camera" autoplay style="max-width: 100%; height: auto;"></video>
                                    <canvas id="canvas" style="display: none;"></canvas>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                    <button type="button" class="btn btn-primary" onclick="capturePhoto()">Prendre la photo</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                // Ajouter le modal au body
                if (!document.getElementById('cameraModal')) {
                    document.body.insertAdjacentHTML('beforeend', cameraModal);
                }
                
                const modal = new bootstrap.Modal(document.getElementById('cameraModal'));
                modal.show();
                
                const video = document.getElementById('camera');
                video.srcObject = stream;
                
                // Arrêter le stream quand le modal est fermé
                document.getElementById('cameraModal').addEventListener('hidden.bs.modal', function() {
                    stream.getTracks().forEach(track => track.stop());
                });
            })
            .catch(function(err) {
                alert('Erreur lors de l\'accès à la caméra: ' + err.message);
            });
    } else {
        alert('Votre navigateur ne supporte pas l\'accès à la caméra.');
    }
}

// Fonction pour capturer la photo
function capturePhoto() {
    const video = document.getElementById('camera');
    const canvas = document.getElementById('canvas');
    const context = canvas.getContext('2d');
    
    // Définir la taille du canvas
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    
    // Dessiner la vidéo sur le canvas
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    
    // Convertir en base64
    const photoData = canvas.toDataURL('image/jpeg');
    
    // Afficher la prévisualisation
    document.getElementById('preview_image').src = photoData;
    document.getElementById('photo_preview').style.display = 'block';
    document.getElementById('photo_camera').value = photoData;
    
    // Fermer le modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('cameraModal'));
    modal.hide();
    
    // Arrêter le stream
    const stream = video.srcObject;
    stream.getTracks().forEach(track => track.stop());
}

// Fonction pour afficher la photo en grand
function viewPhoto(photoUrl, productName) {
    // Supprimer le modal existant s'il y en a un
    const existingModal = document.getElementById('viewPhotoModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    const modalHtml = `
        <div class="modal fade" id="viewPhotoModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-image me-2"></i>${productName}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center">
                        <img src="${photoUrl}" alt="${productName}" class="img-fluid rounded shadow" style="max-height: 70vh;">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Ajouter le modal au body
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Afficher le modal
    const modal = new bootstrap.Modal(document.getElementById('viewPhotoModal'));
    modal.show();
    
    // Nettoyer le modal après fermeture
    document.getElementById('viewPhotoModal').addEventListener('hidden.bs.modal', function() {
        const modal = document.getElementById('viewPhotoModal');
        if (modal) {
            modal.remove();
        }
    });
}

// Reset modal when closed
document.getElementById('addProductModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('modalTitle').textContent = '<?php echo t("add_product"); ?>';
    document.getElementById('formAction').value = 'add';
    document.getElementById('productId').value = '';
    this.querySelector('form').reset();
    document.getElementById('photo_preview').style.display = 'none';
});

// Function to clear search
function clearSearch(button) {
    const searchInput = button.parentNode.querySelector('.search-input');
    if (searchInput) {
        searchInput.value = '';
        searchInput.dispatchEvent(new Event('input'));
        searchInput.focus();
    }
}
</script>

<?php include 'includes/footer.php'; ?>
