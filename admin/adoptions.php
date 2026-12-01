<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = input('action');
    $note = mb_substr(input('admin_note'), 0, 255);

    $request = db_one(
        'SELECT a.*, p.name AS pet_name, p.status AS pet_status, u.name AS user_name, u.email AS user_email
         FROM adoption_requests a JOIN pets p ON p.id = a.pet_id JOIN users u ON u.id = a.user_id
         WHERE a.id = ?',
        [$id]
    );

    if (!$request) {
        flash('error', 'Request not found.');
    } elseif ($request['status'] !== 'pending') {
        flash('error', 'Only pending requests can be approved or rejected.');
    } elseif ($action === 'approve') {
        if ($request['pet_status'] === 'adopted') {
            flash('error', "{$request['pet_name']} has already been adopted.");
        } else {
            db_transaction(function () use ($request, $note) {
                db_exec(
                    "UPDATE adoption_requests SET status = 'approved', admin_note = ?, updated_at = ? WHERE id = ?",
                    [$note ?: 'Congratulations! We will contact you to arrange the handover.', now(), $request['id']]
                );
                db_exec("UPDATE pets SET status = 'adopted', updated_at = ? WHERE id = ?", [now(), $request['pet_id']]);
                db_exec(
                    "UPDATE adoption_requests SET status = 'rejected', admin_note = ?, updated_at = ?
                     WHERE pet_id = ? AND id <> ? AND status = 'pending'",
                    ["{$request['pet_name']} has been adopted by another family.", now(), $request['pet_id'], $request['id']]
                );
            });
            send_mail(
                $request['user_email'],
                "Your adoption request for {$request['pet_name']} was approved!",
                "Hi {$request['user_name']},\n\nGreat news - your request to adopt {$request['pet_name']} has been approved.\n"
                . ($note ? "\nNote from our team: {$note}\n" : '')
                . "\nWe'll call you shortly to arrange the handover.\n\n- The PetSmart team"
            );
            flash('success', "Approved! {$request['pet_name']} is now marked as adopted by {$request['user_name']}. Other pending requests were declined.");
        }
    } elseif ($action === 'reject') {
        db_exec(
            "UPDATE adoption_requests SET status = 'rejected', admin_note = ?, updated_at = ? WHERE id = ?",
            [$note ?: null, now(), $request['id']]
        );
        send_mail(
            $request['user_email'],
            "Update on your adoption request for {$request['pet_name']}",
            "Hi {$request['user_name']},\n\nThank you for your interest in {$request['pet_name']}. "
            . "Unfortunately we can't proceed with your request this time.\n"
            . ($note ? "\nNote from our team: {$note}\n" : '')
            . "\nPlease have a look at our other pets - we'd love to help you find a match.\n\n- The PetSmart team"
        );
        flash('success', "Request from {$request['user_name']} was declined.");
    }
    redirect_back('admin/adoptions.php');
}

$status = query('status', 'pending');
$petId = query_int('pet');
$where = [];
$params = [];
if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $status;
} else {
    $status = '';
}
if ($petId) {
    $where[] = 'a.pet_id = ?';
    $params[] = $petId;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 20;
$total = (int) db_value("SELECT COUNT(*) FROM adoption_requests a {$whereSql}", $params);
[$page, $pages, $offset] = paginate($total, $perPage, query_int('page', 1));
$requests = db_all(
    "SELECT a.*, p.name AS pet_name, p.image AS pet_image, p.status AS pet_status,
            u.name AS user_name, u.email AS user_email
     FROM adoption_requests a JOIN pets p ON p.id = a.pet_id JOIN users u ON u.id = a.user_id
     {$whereSql} ORDER BY a.created_at DESC, a.id DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$homeTypes = ['apartment' => 'Apartment', 'house' => 'House with yard', 'farm' => 'Farm / rural', 'other' => 'Other'];

$pageTitle = 'Adoption requests';
$activeNav = 'adoptions';
require __DIR__ . '/inc/header.php';
?>
<ul class="nav nav-pills mb-3">
    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Withdrawn', 'all' => 'All'] as $key => $label): ?>
        <li class="nav-item"><a class="nav-link <?= ($status === $key || ($key === 'all' && $status === '')) ? 'active' : '' ?>" href="<?= e(url('admin/adoptions.php', ['status' => $key, 'pet' => $petId ?: ''])) ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
</ul>

<?php if (!$requests): ?>
    <div class="card m-b-30"><div class="card-body text-muted text-center py-5">No requests here.</div></div>
<?php endif; ?>

<?php foreach ($requests as $r): ?>
    <div class="card m-b-30">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="d-flex align-items-center mb-2">
                        <img class="thumb-sm mr-3" src="<?= e(image_url($r['pet_image'])) ?>" alt="">
                        <div>
                            <h5 class="mb-0"><?= e($r['user_name']) ?> &rarr; <a href="<?= e(url('admin/pet-edit.php', ['id' => $r['pet_id']])) ?>"><?= e($r['pet_name']) ?></a> <?= status_pill($r['status']) ?></h5>
                            <small class="text-muted">
                                <a href="mailto:<?= e($r['user_email']) ?>"><?= e($r['user_email']) ?></a> · <?= e($r['phone']) ?>
                                · <?= e($homeTypes[$r['home_type']] ?? $r['home_type']) ?>
                                · <?= $r['other_pets'] ? 'Has other pets' : 'No other pets' ?>
                                · <?= e(format_date($r['created_at'], 'M j, Y g:i A')) ?>
                            </small>
                        </div>
                    </div>
                    <?php if ($r['message']): ?><p class="message-body mb-2"><?= e($r['message']) ?></p><?php endif; ?>
                    <?php if ($r['admin_note']): ?><p class="mb-0"><small class="text-muted">Note to adopter: <?= e($r['admin_note']) ?></small></p><?php endif; ?>
                </div>
                <div class="col-md-4">
                    <?php if ($r['status'] === 'pending'): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <div class="form-group">
                                <label class="sr-only" for="note-<?= (int) $r['id'] ?>">Note to adopter</label>
                                <textarea class="form-control" id="note-<?= (int) $r['id'] ?>" name="admin_note" rows="2" maxlength="255" placeholder="Optional note to the adopter"></textarea>
                            </div>
                            <button class="btn btn-success btn-sm" name="action" value="approve" type="submit" <?= $r['pet_status'] === 'adopted' ? 'disabled' : '' ?>><i class="mdi mdi-check"></i> Approve</button>
                            <button class="btn btn-outline-danger btn-sm" name="action" value="reject" type="submit"><i class="mdi mdi-close"></i> Decline</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?= admin_pagination('admin/adoptions.php', $page, $pages, ['status' => $status ?: 'all', 'pet' => $petId ?: '']) ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
