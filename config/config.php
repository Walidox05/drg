<?php
/**
 * Configuration générale de l'application
 */

// Informations de l'application
define('APP_NAME', 'Gestion Droguerie');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/drog%20hachami/');

// Configuration des sessions
define('SESSION_NAME', 'droguerie_session');
define('SESSION_LIFETIME', 3600); // 1 heure

// Configuration des uploads
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// Configuration des rapports
define('REPORTS_DIR', 'reports/');
define('EXPORT_FORMATS', ['pdf', 'excel']);

// Configuration de sécurité
define('HASH_COST', 12);
define('TOKEN_LIFETIME', 1800); // 30 minutes

// Configuration des langues
define('DEFAULT_LANGUAGE', 'fr');
define('AVAILABLE_LANGUAGES', ['fr', 'ar']);

// Configuration des devises
define('CURRENCY', 'DH');
define('CURRENCY_SYMBOL', 'د.م');

// Configuration des alertes
define('LOW_STOCK_THRESHOLD', 10);
define('CRITICAL_STOCK_THRESHOLD', 5);

// Configuration des graphiques
define('CHART_COLORS', [
    '#007bff', '#28a745', '#ffc107', '#dc3545', 
    '#6f42c1', '#fd7e14', '#20c997', '#e83e8c'
]);

// Configuration des catégories par défaut
define('DEFAULT_CATEGORIES', [
    'Électricité' => ['color' => '#ffc107', 'icon' => 'fas fa-bolt'],
    'Plomberie' => ['color' => '#17a2b8', 'icon' => 'fas fa-faucet'],
    'Peinture' => ['color' => '#28a745', 'icon' => 'fas fa-paint-brush'],
    'Quincaillerie' => ['color' => '#dc3545', 'icon' => 'fas fa-tools'],
    'Outillage' => ['color' => '#6f42c1', 'icon' => 'fas fa-wrench'],
    'Autres' => ['color' => '#6c757d', 'icon' => 'fas fa-box']
]);

// Configuration des modes de paiement
define('PAYMENT_METHODS', [
    'espèces' => ['label' => 'Espèces', 'icon' => 'fas fa-money-bill'],
    'carte' => ['label' => 'Carte', 'icon' => 'fas fa-credit-card'],
    'chèque' => ['label' => 'Chèque', 'icon' => 'fas fa-file-invoice']
]);

// Configuration des catégories de dépenses
define('EXPENSE_CATEGORIES', [
    'loyer' => 'Loyer',
    'electricite' => 'Électricité',
    'eau' => 'Eau',
    'salaires' => 'Salaires',
    'entretien' => 'Entretien',
    'autres' => 'Autres'
]);

// Configuration des statuts
define('STATUS_OPTIONS', [
    'payé' => 'Payé',
    'en attente' => 'En attente'
]);

// Configuration des types de crédits
define('CREDIT_TYPES', [
    'client' => 'Client',
    'fournisseur' => 'Fournisseur'
]);

/**
 * Classe Config pour la gestion de la configuration
 */
class Config {
    private static $config = [];

    public static function get($key, $default = null) {
        return self::$config[$key] ?? $default;
    }

    public static function set($key, $value) {
        self::$config[$key] = $value;
    }

    public static function load($file) {
        if (file_exists($file)) {
            $config = include $file;
            self::$config = array_merge(self::$config, $config);
        }
    }

    public static function getAppUrl() {
        return rtrim(APP_URL, '/') . '/';
    }

    public static function getUploadPath() {
        return self::getAppUrl() . UPLOAD_DIR;
    }

    public static function getReportsPath() {
        return self::getAppUrl() . REPORTS_DIR;
    }
}

// Initialisation de la configuration
Config::set('app_name', APP_NAME);
Config::set('app_version', APP_VERSION);
Config::set('app_url', APP_URL);
