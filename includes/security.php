<?php
/**
 * Middleware de sécurité pour l'application
 */

require_once 'functions.php';

/**
 * Vérifier l'authentification pour les API
 */
function requireAPIAuth() {
    // Vérifier l'authentification de base
    requireLogin();
    
    // Vérifier que la requête vient du même domaine (protection CSRF)
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        $allowedOrigins = [
            'http://localhost',
            'http://127.0.0.1',
            'https://localhost',
            'https://127.0.0.1'
        ];
        
        $origin = $_SERVER['HTTP_ORIGIN'];
        $isAllowed = false;
        
        foreach ($allowedOrigins as $allowedOrigin) {
            if (strpos($origin, $allowedOrigin) === 0) {
                $isAllowed = true;
                break;
            }
        }
        
        if (!$isAllowed) {
            http_response_code(403);
            jsonResponse(['error' => 'Origin non autorisé'], 403);
            exit();
        }
    }
}

/**
 * Vérifier les permissions d'administrateur pour les API
 */
function requireAPIAdmin() {
    requireAPIAuth();
    
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        jsonResponse(['error' => 'Accès refusé - Droits administrateur requis'], 403);
        exit();
    }
}

/**
 * Protection contre les attaques par force brute
 */
function checkBruteForce($identifier, $maxAttempts = 5, $lockoutTime = 900) {
    $attempts = $_SESSION['login_attempts'][$identifier] ?? 0;
    $lastAttempt = $_SESSION['last_attempt'][$identifier] ?? 0;
    
    // Vérifier si l'utilisateur est verrouillé
    if ($attempts >= $maxAttempts && (time() - $lastAttempt) < $lockoutTime) {
        return false;
    }
    
    // Réinitialiser les tentatives si le temps de verrouillage est écoulé
    if ((time() - $lastAttempt) >= $lockoutTime) {
        $_SESSION['login_attempts'][$identifier] = 0;
        $_SESSION['last_attempt'][$identifier] = 0;
    }
    
    return true;
}

/**
 * Enregistrer une tentative de connexion échouée
 */
function recordFailedAttempt($identifier) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    if (!isset($_SESSION['last_attempt'])) {
        $_SESSION['last_attempt'] = [];
    }
    
    $_SESSION['login_attempts'][$identifier] = ($_SESSION['login_attempts'][$identifier] ?? 0) + 1;
    $_SESSION['last_attempt'][$identifier] = time();
}

/**
 * Réinitialiser les tentatives de connexion
 */
function resetFailedAttempts($identifier) {
    if (isset($_SESSION['login_attempts'][$identifier])) {
        unset($_SESSION['login_attempts'][$identifier]);
    }
    if (isset($_SESSION['last_attempt'][$identifier])) {
        unset($_SESSION['last_attempt'][$identifier]);
    }
}

/**
 * Validation des entrées avec des règles personnalisées
 */
function validateInput($input, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        $value = $input[$field] ?? '';
        
        if (isset($rule['required']) && $rule['required'] && empty($value)) {
            $errors[$field] = "Le champ '$field' est obligatoire.";
            continue;
        }
        
        if (!empty($value)) {
            // Validation de longueur
            if (isset($rule['min_length']) && strlen($value) < $rule['min_length']) {
                $errors[$field] = "Le champ '$field' doit contenir au moins {$rule['min_length']} caractères.";
            }
            
            if (isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
                $errors[$field] = "Le champ '$field' ne peut pas dépasser {$rule['max_length']} caractères.";
            }
            
            // Validation de type
            if (isset($rule['type'])) {
                switch ($rule['type']) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "Le champ '$field' doit être une adresse email valide.";
                        }
                        break;
                    case 'numeric':
                        if (!is_numeric($value)) {
                            $errors[$field] = "Le champ '$field' doit être un nombre.";
                        }
                        break;
                    case 'integer':
                        if (!is_numeric($value) || intval($value) != $value) {
                            $errors[$field] = "Le champ '$field' doit être un nombre entier.";
                        }
                        break;
                    case 'float':
                        if (!is_numeric($value)) {
                            $errors[$field] = "Le champ '$field' doit être un nombre décimal.";
                        }
                        break;
                }
            }
            
            // Validation par regex
            if (isset($rule['pattern'])) {
                if (!preg_match($rule['pattern'], $value)) {
                    $errors[$field] = $rule['message'] ?? "Le champ '$field' ne respecte pas le format requis.";
                }
            }
        }
    }
    
    return $errors;
}

/**
 * Nettoyer et valider les données de sortie
 */
function sanitizeOutput($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitizeOutput($value);
        }
    } elseif (is_string($data)) {
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    
    return $data;
}

/**
 * Générer un token de sécurité pour les formulaires
 */
function generateFormToken($formName) {
    startSession();
    $token = bin2hex(random_bytes(32));
    $_SESSION['form_tokens'][$formName] = $token;
    return $token;
}

/**
 * Vérifier un token de formulaire
 */
function verifyFormToken($formName, $token) {
    startSession();
    return isset($_SESSION['form_tokens'][$formName]) && 
           hash_equals($_SESSION['form_tokens'][$formName], $token);
}

/**
 * Nettoyer les tokens de formulaire expirés
 */
function cleanupExpiredTokens() {
    startSession();
    if (isset($_SESSION['form_tokens'])) {
        // Supprimer les tokens plus anciens que 1 heure
        $expiryTime = time() - 3600;
        foreach ($_SESSION['form_tokens'] as $formName => $token) {
            if (isset($_SESSION['token_timestamps'][$formName]) && 
                $_SESSION['token_timestamps'][$formName] < $expiryTime) {
                unset($_SESSION['form_tokens'][$formName]);
                unset($_SESSION['token_timestamps'][$formName]);
            }
        }
    }
}

/**
 * Headers de sécurité pour les réponses HTTP
 */
function setSecurityHeaders() {
    // Protection contre le clickjacking
    header('X-Frame-Options: DENY');
    
    // Protection contre le sniffing de contenu
    header('X-Content-Type-Options: nosniff');
    
    // Protection contre les attaques XSS
    header('X-XSS-Protection: 1; mode=block');
    
    // Politique de sécurité du contenu
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://cdnjs.cloudflare.com;");
    
    // Référer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Permissions Policy
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * Log des événements de sécurité
 */
function logSecurityEvent($event, $details = [], $level = 'INFO') {
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'level' => $level,
        'event' => $event,
        'user_id' => $_SESSION['user_id'] ?? 'anonymous',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'details' => $details
    ];
    
    $logFile = __DIR__ . '/../logs/security.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
}

// Appliquer les headers de sécurité
setSecurityHeaders();

// Nettoyer les tokens expirés
cleanupExpiredTokens();
