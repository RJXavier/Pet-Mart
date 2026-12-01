<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login();
$tabs = ['orders' => 'My orders', 'adoptions' => 'Adoption requests', 'profile' => 'Profile', 'security' => 'Password & security'];
$tab = query('tab', 'orders');
if (!isset($tabs[$tab])) {
    $tab = 'orders';
}

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'profile') {
        $name = input('name');
        $email = strtolower(input('email'));
        $phone = input('phone');
        $address = input('address');
        $city = input('city');

        $error = null;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $error = 'Please enter your full name (2-120 characters).';
        } elseif (!valid_email($email)) {
            $error = 'Please enter a valid email address.';
        } elseif ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $phone)) {
            $error = 'Please enter a valid phone number.';
        } elseif (mb_strlen($address) > 255 || mb_strlen($city) > 80) {
            $error = 'Address or city is too long.';
        } elseif ($email !== $user['email']) {
            if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
                $error = 'Enter your current password to change your email address.';
            } elseif (db_value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $user['id']])) {
                $error = 'That email is already used by another account.';
            }
        }

        if ($error) {
            flash('error', $error);
            remember_input();
        } else {
            db_update('users', (int) $user['id'], [
                'name'       => $name,
                'email'      => $email,
                'phone'      => $phone ?: null,
                'address'    => $address ?: null,
                'city'       => $city ?: null,
                'updated_at' => now(),
            ]);
            flash('success', 'Your profile has been updated.');
        }
        redirect('user/account.php', ['tab' => 'profile']);
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        if (!password_verify($current, $user['password_hash'])) {
            flash('error', 'Your current password is incorrect.');
        } elseif ($problem = password_problem($new, $confirm)) {
            flash('error', $problem);
        } else {
            db_update('users', (int) $user['id'], [
                'password_hash' => password_hash($new, PASSWORD_DEFAULT),
                'updated_at'    => now(),
            ]);
            session_regenerate_id(true);
            flash('success', 'Your password has been changed.');
        }
        redirect('user/account.php', ['tab' => 'security']);
    }

    if ($action === 'cancel_adoption') {
        $changed = db_exec(
            "UPDATE adoption_requests SET status = 'cancelled', updated_at = ? WHERE id = ? AND user_id = ? AND status = 'pending'",
            [now(), (int) ($_POST['request_id'] ?? 0), $user['id']]
        );
        flash($changed ? 'success' : 'error', $changed ? 'Your adoption request was withdrawn.' : 'That request can no longer be withdrawn.');
        redirect('user/account.php', ['tab' => 'adoptions']);
    }

    if ($action === 'delete_account') {
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
            flash('error', 'Password incorrect - your account was not deleted.');
            redirect('user/account.php', ['tab' => 'security']);
        }
        db_exec('DELETE FROM users WHERE id = ?', [$user['id']]);
        logout_user();
        cart_clear();
        flash('success', 'Your account has been deleted. We\'re sorry to see you go.');
        redirect('user/index.php');
    }

    redirect('user/account.php');
}

$orders = db_all(
    'SELECT o.*, (SELECT SUM(quantity) FROM order_items i WHERE i.order_id = o.id) AS item_count
     FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC, o.id DESC',
    [$user['id']]
);
$adoptions = db_all(
    'SELECT a.*, p.name AS pet_name, p.image AS pet_image FROM adoption_requests a
     JOIN pets p ON p.id = a.pet_id WHERE a.user_id = ? ORDER BY a.created_at DESC, a.id DESC',
    [$user['id']]
);

