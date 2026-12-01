<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

const PET_SPECIES = ['dog', 'cat', 'bird', 'rabbit', 'other'];
const PET_GENDERS = ['male', 'female', 'unknown'];
const PET_SIZES = ['small', 'medium', 'large'];
const PET_STATUSES = ['available', 'pending', 'adopted'];

$id = is_post() ? (int) ($_POST['id'] ?? 0) : query_int('id');
$pet = $id ? db_one('SELECT * FROM pets WHERE id = ?', [$id]) : null;
if ($id && !$pet) {
    abort(404, 'Pet not found.');
}

if (is_post()) {
    verify_csrf();
    $data = [
        'name'         => input('name'),
        'species'      => input('species'),
        'breed'        => input('breed'),
        'age_months'   => input('age_months'),
        'gender'       => input('gender'),
        'size'         => input('size'),
        'vaccinated'   => isset($_POST['vaccinated']) ? 1 : 0,
        'description'  => input('description'),
        'adoption_fee' => input('adoption_fee') ?: '0',
        'status'       => input('status'),
    ];

    $errors = [];
    if (mb_strlen($data['name']) < 1 || mb_strlen($data['name']) > 80) {
        $errors[] = 'Name is required (max 80 characters).';
    }
    if (!in_array($data['species'], PET_SPECIES, true)) {
        $errors[] = 'Choose a species.';
    }
    if (mb_strlen($data['breed']) > 80) {
        $errors[] = 'Breed is too long.';
    }
    if (!ctype_digit($data['age_months']) || (int) $data['age_months'] > 400) {
        $errors[] = 'Age must be a whole number of months.';
    }
    if (!in_array($data['gender'], PET_GENDERS, true) || !in_array($data['size'], PET_SIZES, true)) {
        $errors[] = 'Choose a gender and size.';
    }
    if (!is_numeric($data['adoption_fee']) || (float) $data['adoption_fee'] < 0) {
        $errors[] = 'Adoption fee must be 0 or more.';
    }
    if (!in_array($data['status'], PET_STATUSES, true)) {
        $errors[] = 'Choose a status.';
    }

    [$imagePath, $uploadError] = store_image_upload($_FILES['image'] ?? null, 'pets');
    if ($uploadError) {
        $errors[] = $uploadError;
    }

    if ($errors) {
        delete_upload($imagePath);
        flash('error', implode(' ', $errors));
        remember_input();
        redirect('admin/pet-edit.php', $id ? ['id' => $id] : []);
    }

    $data['age_months'] = (int) $data['age_months'];
    $data['adoption_fee'] = round((float) $data['adoption_fee'], 2);
    $data['breed'] = $data['breed'] ?: null;
    $data['updated_at'] = now();
    if ($imagePath) {
        $data['image'] = $imagePath;
    }

    if ($pet) {
        db_update('pets', $id, $data);
        if ($imagePath) {
            delete_upload($pet['image']);
        }
        flash('success', "{$data['name']}'s profile was saved.");
    } else {
        $data['created_at'] = now();
        db_insert('pets', $data);
        flash('success', "{$data['name']} was added and is now listed for adoption.");
    }
    redirect('admin/pets.php');
}

$hasOld = isset($_SESSION['_old']);
$v = function (string $key, $default = '') use ($pet) {
    return old($key, $pet[$key] ?? $default);
};

$pageTitle = $pet ? 'Edit ' . $pet['name'] : 'Add pet';
$activeNav = 'pets';
require __DIR__ . '/inc/header.php';
?>
<form method="post" enctype="multipart/form-data" class="row">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="col-lg-8">
        <div class="card m-b-30">
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="name">Name</label>
                        <input class="form-control" id="name" name="name" value="<?= e($v('name')) ?>" required maxlength="80">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="breed">Breed</label>
                        <input class="form-control" id="breed" name="breed" value="<?= e($v('breed')) ?>" maxlength="80">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label for="species">Species</label>
                        <select class="form-control" id="species" name="species" required>
                            <?php foreach (PET_SPECIES as $s): ?>
                                <option value="<?= $s ?>" <?= $v('species', 'dog') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="age_months">Age (months)</label>
                        <input class="form-control" id="age_months" name="age_months" type="number" min="0" max="400" value="<?= e($v('age_months', '0')) ?>" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="gender">Gender</label>
                        <select class="form-control" id="gender" name="gender">
                            <?php foreach (PET_GENDERS as $g): ?>
                                <option value="<?= $g ?>" <?= $v('gender', 'unknown') === $g ? 'selected' : '' ?>><?= ucfirst($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="size">Size</label>
                        <select class="form-control" id="size" name="size">
                            <?php foreach (PET_SIZES as $s): ?>
                                <option value="<?= $s ?>" <?= $v('size', 'medium') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="6"><?= e($v('description')) ?></textarea>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card m-b-30">
            <div class="card-body">
                <div class="form-group">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status">
                        <?php foreach (PET_STATUSES as $s): ?>
                            <option value="<?= $s ?>" <?= $v('status', 'available') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">"Pending" hides the adoption form while you finalise a match.</small>
                </div>
                <div class="form-group">
                    <label for="adoption_fee">Adoption fee (<?= e(config('app.currency')) ?>)</label>
                    <input class="form-control" id="adoption_fee" name="adoption_fee" type="number" step="0.01" min="0" value="<?= e($v('adoption_fee', '0')) ?>">
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="vaccinated" name="vaccinated" value="1" <?= ($hasOld ? old('vaccinated') : ($pet['vaccinated'] ?? 0)) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="vaccinated">Vaccinated</label>
                </div>
                <div class="form-group">
                    <label for="image">Photo</label>
                    <?php if ($pet && $pet['image']): ?>
                        <div class="mb-2"><img class="thumb-lg" src="<?= e(image_url($pet['image'])) ?>" alt=""></div>
                    <?php endif; ?>
                    <input class="form-control-file" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small class="text-muted">JPG, PNG, WEBP or GIF, max 3 MB.</small>
                </div>
                <hr>
                <button class="btn btn-primary btn-block" type="submit">Save pet</button>
                <a class="btn btn-light btn-block" href="<?= e(url('admin/pets.php')) ?>">Cancel</a>
                <?php if ($pet): ?>
                    <a class="btn btn-link btn-block" href="<?= e(url('user/pet.php', ['id' => $pet['id']])) ?>" target="_blank" rel="noopener">View in store</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
