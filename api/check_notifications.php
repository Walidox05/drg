<?php
require_once '../includes/functions.php';
require_once '../includes/security.php';
require_once '../includes/notification_functions.php';

// Vérifier la connexion
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

// Récupérer les paramètres
$lastCheck = $_GET['last_check'] ?? null;
$userId = $_SESSION['user_id'];

// Récupérer les nouvelles notifications
$newNotifications = checkNewNotifications($userId, $lastCheck);

// Compter les notifications non lues
$unreadCount = countUnreadNotifications($userId);

// Préparer la réponse
$response = [
    'success' => true,
    'new_notifications' => count($newNotifications),
    'unread_count' => $unreadCount,
    'notifications' => [],
    'timestamp' => date('Y-m-d H:i:s')
];

// Formater les notifications pour la réponse
foreach ($newNotifications as $notification) {
    $response['notifications'][] = [
        'id' => $notification['id'],
        'type' => $notification['type'],
        'titre' => $notification['titre'],
        'message' => $notification['message'],
        'date_creation' => $notification['date_creation'],
        'donnees' => json_decode($notification['donnees'], true)
    ];
}

// En-têtes de réponse
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

// Retourner la réponse JSON
echo json_encode($response);
