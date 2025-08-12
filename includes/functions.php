<?php
/**
 * Fonctions utilitaires pour l'application
 */

require_once 'config/database.php';
require_once 'config/config.php';

/**
 * Fonctions de sécurité
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Fonctions de session et sécurité
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Configuration de sécurité pour les sessions
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        session_name(SESSION_NAME);
        session_start();
        
        // Régénérer l'ID de session pour prévenir la fixation de session
        if (!isset($_SESSION['initialized'])) {
            session_regenerate_id(true);
            $_SESSION['initialized'] = true;
            $_SESSION['created'] = time();
        }
    }
}

function isLoggedIn() {
    startSession();
    
    // Vérifier si l'utilisateur est connecté
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        return false;
    }
    
    // Vérifier l'expiration de session (30 minutes)
    $sessionTimeout = 30 * 60; // 30 minutes en secondes
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $sessionTimeout) {
        logout();
        return false;
    }
    
    // Mettre à jour le timestamp de dernière activité
    $_SESSION['last_activity'] = time();
    
    return true;
}

function requireLogin() {
    if (!isLoggedIn()) {
        // Stocker l'URL demandée pour redirection après connexion
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    
    // Vérifier si l'utilisateur a les droits d'administrateur
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: index.php?error=access_denied');
        exit();
    }
}

function logout() {
    startSession();
    
    // Nettoyer toutes les variables de session
    $_SESSION = array();
    
    // Détruire le cookie de session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Détruire la session
    session_destroy();
    
    header('Location: login.php');
    exit();
}

/**
 * Protection CSRF
 */
function generateCSRFToken() {
    startSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireCSRFToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!verifyCSRFToken($token)) {
            http_response_code(403);
            die('Token CSRF invalide');
        }
    }
}

/**
 * Fonctions de formatage
 */
function formatCurrency($amount, $currency = 'DH') {
    return number_format($amount, 2, ',', ' ') . ' ' . $currency;
}

function formatDate($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    return date($format, strtotime($datetime));
}

function formatNumber($number) {
    return number_format($number, 0, ',', ' ');
}

/**
 * Fonctions de validation
 */
function validateRequired($value, $fieldName) {
    if (empty(trim($value))) {
        return "Le champ '$fieldName' est obligatoire.";
    }
    return null;
}

function validateNumeric($value, $fieldName) {
    if (!is_numeric($value) || $value < 0) {
        return "Le champ '$fieldName' doit être un nombre positif.";
    }
    return null;
}

function validateInteger($value, $fieldName) {
    if (!is_numeric($value) || intval($value) != $value || $value < 0) {
        return "Le champ '$fieldName' doit être un nombre entier positif.";
    }
    return null;
}

function validateEmail($email, $fieldName = 'Email') {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Le champ '$fieldName' doit être une adresse email valide.";
    }
    return null;
}

/**
 * Fonctions de base de données
 */
function getDatabase() {
    return Database::getInstance();
}

function executeQuery($sql, $params = []) {
    $db = getDatabase();
    $stmt = $db->query($sql, $params);
    
    // Si c'est une requête INSERT, retourner l'ID de la dernière insertion
    if (stripos(trim($sql), 'INSERT') === 0) {
        return $db->lastInsertId();
    }
    
    return $stmt;
}

function fetchOne($sql, $params = []) {
    $db = getDatabase();
    return $db->fetch($sql, $params);
}

function fetchAll($sql, $params = []) {
    $db = getDatabase();
    return $db->fetchAll($sql, $params);
}

function getLastInsertId() {
    $db = getDatabase();
    return $db->lastInsertId();
}

/**
 * Fonctions de traduction
 */
function getTranslation($key, $language = null) {
    // Force French language only
    $language = 'fr';
    
    $sql = "SELECT valeur_fr FROM traductions WHERE cle = ?";
    $result = fetchOne($sql, [$key]);
    
    if ($result) {
        return $result['valeur_fr'];
    }
    
    return $key;
}

function t($key) {
    return getTranslation($key);
}

/**
 * Fonctions de fichiers
 */
function uploadFile($file, $directory = UPLOAD_DIR) {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erreur lors du téléchargement du fichier.'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Le fichier est trop volumineux.'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'Type de fichier non autorisé.'];
    }
    
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
    
    $filename = uniqid() . '.' . $extension;
    $filepath = $directory . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }
    
    return ['success' => false, 'message' => 'Erreur lors de l\'enregistrement du fichier.'];
}

