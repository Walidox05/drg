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

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Données invalides']);
    exit;
}

$type = $input['type'] ?? 'system';
$titre = $input['titre'] ?? 'Test Notification';
$message = $input['message'] ?? 'Ceci est un test de notification.';
$data = $input['data'] ?? [];

// Valider le type
$allowedTypes = ['stock', 'sales', 'credit', 'system'];
if (!in_array($type, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Type de notification invalide']);
    exit;
}

// Créer la notification
$userId = $_SESSION['user_id'];
$success = createNotification($userId, $type, $titre, $message, $data);

if ($success) {
    echo json_encode([
        'success' => true,
        'message' => 'Notification créée avec succès',
        'notification' => [
            'type' => $type,
            'titre' => $titre,
            'message' => $message,
            'date_creation' => date('Y-m-d H:i:s')
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la création de la notification']);
}
