<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login();
$id = is_post() ? (int) ($_POST['order_id'] ?? 0) : query_int('id');
$order = db_one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $user['id']]);
if (!$order) {
    abort(404, "We couldn't find that order.");
}

if (is_post() && input('action') === 'cancel') {
    verify_csrf();
    if ($order['status'] !== 'pending') {
        flash('error', 'This order can no longer be cancelled. Please contact us for help.');
    } else {
        db_transaction(function () use ($order) {
            $changed = db_exec(
                "UPDATE orders SET status = 'cancelled', updated_at = ? WHERE id = ? AND status = 'pending'",
                [now(), $order['id']]
            );
            if ($changed === 1) {
                foreach (db_all('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL', [$order['id']]) as $item) {
                    db_exec('UPDATE products SET stock = stock + ? WHERE id = ?', [$item['quantity'], $item['product_id']]);
                }
            }
        });
        flash('success', "Order {$order['order_number']} has been cancelled.");
    }
    redirect('user/order.php', ['id' => $order['id']]);
}

$items = db_all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);
$steps = ['pending', 'processing', 'shipped', 'delivered'];
$currentStep = array_search($order['status'], $steps, true);

$pageTitle = 'Order ' . $order['order_number'];
$activeNav = 'account';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <div class="breadcrumbs"><a href="<?= e(url('user/account.php', ['tab' => 'orders'])) ?>">My orders</a> / <?= e($order['order_number']) ?></div>
        <h1>Order <?= e($order['order_number']) ?></h1>
        <p>Placed <?= e(format_date($order['created_at'], 'F j, Y \a\t g:i A')) ?> &middot; <?= status_badge($order['status']) ?></p>
    </div>

    <?php if ($currentStep !== false): ?>
        <div class="card" style="margin-bottom:1.5rem">
            <div class="chips" aria-label="Order progress">
                <?php foreach ($steps as $i => $step): ?>
                    <span class="chip <?= $i <= $currentStep ? 'active' : '' ?>"><?= $i < $currentStep ? '<i class="fas fa-check" aria-hidden="true"></i> ' : '' ?><?= ucfirst($step) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="layout-2col">
        <div class="card">
            <h2>Items</h2>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['product_id']): ?>
                                        <a href="<?= e(url('user/product.php', ['id' => $item['product_id']])) ?>"><?= e($item['product_name']) ?></a>
                                    <?php else: ?>
                                        <?= e($item['product_name']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(money($item['unit_price'])) ?></td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td><strong><?= e(money($item['line_total'])) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <aside>
            <div class="card summary">
                <h2>Summary</h2>
                <dl>
                    <dt>Subtotal</dt><dd><?= e(money($order['subtotal'])) ?></dd>
                    <dt>Delivery</dt><dd><?= (float) $order['delivery_fee'] > 0 ? e(money($order['delivery_fee'])) : 'Free' ?></dd>
                    <dt class="total">Total</dt><dd class="total"><?= e(money($order['total'])) ?></dd>
                </dl>
                <p class="muted">Payment: Cash on delivery</p>
            </div>
            <div class="card">
                <h2>Delivery to</h2>
                <p><strong><?= e($order['ship_name']) ?></strong><br>
                    <?= e($order['ship_address']) ?><br>
                    <?= e($order['ship_city']) ?><br>
                    <?= e($order['ship_phone']) ?></p>
                <?php if ($order['notes']): ?><p class="muted" style="margin-top:.75rem"><?= e($order['notes']) ?></p><?php endif; ?>
                <?php if ($order['status'] === 'pending'): ?>
                    <form method="post" action="<?= e(url('user/order.php')) ?>" style="margin-top:1.25rem" data-confirm="Cancel this order?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="action" value="cancel">
                        <button class="btn btn-small btn-outline" type="submit">Cancel order</button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
