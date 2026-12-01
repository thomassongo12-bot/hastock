<?php
// ============================================================
// HA Stock & Destock - Modèle Catégorie
// ============================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

class Category
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Récupère toutes les catégories actives
     */
    public function getAll(bool $activeOnly = true): array
    {
        $sql = 'SELECT c.*, COUNT(p.id) as product_count 
                FROM categories c 
                LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1 
                WHERE 1=1';
        $params = [];

        if ($activeOnly) {
            $sql .= ' AND c.is_active = 1';
        }

        $sql .= ' GROUP BY c.id ORDER BY c.sort_order ASC, c.name ASC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Récupère une catégorie par ID
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM categories WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Récupère une catégorie par slug
     */
    public function getBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM categories WHERE slug = ? AND is_active = 1 LIMIT 1',
            [$slug]
        );
    }

    /**
     * Crée une catégorie
     */
    public function create(array $data): int
    {
        $this->db->query(
            'INSERT INTO categories (name, slug, description, image, is_active, sort_order) 
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['slug'] ?? generateSlug($data['name']),
                $data['description'] ?? null,
                $data['image'] ?? null,
                $data['is_active'] ?? 1,
                $data['sort_order'] ?? 0,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * Met à jour une catégorie
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach (['name','slug','description','image','is_active','sort_order'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) return false;

        $params[] = $id;
        $stmt = $this->db->query(
            'UPDATE categories SET ' . implode(', ', $fields) . ' WHERE id = ?',
            $params
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Supprime une catégorie
     */
    public function delete(int $id): bool
    {
        // Vérifier si des produits utilisent cette catégorie
        $count = $this->db->fetchColumn(
            'SELECT COUNT(*) FROM products WHERE category_id = ?',
            [$id]
        );
        if ($count > 0) {
            return false; // Ne peut pas supprimer si des produits sont liés
        }

        $stmt = $this->db->query('DELETE FROM categories WHERE id = ?', [$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Bascule le statut actif/inactif
     */
    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->query(
            'UPDATE categories SET is_active = NOT is_active WHERE id = ?',
            [$id]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Vérifie si un slug existe déjà
     */
    public function slugExists(string $slug, int $excludeId = 0): bool
    {
        $count = $this->db->fetchColumn(
            'SELECT COUNT(*) FROM categories WHERE slug = ? AND id != ?',
            [$slug, $excludeId]
        );
        return $count > 0;
    }

    /**
     * Nombre total de catégories
     */
    public function count(bool $activeOnly = false): int
    {
        $sql = 'SELECT COUNT(*) FROM categories';
        $params = [];
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return (int) $this->db->fetchColumn($sql, $params);
    }
}
