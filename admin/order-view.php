<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

const ORDER_FLOW = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

$id = is_post() ? (int) ($_POST['id'] ?? 0) : query_int('id');
$order = db_one(
    'SELECT o.*, u.name AS user_name, u.email AS user_email FROM orders o
     LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?',
    [$id]
);
if (!$order) {
    abort(404, 'Order not found.');
}

if (is_post()) {
    verify_csrf();
    $new = input('status');

    if (!in_array($new, ORDER_FLOW, true) || $new === $order['status']) {
        flash('error', 'Choose a different status.');
    } elseif ($order['status'] === 'cancelled') {
        flash('error', 'Cancelled orders cannot be re-opened. Ask the customer to place a new order.');
    } else {
        db_transaction(function () use ($order, $new) {
            // Guard on the previous status so a concurrent change can't double-restock.
            $changed = db_exec(
                "UPDATE orders SET status = ?, updated_at = ? WHERE id = ? AND status = ? AND status <> 'cancelled'",
                [$new, now(), $order['id'], $order['status']]
            );
            if ($changed === 1 && $new === 'cancelled') {
                foreach (db_all('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL', [$order['id']]) as $item) {
                    db_exec('UPDATE products SET stock = stock + ? WHERE id = ?', [$item['quantity'], $item['product_id']]);
                }
            }
        });
        if ($order['user_email']) {
            send_mail(
                $order['user_email'],
                "Order {$order['order_number']} is now {$new}",
                "Hi {$order['ship_name']},\n\nYour PetSmart order {$order['order_number']} is now: " . strtoupper($new) . ".\n\n"
                . 'Track it any time: ' . absolute_url('user/order.php', ['id' => $order['id']]) . "\n\n- The PetSmart team"
            );
        }
        flash('success', "Order {$order['order_number']} marked as {$new}" . ($new === 'cancelled' ? ' and items returned to stock.' : '.'));
    }
    redirect('admin/order-view.php', ['id' => $order['id']]);
}

$items = db_all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);

$pageTitle = 'Order ' . $order['order_number'];
$activeNav = 'orders';
$pageActions = '<a class="btn btn-light" href="' . e(url('admin/orders.php')) . '">&larr; All orders</a>';
require __DIR__ . '/inc/header.php';
?>
<div class="row">
    <div class="col-lg-8">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Items</h5>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Product</th><th>Unit price</th><th>Qty</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <?php if ($item['product_id']): ?>
                                            <a href="<?= e(url('admin/product-edit.php', ['id' => $item['product_id']])) ?>"><?= e($item['product_name']) ?></a>
                                        <?php else: ?>
                                            <?= e($item['product_name']) ?> <small class="text-muted">(deleted)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(money($item['unit_price'])) ?></td>
                                    <td><?= (int) $item['quantity'] ?></td>
                                    <td class="text-right"><?= e(money($item['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-right">Subtotal</td><td class="text-right"><?= e(money($order['subtotal'])) ?></td></tr>
                            <tr><td colspan="3" class="text-right">Delivery</td><td class="text-right"><?= e(money($order['delivery_fee'])) ?></td></tr>
                            <tr><th colspan="3" class="text-right">Total (cash on delivery)</th><th class="text-right"><?= e(money($order['total'])) ?></th></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Status: <?= status_pill($order['status']) ?></h5>
                <?php if ($order['status'] !== 'cancelled'): ?>
                    <form method="post" data-confirm="Update this order's status? The customer will be notified.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                        <div class="form-group">
                            <label for="status">Change status</label>
                            <select class="form-control" id="status" name="status">
                                <?php foreach (ORDER_FLOW as $s): ?>
                                    <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Cancelling returns the items to stock.</small>
                        </div>
                        <button class="btn btn-primary btn-block" type="submit">Update status</button>
                    </form>
                <?php else: ?>
                    <p class="text-muted mb-0">This order was cancelled and its items were returned to stock.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Customer</h5>
                <p class="mb-1"><strong><?= e($order['ship_name']) ?></strong></p>
                <p class="mb-1"><?= e($order['ship_phone']) ?></p>
                <p class="mb-1"><?= e($order['ship_address']) ?>, <?= e($order['ship_city']) ?></p>
                <?php if ($order['user_email']): ?>
                    <p class="mb-1"><a href="mailto:<?= e($order['user_email']) ?>"><?= e($order['user_email']) ?></a></p>
                <?php else: ?>
                    <p class="mb-1 text-muted">Customer account deleted</p>
                <?php endif; ?>
                <?php if ($order['notes']): ?>
                    <hr><p class="mb-0"><strong>Notes:</strong> <span class="message-body"><?= e($order['notes']) ?></span></p>
                <?php endif; ?>
                <hr>
                <small class="text-muted">Placed <?= e(format_date($order['created_at'], 'M j, Y g:i A')) ?> · Updated <?= e(format_date($order['updated_at'], 'M j, Y g:i A')) ?></small>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
