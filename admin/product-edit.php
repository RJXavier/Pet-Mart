<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = is_post() ? (int) ($_POST['id'] ?? 0) : query_int('id');
$product = $id ? db_one('SELECT * FROM products WHERE id = ?', [$id]) : null;
if ($id && !$product) {
    abort(404, 'Product not found.');
}
$categories = db_all('SELECT * FROM categories ORDER BY sort_order, name');

if (is_post()) {
    verify_csrf();

    $data = [
        'name'          => input('name'),
        'category_id'   => (int) ($_POST['category_id'] ?? 0) ?: null,
        'description'   => input('description'),
        'price'         => input('price'),
        'compare_price' => input('compare_price'),
        'stock'         => input('stock'),
        'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        'is_featured'   => isset($_POST['is_featured']) ? 1 : 0,
    ];

    $errors = [];
    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 150) {
        $errors[] = 'Name must be 2-150 characters.';
    }
    if ($data['category_id'] && !db_value('SELECT id FROM categories WHERE id = ?', [$data['category_id']])) {
        $errors[] = 'Please choose a valid category.';
    }
    if (!is_numeric($data['price']) || (float) $data['price'] < 0) {
        $errors[] = 'Price must be a positive number.';
    }
    if ($data['compare_price'] !== '' && (!is_numeric($data['compare_price']) || (float) $data['compare_price'] < 0)) {
        $errors[] = 'Original price must be a positive number (or left empty).';
    }
    if (!ctype_digit($data['stock'])) {
        $errors[] = 'Stock must be a whole number (0 or more).';
    }

    [$imagePath, $uploadError] = store_image_upload($_FILES['image'] ?? null, 'products');
    if ($uploadError) {
        $errors[] = $uploadError;
    }

    if ($errors) {
        delete_upload($imagePath);
        flash('error', implode(' ', $errors));
        remember_input();
        redirect('admin/product-edit.php', $id ? ['id' => $id] : []);
    }

    $data['price'] = round((float) $data['price'], 2);
    $data['compare_price'] = $data['compare_price'] === '' ? null : round((float) $data['compare_price'], 2);
    $data['stock'] = (int) $data['stock'];
    $data['updated_at'] = now();
    if ($imagePath) {
        $data['image'] = $imagePath;
    }

    if ($product) {
        db_update('products', $id, $data);
        if ($imagePath) {
            delete_upload($product['image']);
        }
        flash('success', "\"{$data['name']}\" was saved.");
    } else {
        $data['created_at'] = now();
        $id = db_insert('products', $data);
        flash('success', "\"{$data['name']}\" was added to the store.");
    }
    redirect('admin/products.php');
}

$v = function (string $key, $default = '') use ($product) {
    return old($key, $product[$key] ?? $default);
};
$hasOld = isset($_SESSION['_old']);

$pageTitle = $product ? 'Edit product' : 'Add product';
$activeNav = 'products';
require __DIR__ . '/inc/header.php';
?>
<form method="post" enctype="multipart/form-data" class="row">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="col-lg-8">
        <div class="card m-b-30">
            <div class="card-body">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input class="form-control" id="name" name="name" value="<?= e($v('name')) ?>" required maxlength="150">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="6"><?= e($v('description')) ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="price">Price (<?= e(config('app.currency')) ?>)</label>
                        <input class="form-control" id="price" name="price" type="number" step="0.01" min="0" value="<?= e($v('price')) ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="compare_price">Original price <small class="text-muted">(optional, shows a discount)</small></label>
                        <input class="form-control" id="compare_price" name="compare_price" type="number" step="0.01" min="0" value="<?= e($v('compare_price')) ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="stock">Stock</label>
                        <input class="form-control" id="stock" name="stock" type="number" min="0" step="1" value="<?= e($v('stock', '0')) ?>" required>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card m-b-30">
            <div class="card-body">
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select class="form-control" id="category_id" name="category_id">
                        <option value="">— None —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= (string) $v('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="image">Image</label>
                    <?php if ($product && $product['image']): ?>
                        <div class="mb-2"><img class="thumb-lg" src="<?= e(image_url($product['image'])) ?>" alt=""></div>
                    <?php endif; ?>
                    <input class="form-control-file" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small class="text-muted">JPG, PNG, WEBP or GIF, max 3 MB.</small>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= ($hasOld ? old('is_active') : ($product['is_active'] ?? 1)) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_active">Visible in store</label>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" <?= ($hasOld ? old('is_featured') : ($product['is_featured'] ?? 0)) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_featured">Featured on home page</label>
                </div>
                <hr>
                <button class="btn btn-primary btn-block" type="submit">Save product</button>
                <a class="btn btn-light btn-block" href="<?= e(url('admin/products.php')) ?>">Cancel</a>
                <?php if ($product): ?>
                    <a class="btn btn-link btn-block" href="<?= e(url('user/product.php', ['id' => $product['id']])) ?>" target="_blank" rel="noopener">View in store</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
