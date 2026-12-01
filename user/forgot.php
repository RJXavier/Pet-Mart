<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

if (is_post()) {
    verify_csrf();
    $email = strtolower(input('email'));

    if (too_many_attempts('reset', $email)) {
        flash('error', 'Too many reset requests. Please wait ' . LOGIN_LOCK_MINUTES . ' minutes and try again.');
        redirect('user/forgot.php');
    }
    record_failed_attempt('reset', $email); // counts every request, successful or not

    $user = valid_email($email) ? db_one('SELECT * FROM users WHERE email = ?', [$email]) : null;
    $devLink = null;

    if ($user) {
        $token = bin2hex(random_bytes(32));
        db_exec('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [now(), $user['id']]);
        db_insert('password_resets', [
            'user_id'    => $user['id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            'created_at' => now(),
        ]);
        $link = absolute_url('user/reset.php', ['token' => $token]);
        send_mail(
            $user['email'],
            'Reset your PetSmart password',
            "Hi {$user['name']},\n\nWe received a request to reset your PetSmart password.\n"
            . "Open the link below within 1 hour to choose a new password:\n\n{$link}\n\n"
            . "If you didn't ask for this, you can safely ignore this email.\n\n- The PetSmart team"
        );
        if (config('app.debug') && config('mail.driver') === 'log') {
            $devLink = $link;
        }
    }

    // Same response whether or not the email exists (prevents account enumeration).
    flash('success', 'If an account exists for that email, a password reset link has been sent. It expires in 1 hour.');
    if ($devLink) {
        flash_html('info', 'Developer mode (mail is logged, not sent): <a href="' . e($devLink) . '">open the reset link</a>.');
    }
    redirect('user/forgot.php');
}

$authTitle = 'Forgot Password';
$authPanelTitle = 'Forgot your password?';
$authPanelText = "No worries - we'll email you a secure link to choose a new one.";
$authForm = function (array $flashes): void { ?>
    <form action="<?= e(url('user/forgot.php')) ?>" class="sign-in-form" method="post">
        <?= csrf_field() ?>
        <div class="logo">
            <img src="<?= e(url('user/img/logo.png')) ?>" alt="PetSmart" height="100" width="200">
        </div>
        <h2 class="title">Reset password</h2>
        <p class="form-subtitle">Enter the email you registered with.</p>
        <?php foreach ($flashes as $f): ?>
            <div class="form-alert <?= e($f['type']) ?>"><?= $f['message'] ?></div>
        <?php endforeach; ?>
        <div class="input-field">
            <i class="fas fa-envelope" aria-hidden="true"></i>
            <input type="email" placeholder="Email" name="email" aria-label="Email" autocomplete="email" required>
        </div>
        <input type="submit" value="Send link" class="btn solid">
    </form>
<?php };

require __DIR__ . '/partials/auth-single.php';
