<?php
/** Generic error page used by abort(). */
$pageTitle = $GLOBALS['error_title'] ?? 'Error';
require __DIR__ . '/header.php';
?>
<div class="container">
    <div class="empty-state">
        <i class="fas fa-paw" aria-hidden="true"></i>
        <h1 class="heading"><?= (int) ($GLOBALS['error_code'] ?? 500) ?></h1>
        <h3><?= e($GLOBALS['error_title'] ?? 'Error') ?></h3>
        <p><?= e($GLOBALS['error_message'] ?? '') ?></p>
        <p style="margin-top:1.5rem"><a class="btn" href="<?= e(url('user/index.php')) ?>">Back to home</a></p>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
