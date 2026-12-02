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

        $quoteId = (int) $this->db->lastInsertId();

        // ---- Emails de notification ----
        $this->sendQuoteEmails($quoteNumber, $data);

        return ['success' => true, 'quote_number' => $quoteNumber, 'id' => $quoteId];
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

    /**
     * Envoie les emails de notification pour un nouveau devis
     */
    private function sendQuoteEmails(string $quoteNumber, array $data): void
    {
        $clientName  = $data['first_name'] . ' ' . $data['last_name'];
        $clientEmail = $data['email'];
        $date        = date('d/m/Y à H:i');

        // ---- Email à l'ADMIN ----
        $adminSubject = "[HA Stock] Nouvelle demande de devis {$quoteNumber} — {$clientName}";
        $adminBody = '
        <div style="font-family:Inter,sans-serif;max-width:600px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden">
            <div style="background:#c9a227;padding:20px 30px">
                <h1 style="color:#fff;margin:0;font-size:1.3rem">📋 Nouvelle demande de devis</h1>
            </div>
            <div style="padding:30px">
                <table style="width:100%;margin-bottom:20px">
                    <tr><td style="color:#64748b;padding:4px 0;width:140px">N° Devis</td><td style="font-weight:700">' . $quoteNumber . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Date</td><td>' . $date . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Nom</td><td>' . htmlspecialchars($clientName) . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Email</td><td><a href="mailto:' . $clientEmail . '">' . $clientEmail . '</a></td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Téléphone</td><td>' . htmlspecialchars($data['phone'] ?? 'Non renseigné') . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Entreprise</td><td>' . htmlspecialchars($data['company'] ?? '-') . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Pays / Ville</td><td>' . htmlspecialchars(($data['country'] ?? '') . ' / ' . ($data['city'] ?? '')) . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Produit</td><td><strong>' . htmlspecialchars($data['product_name'] ?? '-') . '</strong></td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Quantité</td><td>' . htmlspecialchars($data['quantity'] ?? '-') . '</td></tr>
                </table>

                ' . (!empty($data['message']) ? '
                <div style="background:#fefce8;border-left:4px solid #c9a227;padding:16px;border-radius:0 6px 6px 0;margin-bottom:20px">
                    <strong>Message du client :</strong><br><br>
                    ' . nl2br(htmlspecialchars($data['message'])) . '
                </div>' : '') . '

                <div style="margin-top:24px;text-align:center">
                    <a href="' . BASE_URL . '/admin/quotes.php" style="background:#1a6b3a;color:#fff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:600">
                        Répondre dans l\'admin
                    </a>
                    &nbsp;
                    <a href="mailto:' . $clientEmail . '" style="background:#c9a227;color:#fff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:600">
                        Répondre par email
                    </a>
                </div>
            </div>
        </div>';

        sendEmail(SITE_EMAIL, $adminSubject, $adminBody);

        // ---- Email de confirmation au CLIENT ----
        $clientSubject = "Votre demande de devis {$quoteNumber} — HA Stock & Destock";
        $clientBody = '
        <div style="font-family:Inter,sans-serif;max-width:600px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden">
            <div style="background:#1a6b3a;padding:20px 30px">
                <h1 style="color:#fff;margin:0;font-size:1.3rem">✅ Demande de devis reçue</h1>
            </div>
            <div style="padding:30px">
                <p>Bonjour <strong>' . htmlspecialchars($clientName) . '</strong>,</p>
                <p>Nous avons bien reçu votre demande de devis <strong>' . $quoteNumber . '</strong> concernant :</p>

                <div style="background:#f8fafc;border-radius:8px;padding:16px;margin:16px 0">
                    <p style="margin:0"><strong>Produit :</strong> ' . htmlspecialchars($data['product_name'] ?? '-') . '</p>
                    <p style="margin:8px 0 0"><strong>Quantité souhaitée :</strong> ' . htmlspecialchars($data['quantity'] ?? '-') . '</p>
                </div>

                <div style="background:#f0fdf4;border-left:4px solid #1a6b3a;padding:16px;border-radius:0 6px 6px 0;margin:20px 0">
                    Notre équipe commerciale vous répondra avec une offre personnalisée <strong>sous 24 heures</strong>.
                </div>

                <p>Pour toute question urgente, contactez-nous directement :</p>
                <p><strong>' . SITE_EMAIL . '</strong> — <strong>' . SITE_PHONE . '</strong></p>

                <p style="margin-top:24px;color:#64748b;font-size:0.85rem">Merci de votre confiance,<br><strong>L\'équipe HA Stock & Destock</strong></p>
            </div>
        </div>';

        sendEmail($clientEmail, $clientSubject, $clientBody);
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
