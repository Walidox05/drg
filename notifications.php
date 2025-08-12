<?php
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Vérifier la connexion
if (!isLoggedIn()) {
    redirect('login.php');
}

$pageTitle = 'Notifications';
$success = '';
$error = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Erreur de sécurité. Veuillez réessayer.';
    } else {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'mark_read':
                $notificationId = (int)($_POST['notification_id'] ?? 0);
                if ($notificationId > 0) {
                    $sql = "UPDATE notifications SET lu = 1 WHERE id = ? AND utilisateur_id = ?";
                    executeQuery($sql, [$notificationId, $_SESSION['user_id']]);
                    $success = 'Notification marquée comme lue.';
                }
                break;
                
            case 'mark_all_read':
                $sql = "UPDATE notifications SET lu = 1 WHERE utilisateur_id = ? AND lu = 0";
                executeQuery($sql, [$_SESSION['user_id']]);
                $success = 'Toutes les notifications ont été marquées comme lues.';
                break;
                
            case 'delete':
                $notificationId = (int)($_POST['notification_id'] ?? 0);
                if ($notificationId > 0) {
                    $sql = "DELETE FROM notifications WHERE id = ? AND utilisateur_id = ?";
                    executeQuery($sql, [$notificationId, $_SESSION['user_id']]);
                    $success = 'Notification supprimée.';
                }
                break;
                
            case 'update_settings':
                $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
                $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
                $low_stock_alerts = isset($_POST['low_stock_alerts']) ? 1 : 0;
                $sales_alerts = isset($_POST['sales_alerts']) ? 1 : 0;
                $credit_alerts = isset($_POST['credit_alerts']) ? 1 : 0;
                
                $sql = "UPDATE utilisateurs SET 
                        email_notifications = ?, 
                        sms_notifications = ?,
                        low_stock_alerts = ?,
                        sales_alerts = ?,
                        credit_alerts = ?
                        WHERE id = ?";
                executeQuery($sql, [
                    $email_notifications, 
                    $sms_notifications, 
                    $low_stock_alerts, 
                    $sales_alerts, 
                    $credit_alerts, 
                    $_SESSION['user_id']
                ]);
                $success = 'Paramètres de notifications mis à jour.';
                break;
        }
    }
}

// Récupération des notifications
$sql = "SELECT * FROM notifications WHERE utilisateur_id = ? ORDER BY date_creation DESC LIMIT 50";
$notifications = fetchAll($sql, [$_SESSION['user_id']]);

// Récupération des paramètres utilisateur
$sql = "SELECT email_notifications, sms_notifications, low_stock_alerts, sales_alerts, credit_alerts 
        FROM utilisateurs WHERE id = ?";
$userSettings = fetchOne($sql, [$_SESSION['user_id']]);

// Statistiques des notifications
$sql = "SELECT COUNT(*) as total FROM notifications WHERE utilisateur_id = ? AND lu = 0";
$unreadCount = fetchOne($sql, [$_SESSION['user_id']])['total'];

include 'includes/header.php';
?>

