<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$next = safe_next($_GET['next'] ?? ($_POST['next'] ?? ''), 'user/index.php');

if (current_user()) {
    redirect($next);
}

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'login') {
        $email = strtolower(input('email'));
        $password = (string) ($_POST['password'] ?? '');

        if (too_many_attempts('user', $email)) {
            flash('error', 'Too many sign-in attempts. Please wait ' . LOGIN_LOCK_MINUTES . ' minutes and try again.');
            remember_input();
            redirect('user/login.php', ['next' => $next]);
        }

        $user = $email !== '' ? db_one('SELECT * FROM users WHERE email = ?', [$email]) : null;
        if (!$user || !password_verify($password, $user['password_hash'])) {
            record_failed_attempt('user', $email);
            flash('error', 'Invalid email or password.');
            remember_input();
            redirect('user/login.php', ['next' => $next]);
        }

        clear_attempts('user', $email);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            db_update('users', (int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        login_user($user);
        flash('success', 'Welcome back, ' . explode(' ', $user['name'])[0] . '!');
        redirect($next);
    }

    if ($action === 'register') {
        $name = input('name');
        $email = strtolower(input('email'));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $error = null;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $error = 'Please enter your full name (2-120 characters).';
        } elseif (!valid_email($email)) {
            $error = 'Please enter a valid email address.';
        } elseif ($problem = password_problem($password, $confirm)) {
            $error = $problem;
        } elseif (db_value('SELECT id FROM users WHERE email = ?', [$email])) {
            $error = 'An account with this email already exists. Try signing in instead.';
        }

        if ($error) {
            flash('error', $error);
            remember_input();
            redirect('user/login.php', ['mode' => 'register', 'next' => $next]);
        }

        $id = db_insert('users', [
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
        login_user(['id' => $id]);
        flash('success', 'Registration successful. Welcome to the PetSmart family!');
        redirect($next);
    }

    redirect('user/login.php');
}

$registerMode = query('mode') === 'register';
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PETSMART | Sign In or Sign Up</title>
    <link rel="icon" href="<?= e(url('user/images/logo.png')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?= e(url('user/css/style_signup_signin.css')) ?>">
</head>
<body>
<div class="container<?= $registerMode ? ' sign-up-mode' : '' ?>">
    <a class="back-link" href="<?= e(url('user/index.php')) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to PetSmart</a>

    <div class="forms-container">
        <div class="signin-signup">
            <form action="<?= e(url('user/login.php')) ?>" class="sign-in-form" method="post"<?= $registerMode ? ' inert' : '' ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="logo">
                    <img src="<?= e(url('user/img/logo.png')) ?>" alt="PetSmart" height="100" width="200">
                </div>
                <h2 class="title">Sign in</h2>
                <?php if (!$registerMode) foreach ($flashes as $f): ?>
                    <div class="form-alert <?= e($f['type']) ?>"><?= $f['message'] ?></div>
                <?php endforeach; ?>
                <div class="input-field">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <input type="email" placeholder="Email" name="email" aria-label="Email" autocomplete="email" value="<?= $registerMode ? '' : e(old('email')) ?>" required>
                </div>
                <div class="input-field">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    <input type="password" placeholder="Password" name="password" aria-label="Password" autocomplete="current-password" required>
                </div>
                <div class="action-links">
                    <ul>
                        <li>Don't remember? <a href="<?= e(url('user/forgot.php')) ?>">Reset your password</a></li>
                    </ul>
                </div>
                <input type="submit" value="Login" class="btn solid">
            </form>

            <form action="<?= e(url('user/login.php')) ?>" class="sign-up-form" method="post"<?= $registerMode ? '' : ' inert' ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="logo">
                    <img src="<?= e(url('user/img/logo.png')) ?>" alt="PetSmart" height="100" width="200">
                </div>
                <h2 class="title">Sign up</h2>
                <?php if ($registerMode) foreach ($flashes as $f): ?>
                    <div class="form-alert <?= e($f['type']) ?>"><?= $f['message'] ?></div>
                <?php endforeach; ?>
                <div class="input-field">
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <input type="text" placeholder="Full Name" name="name" aria-label="Full name" autocomplete="name" value="<?= $registerMode ? e(old('name')) : '' ?>" maxlength="120" required>
                </div>
                <div class="input-field">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <input type="email" placeholder="Email" name="email" aria-label="Email" autocomplete="email" value="<?= $registerMode ? e(old('email')) : '' ?>" required>
                </div>
                <div class="input-field">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    <input type="password" placeholder="Password (8+ chars, letters & numbers)" name="password" aria-label="Password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="input-field">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    <input type="password" placeholder="Confirm Password" name="password_confirmation" aria-label="Confirm password" autocomplete="new-password" minlength="8" required>
                </div>
                <input type="submit" class="btn" value="Sign up">
            </form>
        </div>
    </div>

    <div class="panels-container">
        <div class="panel left-panel">
            <div class="content">
                <h3>New to pet adoption?</h3>
                <p>PetSmart offers the best in pet services and products.</p>
                <button class="btn transparent" id="sign-up-btn" type="button">Register</button>
            </div>
            <img src="<?= e(url('user/img/alt.png')) ?>" class="image" alt="">
        </div>
        <div class="panel right-panel">
            <div class="content">
                <h3>Already a member?</h3>
                <p>Continue to reap the benefits that come with being a member of our family.</p>
                <button class="btn transparent" id="sign-in-btn" type="button">Login</button>
            </div>
            <img src="<?= e(url('user/img/main.png')) ?>" class="image" alt="">
        </div>
    </div>
</div>
<script src="<?= e(url('user/js/app.js')) ?>"></script>
</body>
</html>
