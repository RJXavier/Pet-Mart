<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $productId = (int) ($_POST['product_id'] ?? 0);

    switch ($action) {
        case 'add':
            $product = db_one('SELECT id, name, stock FROM products WHERE id = ? AND is_active = 1', [$productId]);
            if (!$product) {
                flash('error', 'That product is no longer available.');
                redirect_back('user/store.php');
            }
            $qty = max(1, (int) ($_POST['quantity'] ?? 1));
            $already = cart_raw()[$productId] ?? 0;
            $allowed = min((int) $product['stock'], CART_MAX_QTY) - $already;
            if ($allowed <= 0) {
                flash('warning', "You already have the maximum available quantity of \"{$product['name']}\" in your cart.");
                redirect_back('user/cart.php');
            }
            cart_add($productId, min($qty, $allowed));
            flash_html('success', e("Added \"{$product['name']}\" to your cart.") . ' <a href="' . e(url('user/cart.php')) . '">View cart</a>');
            redirect_back('user/cart.php');
            // no break - redirect exits

        case 'update':
            $quantities = $_POST['quantities'] ?? [];
            if (is_array($quantities)) {
                foreach ($quantities as $id => $qty) {
                    if (isset(cart_raw()[(int) $id])) {
                        cart_set((int) $id, (int) $qty);
                    }
                }
            }
            flash('success', 'Cart updated.');
            break;

        case 'remove':
            cart_set($productId, 0);
            flash('success', 'Item removed from your cart.');
            break;

        case 'clear':
            cart_clear();
            flash('success', 'Your cart is now empty.');
            break;
    }
    redirect('user/cart.php');
}

[$lines, $notices] = cart_lines();
$totals = cart_totals($lines);
$freeOver = (float) config('app.free_delivery_over', 0);

$pageTitle = 'Your Cart';
$activeNav = 'cart';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <h1>Your cart</h1>
    </div>

    <?php foreach ($notices as $notice): ?>
        <div class="alert alert-warning" style="margin-bottom:1rem"><?= e($notice) ?></div>
    <?php endforeach; ?>

    <?php if (!$lines): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-basket" aria-hidden="true"></i>
            <h3>Your cart is empty</h3>
            <p>Treat your buddy to something nice.</p>
            <p style="margin-top:1rem"><a class="btn" href="<?= e(url('user/products.php')) ?>">Start shopping</a></p>
        </div>
    <?php else: ?>
        <div class="layout-2col">
            <div class="card">
                <form method="post" action="<?= e(url('user/cart.php')) ?>" id="cart-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th><th><span class="sr-only">Remove</span></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lines as $line): $p = $line['product']; ?>
                                    <tr>
                                        <td>
                                            <div class="line-item">
                                                <img src="<?= e(image_url($p['image'])) ?>" alt="">
                                                <a href="<?= e(url('user/product.php', ['id' => $p['id']])) ?>"><?= e($p['name']) ?></a>
                                            </div>
                                        </td>
                                        <td><?= e(money($p['price'])) ?></td>
                                        <td>
                                            <div class="qty">
                                                <button type="button" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                                                <input type="number" name="quantities[<?= (int) $p['id'] ?>]" value="<?= $line['quantity'] ?>" min="0" max="<?= min((int) $p['stock'], CART_MAX_QTY) ?>" aria-label="Quantity for <?= e($p['name']) ?>">
                                                <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                                            </div>
                                        </td>
                                        <td><strong><?= e(money($line['line_total'])) ?></strong></td>
                                        <td>
                                            <button class="btn-link" type="submit" form="remove-<?= (int) $p['id'] ?>" aria-label="Remove <?= e($p['name']) ?>"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="buy-row" style="justify-content:space-between">
                        <a class="btn-link" href="<?= e(url('user/products.php')) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Continue shopping</a>
                        <button class="btn btn-small btn-outline" type="submit"><i class="fas fa-sync" aria-hidden="true"></i> Update cart</button>
                    </div>
                </form>
                <?php foreach ($lines as $line): ?>
                    <form id="remove-<?= (int) $line['product']['id'] ?>" method="post" action="<?= e(url('user/cart.php')) ?>" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int) $line['product']['id'] ?>">
                    </form>
                <?php endforeach; ?>
            </div>

            <aside class="card summary">
                <h2>Order summary</h2>
                <dl>
                    <dt>Subtotal</dt><dd><?= e(money($totals['subtotal'])) ?></dd>
                    <dt>Delivery</dt><dd><?= $totals['delivery'] > 0 ? e(money($totals['delivery'])) : 'Free' ?></dd>
                    <dt class="total">Total</dt><dd class="total"><?= e(money($totals['total'])) ?></dd>
                </dl>
                <?php if ($totals['delivery'] > 0 && $freeOver > 0): ?>
                    <p class="muted" style="margin-bottom:1rem">Add <?= e(money($freeOver - $totals['subtotal'])) ?> more for free delivery.</p>
                <?php endif; ?>
                <a class="btn btn-block" href="<?= e(url('user/checkout.php')) ?>">Proceed to checkout</a>
                <form method="post" action="<?= e(url('user/cart.php')) ?>" style="text-align:center;margin-top:1rem" data-confirm="Remove all items from your cart?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="clear">
                    <button class="btn-link" type="submit">Empty cart</button>
                </form>
            </aside>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
