<?php
require_once 'includes/functions.php';
require_once 'includes/notification_functions.php';

// Vérifier la connexion
if (!isLoggedIn()) {
    redirect('login.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_test_notifications':
            // Créer des notifications de test
            $userId = $_SESSION['user_id'];
            
            // Notification de stock bas
            createNotification(
                $userId,
                'stock',
                'Test - Alerte Stock Bas',
                'Le produit "Câble électrique 2.5mm" a un stock faible: 5 unités restantes.',
                ['product_id' => 1, 'stock' => 5, 'seuil' => 10]
            );
            
            // Notification de vente
            createNotification(
                $userId,
                'sales',
                'Test - Nouvelle Vente',
                'Une nouvelle vente de 1,250.00 DH a été effectuée pour le client: Ahmed Hassan.',
                ['vente_id' => 1, 'total' => 1250.00, 'client_name' => 'Ahmed Hassan']
            );
            
            // Notification de crédit
            createNotification(
                $userId,
                'credit',
                'Test - Nouveau Crédit',
                'Un nouveau crédit de 500.00 DH a été créé pour client: Mohamed Ali.',
                ['credit_id' => 1, 'type' => 'client', 'nom' => 'Mohamed Ali', 'montant' => 500.00]
            );
            
            // Notification système
            createNotification(
                $userId,
                'system',
                'Test - Notification Système',
                'Ceci est un test de notification système pour vérifier le fonctionnement.',
                ['test' => true]
            );
            
            $success = '4 notifications de test ont été créées avec succès !';
            break;
            
        case 'check_low_stock':
            checkLowStockAlerts();
            $success = 'Vérification des alertes de stock bas effectuée.';
            break;
            
        case 'cleanup_notifications':
            cleanupOldNotifications();
            $success = 'Nettoyage des anciennes notifications effectué.';
            break;
    }
}

// Récupérer les statistiques
$sql = "SELECT COUNT(*) as total FROM notifications WHERE utilisateur_id = ?";
$totalNotifications = fetchOne($sql, [$_SESSION['user_id']])['total'];

$sql = "SELECT COUNT(*) as total FROM notifications WHERE utilisateur_id = ? AND lu = 0";
$unreadNotifications = fetchOne($sql, [$_SESSION['user_id']])['total'];

$sql = "SELECT type, COUNT(*) as count FROM notifications WHERE utilisateur_id = ? GROUP BY type";
$notificationsByType = fetchAll($sql, [$_SESSION['user_id']]);

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">
                    <i class="fas fa-vial me-2"></i>
                    Test du Système de Notifications
                </h1>
                <a href="notifications.php" class="btn btn-primary">
                    <i class="fas fa-bell me-2"></i>
                    Voir les Notifications
                </a>
            </div>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-tools me-2"></i>
                        Outils de Test
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card border-primary">
                                <div class="card-body text-center">
                                    <i class="fas fa-bell fa-3x text-primary mb-3"></i>
                                    <h5>Créer des Notifications de Test</h5>
                                    <p class="text-muted">Génère 4 notifications de test de différents types</p>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="create_test_notifications">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>
                                            Créer les Tests
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="card border-warning">
                                <div class="card-body text-center">
                                    <i class="fas fa-box fa-3x text-warning mb-3"></i>
                                    <h5>Vérifier les Alertes de Stock</h5>
                                    <p class="text-muted">Lance la vérification automatique des stocks bas</p>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="check_low_stock">
                                        <button type="submit" class="btn btn-warning">
                                            <i class="fas fa-search me-2"></i>
                                            Vérifier Stock
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="card border-info">
                                <div class="card-body text-center">
                                    <i class="fas fa-broom fa-3x text-info mb-3"></i>
                                    <h5>Nettoyer les Anciennes Notifications</h5>
                                    <p class="text-muted">Supprime les notifications de plus de 30 jours</p>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="cleanup_notifications">
                                        <button type="submit" class="btn btn-info">
                                            <i class="fas fa-trash me-2"></i>
                                            Nettoyer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="card border-success">
                                <div class="card-body text-center">
                                    <i class="fas fa-cog fa-3x text-success mb-3"></i>
                                    <h5>Test des Notifications Système</h5>
                                    <p class="text-muted">Teste l'envoi de notifications système</p>
                                    <button type="button" class="btn btn-success" onclick="testSystemNotification()">
                                        <i class="fas fa-play me-2"></i>
                                        Tester
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        Statistiques
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-primary bg-opacity-10 rounded">
                                <h4 class="text-primary mb-1"><?php echo $totalNotifications; ?></h4>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-warning bg-opacity-10 rounded">
                                <h4 class="text-warning mb-1"><?php echo $unreadNotifications; ?></h4>
                                <small class="text-muted">Non lues</small>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6 class="mb-3">Par Type</h6>
                    <?php foreach ($notificationsByType as $type): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-<?php echo getNotificationColor($type['type']); ?>">
                                <?php echo ucfirst($type['type']); ?>
                            </span>
                            <span class="fw-bold"><?php echo $type['count']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Informations
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6>Types de Notifications :</h6>
                        <ul class="mb-0">
                            <li><strong>Stock :</strong> Alertes de stock bas</li>
                            <li><strong>Ventes :</strong> Nouvelles ventes importantes</li>
                            <li><strong>Crédits :</strong> Nouveaux crédits clients/fournisseurs</li>
                            <li><strong>Système :</strong> Notifications système</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6>Fonctionnalités :</h6>
                        <ul class="mb-0">
                            <li>Notifications en temps réel</li>
                            <li>Email et SMS (configurables)</li>
                            <li>Paramètres personnalisables</li>
                            <li>Nettoyage automatique</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function testSystemNotification() {
    // Test de notification navigateur
    if ('Notification' in window) {
        if (Notification.permission === 'granted') {
            new Notification('Test de notification', {
                body: 'Ceci est un test de notification système.',
                icon: '/favicon.ico'
            });
        } else if (Notification.permission !== 'denied') {
            Notification.requestPermission().then(permission => {
                if (permission === 'granted') {
                    new Notification('Test de notification', {
                        body: 'Ceci est un test de notification système.',
                        icon: '/favicon.ico'
                    });
                }
            });
        }
    }
    
    // Créer une notification système via AJAX
    fetch('api/create_test_notification.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            type: 'system',
            titre: 'Test - Notification Système',
            message: 'Ceci est un test de notification système créé via JavaScript.'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Notification de test créée avec succès !');
            location.reload();
        } else {
            alert('Erreur lors de la création de la notification.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Erreur lors de la création de la notification.');
    });
}

function getNotificationColor(type) {
    switch (type) {
        case 'stock': return 'danger';
        case 'sales': return 'success';
        case 'credit': return 'warning';
        case 'system': return 'info';
        default: return 'primary';
    }
}
</script>

<?php
function getNotificationColor($type) {
    switch ($type) {
        case 'stock': return 'danger';
        case 'sales': return 'success';
        case 'credit': return 'warning';
        case 'system': return 'info';
        default: return 'primary';
    }
}

include 'includes/footer.php';
?>
