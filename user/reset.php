<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$token = (string) ($_POST['token'] ?? ($_GET['token'] ?? ''));

/** Find a valid (unused, unexpired) reset record for a raw token. */
function find_reset(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    return db_one(
        'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
        [hash('sha256', $token), now()]
    );
}

$reset = find_reset($token);

if (is_post()) {
    verify_csrf();
    if (!$reset) {
        flash('error', 'This reset link is invalid or has expired. Please request a new one.');
        redirect('user/forgot.php');
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');
    if ($problem = password_problem($password, $confirm)) {
        flash('error', $problem);
        redirect('user/reset.php', ['token' => $token]);
    }

    db_transaction(function () use ($reset, $password) {
        db_update('users', (int) $reset['user_id'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'updated_at'    => now(),
        ]);
        db_exec('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [now(), $reset['user_id']]);
    });

    flash('success', 'Your password has been changed. You can now sign in.');
    redirect('user/login.php');
}

$authTitle = 'Choose a New Password';
$authPanelTitle = 'Almost there!';
$authPanelText = 'Choose a strong password you have not used before.';
$authForm = function (array $flashes) use ($reset, $token): void { ?>
    <form action="<?= e(url('user/reset.php')) ?>" class="sign-in-form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="logo">
            <img src="<?= e(url('user/img/logo.png')) ?>" alt="PetSmart" height="100" width="200">
        </div>
        <h2 class="title">New password</h2>
        <?php foreach ($flashes as $f): ?>
            <div class="form-alert <?= e($f['type']) ?>"><?= $f['message'] ?></div>
        <?php endforeach; ?>
        <?php if (!$reset): ?>
            <div class="form-alert error">This reset link is invalid or has expired.</div>
            <a class="btn" href="<?= e(url('user/forgot.php')) ?>" style="display:inline-flex;align-items:center;justify-content:center">New link</a>
        <?php else: ?>
            <div class="input-field">
                <i class="fas fa-lock" aria-hidden="true"></i>
                <input type="password" placeholder="New password" name="password" aria-label="New password" autocomplete="new-password" minlength="8" required>
            </div>
            <div class="input-field">
                <i class="fas fa-lock" aria-hidden="true"></i>
                <input type="password" placeholder="Confirm password" name="password_confirmation" aria-label="Confirm password" autocomplete="new-password" minlength="8" required>
            </div>
            <input type="submit" value="Save" class="btn solid">
        <?php endif; ?>
    </form>
<?php };

require __DIR__ . '/partials/auth-single.php';
