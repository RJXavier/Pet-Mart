<?php
/**
 * Admin layout header + sidebar. Pages must call require_admin() first and set
 * $pageTitle and $activeNav.
 */
$admin = current_admin();
$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? '';

$counts = [
    'orders'    => (int) db_value("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
    'adoptions' => (int) db_value("SELECT COUNT(*) FROM adoption_requests WHERE status = 'pending'"),
    'reviews'   => (int) db_value('SELECT COUNT(*) FROM reviews WHERE is_approved = 0'),
    'messages'  => (int) db_value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0'),
];
$notificationTotal = array_sum($counts);

$adminNav = [
    'dashboard' => ['Dashboard', 'admin/dashboard.php', 'mdi-gauge', null],
    'orders'    => ['Orders', 'admin/orders.php', 'mdi-cart', 'orders'],
    'products'  => ['Products', 'admin/products.php', 'mdi-package-variant', null],
    'categories'=> ['Categories', 'admin/categories.php', 'mdi-tag-multiple', null],
    'pets'      => ['Pets', 'admin/pets.php', 'mdi-paw', null],
    'adoptions' => ['Adoption requests', 'admin/adoptions.php', 'mdi-heart', 'adoptions'],
    'users'     => ['Customers', 'admin/users.php', 'mdi-account-multiple', null],
    'reviews'   => ['Reviews', 'admin/reviews.php', 'mdi-star', 'reviews'],
    'messages'  => ['Messages', 'admin/messages.php', 'mdi-email', 'messages'],
    'settings'  => ['Admin accounts', 'admin/settings.php', 'mdi-settings', null],
];

$adminFlashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>PETSMART | Admin · <?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= e(url('admin/assets/images/logo.png')) ?>">
    <link href="<?= e(url('admin/assets/css/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('admin/assets/css/slidebars.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('admin/assets/css/icons.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('admin/assets/css/menu.css')) ?>" rel="stylesheet">
    <?php foreach ($extraStyles ?? [] as $href): ?>
        <link href="<?= e(url($href)) ?>" rel="stylesheet">
    <?php endforeach; ?>
    <link href="<?= e(url('admin/assets/css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('admin/assets/css/petsmart-admin.css')) ?>" rel="stylesheet">
</head>
<body class="sticky-header">
<section>
    <!-- sidebar left start-->
    <div class="sidebar-left">
        <div class="sidebar-left-info">
            <div class="user-box">
                <div class="d-flex justify-content-center">
                    <span class="admin-avatar"><?= e(initials($admin['name'])) ?></span>
                </div>
                <div class="text-center text-white mt-2">
                    <h6><?= e($admin['name']) ?></h6>
                    <p class="text-muted m-0">Admin</p>
                </div>
            </div>
            <ul class="side-navigation">
                <li><h3 class="navigation-title">Navigation</h3></li>
                <?php foreach ($adminNav as $key => [$label, $href, $icon, $countKey]): ?>
                    <li class="<?= $activeNav === $key ? 'active' : '' ?>">
                        <a href="<?= e(url($href)) ?>">
                            <i class="mdi <?= $icon ?>"></i> <span><?= e($label) ?></span>
                            <?php if ($countKey && $counts[$countKey] > 0): ?>
                                <span class="badge badge-danger nav-count"><?= $counts[$countKey] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li>
                    <a href="<?= e(url('user/index.php')) ?>" target="_blank" rel="noopener"><i class="mdi mdi-store"></i> <span>View store</span></a>
                </li>
            </ul>
        </div>
    </div>
    <!-- sidebar left end-->

    <div class="body-content">
        <div class="header-section">
            <div class="logo">
                <a href="<?= e(url('admin/dashboard.php')) ?>">
                    <span class="logo-img"><img src="<?= e(url('admin/assets/images/logo.png')) ?>" alt="" height="26"></span>
                    <span class="brand-name">PetSmart Admin</span>
                </a>
            </div>
            <a class="toggle-btn" href="javascript:;" aria-label="Toggle sidebar"><i class="ti ti-menu"></i></a>

            <div class="notification-wrap">
                <div class="right-notification">
                    <ul class="notification-menu">
                        <li>
                            <a href="javascript:;" class="notification" data-toggle="dropdown" aria-label="Notifications">
                                <i class="mdi mdi-bell-outline"></i>
                                <?php if ($notificationTotal > 0): ?><span class="badge badge-success"><?= $notificationTotal ?></span><?php endif; ?>
                            </a>
                            <ul class="dropdown-menu mailbox dropdown-menu-right">
                                <li><div class="drop-title">Needs your attention</div></li>
                                <li class="notification-scroll">
                                    <div class="message-center">
                                        <?php
                                        $noteItems = [
                                            ['orders', 'admin/orders.php?status=pending', 'ti-shopping-cart', 'pending order(s)'],
                                            ['adoptions', 'admin/adoptions.php?status=pending', 'ti-heart', 'adoption request(s) to review'],
                                            ['reviews', 'admin/reviews.php?status=pending', 'ti-star', 'review(s) awaiting approval'],
                                            ['messages', 'admin/messages.php?status=unread', 'ti-email', 'unread message(s)'],
                                        ];
                                        foreach ($noteItems as [$key, $href, $icon, $label]): if ($counts[$key] === 0) continue; ?>
                                            <a href="<?= e(url($href)) ?>">
                                                <div class="user-img"><i class="ti <?= $icon ?>"></i></div>
                                                <div class="mail-contnet">
                                                    <h6><?= $counts[$key] ?> <?= e($label) ?></h6>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                        <?php if ($notificationTotal === 0): ?>
                                            <a href="javascript:;"><div class="mail-contnet"><h6>All caught up!</h6></div></a>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="javascript:;" data-toggle="dropdown" aria-label="Account menu">
                                <span class="admin-avatar sm"><?= e(initials($admin['name'])) ?></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right profile-menu">
                                <a class="dropdown-item" href="<?= e(url('admin/settings.php')) ?>"><i class="mdi mdi-settings m-r-5 text-muted"></i> Account settings</a>
                                <form method="post" action="<?= e(url('admin/logout.php')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item"><i class="mdi mdi-logout m-r-5 text-muted"></i> Logout</button>
                                </form>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="container-fluid">
            <div class="page-head d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="mt-2 mb-2"><?= e($pageTitle) ?></h4>
                <?php if (!empty($pageActions)) echo $pageActions; ?>
            </div>
            <?php foreach ($adminFlashes as $f):
                $cls = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning'][$f['type']] ?? 'info'; ?>
                <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert">
                    <?= $f['message'] ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            <?php endforeach; ?>
