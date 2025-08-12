# Gestion Droguerie/Quincaillerie

Application web complète pour la gestion d'une droguerie/quincaillerie au Maroc, avec interface en français et arabe, utilisant le dirham (DH), réservée uniquement à l'administrateur.

## 🚀 Fonctionnalités

### 📊 Tableau de bord
- Statistiques des ventes du jour
- Produits en rupture de stock
- Alertes de stock bas
- Graphiques des ventes par catégorie
- Total des crédits clients et fournisseurs

### 📦 Gestion des produits
- **Catégories** : Électricité, Plomberie, Peinture, Quincaillerie, Outillage, Autres
- **Fiche produit** : nom, catégorie, photo, prix d'achat/vente, stock, seuil d'alerte
- **Code-barres** : génération automatique et recherche
- **Historique des prix**
- **Gestion des photos** : upload et affichage

### 🛒 Gestion des ventes
- **Vente rapide** : recherche par nom ou code-barres
- **Remises** : calcul automatique du total
- **Déduction automatique** du stock
- **Modes de paiement** : espèces, carte, chèque
- **Historique complet** des ventes

### 💳 Gestion des crédits
- **Crédits clients** : nom, contact, montant dû, historique paiements
- **Crédits fournisseurs** : nom, contact, montant dû, historique paiements
- **Suivi des paiements** : dates, montants, modes de paiement

### 💰 Gestion des dépenses
- **Catégories** : loyer, factures d'électricité, eau, salaires, entretien
- **Statuts** : payé, en attente
- **Suivi mensuel** des dépenses

### 📈 Rapports
- **Export PDF/Excel** : ventes, dépenses, stocks
- **Historique mensuel**
- **Graphiques** interactifs

## 🛠️ Installation

### Prérequis
- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache/Nginx)
- XAMPP, WAMP, ou équivalent

### Étapes d'installation

1. **Cloner ou télécharger** le projet dans votre dossier web
   ```bash
   cd /path/to/your/web/directory
   git clone [repository-url] droguerie
   ```

2. **Configurer la base de données**
   - Ouvrir phpMyAdmin
   - Créer une nouvelle base de données : `droguerie_db`
   - Importer le fichier `database.sql`

3. **Configurer la connexion**
   - Ouvrir `config/database.php`
   - Modifier les paramètres de connexion si nécessaire :
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'droguerie_db');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

4. **Créer les dossiers nécessaires**
   ```bash
   mkdir uploads
   mkdir reports
   mkdir logs
   chmod 755 uploads reports logs
   ```

5. **Accéder à l'application**
   - Ouvrir votre navigateur
   - Aller à : `http://localhost/droguerie/`
   - Se connecter avec :
     - **Email** : `admin@droguerie.com`
     - **Mot de passe** : `admin123`

## 🔧 Configuration

### Langues
L'application supporte le français et l'arabe. La langue peut être changée :
- Sur la page de connexion
- Dans les paramètres utilisateur

### Devise
L'application utilise le Dirham marocain (DH) par défaut.

### Alertes de stock
- **Seuil d'alerte** : configurable par produit
- **Stock bas** : affiché sur le tableau de bord
- **Notifications** : visuelles dans l'interface

## 📱 Utilisation

### Connexion
1. Ouvrir l'application dans votre navigateur
2. Sélectionner la langue (FR/AR)
3. Saisir les identifiants :
   - Email : `admin@droguerie.com`
   - Mot de passe : `admin123`

### Ajouter un produit
1. Aller dans **Produits**
2. Cliquer sur **Ajouter un produit**
3. Remplir les informations :
   - Nom (FR/AR)
   - Catégorie
   - Prix d'achat et de vente
   - Stock initial
   - Seuil d'alerte
   - Photo (optionnel)
4. Cliquer sur **Enregistrer**

### Effectuer une vente
1. Aller dans **Ventes**
2. Dans la section **Vente rapide** :
   - Rechercher un produit par nom ou code-barres
   - Cliquer sur le produit pour l'ajouter
   - Ajuster les quantités avec +/- 
   - Ajouter une remise si nécessaire
   - Sélectionner le mode de paiement
3. Cliquer sur **Finaliser la vente**

### Gérer les crédits
1. Aller dans **Crédits**
2. **Ajouter un crédit** :
   - Sélectionner le type (client/fournisseur)
   - Saisir le nom et contact
   - Indiquer le montant dû
3. **Enregistrer un paiement** :
   - Cliquer sur le crédit
   - Ajouter un paiement avec montant et date

### Consulter les rapports
1. Aller dans **Rapports**
2. Sélectionner le type de rapport
3. Choisir la période
4. Exporter en PDF ou Excel

## 🔒 Sécurité

- **Authentification** : uniquement l'administrateur
- **Sessions sécurisées** : timeout automatique
- **Validation des données** : côté serveur et client
- **Protection CSRF** : tokens de sécurité
- **Upload sécurisé** : validation des fichiers

## 📊 Structure de la base de données

### Tables principales
- `utilisateurs` : gestion des administrateurs
- `categories` : catégories de produits
- `produits` : informations des produits
- `ventes` : en-têtes des ventes
- `ventes_details` : détails des ventes
- `credits` : crédits clients/fournisseurs
- `paiements_credits` : historique des paiements
- `depenses` : gestion des dépenses
- `traductions` : système de traduction

## 🎨 Interface

### Design responsive
- **Desktop** : interface complète avec sidebar
- **Mobile** : navigation adaptée
- **Tablet** : layout optimisé

### Thème
- **Couleurs** : bleu/violet gradient
- **Icons** : Font Awesome
- **Charts** : Chart.js
- **Framework** : Bootstrap 5

## 🔧 Maintenance

### Sauvegarde
```bash
# Sauvegarder la base de données
mysqldump -u root -p droguerie_db > backup.sql

# Sauvegarder les uploads
tar -czf uploads_backup.tar.gz uploads/
```

### Logs
Les logs d'erreur sont stockés dans `logs/error.log`

### Mise à jour
1. Sauvegarder les données
2. Remplacer les fichiers
3. Vérifier la compatibilité de la base de données
4. Tester l'application

## 🐛 Dépannage

### Problèmes courants

**Erreur de connexion à la base de données**
- Vérifier les paramètres dans `config/database.php`
- S'assurer que MySQL est démarré
- Vérifier les permissions utilisateur

**Problème d'upload de photos**
- Vérifier les permissions du dossier `uploads/`
- Vérifier la taille maximale dans `php.ini`
- S'assurer que l'extension est autorisée

**Interface en arabe ne s'affiche pas correctement**
- Vérifier l'encodage UTF-8
- S'assurer que la police supporte l'arabe

## 📞 Support

Pour toute question ou problème :
1. Vérifier la documentation
2. Consulter les logs d'erreur
3. Contacter le développeur

## 📄 Licence

Ce projet est développé pour un usage privé. Tous droits réservés.

---

**Version** : 1.0.0  
**Dernière mise à jour** : Décembre 2024  
**Développeur** : Assistant IA
