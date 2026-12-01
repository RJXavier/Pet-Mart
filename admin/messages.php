<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    switch (input('action')) {
        case 'unread':
            db_exec('UPDATE contact_messages SET is_read = 0 WHERE id = ?', [$id]);
            flash('success', 'Marked as unread.');
            break;
        case 'delete':
            db_exec('DELETE FROM contact_messages WHERE id = ?', [$id]);
            flash('success', 'Message deleted.');
            redirect('admin/messages.php');
    }
    redirect_back('admin/messages.php');
}

$viewing = query_int('id') ? db_one('SELECT * FROM contact_messages WHERE id = ?', [query_int('id')]) : null;
if ($viewing && !$viewing['is_read']) {
    db_exec('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$viewing['id']]);
}

$status = query('status');
$where = $status === 'unread' ? 'WHERE is_read = 0' : '';
$perPage = 25;
$total = (int) db_value("SELECT COUNT(*) FROM contact_messages {$where}");
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$messages = db_all("SELECT * FROM contact_messages {$where} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");

$pageTitle = 'Messages';
$activeNav = 'messages';
require __DIR__ . '/inc/header.php';
?>
<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?= $status !== 'unread' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">All</a></li>
    <li class="nav-item"><a class="nav-link <?= $status === 'unread' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php', ['status' => 'unread'])) ?>">Unread</a></li>
</ul>
<div class="row">
    <div class="<?= $viewing ? 'col-lg-6' : 'col-12' ?>">
        <div class="card m-b-30">
            <div class="card-body table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>From</th><th>Subject</th><th>Received</th></tr></thead>
                    <tbody>
                        <?php foreach ($messages as $m): ?>
                            <tr class="<?= !$m['is_read'] && (!$viewing || $viewing['id'] != $m['id']) ? 'unread' : '' ?>">
                                <td><?= e($m['name']) ?><br><small class="text-muted"><?= e($m['email']) ?></small></td>
                                <td><a href="<?= e(url('admin/messages.php', ['id' => $m['id'], 'status' => $status, 'page' => $page])) ?>"><?= e($m['subject']) ?></a></td>
                                <td><?= e(format_date($m['created_at'], 'M j, g:i A')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$messages): ?><tr><td colspan="3" class="text-muted text-center py-4">No messages.</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?= admin_pagination('admin/messages.php', $page, $pages, ['status' => $status]) ?>
            </div>
        </div>
    </div>
    <?php if ($viewing): ?>
        <div class="col-lg-6">
            <div class="card m-b-30">
                <div class="card-body">
                    <h5><?= e($viewing['subject']) ?></h5>
                    <p class="text-muted small mb-3">
                        From <strong><?= e($viewing['name']) ?></strong> &lt;<?= e($viewing['email']) ?>&gt;
                        · <?= e(format_date($viewing['created_at'], 'M j, Y g:i A')) ?>
                    </p>
                    <p class="message-body"><?= e($viewing['message']) ?></p>
                    <hr>
                    <a class="btn btn-primary btn-sm" href="mailto:<?= e($viewing['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $viewing['subject'])) ?>"><i class="mdi mdi-reply"></i> Reply by email</a>
                    <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $viewing['id'] ?>">
                        <button class="btn btn-light btn-sm" name="action" value="unread" type="submit">Mark unread</button>
                    </form>
                    <form method="post" class="d-inline" data-confirm="Delete this message?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $viewing['id'] ?>">
                        <button class="btn btn-outline-danger btn-sm" name="action" value="delete" type="submit">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
