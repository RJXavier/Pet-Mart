<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$product = db_one(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1',
    [query_int('id')]
);
if (!$product) {
    abort(404, 'That product is no longer available.');
}

$stock = (int) $product['stock'];
$inCart = cart_raw()[(int) $product['id']] ?? 0;
$discount = ($product['compare_price'] && (float) $product['compare_price'] > (float) $product['price'])
    ? (int) round(100 - ((float) $product['price'] / (float) $product['compare_price']) * 100)
    : 0;

$related = $product['category_id']
    ? db_all(
        'SELECT p.*, c.name AS category_name FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1
         ORDER BY p.is_featured DESC, p.created_at DESC LIMIT 4',
        [$product['category_id'], $product['id']]
    )
    : [];

$pageTitle = $product['name'];
$activeNav = 'store';
$metaDescription = str_limit($product['description'], 150);
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <div class="breadcrumbs">
            <a href="<?= e(url('user/store.php')) ?>">Store</a> /
            <?php if ($product['category_slug']): ?>
                <a href="<?= e(url('user/products.php', ['category' => $product['category_slug']])) ?>"><?= e($product['category_name']) ?></a> /
            <?php endif; ?>
            <?= e($product['name']) ?>
        </div>
    </div>

    <div class="detail">
        <div class="detail-media">
            <img src="<?= e(image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
        </div>
        <div class="detail-info">
            <?php if ($product['category_name']): ?><span class="badge"><?= e($product['category_name']) ?></span><?php endif; ?>
            <h1><?= e($product['name']) ?></h1>
            <div class="price">
                <strong><?= e(money($product['price'])) ?></strong>
                <?php if ($discount): ?><del><?= e(money($product['compare_price'])) ?></del> <span class="badge badge-cancelled">Save <?= $discount ?>%</span><?php endif; ?>
            </div>

            <?php if ($stock <= 0): ?>
                <p class="stock-note out"><i class="fas fa-times-circle" aria-hidden="true"></i> Out of stock</p>
            <?php elseif ($stock <= 5): ?>
                <p class="stock-note low"><i class="fas fa-exclamation-circle" aria-hidden="true"></i> Only <?= $stock ?> left</p>
            <?php else: ?>
                <p class="stock-note"><i class="fas fa-check-circle" aria-hidden="true"></i> In stock</p>
            <?php endif; ?>

            <p class="description"><?= e($product['description']) ?></p>

            <?php if ($stock > 0): ?>
                <form method="post" action="<?= e(url('user/cart.php')) ?>" class="buy-row">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <div class="qty">
                        <button type="button" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                        <input type="number" name="quantity" value="1" min="1" max="<?= min($stock, CART_MAX_QTY) ?>" aria-label="Quantity">
                        <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                    </div>
                    <button class="btn" type="submit"><i class="fas fa-cart-plus" aria-hidden="true"></i> Add to cart</button>
                </form>
                <?php if ($inCart): ?>
                    <p class="muted" style="margin-top:.75rem"><?= (int) $inCart ?> already in your <a class="btn-link" href="<?= e(url('user/cart.php')) ?>">cart</a>.</p>
                <?php endif; ?>
            <?php endif; ?>

            <div class="facts" style="margin-top:1.5rem">
                <div><span>Delivery</span><strong>2-4 days</strong></div>
                <div><span>Payment</span><strong>Cash on delivery</strong></div>
                <div><span>Free delivery</span><strong>Over <?= e(money(config('app.free_delivery_over'))) ?></strong></div>
            </div>
        </div>
    </div>

    <?php if ($related): ?>
        <section class="block">
            <h2 class="heading">You might also like</h2>
            <div class="box-container">
                <?php foreach ($related as $product) { require __DIR__ . '/partials/product-card.php'; } ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
