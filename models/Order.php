<?php
// ============================================================
// HA Stock & Destock - Modèle Commande
// ============================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

class Order
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Récupère toutes les commandes
     */
    public function getAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT * FROM orders WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (order_number LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)';
            $s = '%' . $filters['search'] . '%';
            $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
        }

        $sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Compte les commandes
     */
    public function count(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM orders WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND status = ?';
            $params[] = $filters['status'];
        }

        return (int) $this->db->fetchColumn($sql, $params);
    }

    /**
     * Récupère une commande par ID
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM orders WHERE id = ? LIMIT 1', [$id]);
    }

    /**
     * Récupère une commande par numéro
     */
    public function getByNumber(string $number): ?array
    {
        return $this->db->fetchOne('SELECT * FROM orders WHERE order_number = ? LIMIT 1', [$number]);
    }

    /**
     * Récupère les articles d'une commande
     */
    public function getItems(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT oi.*, p.slug as product_slug, p.main_image 
             FROM order_items oi 
             LEFT JOIN products p ON p.id = oi.product_id 
             WHERE oi.order_id = ?',
            [$orderId]
        );
    }

    /**
     * Crée une commande (avec transaction)
     */
    public function create(array $orderData, array $cartItems): array
    {
        try {
            $this->db->beginTransaction();

            // Générer un numéro unique
            do {
                $orderNumber = generateOrderNumber();
                $exists = $this->getByNumber($orderNumber);
            } while ($exists);

            // Insérer la commande
            $this->db->query(
                'INSERT INTO orders (order_number, customer_id, first_name, last_name, email, phone, 
                 company, country, city, address, postal_code, notes, subtotal, shipping_cost, total, 
                 payment_method, payment_status, status) 
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $orderNumber,
                    $orderData['customer_id'] ?? null,
                    $orderData['first_name'],
                    $orderData['last_name'],
                    $orderData['email'],
                    $orderData['phone'] ?? null,
                    $orderData['company'] ?? null,
                    $orderData['country'],
                    $orderData['city'],
                    $orderData['address'],
                    $orderData['postal_code'] ?? null,
                    $orderData['notes'] ?? null,
                    $orderData['subtotal'],
                    $orderData['shipping_cost'],
                    $orderData['total'],
                    $orderData['payment_method'] ?? 'pending',
                    'pending',
                    'new',
                ]
            );

            $orderId = (int) $this->db->lastInsertId();

            // Insérer les articles et décrémenter le stock
            foreach ($cartItems as $item) {
                $this->db->query(
                    'INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price) 
                     VALUES (?,?,?,?,?,?,?)',
                    [
                        $orderId,
                        $item['product_id'],
                        $item['name'],
                        $item['sku'] ?? null,
                        $item['quantity'],
                        $item['price'],
                        $item['total_price'],
                    ]
                );

                // Décrémentation du stock
                $this->db->query(
                    'UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?',
                    [$item['quantity'], $item['product_id']]
                );
            }

            // Enregistrer ou mettre à jour le client
            $customer = $this->db->fetchOne(
                'SELECT id FROM customers WHERE email = ? LIMIT 1',
                [$orderData['email']]
            );

            if ($customer) {
                $this->db->query(
                    'UPDATE customers SET total_orders = total_orders + 1, total_spent = total_spent + ? WHERE id = ?',
                    [$orderData['total'], $customer['id']]
                );
                // Mettre à jour customer_id dans la commande
                $this->db->query(
                    'UPDATE orders SET customer_id = ? WHERE id = ?',
                    [$customer['id'], $orderId]
                );
            } else {
                // Créer le client
                $this->db->query(
                    'INSERT INTO customers (first_name, last_name, email, phone, company, country, city, address, postal_code, total_orders, total_spent) 
                     VALUES (?,?,?,?,?,?,?,?,?,1,?)',
                    [
                        $orderData['first_name'],
                        $orderData['last_name'],
                        $orderData['email'],
                        $orderData['phone'] ?? null,
                        $orderData['company'] ?? null,
                        $orderData['country'],
                        $orderData['city'],
                        $orderData['address'],
                        $orderData['postal_code'] ?? null,
                        $orderData['total'],
                    ]
                );
                $customerId = (int) $this->db->lastInsertId();
                $this->db->query(
                    'UPDATE orders SET customer_id = ? WHERE id = ?',
                    [$customerId, $orderId]
                );
            }

            $this->db->commit();

            // ---- Emails de notification ----
            $this->sendOrderEmails($orderId, $orderNumber, $orderData, $cartItems);

            return [
                'success'      => true,
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Order creation error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la création de la commande.'];
        }
    }

    /**
     * Met à jour le statut d'une commande
     */
    public function updateStatus(int $id, string $status): bool
    {
        $validStatuses = ['new','confirmed','processing','shipped','delivered','cancelled'];
        if (!in_array($status, $validStatuses)) return false;

        $stmt = $this->db->query(
            'UPDATE orders SET status = ? WHERE id = ?',
            [$status, $id]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Met à jour le statut de paiement
     */
    public function updatePaymentStatus(int $id, string $status): bool
    {
        $stmt = $this->db->query(
            'UPDATE orders SET payment_status = ? WHERE id = ?',
            [$status, $id]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Envoie les emails de notification pour une nouvelle commande
     */
    private function sendOrderEmails(int $orderId, string $orderNumber, array $data, array $items): void
    {
        $clientName  = $data['first_name'] . ' ' . $data['last_name'];
        $clientEmail = $data['email'];
        $total       = formatPrice((float)$data['total']);
        $date        = date('d/m/Y à H:i');

        // Tableau des articles
        $itemsHtml = '';
        foreach ($items as $item) {
            $itemsHtml .= '
            <tr>
                <td style="padding:8px 12px;border-bottom:1px solid #e2e8f0">' . htmlspecialchars($item['name']) . '</td>
                <td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;text-align:center">' . (int)$item['quantity'] . '</td>
                <td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;text-align:right">' . formatPrice((float)$item['total_price']) . '</td>
            </tr>';
        }

        // ---- Email à l'ADMIN ----
        $adminSubject = "[HA Stock] Nouvelle commande {$orderNumber} — {$clientName}";
        $adminBody = '
        <div style="font-family:Inter,sans-serif;max-width:600px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden">
            <div style="background:#1a6b3a;padding:20px 30px">
                <h1 style="color:#fff;margin:0;font-size:1.3rem">🛒 Nouvelle commande reçue</h1>
            </div>
            <div style="padding:30px">
                <table style="width:100%;margin-bottom:20px">
                    <tr><td style="color:#64748b;padding:4px 0">N° Commande</td><td style="font-weight:700">' . $orderNumber . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Date</td><td>' . $date . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Client</td><td>' . htmlspecialchars($clientName) . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Email</td><td><a href="mailto:' . $clientEmail . '">' . $clientEmail . '</a></td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Téléphone</td><td>' . htmlspecialchars($data['phone'] ?? 'Non renseigné') . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Entreprise</td><td>' . htmlspecialchars($data['company'] ?? '-') . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Pays / Ville</td><td>' . htmlspecialchars(($data['country'] ?? '') . ' / ' . ($data['city'] ?? '')) . '</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0">Adresse</td><td>' . htmlspecialchars($data['address'] ?? '') . '</td></tr>
                </table>

                <h3 style="color:#1a6b3a;margin:20px 0 10px">Articles commandés</h3>
                <table style="width:100%;border-collapse:collapse;font-size:0.9rem">
                    <thead>
                        <tr style="background:#f8fafc">
                            <th style="padding:8px 12px;text-align:left;border-bottom:2px solid #e2e8f0">Produit</th>
                            <th style="padding:8px 12px;text-align:center;border-bottom:2px solid #e2e8f0">Qté</th>
                            <th style="padding:8px 12px;text-align:right;border-bottom:2px solid #e2e8f0">Total</th>
                        </tr>
                    </thead>
                    <tbody>' . $itemsHtml . '</tbody>
                    <tfoot>
                        <tr style="background:#f0fdf4">
                            <td colspan="2" style="padding:10px 12px;font-weight:700">TOTAL</td>
                            <td style="padding:10px 12px;font-weight:700;text-align:right;color:#1a6b3a">' . $total . '</td>
                        </tr>
                    </tfoot>
                </table>

                ' . (!empty($data['notes']) ? '<p style="margin-top:16px;padding:12px;background:#fef3c7;border-radius:6px"><strong>Note client :</strong> ' . htmlspecialchars($data['notes']) . '</p>' : '') . '

                <div style="margin-top:24px;text-align:center">
                    <a href="' . BASE_URL . '/admin/orders.php" style="background:#1a6b3a;color:#fff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:600">
                        Voir dans l\'admin
                    </a>
                </div>
            </div>
        </div>';

        sendEmail(SITE_EMAIL, $adminSubject, $adminBody);

        // ---- Email de confirmation au CLIENT ----
        $clientSubject = "Confirmation de votre commande {$orderNumber} — HA Stock & Destock";
        $clientBody = '
        <div style="font-family:Inter,sans-serif;max-width:600px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden">
            <div style="background:#1a6b3a;padding:20px 30px">
                <h1 style="color:#fff;margin:0;font-size:1.3rem">✅ Commande confirmée</h1>
            </div>
            <div style="padding:30px">
                <p>Bonjour <strong>' . htmlspecialchars($clientName) . '</strong>,</p>
                <p>Nous avons bien reçu votre commande <strong>' . $orderNumber . '</strong>. Notre équipe la traitera dans les meilleurs délais.</p>

                <table style="width:100%;border-collapse:collapse;font-size:0.9rem;margin:20px 0">
                    <thead>
                        <tr style="background:#f8fafc">
                            <th style="padding:8px 12px;text-align:left;border-bottom:2px solid #e2e8f0">Produit</th>
                            <th style="padding:8px 12px;text-align:center;border-bottom:2px solid #e2e8f0">Qté</th>
                            <th style="padding:8px 12px;text-align:right;border-bottom:2px solid #e2e8f0">Total</th>
                        </tr>
                    </thead>
                    <tbody>' . $itemsHtml . '</tbody>
                    <tfoot>
                        <tr style="background:#f0fdf4">
                            <td colspan="2" style="padding:10px 12px;font-weight:700">TOTAL</td>
                            <td style="padding:10px 12px;font-weight:700;text-align:right;color:#1a6b3a">' . $total . '</td>
                        </tr>
                    </tfoot>
                </table>

                <div style="background:#f0fdf4;border-left:4px solid #1a6b3a;padding:16px;border-radius:0 6px 6px 0;margin:20px 0">
                    <strong>Prochaine étape :</strong><br>
                    Vous recevrez les informations de paiement par email sous peu. La commande sera traitée après réception du règlement.
                </div>

                <p>Des questions ? Répondez directement à cet email ou contactez-nous :</p>
                <p><strong>' . SITE_EMAIL . '</strong> — <strong>' . SITE_PHONE . '</strong></p>

                <p style="margin-top:24px;color:#64748b;font-size:0.85rem">Merci de votre confiance,<br><strong>L\'équipe HA Stock & Destock</strong></p>
            </div>
        </div>';

        sendEmail($clientEmail, $clientSubject, $clientBody);
    }

    /**
     * Statistiques pour le dashboard
     */
    public function getStats(): array
    {
        $stats = [];

        $stats['total_orders'] = (int) $this->db->fetchColumn('SELECT COUNT(*) FROM orders');
        $stats['total_revenue'] = (float) $this->db->fetchColumn(
            'SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status = "paid"'
        );
        $stats['pending_orders'] = (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM orders WHERE status = "new"'
        );
        $stats['processing_orders'] = (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM orders WHERE status IN ("confirmed","processing")'
        );
        $stats['completed_orders'] = (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM orders WHERE status = "delivered"'
        );

        // Revenus des 7 derniers jours
        $stats['revenue_7days'] = $this->db->fetchAll(
            'SELECT DATE(created_at) as date, SUM(total) as revenue 
             FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
             GROUP BY DATE(created_at) ORDER BY date ASC'
        );

        return $stats;
    }

    /**
     * Dernières commandes
     */
    public function getRecent(int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM orders ORDER BY created_at DESC LIMIT ?',
            [$limit]
        );
    }
}
