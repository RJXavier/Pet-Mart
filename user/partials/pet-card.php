<?php
/** Pet card. Expects $pet (row). */
$link = url('user/pet.php', ['id' => $pet['id']]);
?>
<article class="box">
    <?php if ($pet['status'] !== 'available'): ?>
        <span class="ribbon muted"><?= e(ucfirst($pet['status'])) ?></span>
    <?php endif; ?>
    <a class="thumb" href="<?= e($link) ?>">
        <img src="<?= e(image_url($pet['image'])) ?>" alt="<?= e($pet['name']) ?>, <?= e($pet['breed'] ?: $pet['species']) ?>" loading="lazy">
    </a>
    <h3><a href="<?= e($link) ?>"><?= e($pet['name']) ?></a></h3>
    <span class="meta">
        <?= e($pet['breed'] ?: ucfirst($pet['species'])) ?> &middot; <?= e(pet_age((int) $pet['age_months'])) ?> &middot; <?= e(ucfirst($pet['gender'])) ?>
    </span>
    <p><?= e(str_limit($pet['description'], 90)) ?></p>
    <div class="actions">
        <a href="<?= e($link) ?>" class="btn btn-small"><?= $pet['status'] === 'available' ? 'Adopt' : 'View' ?></a>
    </div>
</article>
