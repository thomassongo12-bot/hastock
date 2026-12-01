# HA Stock & Destock — Documentation d'installation

Plateforme e-commerce B2B en PHP/MySQL pour la vente en gros et le déstockage professionnel.

---

## 🖥️ Stack technique

- **Frontend** : HTML5, CSS3, JavaScript Vanilla
- **Backend** : PHP 8.2+, architecture MVC simple
- **Base de données** : MySQL 8+ / MariaDB 10.6+
- **Serveur** : Apache (XAMPP en dev, Hostinger en prod)
- **Sécurité** : PDO, requêtes préparées, CSRF, password_hash, sessions sécurisées

---

## ⚙️ Installation XAMPP (développement)

### Étape 1 — Prérequis

Installer [XAMPP](https://www.apachefriends.org/) avec :
- Apache 2.4+
- PHP 8.2+
- MySQL 8+ / MariaDB 10.6+
- phpMyAdmin

### Étape 2 — Placer le projet

Copier le dossier `djamal` dans :
```
C:\xampp\htdocs\djamal\
```

### Étape 3 — Créer la base de données

1. Ouvrir **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Cliquer **Nouveau** → Nom : `ha_stock` → Encodage : `utf8mb4_unicode_ci`
3. Sélectionner la base `ha_stock`
4. Onglet **Importer** → choisir le fichier `database.sql` → Exécuter

### Étape 4 — Configurer la base de données

Éditer `config/config.php` :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ha_stock');
define('DB_USER', 'root');     // Votre utilisateur MySQL
define('DB_PASS', '');          // Votre mot de passe MySQL (vide par défaut sous XAMPP)
```

### Étape 5 — Configurer Apache (mod_rewrite)

Vérifier que `mod_rewrite` est activé dans `C:\xampp\apache\conf\httpd.conf` :
```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

Et dans le bloc `<Directory>` correspondant à htdocs :
```apache
AllowOverride All
```

### Étape 6 — Configurer BASE_URL (si sous-dossier)

Si le projet est dans `http://localhost/djamal/`, éditer `config/config.php` :
```php
define('BASE_URL', 'http://localhost/djamal');
```

### Étape 7 — Créer le compte administrateur

Après import de la BDD, le compte admin par défaut est :
```
Email    : admin@ha-stock.com
Password : Admin1234!
```

⚠️ **IMPORTANT** : Changer immédiatement le mot de passe admin via la page **Paramètres** du dashboard admin après connexion.

### Étape 8 — Lancer le projet

Ouvrir dans le navigateur :
- **Site public** : `http://localhost/djamal/`
- **Administration** : `http://localhost/djamal/admin/login.php`

### Étape 9 — Ajouter vos images

Placer vos images dans :
- Produits : `uploads/products/`
- Catégories : `uploads/categories/`
- Logo : `assets/images/logo.png`

---

## 🌐 Déploiement sur Hostinger

### Étape 1 — Préparer les fichiers

1. Mettre `ENVIRONMENT` à `'production'` dans `config/config.php`
2. Vérifier que `display_errors` est à `0`

### Étape 2 — Uploader via FTP/FileManager

- Uploader **tout le projet** dans `public_html/` (ou sous-dossier)
- Utiliser FileZilla ou le gestionnaire de fichiers Hostinger

### Étape 3 — Créer la base de données Hostinger

1. Panneau Hostinger → **Bases de données MySQL**
2. Créer une base nommée `ha_stock`
3. Créer un utilisateur avec tous les droits
4. Importer `database.sql` via phpMyAdmin Hostinger

### Étape 4 — Configurer config.php pour la production

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ha_stock');
define('DB_USER', 'votre_user');
define('DB_PASS', 'VotreMotDePasse');

define('BASE_URL', 'https://www.ha-stock.com');  // Votre domaine
define('ENVIRONMENT', 'production');
```

### Étape 5 — Configurer le .htaccess pour HTTPS

Décommenter dans `.htaccess` :
```apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### Étape 6 — Configurer robots.txt

Mettre à jour l'URL du sitemap dans `robots.txt` :
```
Sitemap: https://www.ha-stock.com/sitemap.xml
```

### Étape 7 — Email SMTP

Dans `config/config.php` :
```php
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'contact@ha-stock.com');
define('SMTP_PASS', 'VotreMotDePasseEmail');
```

### Étape 8 — Vérifications post-déploiement

- [ ] Site accessible en HTTPS
- [ ] Connexion admin fonctionnelle
- [ ] Produits chargés depuis MySQL
- [ ] Panier fonctionnel
- [ ] Commandes enregistrées en BDD
- [ ] Uploads d'images fonctionnels
- [ ] Sitemap accessible : `https://www.ha-stock.com/sitemap.xml`

---

## 📁 Structure des fichiers

```
djamal/
├── admin/                  # Interface d'administration
│   ├── partials/           # Sidebar, topbar
│   ├── login.php           # Connexion admin
│   ├── dashboard.php       # Tableau de bord
│   ├── products.php        # Gestion produits
│   ├── product-add.php     # Ajouter un produit
│   ├── product-edit.php    # Modifier un produit
│   ├── categories.php      # Gestion catégories
│   ├── orders.php          # Gestion commandes
│   ├── customers.php       # Gestion clients
│   ├── quotes.php          # Gestion devis
│   ├── stock.php           # Gestion stock
│   ├── settings.php        # Paramètres
│   └── logout.php          # Déconnexion
├── assets/
│   ├── css/
│   │   ├── style.css       # CSS public (couleurs vert + or)
│   │   └── admin.css       # CSS admin
│   ├── js/
│   │   └── app.js          # JavaScript public
│   └── images/             # Images statiques
├── config/
│   ├── config.php          # Configuration principale
│   └── database.php        # Connexion PDO
├── includes/
│   ├── functions.php       # Fonctions utilitaires
│   ├── auth.php            # Authentification
│   └── csrf.php            # Protection CSRF
├── models/
│   ├── Product.php
│   ├── Category.php
│   ├── Order.php
│   ├── Customer.php
│   ├── Cart.php
│   └── Quote.php
├── uploads/
│   ├── products/           # Images produits uploadées
│   └── categories/         # Images catégories
├── views/
│   ├── partials/           # Header, footer, navbar, product-card
│   ├── home/               # Page d'accueil
│   ├── shop/               # Catalogue
│   ├── product/            # Fiche produit
│   ├── cart/               # Panier
│   ├── checkout/           # Commande + confirmation
│   ├── quote/              # Demande de devis
│   ├── about/              # À propos
│   ├── faq/                # FAQ
│   ├── contact/            # Contact
│   ├── terms/              # CGV
│   ├── privacy/            # Politique de confidentialité
│   └── 404.php             # Page d'erreur
├── .htaccess               # Règles Apache
├── index.php               # Routeur principal
├── database.sql            # Structure + données BDD
├── robots.txt
└── sitemap.xml             # Sitemap dynamique
```

---

## 🔐 Sécurité

- PDO avec requêtes préparées (protection SQL Injection)
- `password_hash()` / `password_verify()` (jamais de mot de passe en clair)
- Tokens CSRF sur tous les formulaires POST
- `htmlspecialchars()` sur toutes les sorties HTML
- Validation des uploads (MIME type + extension + taille)
- Sessions PHP sécurisées (httponly, samesite, strict mode)
- Headers de sécurité Apache (.htaccess)
- Accès admin protégé par session avec expiration

---

## 👤 Accès administration

**URL** : `/admin/login.php`

**Identifiants par défaut** :
```
Email    : admin@ha-stock.com
Password : Admin1234!
```

**Pages disponibles** :
- Dashboard avec statistiques et graphiques
- Gestion des produits (CRUD complet + upload images)
- Gestion des catégories
- Gestion des commandes (statuts, détails)
- Gestion des clients
- Demandes de devis (réponse, statuts)
- Gestion du stock (alertes réapprovisionnement)
- Paramètres (site, livraison, SEO, SMTP)

---

## 🆘 Problèmes courants

**Page blanche** → Vérifier les logs Apache, activer `display_errors = 1` temporairement

**Erreur "mod_rewrite"** → Activer `AllowOverride All` dans httpd.conf et redémarrer Apache

**Erreur BDD** → Vérifier les credentials dans `config/config.php`

**Images non affichées** → Vérifier les permissions du dossier `uploads/` (755)

**Admin inaccessible** → Vider les cookies/session, réimporter la BDD

---

## 📞 Support

Pour toute question relative à ce projet, contacter l'équipe HA Stock & Destock.
