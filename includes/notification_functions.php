<?php
/**
 * Fonctions de gestion des notifications
 */

require_once 'config/database.php';
require_once 'config/config.php';

/**
 * Créer une nouvelle notification
 */
function createNotification($userId, $type, $titre, $message, $data = []) {
    $sql = "INSERT INTO notifications (utilisateur_id, type, titre, message, donnees, date_creation) 
            VALUES (?, ?, ?, ?, ?, NOW())";
    
    $donnees = json_encode($data);
    $result = executeQuery($sql, [$userId, $type, $titre, $message, $donnees]);
    
    if ($result) {
        // Vérifier les paramètres utilisateur pour les notifications
        $userSettings = getUserNotificationSettings($userId);
        
        // Envoyer les notifications selon les préférences
        if ($userSettings['email_notifications']) {
            sendEmailNotification($userId, $titre, $message, $type);
        }
        
        if ($userSettings['sms_notifications']) {
            sendSMSNotification($userId, $titre, $message);
        }
        
        return true;
    }
    
    return false;
}

/**
 * Récupérer les paramètres de notification d'un utilisateur
 */
function getUserNotificationSettings($userId) {
    $sql = "SELECT email_notifications, sms_notifications, low_stock_alerts, sales_alerts, credit_alerts 
            FROM utilisateurs WHERE id = ?";
    $settings = fetchOne($sql, [$userId]);
    
    return [
        'email_notifications' => $settings['email_notifications'] ?? 0,
        'sms_notifications' => $settings['sms_notifications'] ?? 0,
        'low_stock_alerts' => $settings['low_stock_alerts'] ?? 0,
        'sales_alerts' => $settings['sales_alerts'] ?? 0,
        'credit_alerts' => $settings['credit_alerts'] ?? 0
    ];
}

/**
 * Envoyer une notification par email
 */
