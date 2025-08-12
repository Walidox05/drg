-- Base de données complète pour la gestion de droguerie/quincaillerie
-- Structure complète avec toutes les modifications appliquées

-- Table des utilisateurs (admin uniquement)
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    langue ENUM('fr', 'ar') DEFAULT 'fr',
    role ENUM('admin', 'user', 'manager') NOT NULL DEFAULT 'admin',
    theme ENUM('light', 'dark') DEFAULT 'light',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table catégories (électricité, plomberie…)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    nom_ar VARCHAR(100),
    description TEXT,
    couleur VARCHAR(7) DEFAULT '#007bff'
);

-- Table produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code_barres VARCHAR(50) UNIQUE,
    nom VARCHAR(100) NOT NULL,
    nom_ar VARCHAR(100),
    categorie_id INT NOT NULL,
    prix_achat DECIMAL(10,2) NOT NULL,
    prix_vente DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    seuil_alerte INT DEFAULT 0,
    photo VARCHAR(255),
    description TEXT,
    actif BOOLEAN DEFAULT TRUE,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- Table historique des prix
CREATE TABLE historique_prix (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produit_id INT NOT NULL,
    ancien_prix_achat DECIMAL(10,2),
    nouveau_prix_achat DECIMAL(10,2),
    ancien_prix_vente DECIMAL(10,2),
    nouveau_prix_vente DECIMAL(10,2),
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
);

-- Table ventes
CREATE TABLE ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_vente VARCHAR(20) UNIQUE,
    date_vente DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    remise DECIMAL(10,2) DEFAULT 0,
    total_final DECIMAL(10,2) NOT NULL,
    mode_paiement ENUM('espèces', 'carte', 'chèque') DEFAULT 'espèces',
    utilisateur_id INT,
    client_name VARCHAR(100) NULL,
    client_phone VARCHAR(20) NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
);

-- Détail des ventes
CREATE TABLE ventes_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vente_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    total_ligne DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (vente_id) REFERENCES ventes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

-- Table crédits
CREATE TABLE credits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('client','fournisseur') NOT NULL,
    nom VARCHAR(100) NOT NULL,
    contact VARCHAR(100),
    montant_du DECIMAL(10,2) NOT NULL DEFAULT 0,
    montant_total DECIMAL(10,2) NOT NULL DEFAULT 0,
    mode_paiement ENUM('espèces', 'chèque', 'virement', 'carte') DEFAULT 'espèces',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table paiements des crédits
CREATE TABLE paiements_credits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    credit_id INT NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    mode_paiement ENUM('espèces', 'carte', 'chèque', 'virement') DEFAULT 'espèces',
    commentaire TEXT,
    FOREIGN KEY (credit_id) REFERENCES credits(id) ON DELETE CASCADE
);

-- Table dépenses
CREATE TABLE depenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie VARCHAR(100) NOT NULL,
    sous_categorie VARCHAR(100),
    montant DECIMAL(10,2) NOT NULL,
    date_depense DATE NOT NULL,
    statut ENUM('payé','en_attente','en_retard') DEFAULT 'en_attente',
    description TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table traductions
CREATE TABLE traductions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(100) NOT NULL UNIQUE,
    valeur_fr TEXT NOT NULL,
    valeur_ar TEXT NOT NULL,
    contexte VARCHAR(50) DEFAULT 'common'
);

-- Table des contacts
CREATE TABLE contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    prenom VARCHAR(255),
    entreprise VARCHAR(255),
    type_contact ENUM('fournisseur', 'artisan', 'professionnel', 'client', 'partenaire', 'autre') NOT NULL,
    telephone VARCHAR(20),
    email VARCHAR(255),
    adresse TEXT,
    ville VARCHAR(100),
    code_postal VARCHAR(10),
    pays VARCHAR(100) DEFAULT 'Maroc',
    specialite VARCHAR(255),
    notes TEXT,
    statut ENUM('actif', 'inactif') DEFAULT 'actif',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- Index pour améliorer les performances
