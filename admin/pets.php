<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $pet = db_one('SELECT * FROM pets WHERE id = ?', [$id]);
    if ($pet && input('action') === 'delete') {
        db_exec('DELETE FROM pets WHERE id = ?', [$id]);
        delete_upload($pet['image']);
        flash('success', "{$pet['name']} was removed (along with their adoption requests).");
    }
    redirect_back('admin/pets.php');
}

$status = query('status');
$search = query('q');
$where = [];
$params = [];
if (in_array($status, ['available', 'pending', 'adopted'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.breed LIKE ?)';
    array_push($params, '%' . $search . '%', '%' . $search . '%');
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 20;
$total = (int) db_value("SELECT COUNT(*) FROM pets p {$whereSql}", $params);
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$pets = db_all(
    "SELECT p.*, (SELECT COUNT(*) FROM adoption_requests a WHERE a.pet_id = p.id AND a.status = 'pending') AS pending_requests
     FROM pets p {$whereSql} ORDER BY p.created_at DESC, p.id DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$pageTitle = 'Pets';
$activeNav = 'pets';
$pageActions = '<a class="btn btn-primary" href="' . e(url('admin/pet-edit.php')) . '"><i class="mdi mdi-plus"></i> Add pet</a>';
require __DIR__ . '/inc/header.php';
?>
<div class="card m-b-30">
    <div class="card-body">
        <form class="form-inline filters mb-3" method="get">
            <input class="form-control mr-2 mb-2" type="search" name="q" value="<?= e($search) ?>" placeholder="Search name or breed" aria-label="Search">
            <select class="form-control mr-2 mb-2" name="status" aria-label="Status">
                <option value="">All statuses</option>
                <?php foreach (['available', 'pending', 'adopted'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary mb-2" type="submit">Filter</button>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th></th><th>Name</th><th>Species / breed</th><th>Age</th><th>Fee</th><th>Status</th><th>Requests</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($pets as $p): ?>
                        <tr>
                            <td><img class="thumb-sm" src="<?= e(image_url($p['image'])) ?>" alt=""></td>
                            <td><a href="<?= e(url('admin/pet-edit.php', ['id' => $p['id']])) ?>"><?= e($p['name']) ?></a></td>
                            <td><?= e(ucfirst($p['species'])) ?><?= $p['breed'] ? ' · ' . e($p['breed']) : '' ?></td>
                            <td><?= e(pet_age((int) $p['age_months'])) ?></td>
                            <td><?= e(money($p['adoption_fee'])) ?></td>
                            <td><?= status_pill($p['status']) ?></td>
                            <td>
                                <?php if ($p['pending_requests'] > 0): ?>
                                    <a class="badge badge-danger" href="<?= e(url('admin/adoptions.php', ['pet' => $p['id'], 'status' => 'pending'])) ?>"><?= (int) $p['pending_requests'] ?> pending</a>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                            <td class="text-right actions-cell">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/pet-edit.php', ['id' => $p['id']])) ?>" title="Edit"><i class="mdi mdi-pencil"></i></a>
                                <form method="post" data-confirm="Remove <?= e($p['name']) ?> and all of their adoption requests?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete"><i class="mdi mdi-delete"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$pets): ?><tr><td colspan="8" class="text-muted text-center py-4">No pets found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= admin_pagination('admin/pets.php', $page, $pages, ['q' => $search, 'status' => $status]) ?>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
