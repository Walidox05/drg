# 🔔 Système de Notifications - Documentation

## 📋 Vue d'ensemble

Le système de notifications avancé pour la gestion de droguerie permet d'envoyer des alertes en temps réel pour les événements importants du système.

## 🚀 Fonctionnalités

### ✅ Types de Notifications

1. **Alertes de Stock Bas** (`stock`)
   - Déclenché quand un produit atteint son seuil d'alerte
   - Notification automatique pour tous les utilisateurs avec les alertes activées
   - Prévention des ruptures de stock

2. **Alertes de Ventes** (`sales`)
   - Déclenché pour les ventes importantes (> 1000 DH)
   - Inclut le montant et le nom du client
   - Suivi des performances commerciales

3. **Alertes de Crédits** (`credit`)
   - Déclenché lors de la création de nouveaux crédits
   - Distinction entre crédits clients et fournisseurs
   - Suivi des créances

4. **Notifications Système** (`system`)
   - Notifications générales du système
   - Maintenance, sauvegardes, etc.
   - Tests et diagnostics

### ✅ Méthodes de Notification

1. **Notifications In-App**
   - Interface dédiée (`notifications.php`)
   - Badge de compteur dans la navbar
   - Dropdown de notifications rapides
   - Marquer comme lu/supprimer

2. **Notifications Email**
   - Templates HTML personnalisés
   - Configuration par utilisateur
   - Envoi automatique selon les préférences

3. **Notifications SMS**
   - Intégration API SMS (configurable)
   - Numéro de téléphone utilisateur requis
   - Alertes critiques uniquement

4. **Notifications Navigateur**
   - Notifications push du navigateur
   - Permission utilisateur requise
   - Alertes en temps réel

## 🛠️ Installation

### 1. Base de Données

Exécuter le script SQL pour créer les tables nécessaires :

```sql
-- Table notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    type ENUM('stock', 'sales', 'credit', 'system') NOT NULL DEFAULT 'system',
    titre VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    donnees JSON,
    lu BOOLEAN DEFAULT FALSE,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_utilisateur_lu (utilisateur_id, lu),
    INDEX idx_date_creation (date_creation),
    INDEX idx_type (type)
);

-- Colonnes de notification pour utilisateurs
ALTER TABLE utilisateurs 
ADD COLUMN IF NOT EXISTS email_notifications BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS sms_notifications BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS low_stock_alerts BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS sales_alerts BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS credit_alerts BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) NULL;
```

### 2. Fichiers Ajoutés

- `notifications.php` - Interface de gestion des notifications
- `includes/notification_functions.php` - Fonctions de notification
- `api/check_notifications.php` - API de vérification des notifications
- `api/create_test_notification.php` - API de création de tests
- `test_notifications.php` - Page de test du système

### 3. Fichiers Modifiés

- `includes/header.php` - Ajout du badge de notifications
- `includes/footer.php` - JavaScript pour les notifications
- `sales.php` - Intégration des notifications de ventes
- `products.php` - Intégration des alertes de stock
- `add_credit.php` - Intégration des notifications de crédits

## 📖 Utilisation

### Interface Utilisateur

1. **Accès aux Notifications**
   - Cliquer sur l'icône de cloche dans la navbar
   - Ou aller dans "Notifications" dans le menu latéral

2. **Gestion des Notifications**
   - Marquer comme lu : cliquer sur la coche
   - Supprimer : cliquer sur la poubelle
   - Tout marquer comme lu : bouton en haut

3. **Paramètres**
   - Types de notifications à recevoir
   - Méthodes de notification (email/SMS)
   - Seuils d'alerte personnalisés

### API Endpoints

#### Vérifier les Notifications
```http
GET /api/check_notifications.php?last_check=2024-01-01 10:00:00
```

**Réponse :**
```json
{
    "success": true,
    "new_notifications": 2,
    "unread_count": 5,
    "notifications": [
        {
            "id": 1,
            "type": "stock",
            "titre": "Alerte Stock Bas",
            "message": "Le produit X a un stock faible",
            "date_creation": "2024-01-01 10:30:00"
        }
    ]
}
```

#### Créer une Notification de Test
```http
POST /api/create_test_notification.php
Content-Type: application/json

{
    "type": "system",
    "titre": "Test Notification",
    "message": "Ceci est un test"
}
```

## 🔧 Configuration

### Paramètres Email

Pour configurer l'envoi d'emails, modifier `includes/notification_functions.php` :

```php
// Configuration SMTP
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
```

### Paramètres SMS

Pour configurer l'envoi SMS, modifier la fonction `sendSMSViaAPI()` :

```php
function sendSMSViaAPI($phoneNumber, $message) {
    // Configuration pour votre service SMS
    $apiKey = 'your_sms_api_key';
    $apiUrl = 'https://api.smsservice.com/send';
    
    // Implémentation selon votre fournisseur SMS
}
```

### Seuils d'Alerte

Les seuils peuvent être configurés dans `config/config.php` :

