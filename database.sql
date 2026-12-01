-- ============================================================
-- HA Stock & Destock - Base de données complète
-- NB : Sélectionnez votre base dans phpMyAdmin avant d'importer
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- Table: admins
-- ============================================================
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin','admin') NOT NULL DEFAULT 'admin',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: categories
-- ============================================================
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_slug` (`slug`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: products
-- ============================================================
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(280) NOT NULL UNIQUE,
  `sku` VARCHAR(100) NOT NULL UNIQUE,
  `category_id` INT UNSIGNED NOT NULL,
  `short_description` TEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `old_price` DECIMAL(10,2) DEFAULT NULL,
  `wholesale_price` DECIMAL(10,2) DEFAULT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `stock_minimum` INT NOT NULL DEFAULT 5,
  `min_order_qty` INT NOT NULL DEFAULT 1,
  `main_image` VARCHAR(255) DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` TEXT DEFAULT NULL,
  `weight` DECIMAL(8,2) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_slug` (`slug`),
  KEY `idx_category` (`category_id`),
  KEY `idx_active` (`is_active`),
  KEY `idx_featured` (`is_featured`),
  KEY `idx_stock` (`stock`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: product_images
-- ============================================================
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product` (`product_id`),
  CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: customers
-- ============================================================
CREATE TABLE `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(30) DEFAULT NULL,
  `company` VARCHAR(200) DEFAULT NULL,
  `country` VARCHAR(100) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `postal_code` VARCHAR(20) DEFAULT NULL,
  `total_orders` INT NOT NULL DEFAULT 0,
  `total_spent` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: orders
-- ============================================================
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(30) NOT NULL UNIQUE,
  `customer_id` INT UNSIGNED DEFAULT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `company` VARCHAR(200) DEFAULT NULL,
  `country` VARCHAR(100) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `address` TEXT NOT NULL,
  `postal_code` VARCHAR(20) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` VARCHAR(50) DEFAULT 'pending',
  `payment_status` ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `status` ENUM('new','confirmed','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_number` (`order_number`),
  KEY `idx_customer` (`customer_id`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_order_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: order_items
-- ============================================================
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `product_sku` VARCHAR(100) DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_product` (`product_id`),
  CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: payments
-- ============================================================
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `method` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_id` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: quotes
-- ============================================================
CREATE TABLE `quotes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quote_number` VARCHAR(30) NOT NULL UNIQUE,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `company` VARCHAR(200) DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `country` VARCHAR(100) DEFAULT NULL,
  `product_name` VARCHAR(255) DEFAULT NULL,
  `quantity` INT DEFAULT NULL,
  `message` TEXT DEFAULT NULL,
  `admin_response` TEXT DEFAULT NULL,
  `status` ENUM('new','processing','sent','accepted','refused') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_quote_number` (`quote_number`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: quote_items
-- ============================================================
CREATE TABLE `quote_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quote_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_quote` (`quote_id`),
  CONSTRAINT `fk_qitem_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: page_visits (compteur de visiteurs)
-- ============================================================
CREATE TABLE IF NOT EXISTS `page_visits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visit_date` DATE NOT NULL,
  `ip_hash` VARCHAR(64) NOT NULL,
  `visit_count` INT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_visit` (`visit_date`, `ip_hash`),
  KEY `idx_date` (`visit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: reviews
-- ============================================================
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_company` VARCHAR(200) DEFAULT NULL,
  `rating` TINYINT NOT NULL DEFAULT 5,
  `comment` TEXT DEFAULT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product` (`product_id`),
  KEY `idx_approved` (`is_approved`),
  CONSTRAINT `fk_review_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: newsletter_subscribers
-- ============================================================
CREATE TABLE `newsletter_subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: site_settings
-- ============================================================
CREATE TABLE `site_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) DEFAULT 'general',
  PRIMARY KEY (`id`),
  KEY `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================================

-- Admin par défaut (password: Admin1234!)
-- Mot de passe admin: Admin1234!
INSERT INTO `admins` (`name`, `email`, `password`, `role`) VALUES
('Administrateur HA Stock', 'admin@ha-stock.com', '$2y$10$NYrqFG6dnuMojMO5D/kX5uKREeRN2ZeC4IhDL1bgbH0SXFKOmCu82', 'super_admin');

-- Catégories
INSERT INTO `categories` (`name`, `slug`, `description`, `image`, `is_active`, `sort_order`) VALUES
('Électronique', 'electronique', 'Smartphones, tablettes, accessoires électroniques en gros', 'electronique.jpg', 1, 1),
('Boissons', 'boissons', 'Boissons en lots et palettes, eaux, jus, sodas', 'boissons.jpg', 1, 2),
('Alimentaire', 'alimentaire', 'Produits alimentaires en gros et lots de déstockage', 'alimentaire.jpg', 1, 3),
('Cosmétiques', 'cosmetiques', 'Parfums, soins, maquillage en lots professionnels', 'cosmetiques.jpg', 1, 4),
('Maison & Déco', 'maison-deco', 'Articles de maison, décoration, ustensiles en gros', 'maison.jpg', 1, 5),
('Hygiène', 'hygiene', 'Produits d\'hygiène et entretien en grande quantité', 'hygiene.jpg', 1, 6),
('Mode & Textile', 'mode-textile', 'Vêtements, chaussures, accessoires de mode en lots', 'mode.jpg', 1, 7),
('Accessoires', 'accessoires', 'Accessoires divers en lots et palettes', 'accessoires.jpg', 1, 8),
('Jouets & Loisirs', 'jouets-loisirs', 'Jouets, jeux et articles de loisirs en gros', 'jouets.jpg', 1, 9),
('Lots Divers', 'lots-divers', 'Lots mixtes et palettes de déstockage variées', 'lots-divers.jpg', 1, 10);

-- Produits (20 produits de démonstration)
INSERT INTO `products` (`name`, `slug`, `sku`, `category_id`, `short_description`, `description`, `price`, `old_price`, `wholesale_price`, `stock`, `stock_minimum`, `min_order_qty`, `main_image`, `is_featured`, `is_active`) VALUES
('Palette Smartphones Android 50 unités', 'palette-smartphones-android-50-unites', 'ELEC-001', 1, 'Palette de 50 smartphones Android reconditionnés grade B, idéal pour revendeurs.', '<p>Cette palette contient <strong>50 smartphones Android</strong> reconditionnés grade B, parfaitement fonctionnels.</p><p>Marques variées : Samsung, Xiaomi, Huawei. Écrans 5 à 6,5 pouces. Batterie testée et chargeur inclus.</p><ul><li>50 unités par palette</li><li>Grade B reconditionnés</li><li>Batterie testée</li><li>Chargeur inclus</li><li>Livraison sous 5-7 jours</li></ul>', 1890.00, 2400.00, 1700.00, 8, 2, 1, 'smartphones-palette.jpg', 1, 1),
('Lot 200 Écouteurs Bluetooth', 'lot-200-ecouteurs-bluetooth', 'ELEC-002', 1, 'Lot de 200 écouteurs Bluetooth sans fil, compatible tous appareils, emballage retail.', '<p>Lot professionnel de <strong>200 écouteurs Bluetooth</strong> en boîte retail individuelle.</p><p>Qualité premium, autonomie 4h, temps de charge 1h30, portée 10 mètres.</p>', 480.00, 650.00, 420.00, 25, 5, 10, 'ecouteurs-lot.jpg', 1, 1),
('Palette Eau Minérale 1500 bouteilles 50cl', 'palette-eau-minerale-1500-bouteilles-50cl', 'BOIS-001', 2, 'Palette complète eau minérale naturelle, bouteilles 50cl, 1500 unités.', '<p>Palette d\'eau minérale naturelle pure, idéale pour la restauration, hôtellerie et distribution.</p><p>1500 bouteilles de 50cl par palette. DLC longue durée.</p>', 320.00, 410.00, 280.00, 30, 5, 1, 'eau-minerale.jpg', 1, 1),
('Lot 500 Canettes Jus de Fruits 25cl', 'lot-500-canettes-jus-fruits-25cl', 'BOIS-002', 2, 'Lot de 500 canettes de jus de fruits assortis 25cl, saveurs variées.', '<p>Lot de 500 canettes de jus de fruits 100% naturels, sans colorants ni conservateurs.</p><p>Saveurs : mangue, ananas, goyave, maracuja, orange.</p>', 290.00, 380.00, 250.00, 40, 10, 1, 'jus-canettes.jpg', 0, 1),
('Palette Chocolat 300kg Assortis', 'palette-chocolat-300kg-assortis', 'ALIM-001', 3, 'Palette chocolats assortis 300kg, marques européennes, idéal revendeurs.', '<p>Palette de chocolats premium européens, assortiment de marques connues.</p><p>Pralinés, truffes, tablettes, bonbons chocolatés. DLC minimum 6 mois.</p>', 1200.00, 1600.00, 1050.00, 12, 3, 1, 'chocolat-palette.jpg', 1, 1),
('Lot 1000 Barres Céréales Bio', 'lot-1000-barres-cereales-bio', 'ALIM-002', 3, 'Lot de 1000 barres de céréales biologiques, saveurs assorties, emballage individuel.', '<p>Barres céréales bio certifiées, saveurs : fruits rouges, amandes, miel-noix, chocolat.</p><p>Idéal pour épiceries, distributeurs automatiques, restaurants.</p>', 680.00, 900.00, 600.00, 18, 5, 50, 'barres-cereales.jpg', 0, 1),
('Palette Parfums Femme 100 flacons', 'palette-parfums-femme-100-flacons', 'COSM-001', 4, 'Palette 100 parfums femme, marques inspirées, 100ml, emballage cadeau.', '<p>100 parfums femme de haute qualité, inspirés des grandes maisons de parfumerie française.</p><p>Flacons 100ml, chaque parfum livré en coffret cadeau.</p>', 1500.00, 2200.00, 1350.00, 15, 3, 5, 'parfums-femme.jpg', 1, 1),
('Lot 500 Soins Visage Crèmes', 'lot-500-soins-visage-cremes', 'COSM-002', 4, 'Lot 500 crèmes soin visage, hyaluronique, anti-âge, peaux mixtes, 50ml.', '<p>Lot professionnel de crèmes soin visage haut de gamme.</p><p>Formules : hyaluronique repulpant, anti-âge nuit, éclat peaux ternes. 50ml chaque.</p>', 890.00, 1200.00, 790.00, 20, 5, 10, 'cremes-visage.jpg', 0, 1),
('Lot 200 Coussins Déco Salon', 'lot-200-coussins-deco-salon', 'MAIS-001', 5, 'Lot 200 coussins décoratifs salon 45x45cm, housse lavable, motifs variés.', '<p>Coussins décoratifs tendance pour salon et chambre.</p><p>Housses zippées lavables, garnissage polyester haute résilience. Motifs géométriques, floraux, unis.</p>', 560.00, 750.00, 490.00, 22, 5, 10, 'coussins-lot.jpg', 0, 1),
('Palette Ustensiles Cuisine 500 pièces', 'palette-ustensiles-cuisine-500-pieces', 'MAIS-002', 5, 'Palette 500 pièces ustensiles cuisine inox et silicone, emballage individuel.', '<p>Assortiment complet d\'ustensiles de cuisine professionnels.</p><p>Spatules, louches, fouets, écumoires, pinces. Inox et silicone alimentaire.</p>', 750.00, 1000.00, 660.00, 14, 3, 1, 'ustensiles-cuisine.jpg', 1, 1),
('Lot 2000 Gel Douche 250ml', 'lot-2000-gel-douche-250ml', 'HYG-001', 6, 'Lot 2000 gels douche 250ml, parfums assortis, sans paraben, cruelty-free.', '<p>Gels douche de qualité professionnelle, sans parabens ni colorants artificiels.</p><p>Parfums : lavande, menthe, coco, agrumes, amande douce. 250ml chaque.</p>', 1100.00, 1500.00, 950.00, 16, 4, 100, 'gel-douche.jpg', 0, 1),
('Palette Papier Toilette 96 rouleaux', 'palette-papier-toilette-96-rouleaux', 'HYG-002', 6, 'Palette papier toilette blanc 3 épaisseurs, 96 packs de 8 rouleaux.', '<p>Papier toilette blanc 3 épaisseurs extra-doux, certifié.</p><p>96 packs de 8 rouleaux soit 768 rouleaux par palette. Idéal hôtellerie, restauration.</p>', 420.00, 560.00, 370.00, 35, 10, 1, 'papier-toilette.jpg', 0, 1),
('Lot 300 T-shirts Basiques Unisexe', 'lot-300-t-shirts-basiques-unisexe', 'MODE-001', 7, 'Lot 300 t-shirts basiques 100% coton, tailles S-XL, couleurs assorties.', '<p>T-shirts basiques coupe droite unisexe, coton 180g/m².</p><p>Tailles S, M, L, XL en proportion égale. Couleurs : blanc, noir, gris, marine, rouge.</p>', 1200.00, 1650.00, 1050.00, 10, 2, 12, 't-shirts-lot.jpg', 1, 1),
('Palette Chaussures Été 200 paires', 'palette-chaussures-ete-200-paires', 'MODE-002', 7, 'Palette 200 paires chaussures été, sandales et espadrilles, pointures 36-42.', '<p>Assortiment chaussures légères pour la saison estivale.</p><p>Sandales plates, sandales compensées, espadrilles. Matières : cuir synthétique, textile.</p>', 1800.00, 2500.00, 1600.00, 6, 2, 1, 'chaussures-ete.jpg', 0, 1),
('Lot 1000 Montres Quartz', 'lot-1000-montres-quartz', 'ACC-001', 8, 'Lot 1000 montres quartz analogiques, boîtier métal, bracelet silicone.', '<p>Montres quartz fiables et élégantes pour toute occasion.</p><p>Boîtier acier inox, bracelet silicone, verre minéral anti-rayures. Garantie 1 an.</p>', 2200.00, 3000.00, 1950.00, 8, 2, 10, 'montres-quartz.jpg', 1, 1),
('Lot 500 Sacs à Main Femme', 'lot-500-sacs-main-femme', 'ACC-002', 8, 'Lot 500 sacs à main femme synthétique, modèles tendance, tailles variées.', '<p>Sacs à main tendance pour boutiques et revendeurs.</p><p>Simili-cuir PU haute qualité, doublure tissu, fermeture zip. Modèles : tote, bandoulière, clutch.</p>', 1600.00, 2200.00, 1420.00, 12, 3, 10, 'sacs-main.jpg', 0, 1),
('Lot 500 Jouets Éducatifs 3-6 ans', 'lot-500-jouets-educatifs-3-6-ans', 'JOU-001', 9, 'Lot 500 jouets éducatifs préscolaires, certifiés CE, normes sécurité EN71.', '<p>Jouets éducatifs pour enfants 3-6 ans, certifiés CE, conformes EN71.</p><p>Puzzles, jeux de construction, jeux de motricité. Matériaux non toxiques.</p>', 1400.00, 1900.00, 1250.00, 10, 2, 10, 'jouets-educatifs.jpg', 1, 1),
('Palette Jeux de Société 100 pièces', 'palette-jeux-societe-100-pieces', 'JOU-002', 9, 'Palette 100 jeux de société familiaux, de 4 à 12 joueurs, 7 ans+.', '<p>Sélection de jeux de société populaires pour familles et groupes.</p><p>Jeux de cartes, jeux de stratégie, jeux de rapidité. Emballage original, parfait pour cadeaux.</p>', 890.00, 1200.00, 790.00, 14, 3, 1, 'jeux-societe.jpg', 0, 1),
('Lot Mixte Déstockage Électronique', 'lot-mixte-destockage-electronique', 'LOT-001', 10, 'Lot surprise électronique : câbles, chargeurs, coques, accessoires divers.', '<p>Lot surprise de déstockage électronique, contenu varié non sélectionnable.</p><p>Câbles USB-C/Lightning, chargeurs, coques smartphones, supports, et bien plus.</p>', 350.00, 500.00, 300.00, 30, 5, 1, 'lot-mixte-elec.jpg', 0, 1),
('Palette Mixte Grande Distribution', 'palette-mixte-grande-distribution', 'LOT-002', 10, 'Palette complète déstockage grande distribution, épicerie, hygiène, maison.', '<p>Palette mixte de déstockage issue de grande distribution française.</p><p>Contenu varié : épicerie, hygiène, entretien, maison. Idéal pour bazars et épiceries.</p>', 680.00, 950.00, 600.00, 20, 5, 1, 'palette-mixte.jpg', 1, 1);

-- Témoignages clients (reviews)
INSERT INTO `reviews` (`product_id`, `customer_name`, `customer_company`, `rating`, `comment`, `is_approved`, `is_featured`) VALUES
(NULL, 'Mohamed Diallo', 'Diallo Distribution Sarl', 5, 'Excellent partenaire commercial. Les palettes arrivent bien emballées, les produits sont conformes à la description. Je recommande vivement HA Stock & Destock pour tous vos achats en gros.', 1, 1),
(NULL, 'Sophie Leclerc', 'Bazar du Marché', 5, 'Je travaille avec HA Stock & Destock depuis 6 mois, toujours satisfaite. Les prix sont imbattables et le service client est très réactif. Mes clients adorent les produits.', 1, 1),
(NULL, 'Karim Mansouri', 'KM Import Export', 4, 'Très bonne expérience globale. La qualité des lots est au rendez-vous et les délais de livraison sont respectés. Je reviendrai certainement pour mes prochaines commandes.', 1, 1),
(NULL, 'Fatou Ndiaye', 'Boutique Fatou', 5, 'Les lots de cosmétiques sont parfaits pour ma boutique. Qualité premium à prix grossiste, mes clientes sont ravies. Livraison rapide et soignée.', 1, 1),
(NULL, 'Jean-Paul Martin', 'Epicerie Martin & Fils', 4, 'Bon rapport qualité-prix. Les palettes alimentaires sont bien garnies. Seul petit bémol : le délai de livraison parfois plus long que prévu, mais la qualité est là.', 1, 1);

-- Paramètres du site
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'HA Stock & Destock', 'general'),
('site_tagline', 'Vente en gros et déstockage professionnel', 'general'),
('site_email', 'contact@ha-stock.com', 'general'),
('site_phone', '+33 X XX XX XX XX', 'general'),
('site_address', 'France', 'general'),
('site_city', '', 'general'),
('site_logo', 'logo.png', 'general'),
('currency', 'EUR', 'general'),
('currency_symbol', '€', 'general'),
('shipping_cost', '25.00', 'shipping'),
('free_shipping_minimum', '500.00', 'shipping'),
('meta_title', 'HA Stock & Destock - Vente en gros et déstockage professionnel', 'seo'),
('meta_description', 'HA Stock & Destock propose des palettes et lots de marchandises en déstockage. Électronique, alimentaire, cosmétiques, mode et plus. Prix grossiste, livraison internationale.', 'seo'),
('social_facebook', 'https://facebook.com/ha-stock-destock', 'social'),
('social_tiktok', 'https://tiktok.com/@ha_stock_destock', 'social'),
('payment_bank_transfer', '1', 'payment'),
('payment_paypal', '0', 'payment'),
('payment_card', '0', 'payment'),
('smtp_host', 'smtp.hostinger.com', 'email'),
('smtp_port', '587', 'email'),
('smtp_user', 'contact@ha-stock.com', 'email'),
('smtp_pass', '', 'email'),
('smtp_from_name', 'HA Stock & Destock', 'email');

-- Quelques commandes de démonstration
INSERT INTO `customers` (`first_name`, `last_name`, `email`, `phone`, `company`, `country`, `city`, `address`, `postal_code`, `total_orders`, `total_spent`) VALUES
('Mohamed', 'Diallo', 'm.diallo@example.com', '+221 77 123 45 67', 'Diallo Distribution Sarl', 'Sénégal', 'Dakar', '12 Rue du Commerce', '12000', 2, 4090.00),
('Sophie', 'Leclerc', 's.leclerc@example.com', '+33 6 12 34 56 78', 'Bazar du Marché', 'France', 'Lyon', '45 Avenue des Marchés', '69003', 3, 3200.00),
('Karim', 'Mansouri', 'k.mansouri@example.com', '+213 55 678 90 12', 'KM Import Export', 'Algérie', 'Alger', '8 Rue Didouche Mourad', '16000', 1, 1890.00);

INSERT INTO `orders` (`order_number`, `customer_id`, `first_name`, `last_name`, `email`, `phone`, `company`, `country`, `city`, `address`, `postal_code`, `subtotal`, `shipping_cost`, `total`, `payment_method`, `payment_status`, `status`) VALUES
('CMD-2026-0001', 1, 'Mohamed', 'Diallo', 'm.diallo@example.com', '+221 77 123 45 67', 'Diallo Distribution Sarl', 'Sénégal', 'Dakar', '12 Rue du Commerce', '12000', 2170.00, 25.00, 2195.00, 'bank_transfer', 'paid', 'delivered'),
('CMD-2026-0002', 2, 'Sophie', 'Leclerc', 's.leclerc@example.com', '+33 6 12 34 56 78', 'Bazar du Marché', 'France', 'Lyon', '45 Avenue des Marchés', '69003', 1200.00, 25.00, 1225.00, 'bank_transfer', 'paid', 'shipped'),
('CMD-2026-0003', 3, 'Karim', 'Mansouri', 'k.mansouri@example.com', '+213 55 678 90 12', 'KM Import Export', 'Algérie', 'Alger', '8 Rue Didouche Mourad', '16000', 1890.00, 25.00, 1915.00, 'bank_transfer', 'pending', 'confirmed');

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `product_sku`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 1, 'Palette Smartphones Android 50 unités', 'ELEC-001', 1, 1890.00, 1890.00),
(1, 2, 'Lot 200 Écouteurs Bluetooth', 'ELEC-002', 1, 480.00, 480.00),
(2, 13, 'Lot 300 T-shirts Basiques Unisexe', 'MODE-001', 1, 1200.00, 1200.00),
(3, 1, 'Palette Smartphones Android 50 unités', 'ELEC-001', 1, 1890.00, 1890.00);

-- Demandes de devis de démonstration
INSERT INTO `quotes` (`quote_number`, `first_name`, `last_name`, `company`, `email`, `phone`, `country`, `product_name`, `quantity`, `message`, `status`) VALUES
('DEV-2026-0001', 'Amadou', 'Traoré', 'Traoré Négoce', 'a.traore@example.com', '+225 07 123 456', 'Côte d\'Ivoire', 'Lot cosmétiques et hygiène', 5, 'Bonjour, je suis grossiste en Côte d\'Ivoire. Je recherche 5 palettes de produits cosmétiques et hygiène pour alimenter mon réseau de distribution. Pouvez-vous me faire une offre ?', 'new'),
('DEV-2026-0002', 'Nathalie', 'Bernard', 'NB Commerce', 'n.bernard@example.com', '+33 6 98 76 54 32', 'France', 'Smartphones et électronique', 3, 'Bonjour, je cherche à acheter régulièrement des lots d\'électronique pour ma boutique en ligne. Possibilité de commandes mensuelles.', 'processing');

COMMIT;
