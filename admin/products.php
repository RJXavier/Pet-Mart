<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $product = db_one('SELECT * FROM products WHERE id = ?', [$id]);
    if ($product) {
        switch (input('action')) {
            case 'toggle':
                db_update('products', $id, ['is_active' => $product['is_active'] ? 0 : 1, 'updated_at' => now()]);
                flash('success', "\"{$product['name']}\" is now " . ($product['is_active'] ? 'hidden from' : 'visible in') . ' the store.');
                break;
            case 'delete':
                db_exec('DELETE FROM products WHERE id = ?', [$id]);
                delete_upload($product['image']);
                flash('success', "\"{$product['name']}\" was deleted.");
                break;
        }
    }
    redirect_back('admin/products.php');
}

$search = query('q');
$categoryId = query_int('category');
$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'p.name LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($categoryId) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 20;
$total = (int) db_value("SELECT COUNT(*) FROM products p {$whereSql}", $params);
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$products = db_all(
    "SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     {$whereSql} ORDER BY p.created_at DESC, p.id DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);
$categories = db_all('SELECT * FROM categories ORDER BY sort_order, name');

$pageTitle = 'Products';
$activeNav = 'products';
$pageActions = '<a class="btn btn-primary" href="' . e(url('admin/product-edit.php')) . '"><i class="mdi mdi-plus"></i> Add product</a>';
require __DIR__ . '/inc/header.php';
?>
<div class="card m-b-30">
    <div class="card-body">
        <form class="form-inline filters mb-3" method="get">
            <input class="form-control mr-2 mb-2" type="search" name="q" value="<?= e($search) ?>" placeholder="Search products" aria-label="Search products">
            <select class="form-control mr-2 mb-2" name="category" aria-label="Category">
                <option value="">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary mb-2" type="submit">Filter</button>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><img class="thumb-sm" src="<?= e(image_url($p['image'])) ?>" alt=""></td>
                            <td>
                                <a href="<?= e(url('admin/product-edit.php', ['id' => $p['id']])) ?>"><?= e($p['name']) ?></a>
                                <?php if ($p['is_featured']): ?><span class="badge badge-warning ml-1">Featured</span><?php endif; ?>
                            </td>
                            <td><?= e($p['category_name'] ?? '—') ?></td>
                            <td><?= e(money($p['price'])) ?><?php if ($p['compare_price']): ?><br><small class="text-muted"><del><?= e(money($p['compare_price'])) ?></del></small><?php endif; ?></td>
                            <td><span class="badge <?= (int) $p['stock'] === 0 ? 'badge-danger' : ((int) $p['stock'] <= 5 ? 'badge-warning' : 'badge-light') ?>"><?= (int) $p['stock'] ?></span></td>
                            <td><?= $p['is_active'] ? status_pill('available') : '<span class="status-pill">Hidden</span>' ?></td>
                            <td class="text-right actions-cell">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/product-edit.php', ['id' => $p['id']])) ?>" title="Edit"><i class="mdi mdi-pencil"></i></a>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit" title="<?= $p['is_active'] ? 'Hide' : 'Show' ?>"><i class="mdi <?= $p['is_active'] ? 'mdi-eye-off' : 'mdi-eye' ?>"></i></button>
                                </form>
                                <form method="post" data-confirm="Delete &quot;<?= e($p['name']) ?>&quot;? Past orders keep their copy of the name and price.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete"><i class="mdi mdi-delete"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$products): ?><tr><td colspan="7" class="text-muted text-center py-4">No products found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= admin_pagination('admin/products.php', $page, $pages, ['q' => $search, 'category' => $categoryId ?: '']) ?>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
