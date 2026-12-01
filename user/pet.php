<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$id = is_post() ? (int) ($_POST['pet_id'] ?? 0) : query_int('id');
$pet = db_one('SELECT * FROM pets WHERE id = ?', [$id]);
if (!$pet) {
    abort(404, "We couldn't find that pet. They may already have found a home!");
}

$user = current_user();
$existing = $user
    ? db_one(
        "SELECT * FROM adoption_requests WHERE pet_id = ? AND user_id = ? AND status IN ('pending', 'approved')",
        [$pet['id'], $user['id']]
    )
    : null;

if (is_post()) {
    verify_csrf();
    if (!$user) {
        flash('info', 'Please sign in to send an adoption request.');
        redirect('user/login.php', ['next' => 'user/pet.php?id=' . $pet['id']]);
    }

    if ($pet['status'] !== 'available') {
        flash('error', "{$pet['name']} is no longer available for adoption.");
        redirect('user/pet.php', ['id' => $pet['id']]);
    }
    if ($existing) {
        flash('info', "You've already sent a request for {$pet['name']}. We'll be in touch soon!");
        redirect('user/pet.php', ['id' => $pet['id']]);
    }

    $phone = input('phone');
    $homeType = input('home_type');
    $otherPets = isset($_POST['other_pets']) ? 1 : 0;
    $message = input('message');

    $error = null;
    if (!preg_match('/^[0-9+\-\s()]{6,30}$/', $phone)) {
        $error = 'Please enter a valid phone number.';
    } elseif (!in_array($homeType, ['apartment', 'house', 'farm', 'other'], true)) {
        $error = 'Please tell us what kind of home you live in.';
    } elseif (mb_strlen($message) > 2000) {
        $error = 'Your message is too long (max 2000 characters).';
    } elseif (!isset($_POST['agree'])) {
        $error = 'Please confirm you agree to the adoption terms.';
    }

    if ($error) {
        flash('error', $error);
        remember_input();
        redirect('user/pet.php', ['id' => $pet['id']]);
    }

    db_insert('adoption_requests', [
        'pet_id'     => $pet['id'],
        'user_id'    => $user['id'],
        'phone'      => $phone,
        'home_type'  => $homeType,
        'other_pets' => $otherPets,
        'message'    => $message,
        'status'     => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    if (!$user['phone']) {
        db_update('users', (int) $user['id'], ['phone' => $phone, 'updated_at' => now()]);
    }

    flash('success', "Thank you! Your request to adopt {$pet['name']} has been sent. Track it under My Account.");
    redirect('user/account.php', ['tab' => 'adoptions']);
}

$pending = (int) db_value("SELECT COUNT(*) FROM adoption_requests WHERE pet_id = ? AND status = 'pending'", [$pet['id']]);
$similar = db_all(
    "SELECT * FROM pets WHERE species = ? AND id <> ? AND status = 'available' ORDER BY created_at DESC LIMIT 3",
    [$pet['species'], $pet['id']]
);

$pageTitle = $pet['name'];
$activeNav = 'pets';
$metaDescription = str_limit($pet['description'], 150);
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <div class="breadcrumbs"><a href="<?= e(url('user/pets.php')) ?>">Adopt</a> / <?= e($pet['name']) ?></div>
    </div>

    <div class="detail">
        <div class="detail-media">
            <img src="<?= e(image_url($pet['image'])) ?>" alt="<?= e($pet['name']) ?>">
        </div>

        <div class="detail-info">
            <?= status_badge($pet['status']) ?>
            <h1>Meet <?= e($pet['name']) ?></h1>
            <div class="price"><strong><?= (float) $pet['adoption_fee'] > 0 ? e(money($pet['adoption_fee'])) : 'Free' ?></strong> <span class="muted">adoption fee</span></div>

            <div class="facts">
                <div><span>Species</span><strong><?= e($pet['species']) ?></strong></div>
                <div><span>Breed</span><strong><?= e($pet['breed'] ?: 'Mixed') ?></strong></div>
                <div><span>Age</span><strong><?= e(pet_age((int) $pet['age_months'])) ?></strong></div>
                <div><span>Gender</span><strong><?= e($pet['gender']) ?></strong></div>
                <div><span>Size</span><strong><?= e($pet['size']) ?></strong></div>
                <div><span>Vaccinated</span><strong><?= $pet['vaccinated'] ? 'Yes' : 'Not yet' ?></strong></div>
            </div>

            <p class="description"><?= e($pet['description']) ?></p>

            <?php if ($pet['status'] !== 'available'): ?>
                <div class="alert alert-warning">
                    <?= $pet['status'] === 'adopted'
                        ? e($pet['name']) . ' has already found a forever home.'
                        : e($pet['name']) . ' is not taking new requests right now.' ?>
                    <a href="<?= e(url('user/pets.php')) ?>">See other pets</a>
                </div>
            <?php elseif ($existing): ?>
                <div class="alert alert-success">
                    You sent a request on <?= e(format_date($existing['created_at'])) ?> &mdash; status: <?= status_badge($existing['status']) ?>.
                    <a href="<?= e(url('user/account.php', ['tab' => 'adoptions'])) ?>">View my requests</a>
                </div>
            <?php elseif (!$user): ?>
                <a class="btn" href="<?= e(url('user/login.php', ['next' => 'user/pet.php?id=' . $pet['id']])) ?>">Sign in to adopt <?= e($pet['name']) ?></a>
            <?php else: ?>
                <?php if ($pending > 0): ?>
                    <p class="muted" style="margin-bottom:1rem"><i class="fas fa-info-circle" aria-hidden="true"></i> <?= $pending ?> other request<?= $pending === 1 ? ' is' : 's are' ?> being reviewed for <?= e($pet['name']) ?>.</p>
                <?php endif; ?>
                <form class="card" method="post" action="<?= e(url('user/pet.php')) ?>">
                    <h2>Adoption request</h2>
                    <?= csrf_field() ?>
                    <input type="hidden" name="pet_id" value="<?= (int) $pet['id'] ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="phone">Phone</label>
                            <input id="phone" name="phone" type="tel" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" required>
                        </div>
                        <div class="field">
                            <label for="home_type">Home type</label>
                            <select id="home_type" name="home_type" required>
                                <option value="">Choose…</option>
                                <?php foreach (['apartment' => 'Apartment', 'house' => 'House with yard', 'farm' => 'Farm / rural', 'other' => 'Other'] as $v => $l): ?>
                                    <option value="<?= $v ?>" <?= old('home_type') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field full">
                            <label for="message">Tell us about yourself and your family</label>
                            <textarea id="message" name="message" maxlength="2000" placeholder="Who lives with you, your daily routine, experience with pets…"><?= e(old('message')) ?></textarea>
                        </div>
                        <label class="checkbox full"><input type="checkbox" name="other_pets" value="1" <?= old('other_pets') ? 'checked' : '' ?>> I already have other pets</label>
                        <label class="checkbox full"><input type="checkbox" name="agree" value="1" required> I agree to a home check and to care for <?= e($pet['name']) ?> for life.</label>
                    </div>
                    <p style="margin-top:1.2rem"><button class="btn" type="submit"><i class="fas fa-heart" aria-hidden="true"></i> Send request</button></p>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($similar): ?>
        <section class="block">
            <h2 class="heading">You may also love</h2>
            <div class="box-container">
                <?php foreach ($similar as $pet) { require __DIR__ . '/partials/pet-card.php'; } ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
