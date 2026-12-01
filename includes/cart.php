<?php
/**
 * Session-based shopping cart: [product_id => quantity].
 */

const CART_MAX_QTY = 20;

function cart_raw(): array
{
    $cart = $_SESSION['cart'] ?? [];
    return is_array($cart) ? $cart : [];
}

function cart_count(): int
{
    return array_sum(cart_raw());
}

function cart_set(int $productId, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
        return;
    }
    $_SESSION['cart'][$productId] = min($qty, CART_MAX_QTY);
}

function cart_add(int $productId, int $qty = 1): void
{
    $current = cart_raw()[$productId] ?? 0;
    cart_set($productId, $current + max(1, $qty));
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * Load cart lines with current product data. Removes products that no longer
 * exist / are inactive and clamps quantities to available stock.
 * Returns [lines, notices].
 */
function cart_lines(): array
{
    $cart = cart_raw();
    if (!$cart) {
        return [[], []];
    }
    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $products = db_all("SELECT * FROM products WHERE id IN ($placeholders) AND is_active = 1", $ids);
    $byId = [];
    foreach ($products as $p) {
        $byId[(int) $p['id']] = $p;
    }

    $lines = [];
    $notices = [];
    foreach ($cart as $id => $qty) {
        $id = (int) $id;
        $product = $byId[$id] ?? null;
        if (!$product) {
            unset($_SESSION['cart'][$id]);
            $notices[] = 'An item in your cart is no longer available and was removed.';
            continue;
        }
        $stock = (int) $product['stock'];
        if ($stock <= 0) {
            unset($_SESSION['cart'][$id]);
            $notices[] = "\"{$product['name']}\" is out of stock and was removed from your cart.";
            continue;
        }
        if ($qty > $stock) {
            $qty = $stock;
            $_SESSION['cart'][$id] = $qty;
            $notices[] = "Only {$stock} of \"{$product['name']}\" left - quantity adjusted.";
        }
        $lines[] = [
            'product'    => $product,
            'quantity'   => (int) $qty,
            'line_total' => round((float) $product['price'] * $qty, 2),
        ];
    }
    return [$lines, $notices];
}

/** Returns ['subtotal' => .., 'delivery' => .., 'total' => ..]. */
function cart_totals(array $lines): array
{
    $subtotal = 0.0;
    foreach ($lines as $line) {
        $subtotal += $line['line_total'];
    }
    $delivery = 0.0;
    if ($subtotal > 0 && $subtotal < (float) config('app.free_delivery_over', 0)) {
        $delivery = (float) config('app.delivery_fee', 0);
    }
    return [
        'subtotal' => round($subtotal, 2),
        'delivery' => round($delivery, 2),
        'total'    => round($subtotal + $delivery, 2),
    ];
}
