<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('admin/dashboard.php');
}
verify_csrf();
logout_admin();
flash('success', 'You have been logged out.');
redirect('admin/index.php');
