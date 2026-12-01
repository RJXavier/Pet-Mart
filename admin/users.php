<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $user = db_one('SELECT * FROM users WHERE id = ?', [$id]);
    $action = input('action');

    if (!$user) {
        flash('error', 'Customer not found.');
    } elseif ($action === 'save') {
        $name = input('name');
        $email = strtolower(input('email'));
        $phone = input('phone');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            flash('error', 'Name must be 2-120 characters.');
        } elseif (!valid_email($email)) {
            flash('error', 'Please enter a valid email.');
        } elseif (db_value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id])) {
            flash('error', 'Another account already uses that email.');
        } else {
            db_update('users', $id, ['name' => $name, 'email' => $email, 'phone' => $phone ?: null, 'updated_at' => now()]);
            flash('success', "{$name}'s details were updated.");
        }
    } elseif ($action === 'reset_password') {
        // Admins never see or set passwords - they trigger the same reset email the customer can request.
        $token = bin2hex(random_bytes(32));
        db_exec('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [now(), $id]);
        db_insert('password_resets', [
            'user_id'    => $id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            'created_at' => now(),
        ]);
        $link = absolute_url('user/reset.php', ['token' => $token]);
        send_mail(
            $user['email'],
            'Reset your PetSmart password',
            "Hi {$user['name']},\n\nOur team sent you a password reset link. Open it within 1 hour to choose a new password:\n\n{$link}\n\n- The PetSmart team"
        );
        flash('success', "A password reset link was emailed to {$user['email']}.");
    } elseif ($action === 'delete') {
        db_exec('DELETE FROM users WHERE id = ?', [$id]);
        flash('success', "{$user['name']}'s account was deleted. Their orders were kept.");
    }
    redirect_back('admin/users.php');
}

$search = query('q');
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$perPage = 25;
$total = (int) db_value("SELECT COUNT(*) FROM users u {$where}", $params);
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$users = db_all(
    "SELECT u.*,
            (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
            (SELECT COALESCE(SUM(total), 0) FROM orders o WHERE o.user_id = u.id AND o.status <> 'cancelled') AS spent,
            (SELECT COUNT(*) FROM adoption_requests a WHERE a.user_id = u.id) AS adoption_count
     FROM users u {$where} ORDER BY u.created_at DESC, u.id DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);
$editing = query_int('edit') ? db_one('SELECT * FROM users WHERE id = ?', [query_int('edit')]) : null;

$pageTitle = 'Customers';
$activeNav = 'users';
require __DIR__ . '/inc/header.php';
?>
<div class="row">
    <div class="<?= $editing ? 'col-lg-8' : 'col-12' ?>">
        <div class="card m-b-30">
            <div class="card-body">
                <form class="form-inline filters mb-3" method="get">
                    <input class="form-control mr-2 mb-2" type="search" name="q" value="<?= e($search) ?>" placeholder="Name, email or phone" aria-label="Search customers">
                    <button class="btn btn-secondary mb-2" type="submit">Search</button>
                    <span class="ml-auto text-muted mb-2"><?= $total ?> customer<?= $total === 1 ? '' : 's' ?></span>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Spent</th><th>Adoptions</th><th>Joined</th><th class="text-right">Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?= e($u['name']) ?></td>
                                    <td><a href="mailto:<?= e($u['email']) ?>"><?= e($u['email']) ?></a></td>
                                    <td><?= e($u['phone'] ?? '—') ?></td>
                                    <td><?= (int) $u['order_count'] ?></td>
                                    <td><?= e(money($u['spent'])) ?></td>
                                    <td><?= (int) $u['adoption_count'] ?></td>
                                    <td><?= e(format_date($u['created_at'])) ?></td>
                                    <td class="text-right actions-cell">
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/users.php', ['edit' => $u['id'], 'q' => $search, 'page' => $page])) ?>" title="Edit"><i class="mdi mdi-pencil"></i></a>
                                        <form method="post" data-confirm="Email a password reset link to <?= e($u['email']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <input type="hidden" name="action" value="reset_password">
                                            <button class="btn btn-sm btn-outline-secondary" type="submit" title="Send password reset link"><i class="mdi mdi-key"></i></button>
                                        </form>
                                        <form method="post" data-confirm="Delete <?= e($u['name']) ?>'s account? Their reviews and adoption requests are removed; orders are kept.">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete"><i class="mdi mdi-delete"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$users): ?><tr><td colspan="8" class="text-muted text-center py-4">No customers found.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?= admin_pagination('admin/users.php', $page, $pages, ['q' => $search]) ?>
            </div>
        </div>
    </div>
    <?php if ($editing): ?>
        <div class="col-lg-4">
            <div class="card m-b-30">
                <div class="card-body">
                    <h5 class="header-title pb-3">Edit customer</h5>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input class="form-control" id="name" name="name" value="<?= e($editing['name']) ?>" required maxlength="120">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input class="form-control" id="email" name="email" type="email" value="<?= e($editing['email']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input class="form-control" id="phone" name="phone" value="<?= e($editing['phone'] ?? '') ?>">
                        </div>
                        <?php if ($editing['address']): ?>
                            <p class="text-muted small">Address: <?= e($editing['address']) ?>, <?= e($editing['city'] ?? '') ?></p>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-block" type="submit">Save</button>
                        <a class="btn btn-light btn-block" href="<?= e(url('admin/users.php', ['q' => $search, 'page' => $page])) ?>">Close</a>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
