<?php
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier l'authentification pour l'API
requireAPIAuth();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit();
}

try {
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    $theme = $input['theme'] ?? null;
    
    if (!in_array($theme, ['light', 'dark'])) {
        echo json_encode(['success' => false, 'error' => 'Thème invalide']);
        exit();
    }
    
    // Mettre à jour le thème en session
    $_SESSION['theme'] = $theme;
    
    // Optionnel : Mettre à jour en base de données si l'utilisateur est connecté
    if (isset($_SESSION['user_id'])) {
        $sql = "UPDATE utilisateurs SET theme = ? WHERE id = ?";
        executeQuery($sql, [$theme, $_SESSION['user_id']]);
    }
    
    echo json_encode([
        'success' => true,
        'theme' => $theme,
        'message' => 'Thème mis à jour avec succès'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors de la mise à jour du thème: ' . $e->getMessage()
    ]);
}
?>
