<?php
// ============================================================
// HA Stock & Destock - Modèle Devis
// ============================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

class Quote
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT * FROM quotes WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (quote_number LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)';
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
        $sql = 'SELECT COUNT(*) FROM quotes WHERE 1=1';
        $params = [];
        if (!empty($filters['status'])) {
            $sql .= ' AND status = ?';
            $params[] = $filters['status'];
        }
        return (int) $this->db->fetchColumn($sql, $params);
    }

    public function getById(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM quotes WHERE id = ? LIMIT 1', [$id]);
    }

    public function create(array $data): array
    {
        do {
            $quoteNumber = generateQuoteNumber();
            $exists = $this->db->fetchColumn(
                'SELECT COUNT(*) FROM quotes WHERE quote_number = ?',
                [$quoteNumber]
            );
        } while ($exists > 0);

        $this->db->query(
            'INSERT INTO quotes (quote_number, first_name, last_name, company, email, phone, country, 
             product_name, quantity, message, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [
                $quoteNumber,
                $data['first_name'],
                $data['last_name'],
                $data['company'] ?? null,
                $data['email'],
                $data['phone'] ?? null,
                $data['country'] ?? null,
                $data['product_name'] ?? null,
                $data['quantity'] ?? null,
                $data['message'] ?? null,
                'new',
            ]
        );

        return ['success' => true, 'quote_number' => $quoteNumber, 'id' => (int) $this->db->lastInsertId()];
    }

    public function updateStatus(int $id, string $status, string $response = null): bool
    {
        $validStatuses = ['new','processing','sent','accepted','refused'];
        if (!in_array($status, $validStatuses)) return false;

        $params = [$status];
        $sql = 'UPDATE quotes SET status = ?';

        if ($response !== null) {
            $sql .= ', admin_response = ?';
            $params[] = $response;
        }

        $sql .= ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->db->query($sql, $params);
        return $stmt->rowCount() > 0;
    }

    public function countNew(): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM quotes WHERE status = "new"');
    }

    public function getRecent(int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM quotes ORDER BY created_at DESC LIMIT ?',
            [$limit]
        );
    }
}
