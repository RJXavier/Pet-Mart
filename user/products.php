<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$categorySlug = query('category');
$search = query('q');
$sort = query('sort', 'featured');

$category = $categorySlug !== '' ? db_one('SELECT * FROM categories WHERE slug = ?', [$categorySlug]) : null;

$where = ['p.is_active = 1'];
$params = [];
if ($category) {
    $where[] = 'p.category_id = ?';
    $params[] = $category['id'];
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$sorts = [
    'featured'   => ['Featured', 'p.is_featured DESC, p.created_at DESC, p.id DESC'],
    'newest'     => ['Newest', 'p.created_at DESC, p.id DESC'],
    'price_asc'  => ['Price: low to high', 'p.price ASC'],
    'price_desc' => ['Price: high to low', 'p.price DESC'],
    'name'       => ['Name', 'p.name ASC'],
];
if (!isset($sorts[$sort])) {
    $sort = 'featured';
}
$orderSql = $sorts[$sort][1];

$perPage = 12;
$total = (int) db_value("SELECT COUNT(*) FROM products p {$whereSql}", $params);
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$products = db_all(
    "SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     {$whereSql} ORDER BY {$orderSql} LIMIT {$perPage} OFFSET {$offset}",
    $params
);
$categories = db_all('SELECT * FROM categories ORDER BY sort_order, name');

$pageTitle = $category ? $category['name'] : 'Products';
$activeNav = 'store';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <div class="breadcrumbs"><a href="<?= e(url('user/store.php')) ?>">Store</a> / <?= e($category['name'] ?? 'All products') ?></div>
        <h1><?= e($category['name'] ?? 'All products') ?></h1>
        <p><?= $search !== '' ? 'Results for “' . e($search) . '” &middot; ' : '' ?><?= $total ?> item<?= $total === 1 ? '' : 's' ?></p>
    </div>

    <div class="toolbar">
        <div class="chips">
            <a class="chip <?= !$category ? 'active' : '' ?>" href="<?= e(url('user/products.php', ['q' => $search, 'sort' => $sort])) ?>">All</a>
            <?php foreach ($categories as $c): ?>
                <a class="chip <?= $category && $category['id'] == $c['id'] ? 'active' : '' ?>" href="<?= e(url('user/products.php', ['category' => $c['slug'], 'q' => $search, 'sort' => $sort])) ?>"><?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <form class="search-form" method="get" action="<?= e(url('user/products.php')) ?>">
            <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category['slug']) ?>"><?php endif; ?>
            <label class="sr-only" for="prod-q">Search products</label>
            <input id="prod-q" type="search" name="q" value="<?= e($search) ?>" placeholder="Search products">
            <label class="sr-only" for="prod-sort">Sort by</label>
            <select id="prod-sort" name="sort">
                <?php foreach ($sorts as $key => [$label]): ?>
                    <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-small" type="submit"><i class="fas fa-search" aria-hidden="true"></i> Go</button>
        </form>
    </div>

    <?php if ($products): ?>
        <div class="box-container">
            <?php foreach ($products as $product) { require __DIR__ . '/partials/product-card.php'; } ?>
        </div>
        <?= pagination_links('user/products.php', $page, $pages, ['category' => $category['slug'] ?? '', 'q' => $search, 'sort' => $sort]) ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-box-open" aria-hidden="true"></i>
            <h3>No products found</h3>
            <p>Try a different search term or category.</p>
            <p style="margin-top:1rem"><a class="btn btn-outline" href="<?= e(url('user/products.php')) ?>">See all products</a></p>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
