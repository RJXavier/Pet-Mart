<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    switch (input('action')) {
        case 'approve':
            db_exec('UPDATE reviews SET is_approved = 1 WHERE id = ?', [$id]);
            flash('success', 'Review approved and now visible in the store.');
            break;
        case 'hide':
            db_exec('UPDATE reviews SET is_approved = 0 WHERE id = ?', [$id]);
            flash('success', 'Review hidden from the store.');
            break;
        case 'delete':
            db_exec('DELETE FROM reviews WHERE id = ?', [$id]);
            flash('success', 'Review deleted.');
            break;
    }
    redirect_back('admin/reviews.php');
}

$status = query('status', 'pending');
$where = $status === 'pending' ? 'WHERE is_approved = 0' : ($status === 'approved' ? 'WHERE is_approved = 1' : '');
$perPage = 20;
$total = (int) db_value("SELECT COUNT(*) FROM reviews {$where}");
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$reviews = db_all("SELECT * FROM reviews {$where} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");

$pageTitle = 'Reviews';
$activeNav = 'reviews';
require __DIR__ . '/inc/header.php';
?>
<ul class="nav nav-pills mb-3">
    <?php foreach (['pending' => 'Awaiting approval', 'approved' => 'Published', 'all' => 'All'] as $key => $label): ?>
        <li class="nav-item"><a class="nav-link <?= $status === $key ? 'active' : '' ?>" href="<?= e(url('admin/reviews.php', ['status' => $key])) ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
</ul>
<div class="card m-b-30">
    <div class="card-body table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Author</th><th>Rating</th><th style="width:45%">Review</th><th>Status</th><th>Date</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($reviews as $r): ?>
                    <tr>
                        <td><?= e($r['author_name']) ?></td>
                        <td class="text-warning"><?= str_repeat('★', (int) $r['rating']) ?><span class="text-muted"><?= str_repeat('☆', 5 - (int) $r['rating']) ?></span></td>
                        <td class="message-body"><?= e($r['body']) ?></td>
                        <td><?= $r['is_approved'] ? status_pill('approved') : status_pill('pending') ?></td>
                        <td><?= e(format_date($r['created_at'])) ?></td>
                        <td class="text-right actions-cell">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <?php if ($r['is_approved']): ?>
                                    <button class="btn btn-sm btn-outline-secondary" name="action" value="hide" type="submit" title="Hide"><i class="mdi mdi-eye-off"></i></button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-success" name="action" value="approve" type="submit" title="Approve"><i class="mdi mdi-check"></i></button>
                                <?php endif; ?>
                            </form>
                            <form method="post" data-confirm="Delete this review permanently?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" name="action" value="delete" type="submit" title="Delete"><i class="mdi mdi-delete"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reviews): ?><tr><td colspan="6" class="text-muted text-center py-4">Nothing here.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?= admin_pagination('admin/reviews.php', $page, $pages, ['status' => $status]) ?>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
