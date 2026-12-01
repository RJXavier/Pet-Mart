<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = current_user();

if (is_post()) {
    verify_csrf();

    // Honeypot: real visitors never fill this hidden field.
    if (input('website') !== '') {
        redirect('user/contact.php');
    }

    $name = input('name');
    $email = strtolower(input('email'));
    $subject = input('subject');
    $message = input('message');

    $error = null;
    if (too_many_attempts('contact', $email)) {
        $error = 'You have sent several messages recently. Please wait a little before sending another.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $error = 'Please enter your name.';
    } elseif (!valid_email($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (mb_strlen($subject) < 3 || mb_strlen($subject) > 150) {
        $error = 'Please enter a subject (3-150 characters).';
    } elseif (mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
        $error = 'Your message should be between 10 and 3000 characters.';
    }

    if ($error) {
        flash('error', $error);
        remember_input();
        redirect('user/contact.php');
    }

    db_insert('contact_messages', [
        'name'       => $name,
        'email'      => $email,
        'subject'    => $subject,
        'message'    => $message,
        'created_at' => now(),
    ]);
    record_failed_attempt('contact', $email); // used purely as a rate limit
    flash('success', "Thanks, {$name}! We've received your message and will reply within one business day.");
    redirect('user/contact.php');
}

$pageTitle = 'Contact';
$activeNav = 'contact';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <h1>Contact us</h1>
        <p>Questions about adoption, an order, or anything else? We'd love to hear from you.</p>
    </div>

    <div class="layout-2col">
        <form class="card" method="post" action="<?= e(url('user/contact.php')) ?>">
            <h2>Send a message</h2>
            <?= csrf_field() ?>
            <div class="sr-only" aria-hidden="true">
                <label for="website">Leave this empty</label>
                <input id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" autocomplete="name" value="<?= e(old('name', $user['name'] ?? '')) ?>" required maxlength="120">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" value="<?= e(old('email', $user['email'] ?? '')) ?>" required>
                </div>
                <div class="field full">
                    <label for="subject">Subject</label>
                    <input id="subject" name="subject" value="<?= e(old('subject')) ?>" required maxlength="150">
                </div>
                <div class="field full">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" required minlength="10" maxlength="3000"><?= e(old('message')) ?></textarea>
                </div>
            </div>
            <p style="margin-top:1.25rem"><button class="btn" type="submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send message</button></p>
        </form>

        <aside class="card">
            <h2>Good to know</h2>
            <p class="muted" style="margin-bottom:1rem"><i class="fas fa-clock" aria-hidden="true"></i> We reply to every message within one business day.</p>
            <p class="muted" style="margin-bottom:1rem"><i class="fas fa-paw" aria-hidden="true"></i> Asking about a pet? Mention its name so we can help faster.</p>
            <p class="muted"><i class="fas fa-truck" aria-hidden="true"></i> Free delivery on orders over <?= e(money(config('app.free_delivery_over'))) ?></p>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
