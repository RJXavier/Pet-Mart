<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$admin = require_admin();

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'profile') {
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            flash('error', 'Name must be 2-120 characters.');
        } else {
            db_update('admins', (int) $admin['id'], ['name' => $name]);
            flash('success', 'Your name was updated.');
        }
    }

    if ($action === 'password') {
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $admin['password_hash'])) {
            flash('error', 'Your current password is incorrect.');
        } elseif ($problem = password_problem((string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirmation'] ?? ''))) {
            flash('error', $problem);
        } else {
            db_update('admins', (int) $admin['id'], ['password_hash' => password_hash((string) $_POST['password'], PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            flash('success', 'Your password was changed.');
        }
    }

    if ($action === 'add_admin') {
        $username = input('username');
        $name = input('name');
        $password = (string) ($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
            flash('error', 'Username must be 3-60 letters, numbers, dots, dashes or underscores.');
        } elseif (mb_strlen($name) < 2) {
            flash('error', 'Please enter the new admin\'s name.');
        } elseif ($problem = password_problem($password, (string) ($_POST['password_confirmation'] ?? ''))) {
            flash('error', $problem);
        } elseif (db_value('SELECT id FROM admins WHERE username = ?', [$username])) {
            flash('error', 'That username is already taken.');
        } else {
            db_insert('admins', [
                'username'      => $username,
                'name'          => $name,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'created_at'    => now(),
            ]);
            flash('success', "Admin \"{$username}\" was created.");
        }
    }

    if ($action === 'remove_admin') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $admin['id']) {
            flash('error', 'You cannot remove your own account.');
        } elseif ((int) db_value('SELECT COUNT(*) FROM admins') <= 1) {
            flash('error', 'At least one admin account must remain.');
        } else {
            db_exec('DELETE FROM admins WHERE id = ?', [$id]);
            flash('success', 'Admin removed.');
        }
    }

    redirect('admin/settings.php');
}

$admins = db_all('SELECT id, username, name, last_login_at, created_at FROM admins ORDER BY created_at');

$pageTitle = 'Admin accounts';
$activeNav = 'settings';
require __DIR__ . '/inc/header.php';
?>
<div class="row">
    <div class="col-lg-6">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Your profile</h5>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">
                    <div class="form-group">
                        <label>Username</label>
                        <input class="form-control" value="<?= e($admin['username']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label for="name">Display name</label>
                        <input class="form-control" id="name" name="name" value="<?= e($admin['name']) ?>" required maxlength="120">
                    </div>
                    <button class="btn btn-primary" type="submit">Save</button>
                </form>
            </div>
        </div>
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Change password</h5>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="form-group">
                        <label for="current_password">Current password</label>
                        <input class="form-control" id="current_password" name="current_password" type="password" required autocomplete="current-password">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="password">New password</label>
                            <input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="password_confirmation">Confirm</label>
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">Update password</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Administrators</h5>
                <table class="table mb-0">
                    <thead><tr><th>Name</th><th>Username</th><th>Last login</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($admins as $a): ?>
                            <tr>
                                <td><?= e($a['name']) ?><?= (int) $a['id'] === (int) $admin['id'] ? ' <span class="badge badge-light">you</span>' : '' ?></td>
                                <td><?= e($a['username']) ?></td>
                                <td><?= $a['last_login_at'] ? e(format_date($a['last_login_at'], 'M j, g:i A')) : '<span class="text-muted">never</span>' ?></td>
                                <td class="text-right">
                                    <?php if ((int) $a['id'] !== (int) $admin['id']): ?>
                                        <form method="post" data-confirm="Remove admin <?= e($a['username']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_admin">
                                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Remove"><i class="mdi mdi-delete"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3">Add an administrator</h5>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_admin">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="new_name">Name</label>
                            <input class="form-control" id="new_name" name="name" required maxlength="120">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="new_username">Username</label>
                            <input class="form-control" id="new_username" name="username" required pattern="[A-Za-z0-9_.\-]{3,60}" autocomplete="off">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="new_password">Password</label>
                            <input class="form-control" id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="new_password_confirmation">Confirm</label>
                            <input class="form-control" id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">Create admin</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
