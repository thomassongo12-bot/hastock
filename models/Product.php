<?php
// ============================================================
// HA Stock & Destock - Modèle Produit
// ============================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

class Product
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Récupère tous les produits avec filtres et pagination
     */
    public function getAll(array $filters = [], int $limit = 12, int $offset = 0): array
    {
        $sql = 'SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM products p 
                LEFT JOIN categories c ON c.id = p.category_id 
                WHERE 1=1';
        $params = [];

        if (!empty($filters['active_only'])) {
            $sql .= ' AND p.is_active = 1';
        }
        if (!empty($filters['category_id'])) {
            $sql .= ' AND p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['category_slug'])) {
            $sql .= ' AND c.slug = ?';
            $params[] = $filters['category_slug'];
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.short_description LIKE ?)';
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        if (isset($filters['price_min']) && $filters['price_min'] !== '') {
            $sql .= ' AND p.price >= ?';
            $params[] = (float) $filters['price_min'];
        }
        if (isset($filters['price_max']) && $filters['price_max'] !== '') {
            $sql .= ' AND p.price <= ?';
            $params[] = (float) $filters['price_max'];
        }
        if (!empty($filters['in_stock'])) {
            $sql .= ' AND p.stock > 0';
        }
        if (!empty($filters['featured'])) {
            $sql .= ' AND p.is_featured = 1';
        }
        if (!empty($filters['low_stock'])) {
            $sql .= ' AND p.stock <= p.stock_minimum AND p.stock > 0';
        }
        if (!empty($filters['out_of_stock'])) {
            $sql .= ' AND p.stock = 0';
        }

        // Tri
        $sortOptions = [
            'price_asc'  => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'newest'     => 'p.created_at DESC',
            'name_asc'   => 'p.name ASC',
            'name_desc'  => 'p.name DESC',
        ];
        $sort = $sortOptions[$filters['sort'] ?? ''] ?? 'p.created_at DESC';
        $sql .= ' ORDER BY ' . $sort;

        if ($limit > 0) {
            $sql .= ' LIMIT ? OFFSET ?';
            $params[] = $limit;
            $params[] = $offset;
        }

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Compte les produits avec filtres
     */
    public function count(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM products p 
                LEFT JOIN categories c ON c.id = p.category_id 
                WHERE 1=1';
        $params = [];

        if (!empty($filters['active_only'])) {
            $sql .= ' AND p.is_active = 1';
        }
        if (!empty($filters['category_id'])) {
            $sql .= ' AND p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['category_slug'])) {
            $sql .= ' AND c.slug = ?';
            $params[] = $filters['category_slug'];
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.short_description LIKE ?)';
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        if (isset($filters['price_min']) && $filters['price_min'] !== '') {
            $sql .= ' AND p.price >= ?';
            $params[] = (float) $filters['price_min'];
        }
        if (isset($filters['price_max']) && $filters['price_max'] !== '') {
            $sql .= ' AND p.price <= ?';
            $params[] = (float) $filters['price_max'];
        }
        if (!empty($filters['in_stock'])) {
            $sql .= ' AND p.stock > 0';
        }

        return (int) $this->db->fetchColumn($sql, $params);
    }

    /**
     * Récupère un produit par ID
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT p.*, c.name as category_name, c.slug as category_slug 
             FROM products p 
             LEFT JOIN categories c ON c.id = p.category_id 
             WHERE p.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Récupère un produit par slug
     */
    public function getBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT p.*, c.name as category_name, c.slug as category_slug 
             FROM products p 
             LEFT JOIN categories c ON c.id = p.category_id 
             WHERE p.slug = ? AND p.is_active = 1 LIMIT 1',
            [$slug]
        );
    }

    /**
     * Récupère les produits vedettes
     */
    public function getFeatured(int $limit = 8): array
    {
        return $this->getAll(
            ['featured' => true, 'active_only' => true],
            $limit,
            0
        );
    }

    /**
     * Récupère les produits d'une catégorie
     */
    public function getByCategory(int $categoryId, int $limit = 12, int $offset = 0): array
    {
        return $this->getAll(
            ['category_id' => $categoryId, 'active_only' => true],
            $limit,
            $offset
        );
    }

    /**
     * Récupère les images d'un produit
     */
    public function getImages(int $productId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC',
            [$productId]
        );
    }

    /**
     * Récupère les produits similaires (même catégorie)
     */
    public function getSimilar(int $productId, int $categoryId, int $limit = 4): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, c.name as category_name FROM products p 
             LEFT JOIN categories c ON c.id = p.category_id 
             WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 
             ORDER BY RAND() LIMIT ?',
            [$categoryId, $productId, $limit]
        );
    }

    /**
     * Crée un produit
     */
    public function create(array $data): int
    {
        $this->db->query(
            'INSERT INTO products (name, slug, sku, category_id, short_description, description, 
             price, old_price, wholesale_price, stock, stock_minimum, min_order_qty, 
             main_image, is_featured, is_active, meta_title, meta_description, weight) 
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $data['name'],
                $data['slug'] ?? generateSlug($data['name']),
                $data['sku'],
                $data['category_id'],
                $data['short_description'] ?? null,
                $data['description'] ?? null,
                $data['price'],
                $data['old_price'] ?? null,
                $data['wholesale_price'] ?? null,
                $data['stock'] ?? 0,
                $data['stock_minimum'] ?? 5,
                $data['min_order_qty'] ?? 1,
                $data['main_image'] ?? null,
                $data['is_featured'] ?? 0,
                $data['is_active'] ?? 1,
                $data['meta_title'] ?? null,
                $data['meta_description'] ?? null,
                $data['weight'] ?? null,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * Met à jour un produit
     */
    public function update(int $id, array $data): bool
    {
        $allowed = ['name','slug','sku','category_id','short_description','description',
                    'price','old_price','wholesale_price','stock','stock_minimum',
                    'min_order_qty','main_image','is_featured','is_active',
                    'meta_title','meta_description','weight'];

        $fields = [];
        $params = [];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) return false;

        $params[] = $id;
        $stmt = $this->db->query(
            'UPDATE products SET ' . implode(', ', $fields) . ' WHERE id = ?',
            $params
        );
        return $stmt->rowCount() >= 0;
    }

    /**
     * Supprime un produit (et ses images)
     */
    public function delete(int $id): bool
    {
        // Les images sont supprimées en cascade via FK
        $stmt = $this->db->query('DELETE FROM products WHERE id = ?', [$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Décrémente le stock après une commande
     */
    public function decrementStock(int $productId, int $quantity): bool
    {
        $stmt = $this->db->query(
            'UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?',
            [$quantity, $productId]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Ajoute une image à un produit
     */
    public function addImage(int $productId, string $image, string $altText = '', int $sortOrder = 0): int
    {
        $this->db->query(
            'INSERT INTO product_images (product_id, image, alt_text, sort_order) VALUES (?,?,?,?)',
            [$productId, $image, $altText, $sortOrder]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * Supprime une image d'un produit
     */
    public function deleteImage(int $imageId): bool
    {
        $stmt = $this->db->query('DELETE FROM product_images WHERE id = ?', [$imageId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Vérifie si un slug existe
     */
    public function slugExists(string $slug, int $excludeId = 0): bool
    {
        $count = $this->db->fetchColumn(
            'SELECT COUNT(*) FROM products WHERE slug = ? AND id != ?',
            [$slug, $excludeId]
        );
        return $count > 0;
    }

    /**
     * Vérifie si un SKU existe
     */
    public function skuExists(string $sku, int $excludeId = 0): bool
    {
        $count = $this->db->fetchColumn(
            'SELECT COUNT(*) FROM products WHERE sku = ? AND id != ?',
            [$sku, $excludeId]
        );
        return $count > 0;
    }

    /**
     * Produits en rupture ou stock bas
     */
    public function getLowStock(): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, c.name as category_name FROM products p 
             LEFT JOIN categories c ON c.id = p.category_id 
             WHERE p.stock <= p.stock_minimum AND p.is_active = 1 
             ORDER BY p.stock ASC'
        );
    }

    /**
     * Produits les plus commandés
     */
    public function getBestSellers(int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, c.name as category_name, SUM(oi.quantity) as total_sold 
             FROM products p 
             LEFT JOIN categories c ON c.id = p.category_id 
             LEFT JOIN order_items oi ON oi.product_id = p.id 
             GROUP BY p.id 
             ORDER BY total_sold DESC LIMIT ?',
            [$limit]
        );
    }

    /**
     * Bascule le statut actif
     */
    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->query(
            'UPDATE products SET is_active = NOT is_active WHERE id = ?',
            [$id]
        );
        return $stmt->rowCount() > 0;
    }
}
