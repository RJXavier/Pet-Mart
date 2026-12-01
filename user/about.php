<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle = 'About Us';
$activeNav = 'about';
require __DIR__ . '/partials/header.php';
?>
<div class="showcase-area reverse">
    <div class="container">
        <div class="left">
            <img src="<?= e(url('user/images/about.png')) ?>" alt="The PetSmart team with their pets" class="pet">
        </div>
        <div class="right">
            <div class="big-title">
                <h1>About Us</h1>
            </div>
            <p class="text">
                PetSmart was built by 3 people who dreamed to create a safe, secure and wholesome place for people and their pets.
                Their shared vision allowed them to carry out their aspirations through this website.
            </p>
            <p class="text">
                Today we match rescued pets with loving families, and stock premium food, treats, toys and furnishings
                so every member of the family is cared for.
            </p>
            <div class="cta">
                <a class="btn" href="<?= e(url('user/pets.php')) ?>">Adopt a pet</a>
                <a class="btn btn-outline" href="<?= e(url('user/contact.php')) ?>">Get in touch</a>
            </div>
        </div>
    </div>
</div>

<section class="block">
    <div class="container">
        <h2 class="heading">Developed by</h2>
        <p class="subheading">Thanks for visiting.</p>
        <div class="review-grid">
            <?php foreach ([
                ['Raj Xavier', 'xavier.rozario.cse@ulab.edu.bd'],
                ['Asif Mahmud', 'asif.mahmud.cse@ulab.edu.bd'],
                ['Abrar Abedin Wohra', 'mohammad.abrar.cse@ulab.edu.bd'],
            ] as [$name, $email]): ?>
                <article class="review-card">
                    <span class="avatar" aria-hidden="true"><?= e(initials($name)) ?></span>
                    <h3><?= e($name) ?></h3>
                    <p><a class="btn-link" href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
