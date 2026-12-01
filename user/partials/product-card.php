<?php
/** Product card. Expects $product (row, optionally with category_name). */
$p = $product;
$discount = ($p['compare_price'] && (float) $p['compare_price'] > (float) $p['price'])
    ? (int) round(100 - ((float) $p['price'] / (float) $p['compare_price']) * 100)
    : 0;
$inStock = (int) $p['stock'] > 0;
?>
<article class="box">
    <?php if (!$inStock): ?>
        <span class="ribbon muted">Sold out</span>
    <?php elseif ($discount > 0): ?>
        <span class="ribbon">-<?= $discount ?>%</span>
    <?php endif; ?>
    <a class="thumb" href="<?= e(url('user/product.php', ['id' => $p['id']])) ?>">
        <img src="<?= e(image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
    </a>
    <?php if (!empty($p['category_name'])): ?>
        <span class="meta"><?= e($p['category_name']) ?></span>
    <?php endif; ?>
    <h3><a href="<?= e(url('user/product.php', ['id' => $p['id']])) ?>"><?= e($p['name']) ?></a></h3>
    <div class="price">
        <strong><?= e(money($p['price'])) ?></strong>
        <?php if ($discount > 0): ?><del><?= e(money($p['compare_price'])) ?></del><?php endif; ?>
    </div>
    <div class="actions">
        <?php if ($inStock): ?>
            <form action="<?= e(url('user/cart.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                <button type="submit" class="btn btn-small"><i class="fas fa-cart-plus" aria-hidden="true"></i> Add to cart</button>
            </form>
        <?php else: ?>
            <a class="btn btn-small btn-outline" href="<?= e(url('user/product.php', ['id' => $p['id']])) ?>">View</a>
        <?php endif; ?>
    </div>
</article>
