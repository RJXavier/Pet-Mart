<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

// Sign-out must be a POST with a CSRF token so other sites can't log users out.
if (!is_post()) {
    redirect('user/index.php');
}
verify_csrf();
logout_user();
flash('success', 'You have been signed out. See you soon!');
redirect('user/index.php');
