<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$species = query('species');
$size = query('size');
$search = query('q');
$showAll = query('show') === 'all';

$where = [];
$params = [];
if (!$showAll) {
    $where[] = "status = 'available'";
}
if (in_array($species, ['dog', 'cat', 'bird', 'rabbit', 'other'], true)) {
    $where[] = 'species = ?';
    $params[] = $species;
}
if (in_array($size, ['small', 'medium', 'large'], true)) {
    $where[] = 'size = ?';
    $params[] = $size;
}
if ($search !== '') {
    $where[] = '(name LIKE ? OR breed LIKE ? OR description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 9;
$total = (int) db_value("SELECT COUNT(*) FROM pets {$whereSql}", $params);
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$pets = db_all(
    "SELECT * FROM pets {$whereSql}
     ORDER BY CASE WHEN status = 'available' THEN 0 ELSE 1 END, created_at DESC, id DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$speciesList = array_column(db_all('SELECT DISTINCT species FROM pets ORDER BY species'), 'species');
$filters = ['q' => $search, 'size' => $size, 'show' => $showAll ? 'all' : ''];

$pageTitle = 'Adopt a Pet';
$activeNav = 'pets';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <h1>Find your best buddy</h1>
        <p>Every pet is vet-checked and waiting for a loving home. Send an adoption request and our team will be in touch.</p>
    </div>

    <div class="toolbar">
        <div class="chips">
            <a class="chip <?= $species === '' ? 'active' : '' ?>" href="<?= e(url('user/pets.php', $filters)) ?>">All</a>
            <?php foreach ($speciesList as $s): ?>
                <a class="chip <?= $species === $s ? 'active' : '' ?>" href="<?= e(url('user/pets.php', ['species' => $s] + $filters)) ?>"><?= e(ucfirst($s)) ?>s</a>
            <?php endforeach; ?>
        </div>
        <form class="search-form" method="get" action="<?= e(url('user/pets.php')) ?>">
            <?php if ($species): ?><input type="hidden" name="species" value="<?= e($species) ?>"><?php endif; ?>
            <label class="sr-only" for="pet-q">Search pets</label>
            <input id="pet-q" type="search" name="q" value="<?= e($search) ?>" placeholder="Search name or breed">
            <label class="sr-only" for="pet-size">Size</label>
            <select id="pet-size" name="size">
                <option value="">Any size</option>
                <?php foreach (['small', 'medium', 'large'] as $s): ?>
                    <option value="<?= $s ?>" <?= $size === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="checkbox"><input type="checkbox" name="show" value="all" <?= $showAll ? 'checked' : '' ?>> Include adopted</label>
            <button class="btn btn-small" type="submit"><i class="fas fa-search" aria-hidden="true"></i> Search</button>
        </form>
    </div>

    <?php if ($pets): ?>
        <div class="box-container">
            <?php foreach ($pets as $pet) { require __DIR__ . '/partials/pet-card.php'; } ?>
        </div>
        <?= pagination_links('user/pets.php', $page, $pages, ['species' => $species] + $filters) ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-paw" aria-hidden="true"></i>
            <h3>No pets match your search</h3>
            <p>Try a different filter, or check back soon - new friends arrive every week.</p>
            <p style="margin-top:1rem"><a class="btn btn-outline" href="<?= e(url('user/pets.php')) ?>">Clear filters</a></p>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
