<?php
require_once 'includes/functions.php';

$pageTitle = 'Gestion des Contacts';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                addContact($_POST);
                break;
            case 'edit':
                editContact($_POST);
                break;
            case 'delete':
                deleteContact($_POST['id']);
                break;
        }
    }
}

// Récupération des contacts avec filtres
$typeFilter = $_GET['type'] ?? '';
$searchTerm = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$contacts = getContacts($typeFilter, $searchTerm, $statusFilter);

include 'includes/header.php';
?>

<style>
.contact-card {
    transition: all 0.3s ease;
    border-left: 4px solid var(--primary-color);
}

.contact-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.contact-type-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}

.contact-type-fournisseur { background-color: var(--success-color); }
.contact-type-artisan { background-color: var(--warning-color); }
.contact-type-professionnel { background-color: var(--info-color); }
.contact-type-client { background-color: var(--primary-color); }
.contact-type-partenaire { background-color: var(--secondary-color); }
.contact-type-autre { background-color: var(--text-secondary); }

.contact-actions {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.contact-card:hover .contact-actions {
    opacity: 1;
}

.contact-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.contact-info i {
    width: 16px;
    color: var(--text-secondary);
}

.contact-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: linear-gradient(135deg, var(--card-bg) 0%, var(--bg-secondary) 100%);
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: var(--primary-color);
    margin-bottom: 0.5rem;
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.filters-section {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.contact-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

@media (max-width: 768px) {
    .contact-grid {
        grid-template-columns: 1fr;
    }
    
    .contact-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<div class="container-fluid">
    <!-- Messages de succès/erreur -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php
            switch ($_GET['success']) {
                case 'contact_added':
                    echo '<i class="fas fa-check-circle me-2"></i>Contact ajouté avec succès !';
                    break;
                case 'contact_updated':
                    echo '<i class="fas fa-check-circle me-2"></i>Contact modifié avec succès !';
                    break;
                case 'contact_deleted':
                    echo '<i class="fas fa-check-circle me-2"></i>Contact supprimé avec succès !';
                    break;
                default:
                    echo '<i class="fas fa-check-circle me-2"></i>Opération réussie !';
            }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- En-tête de la page -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><?php echo $pageTitle; ?></h1>
            <p class="text-muted mb-0">Gérez vos contacts professionnels</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal">
            <i class="fas fa-plus me-2"></i>Nouveau Contact
        </button>
    </div>

    <!-- Statistiques -->
    <div class="contact-stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo getContactCount(); ?></div>
            <div class="stat-label">Total Contacts</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo getContactCountByType('fournisseur'); ?></div>
            <div class="stat-label">Fournisseurs</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo getContactCountByType('artisan'); ?></div>
            <div class="stat-label">Artisans</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo getContactCountByType('professionnel'); ?></div>
            <div class="stat-label">Professionnels</div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="filters-section">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="search" class="form-label">Recherche</label>
                <input type="text" class="form-control" id="search" name="search" 
                       value="<?php echo htmlspecialchars($searchTerm); ?>" 
                       placeholder="Nom, entreprise, téléphone...">
            </div>
            <div class="col-md-2">
                <label for="type" class="form-label">Type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">Tous les types</option>
                    <option value="fournisseur" <?php echo $typeFilter === 'fournisseur' ? 'selected' : ''; ?>>Fournisseur</option>
                    <option value="artisan" <?php echo $typeFilter === 'artisan' ? 'selected' : ''; ?>>Artisan</option>
                    <option value="professionnel" <?php echo $typeFilter === 'professionnel' ? 'selected' : ''; ?>>Professionnel</option>
                    <option value="client" <?php echo $typeFilter === 'client' ? 'selected' : ''; ?>>Client</option>
                    <option value="partenaire" <?php echo $typeFilter === 'partenaire' ? 'selected' : ''; ?>>Partenaire</option>
                    <option value="autre" <?php echo $typeFilter === 'autre' ? 'selected' : ''; ?>>Autre</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label">Statut</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Tous</option>
                    <option value="actif" <?php echo $statusFilter === 'actif' ? 'selected' : ''; ?>>Actif</option>
                    <option value="inactif" <?php echo $statusFilter === 'inactif' ? 'selected' : ''; ?>>Inactif</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Filtrer
                    </button>
                    <a href="contacts.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-2"></i>Réinitialiser
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Liste des contacts -->
    <div class="contact-grid">
        <?php foreach ($contacts as $contact): ?>
        <div class="card contact-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="card-title mb-1">
                            <?php echo htmlspecialchars($contact['prenom'] ? $contact['prenom'] . ' ' . $contact['nom'] : $contact['nom']); ?>
                        </h5>
                        <?php if ($contact['entreprise']): ?>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars($contact['entreprise']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="contact-actions">
                        <button class="btn btn-sm btn-outline-primary" onclick="editContact(<?php echo $contact['id']; ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteContact(<?php echo $contact['id']; ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>

                <span class="badge contact-type-badge contact-type-<?php echo $contact['type_contact']; ?>">
                    <?php echo ucfirst($contact['type_contact']); ?>
                </span>

                <div class="mt-3">
                    <?php if ($contact['telephone']): ?>
                    <div class="contact-info">
                        <i class="fas fa-phone"></i>
                        <span><?php echo htmlspecialchars($contact['telephone']); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($contact['email']): ?>
                    <div class="contact-info">
                        <i class="fas fa-envelope"></i>
                        <span><?php echo htmlspecialchars($contact['email']); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($contact['ville']): ?>
                    <div class="contact-info">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($contact['ville']); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($contact['specialite']): ?>
                    <div class="contact-info">
                        <i class="fas fa-briefcase"></i>
                        <span><?php echo htmlspecialchars($contact['specialite']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($contact['notes']): ?>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-sticky-note me-1"></i>
                        <?php echo htmlspecialchars(substr($contact['notes'], 0, 100)) . (strlen($contact['notes']) > 100 ? '...' : ''); ?>
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($contacts)): ?>
    <div class="text-center py-5">
        <i class="fas fa-address-book fa-3x text-muted mb-3"></i>
        <h4 class="text-muted">Aucun contact trouvé</h4>
        <p class="text-muted">Commencez par ajouter votre premier contact</p>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal">
            <i class="fas fa-plus me-2"></i>Ajouter un contact
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Ajout/Modification Contact -->
<div class="modal fade" id="contactModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contactModalTitle">Nouveau Contact</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="contactForm" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" id="contactAction" value="add">
                    <input type="hidden" name="id" id="contactId">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nom" class="form-label">Nom *</label>
                                <input type="text" class="form-control" id="nom" name="nom" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="prenom" class="form-label">Prénom</label>
                                <input type="text" class="form-control" id="prenom" name="prenom">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="entreprise" class="form-label">Entreprise</label>
                                <input type="text" class="form-control" id="entreprise" name="entreprise">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="type_contact" class="form-label">Type de contact *</label>
                                <select class="form-select" id="type_contact" name="type_contact" required>
                                    <option value="">Sélectionner un type</option>
                                    <option value="fournisseur">Fournisseur</option>
                                    <option value="artisan">Artisan</option>
                                    <option value="professionnel">Professionnel</option>
                                    <option value="client">Client</option>
                                    <option value="partenaire">Partenaire</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="telephone" class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" id="telephone" name="telephone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="adresse" class="form-label">Adresse</label>
                        <textarea class="form-control" id="adresse" name="adresse" rows="2"></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="ville" class="form-label">Ville</label>
                                <input type="text" class="form-control" id="ville" name="ville">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="code_postal" class="form-label">Code postal</label>
                                <input type="text" class="form-control" id="code_postal" name="code_postal">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="pays" class="form-label">Pays</label>
                                <input type="text" class="form-control" id="pays" name="pays" value="Maroc">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="specialite" class="form-label">Spécialité</label>
                        <input type="text" class="form-control" id="specialite" name="specialite" 
                               placeholder="Ex: Menuiserie, Électricité, Médecine...">
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" 
                                  placeholder="Informations supplémentaires..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="statut" class="form-label">Statut</label>
                        <select class="form-select" id="statut" name="statut">
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Fonctions JavaScript pour la gestion des contacts
function editContact(id) {
    // Charger les données du contact
    fetch(`api/contact_data.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const contact = data.contact;
                document.getElementById('contactModalTitle').textContent = 'Modifier le Contact';
                document.getElementById('contactAction').value = 'edit';
                document.getElementById('contactId').value = contact.id;
                document.getElementById('nom').value = contact.nom;
                document.getElementById('prenom').value = contact.prenom || '';
                document.getElementById('entreprise').value = contact.entreprise || '';
                document.getElementById('type_contact').value = contact.type_contact;
                document.getElementById('telephone').value = contact.telephone || '';
                document.getElementById('email').value = contact.email || '';
                document.getElementById('adresse').value = contact.adresse || '';
                document.getElementById('ville').value = contact.ville || '';
                document.getElementById('code_postal').value = contact.code_postal || '';
                document.getElementById('pays').value = contact.pays || 'Maroc';
                document.getElementById('specialite').value = contact.specialite || '';
                document.getElementById('notes').value = contact.notes || '';
                document.getElementById('statut').value = contact.statut;
                
                new bootstrap.Modal(document.getElementById('contactModal')).show();
            } else {
                alert('Erreur lors du chargement du contact');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur lors du chargement du contact');
        });
}

function deleteContact(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce contact ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Réinitialiser le modal pour l'ajout
document.getElementById('contactModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('contactForm').reset();
    document.getElementById('contactModalTitle').textContent = 'Nouveau Contact';
    document.getElementById('contactAction').value = 'add';
    document.getElementById('contactId').value = '';
});

// Validation du formulaire
document.getElementById('contactForm').addEventListener('submit', function(e) {
    const nom = document.getElementById('nom').value.trim();
    const typeContact = document.getElementById('type_contact').value;
    
    if (!nom) {
        e.preventDefault();
        alert('Le nom est obligatoire');
        return;
    }
    
    if (!typeContact) {
        e.preventDefault();
        alert('Le type de contact est obligatoire');
        return;
    }
});
</script>

<?php include 'includes/footer.php'; ?>