<style>
.notification-item {
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.notification-item:hover {
    transform: translateX(5px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.notification-item.unread {
    background-color: rgba(102, 126, 234, 0.05);
    border-left-color: var(--primary-color);
}

.notification-item.unread:hover {
    background-color: rgba(102, 126, 234, 0.1);
}

.notification-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.notification-icon.stock {
    background-color: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.notification-icon.sales {
    background-color: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.notification-icon.credit {
    background-color: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.notification-icon.system {
    background-color: rgba(23, 162, 184, 0.1);
    color: #17a2b8;
}

.notification-time {
    font-size: 0.85rem;
    color: var(--text-secondary);
}

.notification-actions {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.notification-item:hover .notification-actions {
    opacity: 1;
}

.settings-card {
    background: linear-gradient(135deg, var(--card-bg) 0%, var(--bg-secondary) 100%);
    border: 1px solid var(--border-color);
    border-radius: 15px;
    box-shadow: var(--shadow);
}

.switch {
    position: relative;
    display: inline-block;
    width: 60px;
    height: 34px;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 34px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 26px;
    width: 26px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

input:checked + .slider {
    background-color: var(--primary-color);
}

input:checked + .slider:before {
    transform: translateX(26px);
}

[data-theme="dark"] .notification-item.unread {
    background-color: rgba(102, 126, 234, 0.15);
}

[data-theme="dark"] .notification-item.unread:hover {
    background-color: rgba(102, 126, 234, 0.25);
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">
                    <i class="fas fa-bell me-2"></i>
                    Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge bg-danger ms-2"><?php echo $unreadCount; ?></span>
                    <?php endif; ?>
                </h1>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#settingsModal">
                        <i class="fas fa-cog me-2"></i>Paramètres
                    </button>
                    <?php if ($unreadCount > 0): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="mark_all_read">
                            <button type="submit" class="btn btn-outline-success">
                                <i class="fas fa-check-double me-2"></i>Tout marquer comme lu
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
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
                        <i class="fas fa-list me-2"></i>
                        Notifications récentes
                    </h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucune notification</h5>
                            <p class="text-muted">Vous n'avez pas encore de notifications.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="list-group-item notification-item <?php echo $notification['lu'] ? '' : 'unread'; ?>">
                                    <div class="row align-items-center">
                                        <div class="col-auto">
                                            <div class="notification-icon <?php echo $notification['type']; ?>">
                                                <?php
                                                $icon = 'fas fa-info-circle';
                                                switch ($notification['type']) {
                                                    case 'stock': $icon = 'fas fa-box'; break;
                                                    case 'sales': $icon = 'fas fa-shopping-cart'; break;
                                                    case 'credit': $icon = 'fas fa-credit-card'; break;
                                                    case 'system': $icon = 'fas fa-cog'; break;
                                                }
                                                ?>
                                                <i class="<?php echo $icon; ?>"></i>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($notification['titre']); ?></h6>
                                                    <p class="mb-1 text-muted"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                    <small class="notification-time">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo formatDate($notification['date_creation']); ?>
                                                    </small>
                                                </div>
                                                <div class="notification-actions">
                                                    <?php if (!$notification['lu']): ?>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                            <input type="hidden" name="action" value="mark_read">
                                                            <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Marquer comme lu">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer" 
                                                                onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette notification ?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="settings-card p-4">
                <h5 class="mb-3">
                    <i class="fas fa-chart-pie me-2"></i>
                    Statistiques
                </h5>
                <div class="row text-center">
                    <div class="col-6 mb-3">
                        <div class="p-3 bg-primary bg-opacity-10 rounded">
                            <h4 class="text-primary mb-1"><?php echo $unreadCount; ?></h4>
                            <small class="text-muted">Non lues</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="p-3 bg-success bg-opacity-10 rounded">
                            <h4 class="text-success mb-1"><?php echo count($notifications) - $unreadCount; ?></h4>
                            <small class="text-muted">Lues</small>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <h6 class="mb-3">
                    <i class="fas fa-cog me-2"></i>
                    Paramètres rapides
                </h6>
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#settingsModal">
                        <i class="fas fa-sliders-h me-2"></i>
                        Configurer les notifications
                    </button>
                    <button class="btn btn-outline-info" onclick="testNotification()">
                        <i class="fas fa-bell me-2"></i>
                        Tester les notifications
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Paramètres -->
<div class="modal fade" id="settingsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-cog me-2"></i>
                    Paramètres de notifications
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="mb-3">Types de notifications</h6>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Alertes de stock bas</strong>
                                        <br><small class="text-muted">Notifications quand le stock est faible</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" name="low_stock_alerts" <?php echo $userSettings['low_stock_alerts'] ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Alertes de ventes</strong>
                                        <br><small class="text-muted">Notifications des ventes importantes</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" name="sales_alerts" <?php echo $userSettings['sales_alerts'] ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Alertes de crédits</strong>
                                        <br><small class="text-muted">Notifications des crédits clients/fournisseurs</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" name="credit_alerts" <?php echo $userSettings['credit_alerts'] ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="mb-3">Méthodes de notification</h6>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Notifications par email</strong>
                                        <br><small class="text-muted">Recevoir les notifications par email</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" name="email_notifications" <?php echo $userSettings['email_notifications'] ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Notifications par SMS</strong>
                                        <br><small class="text-muted">Recevoir les notifications par SMS</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" name="sms_notifications" <?php echo $userSettings['sms_notifications'] ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function testNotification() {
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
    
    // Test de notification in-app
    const testNotification = {
        titre: 'Test de notification',
        message: 'Ceci est un test de notification système.',
        type: 'system',
        date_creation: new Date().toISOString()
    };
    
    // Ajouter la notification à la liste (simulation)
    const notificationList = document.querySelector('.list-group');
    if (notificationList) {
        const notificationHtml = `
            <div class="list-group-item notification-item unread">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <div class="notification-icon system">
                            <i class="fas fa-cog"></i>
                        </div>
                    </div>
                    <div class="col">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1">${testNotification.titre}</h6>
                                <p class="mb-1 text-muted">${testNotification.message}</p>
                                <small class="notification-time">
                                    <i class="fas fa-clock me-1"></i>
                                    À l'instant
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        notificationList.insertAdjacentHTML('afterbegin', notificationHtml);
    }
    
    // Mettre à jour le compteur
    const badge = document.querySelector('.badge');
    if (badge) {
        const currentCount = parseInt(badge.textContent) || 0;
        badge.textContent = currentCount + 1;
    }
}

// Auto-refresh des notifications toutes les 30 secondes
setInterval(() => {
    // Vérifier s'il y a de nouvelles notifications
    fetch('api/check_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.new_notifications > 0) {
                // Mettre à jour le compteur
                const badge = document.querySelector('.badge');
                if (badge) {
                    badge.textContent = data.new_notifications;
                }
                
                // Afficher une notification toast
                if (data.notifications && data.notifications.length > 0) {
                    const notification = data.notifications[0];
                    showToast(notification.titre, notification.message);
                }
            }
        })
        .catch(error => console.log('Erreur lors de la vérification des notifications:', error));
}, 30000);

function showToast(title, message) {
    // Créer un toast de notification
    const toastHtml = `
        <div class="toast align-items-center text-white bg-primary border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <strong>${title}</strong><br>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;
    
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    const toast = toastContainer.lastElementChild;
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Supprimer le toast après 5 secondes
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 5000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}
</script>

<?php include 'includes/footer.php'; ?>
