<?php
/**
 * Single-form version of the sliding auth layout (forgot / reset password).
 * Expects: $authTitle, $authPanelTitle, $authPanelText, $authForm (callable that echoes the form fields).
 */
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PETSMART | <?= e($authTitle) ?></title>
    <link rel="icon" href="<?= e(url('user/images/logo.png')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?= e(url('user/css/style_signup_signin.css')) ?>">
</head>
<body>
<div class="container single-mode">
    <a class="back-link" href="<?= e(url('user/login.php')) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to sign in</a>
    <div class="forms-container">
        <div class="signin-signup">
            <div class="sign-in-form-wrap">
                <?php ($authForm)($flashes); ?>
            </div>
        </div>
    </div>
    <div class="panels-container">
        <div class="panel left-panel">
            <div class="content">
                <h3><?= e($authPanelTitle) ?></h3>
                <p><?= e($authPanelText) ?></p>
            </div>
            <img src="<?= e(url('user/img/alt.png')) ?>" class="image" alt="">
        </div>
    </div>
</div>
</body>
</html>
