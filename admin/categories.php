<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name = input('name');
        $tagline = input('tagline');
        $sort = (int) ($_POST['sort_order'] ?? 0);
        $existing = $id ? db_one('SELECT * FROM categories WHERE id = ?', [$id]) : null;

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            flash('error', 'Category name must be 2-80 characters.');
            redirect('admin/categories.php');
        }
        $slug = slugify($name);
        if (db_value('SELECT id FROM categories WHERE slug = ? AND id <> ?', [$slug, $id])) {
            flash('error', 'Another category already uses that name.');
            redirect('admin/categories.php');
        }

        [$imagePath, $uploadError] = store_image_upload($_FILES['image'] ?? null, 'categories');
        if ($uploadError) {
            flash('error', $uploadError);
            redirect('admin/categories.php');
        }

        $data = ['name' => $name, 'slug' => $slug, 'tagline' => mb_substr($tagline, 0, 120) ?: null, 'sort_order' => $sort];
        if ($imagePath) {
            $data['image'] = $imagePath;
        }
        if ($existing) {
            db_update('categories', $id, $data);
            if ($imagePath) {
                delete_upload($existing['image']);
            }
            flash('success', "Category \"{$name}\" updated.");
        } else {
            db_insert('categories', $data);
            flash('success', "Category \"{$name}\" created.");
        }
    }

    if ($action === 'delete') {
        $category = db_one('SELECT * FROM categories WHERE id = ?', [$id]);
        if ($category) {
            db_exec('DELETE FROM categories WHERE id = ?', [$id]);
            delete_upload($category['image']);
            flash('success', "Category \"{$category['name']}\" deleted. Its products are now uncategorised.");
        }
    }
    redirect('admin/categories.php');
}

$categories = db_all(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c ORDER BY c.sort_order, c.name'
);
$editing = query_int('edit') ? db_one('SELECT * FROM categories WHERE id = ?', [query_int('edit')]) : null;

$pageTitle = 'Categories';
$activeNav = 'categories';
require __DIR__ . '/inc/header.php';
?>
<div class="row">
    <div class="col-lg-8">
        <div class="card m-b-30">
            <div class="card-body table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th></th><th>Name</th><th>Tagline</th><th>Products</th><th>Order</th><th class="text-right">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td><img class="thumb-sm" src="<?= e(image_url($c['image'])) ?>" alt=""></td>
                                <td><?= e($c['name']) ?><br><small class="text-muted"><?= e($c['slug']) ?></small></td>
                                <td><?= e($c['tagline'] ?? '') ?></td>
                                <td><a href="<?= e(url('admin/products.php', ['category' => $c['id']])) ?>"><?= (int) $c['product_count'] ?></a></td>
                                <td><?= (int) $c['sort_order'] ?></td>
                                <td class="text-right actions-cell">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/categories.php', ['edit' => $c['id']])) ?>" title="Edit"><i class="mdi mdi-pencil"></i></a>
                                    <form method="post" data-confirm="Delete category &quot;<?= e($c['name']) ?>&quot;? Its products will be kept but uncategorised.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete"><i class="mdi mdi-delete"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$categories): ?><tr><td colspan="6" class="text-muted text-center py-4">No categories yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card m-b-30">
            <div class="card-body">
                <h5 class="header-title pb-3"><?= $editing ? 'Edit category' : 'New category' ?></h5>
                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input class="form-control" id="name" name="name" value="<?= e($editing['name'] ?? '') ?>" required maxlength="80">
                    </div>
                    <div class="form-group">
                        <label for="tagline">Tagline</label>
                        <input class="form-control" id="tagline" name="tagline" value="<?= e($editing['tagline'] ?? '') ?>" maxlength="120" placeholder="e.g. Up to 25% off">
                    </div>
                    <div class="form-group">
                        <label for="sort_order">Display order</label>
                        <input class="form-control" id="sort_order" name="sort_order" type="number" value="<?= (int) ($editing['sort_order'] ?? count($categories) + 1) ?>">
                    </div>
                    <div class="form-group">
                        <label for="image">Image</label>
                        <input class="form-control-file" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Save category</button>
                    <?php if ($editing): ?><a class="btn btn-light btn-block" href="<?= e(url('admin/categories.php')) ?>">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