function deleteFile($filename, $directory = UPLOAD_DIR) {
    $filepath = $directory . $filename;
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Télécharger une image depuis une URL
 */
function downloadImageFromUrl($url, $directory = UPLOAD_DIR) {
    try {
        // Vérifier que l'URL est valide
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        
        // Récupérer le contenu de l'image
        $imageContent = file_get_contents($url);
        if ($imageContent === false) {
            return null;
        }
        
        // Vérifier le type MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_buffer($finfo, $imageContent);
        finfo_close($finfo);
        
        // Vérifier si c'est une image
        if (!in_array($mimeType, ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'])) {
            return null;
        }
        
        // Déterminer l'extension
        $extension = '';
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                $extension = 'jpg';
                break;
            case 'image/png':
                $extension = 'png';
                break;
            case 'image/gif':
                $extension = 'gif';
                break;
        }
        
        if (empty($extension)) {
            return null;
        }
        
        // Créer le nom de fichier
        $filename = uniqid() . '.' . $extension;
        $filepath = $directory . $filename;
        
        // Créer le répertoire s'il n'existe pas
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        
        // Sauvegarder l'image
        if (file_put_contents($filepath, $imageContent) !== false) {
            return $filename;
        }
        
        return null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Sauvegarder une image base64
 */
function saveBase64Image($base64Data, $directory = UPLOAD_DIR) {
    try {
        // Extraire les données base64
        if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $matches)) {
            $imageType = $matches[1];
            $base64String = substr($base64Data, strpos($base64Data, ',') + 1);
            
            // Décoder les données base64
            $imageData = base64_decode($base64String);
            if ($imageData === false) {
                return null;
            }
            
            // Vérifier le type d'image
            if (!in_array($imageType, ['jpeg', 'jpg', 'png', 'gif'])) {
                return null;
            }
            
            // Créer le nom de fichier
            $extension = $imageType === 'jpeg' ? 'jpg' : $imageType;
            $filename = uniqid() . '.' . $extension;
            $filepath = $directory . $filename;
            
            // Créer le répertoire s'il n'existe pas
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            
            // Sauvegarder l'image
            if (file_put_contents($filepath, $imageData) !== false) {
                return $filename;
            }
        }
        
        return null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Fonctions de génération de codes
 */
function generateVenteNumber() {
    $prefix = 'V';
    $date = date('Ymd');
    $sql = "SELECT COUNT(*) as count FROM ventes WHERE DATE(date_vente) = ?";
    $result = fetchOne($sql, [$date]);
    $count = $result['count'] + 1;
    return $prefix . $date . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function generateBarcode($categoryId = null) {
    // Mapping des catégories vers leurs préfixes
    $categoryPrefixes = [
        'Électricité' => 'EL',
        'Plomberie' => 'PL',
        'Peinture' => 'PE',
        'Quincaillerie' => 'QU',
        'Outillage' => 'OU',
        'Menuiserie' => 'ME',
        'Maçonnerie' => 'MA',
        'Autres' => 'AU'
    ];
    
    $prefix = 'XX'; // Préfixe par défaut
    
    // Si une catégorie est spécifiée, récupérer son nom et son préfixe
    if ($categoryId) {
        $sql = "SELECT nom FROM categories WHERE id = ?";
        $result = fetchOne($sql, [$categoryId]);
        if ($result && isset($categoryPrefixes[$result['nom']])) {
            $prefix = $categoryPrefixes[$result['nom']];
        }
    }
    
    // Génération de 5 chiffres aléatoires
    $numbers = str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
    
    return $prefix . $numbers;
}

/**
 * Fonctions de statistiques
 */
function getTodaySales() {
    $sql = "SELECT COALESCE(SUM(total_final), 0) as total FROM ventes WHERE DATE(date_vente) = CURDATE()";
    $result = fetchOne($sql);
    return $result['total'];
}

function getLowStockProducts($limit = 10) {
    $sql = "SELECT p.*, c.nom as categorie_nom 
            FROM produits p 
            JOIN categories c ON p.categorie_id = c.id 
            WHERE p.stock <= p.seuil_alerte 
            ORDER BY p.stock ASC 
            LIMIT ?";
    return fetchAll($sql, [$limit]);
}

function getTotalCredits() {
    $sql = "SELECT 
                SUM(CASE WHEN type = 'client' THEN montant_du ELSE 0 END) as clients,
                SUM(CASE WHEN type = 'fournisseur' THEN montant_du ELSE 0 END) as fournisseurs
            FROM credits";
    return fetchOne($sql);
}

function getSalesByCategory($period = 'month') {
    $dateCondition = $period === 'month' ? 'MONTH(v.date_vente) = MONTH(CURDATE()) AND YEAR(v.date_vente) = YEAR(CURDATE())' : 'DATE(v.date_vente) = CURDATE()';
    
    $sql = "SELECT c.nom as categorie, SUM(vd.total_ligne) as total
            FROM ventes v
            JOIN ventes_details vd ON v.id = vd.vente_id
            JOIN produits p ON vd.produit_id = p.id
            JOIN categories c ON p.categorie_id = c.id
            WHERE $dateCondition
            GROUP BY c.id, c.nom
            ORDER BY total DESC";
    
    return fetchAll($sql);
}

/**
 * Fonctions de validation des données
 */
function validateProductData($data) {
    $errors = [];
    
    if (empty($data['nom'])) {
        $errors[] = 'Le nom du produit est obligatoire.';
    }
    
    if (empty($data['categorie_id'])) {
        $errors[] = 'La catégorie est obligatoire.';
    }
    
    if (!is_numeric($data['prix_achat']) || $data['prix_achat'] < 0) {
        $errors[] = 'Le prix d\'achat doit être un nombre positif.';
    }
    
    if (!is_numeric($data['prix_vente']) || $data['prix_vente'] < 0) {
        $errors[] = 'Le prix de vente doit être un nombre positif.';
    }
    
    if (!is_numeric($data['stock']) || $data['stock'] < 0) {
        $errors[] = 'Le stock doit être un nombre positif.';
    }
    
    if (!is_numeric($data['seuil_alerte']) || $data['seuil_alerte'] < 0) {
        $errors[] = 'Le seuil d\'alerte doit être un nombre positif.';
    }
    
    // Validation du code-barres (2 lettres + 5 chiffres)
    if (!empty($data['code_barres'])) {
        if (!preg_match('/^[A-Z]{2}\d{5}$/', $data['code_barres'])) {
            $errors[] = 'Le code-barres doit être composé de 2 lettres majuscules suivies de 5 chiffres (ex: EL12345 pour Électricité).';
        } else {
            // Vérification que le préfixe correspond à la catégorie si elle est spécifiée
            if (!empty($data['categorie_id'])) {
                $categoryPrefixes = [
                    'Électricité' => 'EL',
                    'Plomberie' => 'PL',
                    'Peinture' => 'PE',
                    'Quincaillerie' => 'QU',
                    'Outillage' => 'OU',
                    'Menuiserie' => 'ME',
                    'Maçonnerie' => 'MA',
                    'Autres' => 'AU'
                ];
                
                $sql = "SELECT nom FROM categories WHERE id = ?";
                $result = fetchOne($sql, [$data['categorie_id']]);
                if ($result && isset($categoryPrefixes[$result['nom']])) {
                    $expectedPrefix = $categoryPrefixes[$result['nom']];
                    $actualPrefix = substr($data['code_barres'], 0, 2);
                    if ($actualPrefix !== $expectedPrefix) {
                        $errors[] = "Le code-barres doit commencer par '$expectedPrefix' pour la catégorie '{$result['nom']}' (ex: {$expectedPrefix}12345).";
                    }
                }
            }
        }
    }
    
    return $errors;
}

function validateVenteData($data) {
    $errors = [];
    
    if (empty($data['produits']) || !is_array($data['produits'])) {
        $errors[] = 'Au moins un produit doit être sélectionné.';
    }
    
    if (!is_numeric($data['remise']) || $data['remise'] < 0) {
        $errors[] = 'La remise doit être un nombre positif.';
    }
    
    return $errors;
}

/**
 * Fonctions de réponse JSON
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function jsonSuccess($message, $data = null) {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

function jsonError($message, $status = 400) {
    jsonResponse([
        'success' => false,
        'message' => $message
    ], $status);
}

/**
 * Fonctions de redirection
 */
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

function redirectBack() {
    $referer = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    redirect($referer);
}

/**
 * Fonctions de debug
 */
function debug($data) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
}

function logError($message, $context = []) {
    $logFile = 'logs/error.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message" . (!empty($context) ? ' ' . json_encode($context) : '') . PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

/**
 * Récupérer les détails des produits d'une vente
 */
function getSaleProducts($venteId) {
    $sql = "SELECT vd.quantite, vd.prix_unitaire, vd.total_ligne, p.nom as produit_nom, p.code_barres
            FROM ventes_details vd
            JOIN produits p ON vd.produit_id = p.id
            WHERE vd.vente_id = ?
            ORDER BY p.nom";
    return fetchAll($sql, [$venteId]);
}

/**
 * Fonctions de gestion des contacts
 */
function getContacts($typeFilter = '', $searchTerm = '', $statusFilter = '') {
    $sql = "SELECT * FROM contacts WHERE 1=1";
    $params = [];
    
    if (!empty($typeFilter)) {
        $sql .= " AND type_contact = ?";
        $params[] = $typeFilter;
    }
    
    if (!empty($searchTerm)) {
        $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR entreprise LIKE ? OR telephone LIKE ? OR email LIKE ?)";
        $searchPattern = "%$searchTerm%";
        $params = array_merge($params, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern]);
    }
    
    if (!empty($statusFilter)) {
        $sql .= " AND statut = ?";
        $params[] = $statusFilter;
    }
    
    $sql .= " ORDER BY nom, prenom";
    
    return fetchAll($sql, $params);
}

function getContactById($id) {
    $sql = "SELECT * FROM contacts WHERE id = ?";
    return fetchOne($sql, [$id]);
}

function addContact($data) {
    $sql = "INSERT INTO contacts (nom, prenom, entreprise, type_contact, telephone, email, adresse, ville, code_postal, pays, specialite, notes, statut, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $params = [
        sanitizeInput($data['nom']),
        sanitizeInput($data['prenom'] ?? ''),
        sanitizeInput($data['entreprise'] ?? ''),
        sanitizeInput($data['type_contact']),
        sanitizeInput($data['telephone'] ?? ''),
        sanitizeInput($data['email'] ?? ''),
        sanitizeInput($data['adresse'] ?? ''),
        sanitizeInput($data['ville'] ?? ''),
        sanitizeInput($data['code_postal'] ?? ''),
        sanitizeInput($data['pays'] ?? 'Maroc'),
        sanitizeInput($data['specialite'] ?? ''),
        sanitizeInput($data['notes'] ?? ''),
        sanitizeInput($data['statut'] ?? 'actif'),
        $_SESSION['user_id'] ?? null
    ];
    
    executeQuery($sql, $params);
    
    // Redirection avec message de succès
    header('Location: contacts.php?success=contact_added');
    exit();
}

function editContact($data) {
    $sql = "UPDATE contacts SET 
            nom = ?, prenom = ?, entreprise = ?, type_contact = ?, telephone = ?, 
            email = ?, adresse = ?, ville = ?, code_postal = ?, pays = ?, 
            specialite = ?, notes = ?, statut = ?
            WHERE id = ?";
    
    $params = [
        sanitizeInput($data['nom']),
        sanitizeInput($data['prenom'] ?? ''),
        sanitizeInput($data['entreprise'] ?? ''),
        sanitizeInput($data['type_contact']),
        sanitizeInput($data['telephone'] ?? ''),
        sanitizeInput($data['email'] ?? ''),
        sanitizeInput($data['adresse'] ?? ''),
        sanitizeInput($data['ville'] ?? ''),
        sanitizeInput($data['code_postal'] ?? ''),
        sanitizeInput($data['pays'] ?? 'Maroc'),
        sanitizeInput($data['specialite'] ?? ''),
        sanitizeInput($data['notes'] ?? ''),
        sanitizeInput($data['statut'] ?? 'actif'),
        (int)$data['id']
    ];
    
    executeQuery($sql, $params);
    
    // Redirection avec message de succès
    header('Location: contacts.php?success=contact_updated');
    exit();
}

function deleteContact($id) {
    $sql = "DELETE FROM contacts WHERE id = ?";
    executeQuery($sql, [(int)$id]);
    
    // Redirection avec message de succès
    header('Location: contacts.php?success=contact_deleted');
    exit();
}

function getContactCount() {
    $sql = "SELECT COUNT(*) as total FROM contacts";
    $result = fetchOne($sql);
    return $result['total'];
}

function getContactCountByType($type) {
    $sql = "SELECT COUNT(*) as total FROM contacts WHERE type_contact = ?";
    $result = fetchOne($sql, [$type]);
    return $result['total'];
}

function validateContactData($data) {
    $errors = [];
    
    if (empty($data['nom'])) {
        $errors[] = 'Le nom est obligatoire.';
    }
    
    if (empty($data['type_contact'])) {
        $errors[] = 'Le type de contact est obligatoire.';
    }
    
    if (!empty($data['email']) && !isValidEmail($data['email'])) {
        $errors[] = 'L\'adresse email n\'est pas valide.';
    }
    
    return $errors;
}
