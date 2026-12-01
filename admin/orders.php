<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$status = query('status');
$search = query('q');
$where = [];
$params = [];
if (in_array($status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
    $where[] = 'o.status = ?';
    $params[] = $status;
} else {
    $status = '';
}
if ($search !== '') {
    $where[] = '(o.order_number LIKE ? OR o.ship_name LIKE ? OR o.ship_phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 25;
$total = (int) db_value("SELECT COUNT(*) FROM orders o {$whereSql}", $params);
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$orders = db_all(
    "SELECT o.*, u.email AS user_email,
            (SELECT SUM(quantity) FROM order_items i WHERE i.order_id = o.id) AS item_count
     FROM orders o LEFT JOIN users u ON u.id = o.user_id
     {$whereSql} ORDER BY o.created_at DESC, o.id DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$pageTitle = 'Orders';
$activeNav = 'orders';
require __DIR__ . '/inc/header.php';
?>
<ul class="nav nav-pills mb-3">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $key => $label): ?>
        <li class="nav-item"><a class="nav-link <?= $status === $key ? 'active' : '' ?>" href="<?= e(url('admin/orders.php', ['status' => $key, 'q' => $search])) ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
</ul>
<div class="card m-b-30">
    <div class="card-body">
        <form class="form-inline filters mb-3" method="get">
            <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <input class="form-control mr-2 mb-2" type="search" name="q" value="<?= e($search) ?>" placeholder="Order #, name or phone" aria-label="Search orders">
            <button class="btn btn-secondary mb-2" type="submit">Search</button>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Placed</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/order-view.php', ['id' => $o['id']])) ?>"><strong><?= e($o['order_number']) ?></strong></a></td>
                            <td><?= e($o['ship_name']) ?><br><small class="text-muted"><?= e($o['user_email'] ?? 'deleted account') ?> · <?= e($o['ship_city']) ?></small></td>
                            <td><?= (int) $o['item_count'] ?></td>
                            <td><?= e(money($o['total'])) ?></td>
                            <td><?= status_pill($o['status']) ?></td>
                            <td><?= e(format_date($o['created_at'], 'M j, Y g:i A')) ?></td>
                            <td class="text-right"><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/order-view.php', ['id' => $o['id']])) ?>">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$orders): ?><tr><td colspan="7" class="text-muted text-center py-4">No orders found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= admin_pagination('admin/orders.php', $page, $pages, ['status' => $status, 'q' => $search]) ?>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
