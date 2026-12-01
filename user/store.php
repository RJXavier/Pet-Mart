<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

// ---- Review submission ----------------------------------------------------
if (is_post()) {
    verify_csrf();
    $user = current_user();
    if (!$user) {
        flash('info', 'Please sign in to leave a review.');
        redirect('user/login.php', ['next' => 'user/store.php#review']);
    }

    $rating = (int) ($_POST['rating'] ?? 0);
    $body = input('body');
    $recent = (int) db_value(
        'SELECT COUNT(*) FROM reviews WHERE user_id = ? AND created_at > ?',
        [$user['id'], date('Y-m-d H:i:s', time() - 86400)]
    );

    if ($rating < 1 || $rating > 5) {
        flash('error', 'Please choose a star rating.');
    } elseif (mb_strlen($body) < 10 || mb_strlen($body) > 1000) {
        flash('error', 'Your review should be between 10 and 1000 characters.');
    } elseif ($recent > 0) {
        flash('info', 'Thanks! You can post one review per day.');
    } else {
        db_insert('reviews', [
            'user_id'     => $user['id'],
            'author_name' => $user['name'],
            'rating'      => $rating,
            'body'        => $body,
            'is_approved' => 0,
            'created_at'  => now(),
        ]);
        flash('success', 'Thank you for your review! It will appear here once our team has approved it.');
        redirect('user/store.php#review');
    }
    remember_input();
    redirect('user/store.php#review');
}

$categories = db_all(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
     FROM categories c ORDER BY c.sort_order, c.name'
);
$pets = db_all("SELECT * FROM pets WHERE status = 'available' ORDER BY created_at DESC, id DESC LIMIT 3");
$featured = db_all(
    'SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 ORDER BY p.is_featured DESC, p.created_at DESC, p.id DESC LIMIT 8'
);
$reviews = db_all('SELECT * FROM reviews WHERE is_approved = 1 ORDER BY created_at DESC LIMIT 6');
$avgRating = (float) db_value('SELECT AVG(rating) FROM reviews WHERE is_approved = 1');

$pageTitle = 'Store';
$activeNav = 'store';
require __DIR__ . '/partials/header.php';
?>
<!-- Banner -->
<section class="home" id="home">
    <div class="content">
        <h3>Welcome to the PetSmart Store!</h3>
        <p>You're free to adopt any pets or browse the multitudes of products we have on display.</p>
        <form method="get" action="<?= e(url('user/products.php')) ?>" role="search">
            <label class="sr-only" for="store-q">Search products</label>
            <input id="store-q" type="search" name="q" placeholder="Search food, toys, beds…">
            <button class="btn" type="submit" aria-label="Search"><i class="fas fa-search" aria-hidden="true"></i></button>
        </form>
    </div>
</section>

<!-- Pets -->
<?php if ($pets): ?>
<section class="block" id="features">
    <div class="container">
        <h1 class="heading">Pets</h1>
        <p class="subheading">Ready to meet their new family.</p>
        <div class="box-container">
            <?php foreach ($pets as $pet) { require __DIR__ . '/partials/pet-card.php'; } ?>
        </div>
        <div class="section-actions"><a class="btn btn-outline" href="<?= e(url('user/pets.php')) ?>">All pets</a></div>
    </div>
</section>
<?php endif; ?>

<!-- Categories -->
<section class="block" id="categories">
    <div class="container">
        <h1 class="heading">Products</h1>
        <p class="subheading">Shop by category.</p>
        <div class="box-container category-grid">
            <?php foreach ($categories as $c): ?>
                <article class="box">
                    <a class="thumb" href="<?= e(url('user/products.php', ['category' => $c['slug']])) ?>">
                        <img src="<?= e(image_url($c['image'])) ?>" alt="" loading="lazy">
                    </a>
                    <h3><?= e($c['name']) ?></h3>
                    <p><?= e($c['tagline'] ?: $c['product_count'] . ' products') ?></p>
                    <div class="actions">
                        <a href="<?= e(url('user/products.php', ['category' => $c['slug']])) ?>" class="btn btn-small">Shop now</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured -->
<?php if ($featured): ?>
<section class="block" id="products">
    <div class="container">
        <h1 class="heading">Popular right now</h1>
        <p class="subheading">Free delivery on orders over <?= e(money(config('app.free_delivery_over'))) ?>.</p>
        <div class="box-container">
            <?php foreach ($featured as $product) { require __DIR__ . '/partials/product-card.php'; } ?>
        </div>
        <div class="section-actions"><a class="btn btn-outline" href="<?= e(url('user/products.php')) ?>">Browse all products</a></div>
    </div>
</section>
<?php endif; ?>

<!-- Reviews -->
<section class="block" id="review">
    <div class="container">
        <h1 class="heading">Reviews</h1>
        <?php if ($reviews): ?>
            <p class="subheading"><?= stars(round($avgRating * 2) / 2) ?> <?= number_format($avgRating, 1) ?> average from our members</p>
            <div class="review-grid">
                <?php foreach ($reviews as $r): ?>
                    <article class="review-card">
                        <?php if ($r['avatar'] && is_file(ROOT_PATH . '/' . $r['avatar'])): ?>
                            <img class="avatar" src="<?= e(url($r['avatar'])) ?>" alt="">
                        <?php else: ?>
                            <span class="avatar" aria-hidden="true"><?= e(initials($r['author_name'])) ?></span>
                        <?php endif; ?>
                        <p><?= e($r['body']) ?></p>
                        <h3><?= e($r['author_name']) ?></h3>
                        <?= stars((float) $r['rating']) ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="subheading">No reviews yet - be the first!</p>
        <?php endif; ?>

        <div class="card" style="max-width:40rem;margin:2.5rem auto 0">
            <h2>Share your experience</h2>
            <?php if (current_user()): ?>
                <form method="post" action="<?= e(url('user/store.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="field">
                        <span class="sr-only" id="rating-label">Rating</span>
                        <div class="rating-input" role="radiogroup" aria-labelledby="rating-label">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= old('rating') === (string) $i ? 'checked' : '' ?> required>
                                <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"><i class="fas fa-star" aria-hidden="true"></i><span class="sr-only"><?= $i ?> stars</span></label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="field" style="margin-top:.75rem">
                        <label for="body">Your review</label>
                        <textarea id="body" name="body" minlength="10" maxlength="1000" required><?= e(old('body')) ?></textarea>
                    </div>
                    <p style="margin-top:1rem"><button class="btn" type="submit">Submit review</button></p>
                </form>
            <?php else: ?>
                <p class="muted"><a class="btn-link" href="<?= e(url('user/login.php', ['next' => 'user/store.php#review'])) ?>">Sign in</a> to leave a review.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
