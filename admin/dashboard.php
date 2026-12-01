<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$stats = [
    'revenue'   => (float) db_value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled'"),
    'orders'    => (int) db_value('SELECT COUNT(*) FROM orders'),
    'customers' => (int) db_value('SELECT COUNT(*) FROM users'),
    'pets'      => (int) db_value("SELECT COUNT(*) FROM pets WHERE status = 'available'"),
    'adopted'   => (int) db_value("SELECT COUNT(*) FROM pets WHERE status = 'adopted'"),
    'today'     => (float) db_value(
        "SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled' AND created_at >= ?",
        [date('Y-m-d 00:00:00')]
    ),
];

// Revenue + order count for the last 14 days.
$days = 14;
$start = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
$rows = db_all(
    "SELECT DATE(created_at) AS day, SUM(total) AS revenue, COUNT(*) AS orders
     FROM orders WHERE status <> 'cancelled' AND created_at >= ?
     GROUP BY DATE(created_at)",
    [$start]
);
$byDay = [];
foreach ($rows as $r) {
    $byDay[$r['day']] = $r;
}
$chartLabels = $chartRevenue = $chartOrders = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('M j', strtotime($day));
    $chartRevenue[] = round((float) ($byDay[$day]['revenue'] ?? 0), 2);
    $chartOrders[] = (int) ($byDay[$day]['orders'] ?? 0);
}

$recentOrders = db_all('SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT 6');
$pendingAdoptions = db_all(
    "SELECT a.*, p.name AS pet_name, u.name AS user_name FROM adoption_requests a
     JOIN pets p ON p.id = a.pet_id JOIN users u ON u.id = a.user_id
     WHERE a.status = 'pending' ORDER BY a.created_at ASC LIMIT 5"
);
$lowStock = db_all('SELECT id, name, stock FROM products WHERE is_active = 1 AND stock <= 5 ORDER BY stock ASC, name LIMIT 6');
$topProducts = db_all(
    "SELECT i.product_name, SUM(i.quantity) AS qty, SUM(i.line_total) AS revenue
     FROM order_items i JOIN orders o ON o.id = i.order_id
     WHERE o.status <> 'cancelled'
     GROUP BY i.product_name ORDER BY qty DESC LIMIT 5"
);

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
$extraScripts = ['admin/assets/plugins/chart-js/Chart.bundle.js'];
$inlineScript = 'new Chart(document.getElementById("revenue-chart"), {
    type: "bar",
    data: {
        labels: ' . json_encode($chartLabels) . ',
        datasets: [
            { type: "line", label: "Orders", data: ' . json_encode($chartOrders) . ', yAxisID: "orders", borderColor: "#5d30ff", backgroundColor: "rgba(93,48,255,0.1)", fill: false, lineTension: 0.3 },
            { label: "Revenue (' . e(config('app.currency')) . ')", data: ' . json_encode($chartRevenue) . ', yAxisID: "revenue", backgroundColor: "rgba(227,47,47,0.75)" }
        ]
    },
    options: {
        maintainAspectRatio: false,
        scales: {
            yAxes: [
                { id: "revenue", position: "left", ticks: { beginAtZero: true } },
                { id: "orders", position: "right", gridLines: { display: false }, ticks: { beginAtZero: true, precision: 0, stepSize: 1 } }
            ]
        }
    }
});';
require __DIR__ . '/inc/header.php';

$cards = [
    ['Total revenue', money($stats['revenue']), 'mdi-cash-multiple', '#e32f2f', 'Today: ' . money($stats['today'])],
    ['Orders', number_format($stats['orders']), 'mdi-cart', '#5d30ff', $counts['orders'] . ' pending'],
    ['Customers', number_format($stats['customers']), 'mdi-account-multiple', '#64bcf4', 'Registered accounts'],
    ['Pets available', number_format($stats['pets']), 'mdi-paw', '#1f9d55', $stats['adopted'] . ' adopted so far'],
];
?>
<div class="row">
    <?php foreach ($cards as [$label, $value, $icon, $color, $sub]): ?>
        <div class="col-xl-3 col-md-6">
            <div class="card m-b-30 stat-card">
                <div class="card-body d-flex align-items-center">
                    <span class="icon mr-3" style="background:<?= $color ?>"><i class="mdi <?= $icon ?>"></i></span>
                    <div>
                        <p class="text-muted mb-1"><?= e($label) ?></p>
                        <h2 class="m-0 h4"><?= e($value) ?></h2>
                        <small class="text-muted"><?= e($sub) ?></small>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Last 14 days</h5>
                <div style="height:320px"><canvas id="revenue-chart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Best sellers</h5>
                <?php if (!$topProducts): ?>
                    <p class="text-muted">No sales yet.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($topProducts as $tp): ?>
                            <li class="d-flex justify-content-between border-bottom py-2">
                                <span><?= e($tp['product_name']) ?></span>
                                <span class="text-muted"><?= (int) $tp['qty'] ?> sold</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Low stock</h5>
                <?php if (!$lowStock): ?>
                    <p class="text-muted mb-0">All products are well stocked.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($lowStock as $ls): ?>
                            <li class="d-flex justify-content-between border-bottom py-2">
                                <a href="<?= e(url('admin/product-edit.php', ['id' => $ls['id']])) ?>"><?= e($ls['name']) ?></a>
                                <span class="badge <?= (int) $ls['stock'] === 0 ? 'badge-danger' : 'badge-warning' ?>"><?= (int) $ls['stock'] ?> left</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Recent orders <a class="float-right small" href="<?= e(url('admin/orders.php')) ?>">View all</a></h5>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentOrders as $o): ?>
                                <tr>
                                    <td><a href="<?= e(url('admin/order-view.php', ['id' => $o['id']])) ?>"><?= e($o['order_number']) ?></a></td>
                                    <td><?= e($o['ship_name']) ?></td>
                                    <td><?= e(money($o['total'])) ?></td>
                                    <td><?= status_pill($o['status']) ?></td>
                                    <td><?= e(format_date($o['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$recentOrders): ?><tr><td colspan="5" class="text-muted">No orders yet.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Adoption requests <a class="float-right small" href="<?= e(url('admin/adoptions.php')) ?>">View all</a></h5>
                <?php if (!$pendingAdoptions): ?>
                    <p class="text-muted mb-0">No pending requests.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($pendingAdoptions as $a): ?>
                            <li class="border-bottom py-2">
                                <strong><?= e($a['user_name']) ?></strong> wants to adopt <strong><?= e($a['pet_name']) ?></strong>
                                <br><small class="text-muted"><?= e(format_date($a['created_at'], 'M j, g:i A')) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
