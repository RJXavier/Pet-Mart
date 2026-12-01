<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

if (current_admin()) {
    redirect('admin/dashboard.php');
}

$needsSetup = (int) db_value('SELECT COUNT(*) FROM admins') === 0;
$setupAllowed = $needsSetup && is_local_request();

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'setup') {
        if (!$setupAllowed) {
            abort(403, 'First-time admin setup is only available from the server itself.');
        }
        $username = input('username');
        $name = input('name');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $error = null;
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
            $error = 'Username must be 3-60 letters, numbers, dots, dashes or underscores.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $error = 'Please enter your name.';
        } elseif ($problem = password_problem($password, $confirm)) {
            $error = $problem;
        }
        if ($error) {
            flash('error', $error);
            remember_input();
            redirect('admin/index.php');
        }

        $id = db_insert('admins', [
            'username'      => $username,
            'name'          => $name,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at'    => now(),
        ]);
        login_admin(['id' => $id]);
        flash('success', 'Admin account created. Welcome to PetSmart Admin!');
        redirect('admin/dashboard.php');
    }

    if ($action === 'login') {
        $username = input('username');
        $password = (string) ($_POST['password'] ?? '');

        if (too_many_attempts('admin', $username)) {
            flash('error', 'Too many failed attempts. Please wait ' . LOGIN_LOCK_MINUTES . ' minutes.');
            redirect('admin/index.php');
        }

        $admin = $username !== '' ? db_one('SELECT * FROM admins WHERE username = ?', [$username]) : null;
        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            record_failed_attempt('admin', $username);
            flash('error', 'Username or password is incorrect.');
            remember_input();
            redirect('admin/index.php');
        }

        clear_attempts('admin', $username);
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            db_update('admins', (int) $admin['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        login_admin($admin);
        redirect('admin/dashboard.php');
    }

    redirect('admin/index.php');
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>PETSMART | Admin Login</title>
    <link rel="icon" href="<?= e(url('admin/assets/images/logo.png')) ?>">
    <link href="<?= e(url('admin/assets/css/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('admin/assets/css/icons.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('admin/assets/css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('admin/assets/css/petsmart-admin.css')) ?>" rel="stylesheet">
</head>
<body class="sticky-header">
<section class="bg-login">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-sm-12">
                <div class="wrapper-page">
                    <div class="account-pages">
                        <div class="account-box">
                            <div class="card m-b-30">
                                <div class="card-body">
                                    <div class="card-title text-center">
                                        <img src="<?= e(url('admin/assets/images/logo.png')) ?>" alt="PetSmart">
                                        <h5 class="mt-3"><b><?= $needsSetup ? 'Set up PetSmart Admin' : 'Welcome to PetSmart!' ?></b></h5>
                                    </div>

                                    <?php foreach ($flashes as $f): ?>
                                        <div class="alert alert-<?= $f['type'] === 'error' ? 'danger' : ($f['type'] === 'success' ? 'success' : 'info') ?> mt-3"><?= $f['message'] ?></div>
                                    <?php endforeach; ?>

                                    <?php if ($needsSetup && !$setupAllowed): ?>
                                        <p class="mt-4 text-center">No admin account exists yet. For security, create the first one from the server:</p>
                                        <pre class="bg-light p-2 rounded"><code>php database/create-admin.php admin "Your Name"</code></pre>
                                        <p class="setup-note text-center">or open this page from the server itself (localhost).</p>
                                    <?php elseif ($needsSetup): ?>
                                        <p class="setup-note text-center mt-3">No admin exists yet. Create the first administrator account.</p>
                                        <form class="form mt-4" method="post" action="<?= e(url('admin/index.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="setup">
                                            <div class="form-group">
                                                <input class="form-control" name="name" placeholder="Your name" value="<?= e(old('name')) ?>" required aria-label="Your name">
                                            </div>
                                            <div class="form-group">
                                                <input class="form-control" name="username" placeholder="Username" value="<?= e(old('username')) ?>" required pattern="[A-Za-z0-9_.\-]{3,60}" aria-label="Username" autocomplete="username">
                                            </div>
                                            <div class="form-group">
                                                <input class="form-control" type="password" name="password" placeholder="Password (8+ chars, letters & numbers)" required minlength="8" aria-label="Password" autocomplete="new-password">
                                            </div>
                                            <div class="form-group">
                                                <input class="form-control" type="password" name="password_confirmation" placeholder="Confirm password" required minlength="8" aria-label="Confirm password" autocomplete="new-password">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-block">Create admin account</button>
                                        </form>
                                    <?php else: ?>
                                        <form class="form mt-5" method="post" action="<?= e(url('admin/index.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="login">
                                            <div class="form-group">
                                                <input class="form-control form-control-line" name="username" type="text" placeholder="Username" value="<?= e(old('username')) ?>" required aria-label="Username" autocomplete="username">
                                            </div>
                                            <div class="form-group">
                                                <input class="form-control form-control-line" name="password" type="password" placeholder="Password" required aria-label="Password" autocomplete="current-password">
                                            </div>
                                            <div class="form-group mt-4">
                                                <button type="submit" class="btn btn-primary btn-block">Login</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                    <p class="text-center mt-3 mb-0"><a href="<?= e(url('user/index.php')) ?>">&larr; Back to store</a></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
</body>
</html>