```php
// Seuils d'alerte
define('LOW_STOCK_THRESHOLD', 10);
define('CRITICAL_STOCK_THRESHOLD', 5);
define('IMPORTANT_SALE_THRESHOLD', 1000); // DH
```

## 🧪 Tests

### Page de Test

Accéder à `test_notifications.php` pour :

1. **Créer des Notifications de Test**
   - Génère 4 notifications de différents types
   - Teste l'affichage et les fonctionnalités

2. **Vérifier les Alertes de Stock**
   - Lance la vérification automatique
   - Crée des alertes pour les stocks bas

3. **Nettoyer les Anciennes Notifications**
   - Supprime les notifications de plus de 30 jours
   - Maintenance du système

4. **Test des Notifications Système**
   - Teste les notifications navigateur
   - Vérifie l'intégration JavaScript

### Tests Automatiques

```php
// Test de création de notification
$success = createNotification(
    $userId,
    'stock',
    'Test Alerte',
    'Message de test',
    ['test' => true]
);

// Test de vérification des alertes
checkLowStockAlerts();

// Test de nettoyage
cleanupOldNotifications();
```

## 🔒 Sécurité

### Protection CSRF

Toutes les actions de notification utilisent des tokens CSRF :

```php
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $error = 'Erreur de sécurité. Veuillez réessayer.';
}
```

### Validation des Données

```php
// Validation du type de notification
$allowedTypes = ['stock', 'sales', 'credit', 'system'];
if (!in_array($type, $allowedTypes)) {
    throw new Exception('Type de notification invalide');
}

// Validation de l'utilisateur
if (!isLoggedIn()) {
    http_response_code(401);
    exit;
}
```

### Limitation de Fréquence

Les alertes de stock bas sont limitées à une fois par 24h par produit :

```php
$sql = "SELECT COUNT(*) as count FROM notifications 
        WHERE type = 'stock' AND donnees LIKE ? 
        AND date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
```

## 📊 Maintenance

### Nettoyage Automatique

```php
// Supprimer les notifications de plus de 30 jours
function cleanupOldNotifications() {
    $sql = "DELETE FROM notifications 
            WHERE date_creation < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    return executeQuery($sql);
}
```

### Logs et Monitoring

```php
// Log des notifications importantes
logSecurityEvent('notification_sent', [
    'type' => $type,
    'user_id' => $userId,
    'success' => $success
]);
```

### Statistiques

```sql
-- Statistiques des notifications
SELECT 
    type,
    COUNT(*) as total,
    COUNT(CASE WHEN lu = 0 THEN 1 END) as unread,
    DATE(date_creation) as date
FROM notifications 
WHERE utilisateur_id = ?
GROUP BY type, DATE(date_creation)
ORDER BY date DESC;
```

## 🚀 Optimisations

### Performance

1. **Index de Base de Données**
   - Index sur `utilisateur_id` et `lu`
   - Index sur `date_creation` pour le nettoyage
   - Index sur `type` pour les filtres

2. **Cache des Notifications**
   - Mise en cache des notifications récentes
   - Réduction des requêtes base de données

3. **Vérification Différée**
   - Vérification des nouvelles notifications toutes les 30 secondes
   - Pas de polling constant

### Scalabilité

1. **Queue de Notifications**
   - Pour les gros volumes, utiliser une queue
   - Traitement asynchrone des notifications

2. **Partitionnement**
   - Partitionner la table par date
   - Amélioration des performances de nettoyage

3. **CDN pour les Assets**
   - Icônes et images via CDN
   - Réduction de la charge serveur

## 🔧 Dépannage

### Problèmes Courants

1. **Notifications non reçues**
   - Vérifier les paramètres utilisateur
   - Contrôler les logs d'erreur
   - Tester la configuration email/SMS

2. **Badge de notification incorrect**
   - Vider le cache navigateur
   - Vérifier les permissions JavaScript
   - Contrôler les erreurs console

3. **Performance lente**
   - Vérifier les index de base de données
   - Optimiser les requêtes
   - Réduire la fréquence de vérification

### Logs de Debug

```php
// Activer le debug des notifications
define('NOTIFICATION_DEBUG', true);

// Logs détaillés
if (NOTIFICATION_DEBUG) {
    error_log("Notification created: " . json_encode($notification));
}
```

## 📈 Évolutions Futures

### Fonctionnalités Prévues

1. **Notifications Push**
   - Service Worker pour notifications offline
   - Intégration Firebase Cloud Messaging

2. **Templates Personnalisables**
   - Éditeur de templates email
   - Variables dynamiques

3. **Intégration WhatsApp**
   - API WhatsApp Business
   - Notifications instantanées

4. **Analytics Avancés**
   - Taux d'ouverture des notifications
   - Statistiques d'engagement
   - A/B testing des messages

### API Extensions

```php
// API pour notifications externes
POST /api/external_notifications.php
{
    "type": "external",
    "title": "External Alert",
    "message": "External system notification",
    "priority": "high"
}
```

---

**Version :** 1.0.0  
**Dernière mise à jour :** 2024-01-01  
**Auteur :** Système de Gestion Droguerie