function sendEmailNotification($userId, $titre, $message, $type = 'system') {
    // Récupérer les informations utilisateur
    $sql = "SELECT email, nom FROM utilisateurs WHERE id = ?";
    $user = fetchOne($sql, [$userId]);
    
    if (!$user || !$user['email']) {
        return false;
    }
    
    $to = $user['email'];
    $subject = "[" . APP_NAME . "] " . $titre;
    
    // Template email selon le type
    $emailBody = getEmailTemplate($type, $titre, $message, $user['nom']);
    
    $headers = [
        'From: ' . APP_NAME . ' <noreply@' . $_SERVER['HTTP_HOST'] . '>',
        'Reply-To: noreply@' . $_SERVER['HTTP_HOST'],
        'Content-Type: text/html; charset=UTF-8',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($to, $subject, $emailBody, implode("\r\n", $headers));
}

/**
 * Envoyer une notification par SMS
 */
function sendSMSNotification($userId, $titre, $message) {
    // Récupérer le numéro de téléphone de l'utilisateur
    $sql = "SELECT telephone FROM utilisateurs WHERE id = ?";
    $user = fetchOne($sql, [$userId]);
    
    if (!$user || !$user['telephone']) {
        return false;
    }
    
    // Configuration SMS (exemple avec Twilio ou service local)
    $phoneNumber = $user['telephone'];
    $smsMessage = $titre . ": " . $message;
    
    // Ici vous pouvez intégrer votre service SMS préféré
    // Exemple avec un service local ou API SMS
    return sendSMSViaAPI($phoneNumber, $smsMessage);
}

/**
 * Envoyer SMS via API (exemple)
 */
function sendSMSViaAPI($phoneNumber, $message) {
    // Configuration pour votre service SMS
    $apiKey = 'your_sms_api_key';
    $apiUrl = 'https://api.smsservice.com/send';
    
    $data = [
        'to' => $phoneNumber,
        'message' => $message,
        'api_key' => $apiKey
    ];
    
    // Envoi via cURL (exemple)
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return $response !== false;
}

/**
 * Template email selon le type de notification
 */
function getEmailTemplate($type, $titre, $message, $userName) {
    $appName = APP_NAME;
    $currentDate = date('d/m/Y H:i');
    
    $color = '#667eea'; // Couleur par défaut
    $icon = 'fas fa-bell';
    
    switch ($type) {
        case 'stock':
            $color = '#dc3545';
            $icon = 'fas fa-box';
            break;
        case 'sales':
            $color = '#28a745';
            $icon = 'fas fa-shopping-cart';
            break;
        case 'credit':
            $color = '#ffc107';
            $icon = 'fas fa-credit-card';
            break;
        case 'system':
            $color = '#17a2b8';
            $icon = 'fas fa-cog';
            break;
    }
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>$titre</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, $color 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .notification-icon { font-size: 3rem; margin-bottom: 20px; }
            .btn { display: inline-block; padding: 12px 24px; background: $color; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 0.9rem; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <div class='notification-icon'>🔔</div>
                <h1>$appName</h1>
                <p>Notification système</p>
            </div>
            <div class='content'>
                <h2>$titre</h2>
                <p>Bonjour $userName,</p>
                <p>$message</p>
                <p>Date: $currentDate</p>
                <a href='" . APP_URL . "' class='btn'>Accéder au système</a>
            </div>
            <div class='footer'>
                <p>Cette notification a été envoyée automatiquement par $appName</p>
                <p>Si vous ne souhaitez plus recevoir ces notifications, vous pouvez modifier vos paramètres dans le système.</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Vérifier et créer les alertes de stock bas
 */
function checkLowStockAlerts() {
    $sql = "SELECT p.id, p.nom, p.stock, p.seuil_alerte, c.nom as categorie 
            FROM produits p 
            JOIN categories c ON p.categorie_id = c.id 
            WHERE p.stock <= p.seuil_alerte AND p.actif = 1";
    
    $lowStockProducts = fetchAll($sql);
    
    foreach ($lowStockProducts as $product) {
        // Vérifier si une alerte a déjà été envoyée récemment (dans les dernières 24h)
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE type = 'stock' AND donnees LIKE ? AND date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $existingAlert = fetchOne($sql, ['%"product_id":"' . $product['id'] . '"%']);
        
        if ($existingAlert['count'] == 0) {
            $titre = "Alerte Stock Bas";
            $message = "Le produit '{$product['nom']}' (Catégorie: {$product['categorie']}) a un stock faible: {$product['stock']} unités restantes.";
            
            // Créer la notification pour tous les utilisateurs avec les alertes activées
            $sql = "SELECT id FROM utilisateurs WHERE low_stock_alerts = 1";
            $users = fetchAll($sql);
            
            foreach ($users as $user) {
                createNotification(
                    $user['id'],
                    'stock',
                    $titre,
                    $message,
                    ['product_id' => $product['id'], 'stock' => $product['stock'], 'seuil' => $product['seuil_alerte']]
                );
            }
        }
    }
}

/**
 * Créer une notification de vente importante
 */
function createSalesNotification($venteId, $total, $clientName = '') {
    $titre = "Nouvelle Vente";
    $message = "Une nouvelle vente de " . number_format($total, 2) . " DH";
    if ($clientName) {
        $message .= " a été effectuée pour le client: $clientName";
    } else {
        $message .= " a été effectuée.";
    }
    
    // Créer la notification pour tous les utilisateurs avec les alertes de ventes activées
    $sql = "SELECT id FROM utilisateurs WHERE sales_alerts = 1";
    $users = fetchAll($sql);
    
    foreach ($users as $user) {
        createNotification(
            $user['id'],
            'sales',
            $titre,
            $message,
            ['vente_id' => $venteId, 'total' => $total, 'client_name' => $clientName]
        );
    }
}

/**
 * Créer une notification de crédit
 */
function createCreditNotification($creditId, $type, $nom, $montant) {
    $titre = "Nouveau Crédit";
    $message = "Un nouveau crédit de " . number_format($montant, 2) . " DH a été créé pour $type: $nom";
    
    // Créer la notification pour tous les utilisateurs avec les alertes de crédits activées
    $sql = "SELECT id FROM utilisateurs WHERE credit_alerts = 1";
    $users = fetchAll($sql);
    
    foreach ($users as $user) {
        createNotification(
            $user['id'],
            'credit',
            $titre,
            $message,
            ['credit_id' => $creditId, 'type' => $type, 'nom' => $nom, 'montant' => $montant]
        );
    }
}

/**
 * Marquer une notification comme lue
 */
function markNotificationAsRead($notificationId, $userId) {
    $sql = "UPDATE notifications SET lu = 1 WHERE id = ? AND utilisateur_id = ?";
    return executeQuery($sql, [$notificationId, $userId]);
}

/**
 * Supprimer une notification
 */
function deleteNotification($notificationId, $userId) {
    $sql = "DELETE FROM notifications WHERE id = ? AND utilisateur_id = ?";
    return executeQuery($sql, [$notificationId, $userId]);
}

/**
 * Récupérer les notifications non lues d'un utilisateur
 */
function getUnreadNotifications($userId, $limit = 10) {
    $sql = "SELECT * FROM notifications WHERE utilisateur_id = ? AND lu = 0 ORDER BY date_creation DESC LIMIT ?";
    return fetchAll($sql, [$userId, $limit]);
}

/**
 * Récupérer toutes les notifications d'un utilisateur
 */
function getAllNotifications($userId, $limit = 50) {
    $sql = "SELECT * FROM notifications WHERE utilisateur_id = ? ORDER BY date_creation DESC LIMIT ?";
    return fetchAll($sql, [$userId, $limit]);
}

/**
 * Compter les notifications non lues
 */
function countUnreadNotifications($userId) {
    $sql = "SELECT COUNT(*) as count FROM notifications WHERE utilisateur_id = ? AND lu = 0";
    $result = fetchOne($sql, [$userId]);
    return $result['count'] ?? 0;
}

/**
 * Nettoyer les anciennes notifications (plus de 30 jours)
 */
function cleanupOldNotifications() {
    $sql = "DELETE FROM notifications WHERE date_creation < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    return executeQuery($sql);
}

/**
 * Créer une notification système
 */
function createSystemNotification($message, $titre = "Notification Système") {
    $sql = "SELECT id FROM utilisateurs";
    $users = fetchAll($sql);
    
    foreach ($users as $user) {
        createNotification($user['id'], 'system', $titre, $message);
    }
}

/**
 * Vérifier les nouvelles notifications (pour l'API)
 */
function checkNewNotifications($userId, $lastCheck = null) {
    $sql = "SELECT * FROM notifications WHERE utilisateur_id = ? AND lu = 0";
    $params = [$userId];
    
    if ($lastCheck) {
        $sql .= " AND date_creation > ?";
        $params[] = $lastCheck;
    }
    
    $sql .= " ORDER BY date_creation DESC LIMIT 10";
    
    return fetchAll($sql, $params);
}

/**
 * Envoyer une notification push (pour les navigateurs)
 */
function sendPushNotification($userId, $title, $message, $icon = null) {
    // Cette fonction peut être utilisée pour les notifications push du navigateur
    // Nécessite une configuration Web Push API
    
    $notification = [
        'title' => $title,
        'message' => $message,
        'icon' => $icon ?: APP_URL . 'favicon.ico',
        'url' => APP_URL,
        'timestamp' => time()
    ];
    
    // Stocker la notification pour l'envoyer via JavaScript
    $_SESSION['push_notifications'][] = $notification;
    
    return true;
}

/**
 * Récupérer les notifications push en attente
 */
function getPendingPushNotifications() {
    $notifications = $_SESSION['push_notifications'] ?? [];
    unset($_SESSION['push_notifications']);
    return $notifications;
}

/**
 * Créer une notification de maintenance
 */
function createMaintenanceNotification($message, $type = 'info') {
    $titre = "Maintenance Système";
    
    switch ($type) {
        case 'warning':
            $titre = "⚠️ " . $titre;
            break;
        case 'error':
            $titre = "🚨 " . $titre;
            break;
        case 'success':
            $titre = "✅ " . $titre;
            break;
        default:
            $titre = "ℹ️ " . $titre;
    }
    
    createSystemNotification($message, $titre);
}

/**
 * Notification de sauvegarde automatique
 */
function createBackupNotification($backupFile, $size) {
    $message = "Sauvegarde automatique créée: " . basename($backupFile) . " (" . formatFileSize($size) . ")";
    createSystemNotification($message, "💾 Sauvegarde Système");
}

/**
 * Formater la taille d'un fichier
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, 2) . ' ' . $units[$pow];
}
