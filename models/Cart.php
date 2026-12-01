<?php
// ============================================================
// HA Stock & Destock - Modèle Panier (Sessions PHP)
// ============================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

class Cart
{
    private const SESSION_KEY = 'ha_stock_cart';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
    }

    /**
     * Récupère tous les éléments du panier
     */
    public function getItems(): array
    {
        return $_SESSION[self::SESSION_KEY] ?? [];
    }

    /**
     * Compte les articles (nombre de lignes)
     */
    public function getCount(): int
    {
        return count($_SESSION[self::SESSION_KEY] ?? []);
    }

    /**
     * Compte le nombre total d'unités
     */
    public function getTotalQuantity(): int
    {
        $total = 0;
        foreach ($_SESSION[self::SESSION_KEY] ?? [] as $item) {
            $total += $item['quantity'];
        }
        return $total;
    }

    /**
     * Ajoute ou met à jour un produit dans le panier
     */
    public function add(int $productId, int $quantity = 1): array
    {
        // Vérifier que le produit existe et est disponible
        $db = Database::getInstance();
        $product = $db->fetchOne(
            'SELECT id, name, slug, sku, price, old_price, stock, min_order_qty, main_image 
             FROM products WHERE id = ? AND is_active = 1 LIMIT 1',
            [$productId]
        );

        if (!$product) {
            return ['success' => false, 'message' => 'Produit introuvable.'];
        }

        if ($product['stock'] <= 0) {
            return ['success' => false, 'message' => 'Ce produit est en rupture de stock.'];
        }

        $minQty = (int) $product['min_order_qty'];
        if ($quantity < $minQty) {
            $quantity = $minQty;
        }

        $cart = &$_SESSION[self::SESSION_KEY];
        $key = 'product_' . $productId;

        if (isset($cart[$key])) {
            $newQty = $cart[$key]['quantity'] + $quantity;
            // Ne pas dépasser le stock disponible
            $newQty = min($newQty, $product['stock']);
            $cart[$key]['quantity'] = $newQty;
            $cart[$key]['total_price'] = round($product['price'] * $newQty, 2);
        } else {
            $quantity = min($quantity, $product['stock']);
            $cart[$key] = [
                'product_id'  => $productId,
                'name'        => $product['name'],
                'slug'        => $product['slug'],
                'sku'         => $product['sku'],
                'price'       => (float) $product['price'],
                'old_price'   => $product['old_price'] ? (float) $product['old_price'] : null,
                'quantity'    => $quantity,
                'total_price' => round((float) $product['price'] * $quantity, 2),
                'min_qty'     => $minQty,
                'stock'       => (int) $product['stock'],
                'image'       => $product['main_image'],
            ];
        }

        return ['success' => true, 'message' => 'Produit ajouté au panier.', 'count' => $this->getTotalQuantity()];
    }

    /**
     * Met à jour la quantité d'un produit
     */
    public function update(int $productId, int $quantity): array
    {
        $key = 'product_' . $productId;
        $cart = &$_SESSION[self::SESSION_KEY];

        if (!isset($cart[$key])) {
            return ['success' => false, 'message' => 'Produit non trouvé dans le panier.'];
        }

        $minQty = $cart[$key]['min_qty'];
        $stock  = $cart[$key]['stock'];

        if ($quantity < $minQty) {
            return ['success' => false, 'message' => 'Quantité minimum : ' . $minQty];
        }

        if ($quantity > $stock) {
            $quantity = $stock;
        }

        $cart[$key]['quantity']    = $quantity;
        $cart[$key]['total_price'] = round($cart[$key]['price'] * $quantity, 2);

        return ['success' => true, 'message' => 'Panier mis à jour.', 'count' => $this->getTotalQuantity()];
    }

    /**
     * Supprime un produit du panier
     */
    public function remove(int $productId): array
    {
        $key = 'product_' . $productId;
        if (isset($_SESSION[self::SESSION_KEY][$key])) {
            unset($_SESSION[self::SESSION_KEY][$key]);
            return ['success' => true, 'message' => 'Produit retiré du panier.'];
        }
        return ['success' => false, 'message' => 'Produit non trouvé dans le panier.'];
    }

    /**
     * Vide le panier
     */
    public function clear(): void
    {
        $_SESSION[self::SESSION_KEY] = [];
    }

    /**
     * Calcule le sous-total
     */
    public function getSubtotal(): float
    {
        $subtotal = 0;
        foreach ($_SESSION[self::SESSION_KEY] ?? [] as $item) {
            $subtotal += $item['total_price'];
        }
        return round($subtotal, 2);
    }

    /**
     * Calcule les frais de livraison
     */
    public function getShippingCost(): float
    {
        $subtotal = $this->getSubtotal();
        if ($subtotal >= FREE_SHIPPING_MINIMUM) {
            return 0.00;
        }
        return (float) DEFAULT_SHIPPING_COST;
    }

    /**
     * Calcule le total général
     */
    public function getTotal(): float
    {
        return round($this->getSubtotal() + $this->getShippingCost(), 2);
    }

    /**
     * Retourne le résumé complet du panier
     */
    public function getSummary(): array
    {
        return [
            'items'         => $this->getItems(),
            'count'         => $this->getCount(),
            'total_qty'     => $this->getTotalQuantity(),
            'subtotal'      => $this->getSubtotal(),
            'shipping_cost' => $this->getShippingCost(),
            'total'         => $this->getTotal(),
            'free_shipping' => $this->getSubtotal() >= FREE_SHIPPING_MINIMUM,
        ];
    }

    /**
     * Vérifie si le panier est vide
     */
    public function isEmpty(): bool
    {
        return empty($_SESSION[self::SESSION_KEY]);
    }
}