CREATE INDEX idx_utilisateurs_role ON utilisateurs(role);
CREATE INDEX idx_contacts_type ON contacts(type_contact);
CREATE INDEX idx_contacts_statut ON contacts(statut);
CREATE INDEX idx_contacts_nom ON contacts(nom);
CREATE INDEX idx_contacts_entreprise ON contacts(entreprise);
CREATE INDEX idx_ventes_client_name ON ventes(client_name);
CREATE INDEX idx_ventes_client_phone ON ventes(client_phone);

-- Insertion des données initiales

-- Utilisateur admin par défaut (mot de passe: admin123)
INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES 
('Administrateur', 'admin@droguerie.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Catégories par défaut
INSERT INTO categories (nom, nom_ar, description, couleur) VALUES 
('Électricité', 'كهرباء', 'Matériel électrique et accessoires', '#ffc107'),
('Plomberie', 'سباكة', 'Matériel de plomberie et raccords', '#17a2b8'),
('Peinture', 'دهان', 'Peintures et accessoires', '#28a745'),
('Quincaillerie', 'أدوات معدنية', 'Clous, vis, serrures et outils', '#dc3545'),
('Outillage', 'أدوات', 'Outils manuels et électriques', '#6f42c1'),
('Menuiserie', 'نجارة', 'Matériel de menuiserie et bois', '#fd7e14'),
('Maçonnerie', 'بناء', 'Matériel de maçonnerie et construction', '#20c997'),
('Autres', 'أخرى', 'Autres équipements', '#6c757d');

-- Exemples de contacts
INSERT INTO contacts (nom, prenom, entreprise, type_contact, telephone, email, adresse, ville, specialite, notes) VALUES
('Alami', 'Mohammed', 'Fournitures Générales Alami', 'fournisseur', '0612345678', 'contact@alami.ma', '123 Rue Hassan II', 'Casablanca', 'Fournitures de bureau', 'Fournisseur fiable, livraison rapide'),
('Bennani', 'Fatima', 'Artisanat Bennani', 'artisan', '0623456789', 'fatima@bennani.ma', '456 Avenue Mohammed V', 'Rabat', 'Menuiserie', 'Spécialiste en mobilier sur mesure'),
('Dr. El Fassi', 'Ahmed', 'Cabinet Médical El Fassi', 'professionnel', '0634567890', 'dr.elfassi@email.ma', '789 Boulevard Mohammed VI', 'Fès', 'Médecine générale', 'Médecin de famille recommandé'),
('Tazi', 'Karim', 'Électricité Tazi', 'artisan', '0645678901', 'karim.tazi@email.ma', '321 Rue Ibn Khaldoun', 'Marrakech', 'Installation électrique', 'Électricien certifié, travail soigné'),
('Safi', 'Amina', 'Safi Consulting', 'professionnel', '0656789012', 'amina@saficonsulting.ma', '654 Avenue Hassan I', 'Agadir', 'Conseil en gestion', 'Consultante expérimentée'),
('Maroc Telecom', '', 'Maroc Telecom', 'fournisseur', '0800100000', 'contact@maroctelecom.ma', '1 Avenue Annakhil', 'Rabat', 'Services télécoms', 'Fournisseur de services internet et téléphonie'),
('BTP Hassan', 'Hassan', 'BTP Hassan & Fils', 'artisan', '0667890123', 'hassan@btp.ma', '987 Rue Ibn Sina', 'Tanger', 'Construction', 'Entreprise de construction familiale'),
('Avocat Benjelloun', 'Leila', 'Cabinet Benjelloun', 'professionnel', '0678901234', 'leila@benjelloun.ma', '147 Rue Ibn Tachfine', 'Oujda', 'Droit commercial', 'Spécialiste en droit des affaires');

-- Traductions complètes
INSERT INTO traductions (cle, valeur_fr, valeur_ar, contexte) VALUES
('dashboard', 'Tableau de bord', 'لوحة التحكم', 'menu'),
('products', 'Produits', 'المنتجات', 'menu'),
('sales', 'Ventes', 'المبيعات', 'menu'),
('credits', 'Crédits', 'الديون', 'menu'),
('expenses', 'Dépenses', 'المصروفات', 'menu'),
('reports', 'Rapports', 'التقارير', 'menu'),
('settings', 'Paramètres', 'الإعدادات', 'menu'),
('logout', 'Déconnexion', 'تسجيل الخروج', 'menu'),
('today_sales', 'Ventes du jour', 'مبيعات اليوم', 'dashboard'),
('low_stock', 'Stock bas', 'المخزون المنخفض', 'dashboard'),
('total_credits', 'Total crédits', 'إجمالي الديون', 'dashboard'),
('add_product', 'Ajouter un produit', 'إضافة منتج', 'products'),
('edit_product', 'Modifier le produit', 'تعديل المنتج', 'products'),
('delete_product', 'Supprimer le produit', 'حذف المنتج', 'products'),
('save', 'Enregistrer', 'حفظ', 'common'),
('cancel', 'Annuler', 'إلغاء', 'common'),
('search', 'Rechercher', 'بحث', 'common'),
('filter', 'Filtrer', 'تصفية', 'common'),
('export', 'Exporter', 'تصدير', 'common'),
('print', 'Imprimer', 'طباعة', 'common'),
('price', 'Prix', 'السعر', 'common'),
('quantity', 'Quantité', 'الكمية', 'common'),
('total', 'Total', 'الإجمالي', 'common'),
('date', 'Date', 'التاريخ', 'common'),
('status', 'Statut', 'الحالة', 'common'),
('actions', 'Actions', 'الإجراءات', 'common'),
('name', 'Nom', 'الاسم', 'common'),
('category', 'Catégorie', 'الفئة', 'common'),
('stock', 'Stock', 'المخزون', 'common'),
('alert_threshold', 'Seuil d\'alerte', 'حد التنبيه', 'common'),
('photo', 'Photo', 'الصورة', 'common'),
('description', 'Description', 'الوصف', 'common'),
('purchase_price', 'Prix d\'achat', 'سعر الشراء', 'common'),
('sale_price', 'Prix de vente', 'سعر البيع', 'common'),
('client', 'Client', 'العميل', 'common'),
('supplier', 'Fournisseur', 'المورد', 'common'),
('credits_clients', 'Crédits Clients', 'ديون العملاء', 'common'),
('credits_fournisseurs', 'Crédits Fournisseurs', 'ديون الموردين', 'common'),
('no_client_credits', 'Aucun crédit client enregistré', 'لا توجد ديون عملاء مسجلة', 'common'),
('no_supplier_credits', 'Aucun crédit fournisseur enregistré', 'لا توجد ديون موردين مسجلة', 'common'),
('search_client_credits', 'Rechercher un crédit client...', 'البحث عن دين عميل...', 'common'),
('search_supplier_credits', 'Rechercher un crédit fournisseur...', 'البحث عن دين مورد...', 'common'),
('amount_due', 'Montant dû', 'المبلغ المستحق', 'common'),
('payment_history', 'Historique des paiements', 'سجل المدفوعات', 'common'),
('add_payment', 'Ajouter un paiement', 'إضافة دفعة', 'common'),
('expense_category', 'Catégorie de dépense', 'فئة المصروفات', 'common'),
('amount', 'Montant', 'المبلغ', 'common'),
('expense_date', 'Date de dépense', 'تاريخ المصروفات', 'common'),
('paid', 'Payé', 'مدفوع', 'common'),
('pending', 'En attente', 'في الانتظار', 'common'),
('quick_sale', 'Vente rapide', 'بيع سريع', 'common'),
('barcode_scan', 'Scanner code-barres', 'مسح الباركود', 'common'),
('discount', 'Remise', 'خصم', 'common'),
('payment_method', 'Mode de paiement', 'طريقة الدفع', 'common'),
('payment_method_column', 'Méthode de Paiement', 'طريقة الدفع', 'common'),
('credits_management', 'Gestion des Crédits', 'إدارة الديون', 'common'),
('new_credit', 'Nouveau Crédit', 'دين جديد', 'common'),
('total_credits', 'Total Crédits', 'إجمالي الديون', 'common'),
('unpaid_credits', 'Crédits Impayés', 'الديون غير المدفوعة', 'common'),
('unpaid_amount', 'Montant Impayé', 'المبلغ غير المدفوع', 'common'),
('recovery_rate', 'Taux Recouvrement', 'معدل الاسترداد', 'common'),
('telephone', 'Téléphone', 'الهاتف', 'common'),
('total_amount', 'Montant Total', 'المبلغ الإجمالي', 'common'),
('paid_amount', 'Montant Payé', 'المبلغ المدفوع', 'common'),
('remaining_amount', 'Reste à Payer', 'المبلغ المتبقي', 'common'),
('type', 'Type', 'النوع', 'common'),
('contact', 'Contact', 'الاتصال', 'common'),
('cancel', 'Annuler', 'إلغاء', 'common'),
('save', 'Enregistrer', 'حفظ', 'common'),
('payment_amount', 'Montant du Paiement', 'مبلغ الدفع', 'common'),
('payment_date', 'Date du Paiement', 'تاريخ الدفع', 'common'),
('notes', 'Notes', 'ملاحظات', 'common'),
('save_payment', 'Enregistrer le Paiement', 'حفظ الدفع', 'common'),
('edit_credit', 'Modifier le Crédit', 'تعديل الدين', 'common'),
('edit', 'Modifier', 'تعديل', 'common'),
('delete_credit_confirmation', 'Êtes-vous sûr de vouloir supprimer ce crédit ?', 'هل أنت متأكد من حذف هذا الدين؟', 'common'),
('monthly_report', 'Rapport mensuel', 'التقرير الشهري', 'common'),
('sales_report', 'Rapport des ventes', 'تقرير المبيعات', 'common'),
('expenses_report', 'Rapport des dépenses', 'تقرير المصروفات', 'common'),
('stock_report', 'Rapport des stocks', 'تقرير المخزون', 'common'),
('language', 'Langue', 'اللغة', 'common'),
('french', 'Français', 'الفرنسية', 'common'),
('arabic', 'العربية', 'العربية', 'common'),
('currency', 'Devise', 'العملة', 'common'),
('dirham', 'Dirham (DH)', 'درهم (د.م)', 'common'),
('login', 'Connexion', 'تسجيل الدخول', 'common'),
('password', 'Mot de passe', 'كلمة المرور', 'common'),
('email', 'Email', 'البريد الإلكتروني', 'common'),
('welcome', 'Bienvenue', 'مرحباً', 'common'),
('login_success', 'Connexion réussie', 'تم تسجيل الدخول بنجاح', 'common'),
('login_error', 'Email ou mot de passe incorrect', 'البريد الإلكتروني أو كلمة المرور غير صحيحة', 'common'),
('confirm_delete', 'Êtes-vous sûr de vouloir supprimer cet élément ?', 'هل أنت متأكد من حذف هذا العنصر؟', 'common'),
('yes', 'Oui', 'نعم', 'common'),
('no', 'Non', 'لا', 'common'),
('success', 'Succès', 'نجح', 'common'),
('error', 'Erreur', 'خطأ', 'common'),
('warning', 'Attention', 'تحذير', 'common'),
('info', 'Information', 'معلومات', 'common'),
('user_profile', 'Profil Utilisateur', 'الملف الشخصي للمستخدم', 'settings'),
('username', 'Nom d\'utilisateur', 'اسم المستخدم', 'settings'),
('current_password', 'Mot de passe actuel', 'كلمة المرور الحالية', 'settings'),
('new_password', 'Nouveau mot de passe', 'كلمة المرور الجديدة', 'settings'),
('confirm_new_password', 'Confirmer le nouveau mot de passe', 'تأكيد كلمة المرور الجديدة', 'settings'),
('change_password', 'Changer le mot de passe', 'تغيير كلمة المرور', 'settings'),
('leave_empty_to_keep', 'Laissez vide pour ne pas changer', 'اتركه فارغاً للاحتفاظ بالكلمة الحالية', 'settings'),
('update_profile', 'Mettre à jour le profil', 'تحديث الملف الشخصي', 'settings'),
('preferences', 'Préférences', 'التفضيلات', 'settings'),
('theme', 'Thème', 'المظهر', 'settings'),
('light', 'Clair', 'فاتح', 'settings'),
('dark', 'Sombre', 'داكن', 'settings'),
('update_preferences', 'Mettre à jour les préférences', 'تحديث التفضيلات', 'settings'),
('system_info', 'Informations Système', 'معلومات النظام', 'settings'),
('php_version', 'Version PHP', 'إصدار PHP', 'settings'),
('mysql_version', 'Version MySQL', 'إصدار MySQL', 'settings'),
('last_connection', 'Dernière connexion', 'آخر اتصال', 'settings'),
('session_id', 'Session ID', 'معرف الجلسة', 'settings'),
('system_actions', 'Actions Système', 'إجراءات النظام', 'settings'),
('backup_database', 'Sauvegarde Base de Données', 'نسخ احتياطي لقاعدة البيانات', 'settings'),
('clear_cache', 'Vider le Cache', 'مسح التخزين المؤقت', 'settings'),
('check_updates', 'Vérifier les Mises à Jour', 'التحقق من التحديثات', 'settings'),
('confirm_backup', 'Êtes-vous sûr de vouloir créer une sauvegarde ?', 'هل أنت متأكد من إنشاء نسخة احتياطية؟', 'settings'),
('backup_started', 'Sauvegarde en cours...', 'جاري إنشاء النسخة الاحتياطية...', 'settings'),
('backup_completed', 'Sauvegarde terminée avec succès', 'تم إنشاء النسخة الاحتياطية بنجاح', 'settings'),
('confirm_clear_cache', 'Êtes-vous sûr de vouloir vider le cache ?', 'هل أنت متأكد من مسح التخزين المؤقت؟', 'settings'),
('cache_cleared', 'Cache vidé avec succès', 'تم مسح التخزين المؤقت بنجاح', 'settings'),
('checking_updates', 'Vérification des mises à jour...', 'جاري التحقق من التحديثات...', 'settings'),
('no_updates_available', 'Aucune mise à jour disponible', 'لا توجد تحديثات متاحة', 'settings'),
('confirm_logout', 'Êtes-vous sûr de vouloir vous déconnecter ?', 'هل أنت متأكد من تسجيل الخروج؟', 'settings'),
('toggle_theme', 'Changer le thème', 'تغيير المظهر', 'settings'),
('monthly_profit', 'Bénéfice mensuel', 'الربح الشهري', 'dashboard'),
('sales_by_category', 'Ventes par catégorie', 'المبيعات حسب الفئة', 'dashboard'),
('low_stock_products', 'Produits en rupture de stock', 'المنتجات منخفضة المخزون', 'dashboard'),
('no_low_stock_products', 'Aucun produit en rupture de stock', 'لا توجد منتجات منخفضة المخزون', 'dashboard'),
('recent_sales', 'Ventes récentes', 'المبيعات الأخيرة', 'dashboard'),
('no_recent_sales', 'Aucune vente récente', 'لا توجد مبيعات حديثة', 'dashboard'),
('recent_credits', 'Crédits récents', 'الديون الأخيرة', 'dashboard'),
('no_recent_credits', 'Aucun crédit récent', 'لا توجد ديون حديثة', 'dashboard'),
('view_all', 'Voir tout', 'عرض الكل', 'dashboard'),
('view_all_sales', 'Voir toutes les ventes', 'عرض جميع المبيعات', 'dashboard'),
('view_all_credits', 'Voir tous les crédits', 'عرض جميع الديون', 'dashboard'),
('items', 'Articles', 'العناصر', 'dashboard'),
('monthly_sales', 'Ventes mensuelles', 'المبيعات الشهرية', 'dashboard'),
('total_products', 'Total produits', 'إجمالي المنتجات', 'dashboard'),
('products_list', 'Liste des produits', 'قائمة المنتجات', 'dashboard'),
('no_products', 'Aucun produit', 'لا توجد منتجات', 'dashboard'),
('no_products_found', 'Aucun produit trouvé', 'لم يتم العثور على منتجات', 'dashboard'),
('add_first_product', 'Ajouter le premier produit', 'إضافة المنتج الأول', 'dashboard');

-- Les index seront créés automatiquement par MySQL si nécessaire

