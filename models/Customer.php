<?php
// ============================================================
// HA Stock & Destock - Modèle Client
// ============================================================

require_once dirname(__DIR__) . '/config/database.php';

class Customer
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT * FROM customers WHERE 1=1';
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= ' AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR company LIKE ?)';
            $s = '%' . $filters['search'] . '%';
            $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
        }

        $sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    public function count(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM customers WHERE 1=1';
        $params = [];
        if (!empty($filters['search'])) {
            $sql .= ' AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)';
            $s = '%' . $filters['search'] . '%';
            $params[] = $s; $params[] = $s; $params[] = $s;
        }
        return (int) $this->db->fetchColumn($sql, $params);
    }

    public function getById(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM customers WHERE id = ? LIMIT 1', [$id]);
    }

    public function getByEmail(string $email): ?array
    {
        return $this->db->fetchOne('SELECT * FROM customers WHERE email = ? LIMIT 1', [$email]);
    }

    public function getOrders(int $customerId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC',
            [$customerId]
        );
    }

    public function count_total(): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM customers');
    }
}