$pageTitle = 'My Account';
$activeNav = 'account';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title account-header">
        <span class="avatar" aria-hidden="true"><?= e(initials($user['name'])) ?></span>
        <div>
            <h1>Hi, <?= e(explode(' ', $user['name'])[0]) ?>!</h1>
            <p>Member since <?= e(format_date($user['created_at'], 'F Y')) ?></p>
        </div>
    </div>

    <nav class="tabs chips" aria-label="Account sections">
        <?php foreach ($tabs as $key => $label): ?>
            <a class="chip <?= $tab === $key ? 'active' : '' ?>" href="<?= e(url('user/account.php', ['tab' => $key])) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'orders'): ?>
        <div class="card">
            <?php if (!$orders): ?>
                <div class="empty-state" style="padding:2rem">
                    <i class="fas fa-receipt" aria-hidden="true"></i>
                    <h3>No orders yet</h3>
                    <p><a class="btn" href="<?= e(url('user/products.php')) ?>" style="margin-top:1rem">Start shopping</a></p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td><strong><?= e($o['order_number']) ?></strong></td>
                                    <td><?= e(format_date($o['created_at'])) ?></td>
                                    <td><?= (int) $o['item_count'] ?></td>
                                    <td><?= e(money($o['total'])) ?></td>
                                    <td><?= status_badge($o['status']) ?></td>
                                    <td><a class="btn btn-small btn-outline" href="<?= e(url('user/order.php', ['id' => $o['id']])) ?>">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($tab === 'adoptions'): ?>
        <div class="card">
            <?php if (!$adoptions): ?>
                <div class="empty-state" style="padding:2rem">
                    <i class="fas fa-paw" aria-hidden="true"></i>
                    <h3>No adoption requests yet</h3>
                    <p><a class="btn" href="<?= e(url('user/pets.php')) ?>" style="margin-top:1rem">Meet our pets</a></p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Pet</th><th>Requested</th><th>Status</th><th>Notes from PetSmart</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($adoptions as $a): ?>
                                <tr>
                                    <td>
                                        <div class="line-item">
                                            <img src="<?= e(image_url($a['pet_image'])) ?>" alt="">
                                            <a href="<?= e(url('user/pet.php', ['id' => $a['pet_id']])) ?>"><?= e($a['pet_name']) ?></a>
                                        </div>
                                    </td>
                                    <td><?= e(format_date($a['created_at'])) ?></td>
                                    <td><?= status_badge($a['status']) ?></td>
                                    <td class="muted"><?= e($a['admin_note'] ?: '—') ?></td>
                                    <td>
                                        <?php if ($a['status'] === 'pending'): ?>
                                            <form method="post" action="<?= e(url('user/account.php')) ?>" data-confirm="Withdraw this adoption request?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="cancel_adoption">
                                                <input type="hidden" name="request_id" value="<?= (int) $a['id'] ?>">
                                                <button class="btn-link" type="submit">Withdraw</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($tab === 'profile'): ?>
        <form class="card" method="post" action="<?= e(url('user/account.php')) ?>">
            <h2>Profile</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="form-grid">
                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" autocomplete="name" value="<?= e(old('name', $user['name'])) ?>" required maxlength="120">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" value="<?= e(old('email', $user['email'])) ?>" required>
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= e(old('phone', $user['phone'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="city">City</label>
                    <input id="city" name="city" autocomplete="address-level2" value="<?= e(old('city', $user['city'] ?? '')) ?>" maxlength="80">
                </div>
                <div class="field full">
                    <label for="address">Address</label>
                    <input id="address" name="address" autocomplete="street-address" value="<?= e(old('address', $user['address'] ?? '')) ?>" maxlength="255">
                </div>
                <div class="field full">
                    <label for="current_password_profile">Current password</label>
                    <input id="current_password_profile" name="current_password" type="password" autocomplete="current-password">
                    <p class="hint">Only required if you change your email address.</p>
                </div>
            </div>
            <p style="margin-top:1.25rem"><button class="btn" type="submit">Save changes</button></p>
        </form>

    <?php else: ?>
        <form class="card" method="post" action="<?= e(url('user/account.php')) ?>">
            <h2>Change password</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="form-grid">
                <div class="field full">
                    <label for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="field">
                    <label for="password">New password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    <p class="hint">At least 8 characters, with letters and numbers.</p>
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
            </div>
            <p style="margin-top:1.25rem"><button class="btn" type="submit">Update password</button></p>
        </form>

        <form class="card" method="post" action="<?= e(url('user/account.php')) ?>" data-confirm="Permanently delete your account? This cannot be undone.">
            <h2>Delete account</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_account">
            <p class="muted" style="margin-bottom:1rem">This permanently removes your profile, reviews and adoption requests. Past orders (including their delivery details) are kept for our records but are no longer linked to an account.</p>
            <div class="field" style="max-width:24rem">
                <label for="delete_password">Confirm with your password</label>
                <input id="delete_password" name="current_password" type="password" autocomplete="current-password" required>
            </div>
            <p style="margin-top:1.25rem"><button class="btn btn-outline" type="submit">Delete my account</button></p>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
