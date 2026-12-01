<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$pets = db_all("SELECT * FROM pets WHERE status = 'available' ORDER BY created_at DESC, id DESC LIMIT 3");
$featured = db_all(
    'SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_featured = 1
     ORDER BY p.created_at DESC, p.id DESC LIMIT 4'
);
$stats = [
    'pets'     => (int) db_value("SELECT COUNT(*) FROM pets WHERE status = 'available'"),
    'adopted'  => (int) db_value("SELECT COUNT(*) FROM pets WHERE status = 'adopted'"),
    'products' => (int) db_value('SELECT COUNT(*) FROM products WHERE is_active = 1'),
];

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/partials/header.php';
?>
<div class="showcase-area">
    <div class="container">
        <div class="left">
            <div class="big-title">
                <h1>Welcome to PetSmart.</h1>
                <h1>Start an adoption now!</h1>
            </div>
            <p class="text">
                We have the most curated adoption service in Asia. We also provide premium pet food and services for all our members.
            </p>
            <div class="cta">
                <a href="<?= e(url('user/pets.php')) ?>" class="btn">See our best buddies</a>
                <a href="<?= e(url('user/store.php')) ?>" class="btn btn-outline">Visit the store</a>
            </div>
            <div class="stats-row">
                <div><strong><?= $stats['pets'] ?></strong><span>Pets looking for a home</span></div>
                <div><strong><?= $stats['adopted'] ?></strong><span>Happy adoptions</span></div>
                <div><strong><?= $stats['products'] ?></strong><span>Products in store</span></div>
            </div>
        </div>
        <div class="right">
            <img src="<?= e(url('user/images/petImage.png')) ?>" alt="A happy dog and cat" class="pet">
        </div>
    </div>
</div>

<?php if ($pets): ?>
<section class="block">
    <div class="container">
        <h2 class="heading">Meet our buddies</h2>
        <p class="subheading">Every pet is health-checked and ready for a loving home.</p>
        <div class="box-container">
            <?php foreach ($pets as $pet) { require __DIR__ . '/partials/pet-card.php'; } ?>
        </div>
        <div class="section-actions"><a class="btn btn-outline" href="<?= e(url('user/pets.php')) ?>">See all pets</a></div>
    </div>
</section>
<?php endif; ?>

<?php if ($featured): ?>
<section class="block">
    <div class="container">
        <h2 class="heading">Featured products</h2>
        <p class="subheading">Hand-picked favourites at member prices.</p>
        <div class="box-container">
            <?php foreach ($featured as $product) { require __DIR__ . '/partials/product-card.php'; } ?>
        </div>
        <div class="section-actions"><a class="btn btn-outline" href="<?= e(url('user/products.php')) ?>">Shop all products</a></div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
