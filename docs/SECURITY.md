# Sécurité de l'Application

## Vue d'ensemble

Cette application a été sécurisée avec plusieurs couches de protection pour empêcher l'accès non autorisé et protéger contre les attaques courantes.

## Mesures de Sécurité Implémentées

### 1. Authentification et Sessions

#### Protection des Sessions
- **Session sécurisée** : Configuration des cookies de session avec `httponly`, `secure`, et `samesite`
- **Régénération d'ID** : L'ID de session est régénéré à chaque connexion pour prévenir la fixation de session
- **Expiration automatique** : Sessions expirées après 30 minutes d'inactivité
- **Nettoyage complet** : Suppression complète des données de session lors de la déconnexion

#### Authentification
- **Vérification obligatoire** : Toutes les pages protégées vérifient l'authentification
- **Redirection intelligente** : L'utilisateur est redirigé vers la page demandée après connexion
- **Protection contre la force brute** : Blocage après 5 tentatives échouées pendant 15 minutes

### 2. Protection CSRF (Cross-Site Request Forgery)

#### Tokens CSRF
- **Génération automatique** : Tokens uniques générés pour chaque formulaire
- **Vérification obligatoire** : Tous les formulaires POST vérifient le token CSRF
- **Expiration** : Tokens expirés automatiquement après 1 heure
- **Protection des API** : Vérification des origines pour les requêtes AJAX

### 3. Validation et Nettoyage des Données

#### Validation d'Entrée
- **Sanitisation** : Nettoyage automatique de toutes les entrées utilisateur
- **Validation par type** : Vérification des types de données (email, numérique, etc.)
- **Validation par longueur** : Contrôle des longueurs minimales et maximales
- **Validation par regex** : Patterns personnalisés pour des formats spécifiques

#### Protection XSS
- **Échappement HTML** : Toutes les sorties sont échappées avec `htmlspecialchars()`
- **Headers de sécurité** : Headers HTTP pour prévenir les attaques XSS
- **Content Security Policy** : Politique de sécurité du contenu configurée

### 4. Headers de Sécurité HTTP

#### Headers Implémentés
- `X-Frame-Options: DENY` - Protection contre le clickjacking
- `X-Content-Type-Options: nosniff` - Protection contre le sniffing de contenu
- `X-XSS-Protection: 1; mode=block` - Protection XSS du navigateur
- `Content-Security-Policy` - Politique de sécurité du contenu
- `Referrer-Policy: strict-origin-when-cross-origin` - Contrôle des référents
- `Permissions-Policy` - Contrôle des permissions du navigateur

### 5. Journalisation de Sécurité

#### Événements Loggés
- **Connexions réussies** : Log des connexions avec horodatage et IP
- **Tentatives échouées** : Log des tentatives de connexion échouées
- **Déconnexions** : Log des déconnexions utilisateur
- **Actions sensibles** : Log des actions administratives

#### Format des Logs
```json
{
    "timestamp": "2024-01-01 12:00:00",
    "level": "INFO",
    "event": "login_success",
    "user_id": "1",
    "ip": "192.168.1.1",
    "user_agent": "Mozilla/5.0...",
    "details": {"email": "user@example.com"}
}
```

### 6. Protection des API

#### Authentification API
- **Vérification de session** : Toutes les API vérifient l'authentification
- **Vérification d'origine** : Contrôle des domaines autorisés
- **Headers de sécurité** : Application automatique des headers de sécurité

#### Gestion des Erreurs
- **Codes d'état appropriés** : Utilisation des codes HTTP corrects
- **Messages d'erreur sécurisés** : Pas d'exposition d'informations sensibles
- **Log des erreurs** : Journalisation des erreurs pour audit

## Utilisation

### Protection des Pages

Pour protéger une page, ajoutez au début du fichier :

```php
<?php
require_once 'includes/functions.php';
requireLogin(); // Vérification d'authentification
```

### Protection des Formulaires

Pour ajouter la protection CSRF à un formulaire :

```php
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <!-- Autres champs du formulaire -->
</form>
```

### Protection des API

Pour sécuriser une API :

```php
<?php
require_once '../includes/functions.php';
require_once '../includes/security.php';

requireAPIAuth(); // Vérification d'authentification API
```

### Validation des Données

Pour valider des données d'entrée :

```php
$rules = [
    'email' => ['required' => true, 'type' => 'email'],
    'age' => ['required' => true, 'type' => 'integer', 'min' => 18]
];

$errors = validateInput($_POST, $rules);
if (!empty($errors)) {
    // Gérer les erreurs
}
```

## Tests de Sécurité

### Fichier de Test
Le fichier `test_security.php` permet de vérifier que toutes les mesures de sécurité sont en place :

1. **Test d'authentification** : Vérifie si l'utilisateur est connecté
2. **Test des headers** : Vérifie la présence des headers de sécurité
3. **Test des sessions** : Vérifie la configuration des sessions
4. **Test CSRF** : Vérifie la génération et validation des tokens
5. **Test de validation** : Vérifie la validation des données d'entrée
6. **Test force brute** : Vérifie la protection contre les attaques par force brute

### Accès au Test
Accédez à `http://votre-domaine/test_security.php` pour exécuter les tests.

## Recommandations de Production

### Configuration Serveur
1. **HTTPS obligatoire** : Configurez SSL/TLS en production
2. **Headers de sécurité** : Ajoutez les headers au niveau serveur
3. **Limitation de débit** : Configurez rate limiting sur le serveur
4. **Logs de sécurité** : Surveillez les logs de sécurité régulièrement

### Maintenance
1. **Mises à jour** : Maintenez PHP et les dépendances à jour
2. **Audits réguliers** : Effectuez des audits de sécurité périodiques
3. **Sauvegardes** : Sauvegardez régulièrement les données et logs
4. **Monitoring** : Surveillez les tentatives d'accès non autorisées

### Bonnes Pratiques
1. **Mots de passe forts** : Exigez des mots de passe complexes
2. **Authentification à deux facteurs** : Considérez l'ajout de 2FA
3. **Principle of least privilege** : Donnez le minimum de permissions nécessaires
4. **Séparation des environnements** : Isolez les environnements dev/staging/prod

## Fichiers de Sécurité

### Fichiers Principaux
- `includes/functions.php` - Fonctions de sécurité de base
- `includes/security.php` - Middleware de sécurité avancé
- `login.php` - Authentification sécurisée
- `logout.php` - Déconnexion sécurisée

### Fichiers de Configuration
- `config/config.php` - Configuration de l'application
- `config/database.php` - Configuration de la base de données

### Logs
- `logs/security.log` - Journal des événements de sécurité

## Support

Pour toute question concernant la sécurité de l'application, consultez :
1. La documentation PHP officielle
2. Les bonnes pratiques OWASP
3. Les guides de sécurité web
