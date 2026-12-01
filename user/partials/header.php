<?php
/**
 * Storefront header. Set $pageTitle and $activeNav before including.
 * Optional: $metaDescription.
 */
$pageTitle = $pageTitle ?? 'Home';
$activeNav = $activeNav ?? '';
$metaDescription = $metaDescription ?? 'PetSmart - pet adoption, premium pet food, treats, toys and accessories.';
$navUser = current_user();
$navCart = cart_count();

$nav = [
    'home'    => ['Home', 'user/index.php'],
    'pets'    => ['Adopt', 'user/pets.php'],
    'store'   => ['Store', 'user/store.php'],
    'about'   => ['About Us', 'user/about.php'],
    'contact' => ['Contact', 'user/contact.php'],
];
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($metaDescription) ?>">
    <title>PETSMART | <?= e($pageTitle) ?></title>
    <script>
        // Apply the saved theme before first paint to avoid a flash.
        (function () {
            try {
                var t = localStorage.getItem("ps-theme");
                if (t === "dark" || t === "light") {
                    document.documentElement.className = t;
                }
            } catch (e) {}
        })();
    </script>
    <link rel="icon" href="<?= e(url('user/images/logo.png')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?= e(url('user/css/site.css')) ?>">
</head>
<body>
<a class="sr-only" href="#main">Skip to content</a>
<div class="big-wrapper">
    <header>
        <div class="container">
            <a class="logo" href="<?= e(url('user/index.php')) ?>" aria-label="PetSmart home">
                <img src="<?= e(url('user/img/logo.png')) ?>" alt="">
                <h3>PetSmart</h3>
            </a>

            <nav class="links" id="site-nav" aria-label="Main">
                <ul>
                    <?php foreach ($nav as $key => [$label, $href]): ?>
                        <li><a href="<?= e(url($href)) ?>" class="<?= $activeNav === $key ? 'active' : '' ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                    <li>
                        <a href="<?= e(url('user/cart.php')) ?>" class="cart-link <?= $activeNav === 'cart' ? 'active' : '' ?>" aria-label="Cart, <?= $navCart ?> item<?= $navCart === 1 ? '' : 's' ?>">
                            <i class="fas fa-shopping-cart" aria-hidden="true"></i><span class="nav-label-mobile">Cart</span>
                            <?php if ($navCart > 0): ?><span class="cart-count"><?= $navCart ?></span><?php endif; ?>
                        </a>
                    </li>
                    <?php if ($navUser): ?>
                        <li><a href="<?= e(url('user/account.php')) ?>" class="<?= $activeNav === 'account' ? 'active' : '' ?>"><i class="fas fa-user-circle" aria-hidden="true"></i> <?= e(explode(' ', $navUser['name'])[0]) ?></a></li>
                        <li>
                            <form action="<?= e(url('user/logout.php')) ?>" method="post" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn">Sign Out</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a href="<?= e(url('user/login.php')) ?>" class="btn">Sign In</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="overlay"></div>

            <button class="hamburger-menu" type="button" aria-label="Menu" aria-controls="site-nav" aria-expanded="false">
                <span class="bar"></span>
            </button>
        </div>
    </header>

    <main class="page" id="main">
        <?php $flashes = get_flashes(); if ($flashes): ?>
            <div class="container">
                <div class="flash-stack" role="status">
                    <?php foreach ($flashes as $f): ?>
                        <div class="alert alert-<?= e($f['type']) ?>">
                            <span><?= $f['message'] /* messages are built server-side and pre-escaped */ ?></span>
                            <button type="button" class="close" aria-label="Dismiss">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
