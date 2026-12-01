<?php
/**
 * Create (or reset the password of) an admin account from the command line.
 *
 *   php database/create-admin.php <username> "<Full Name>"
 *
 * You'll be prompted for the password.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/bootstrap.php';

$username = $argv[1] ?? '';
$name     = $argv[2] ?? $username;

if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
    fwrite(STDERR, "Usage: php database/create-admin.php <username> \"<Full Name>\"\n"
        . "Username: 3-60 letters, numbers, dots, dashes or underscores.\n");
    exit(1);
}

echo 'Password (min 8 chars, letters + numbers): ';
$password = trim((string) fgets(STDIN));
echo 'Confirm password: ';
$confirm = trim((string) fgets(STDIN));

if ($problem = password_problem($password, $confirm)) {
    fwrite(STDERR, $problem . "\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = db_one('SELECT id FROM admins WHERE username = ?', [$username]);
if ($existing) {
    db_update('admins', (int) $existing['id'], ['password_hash' => $hash, 'name' => $name]);
    echo "Password updated for admin '{$username}'.\n";
} else {
    db_insert('admins', [
        'username'      => $username,
        'name'          => $name,
        'password_hash' => $hash,
        'created_at'    => now(),
    ]);
    echo "Admin '{$username}' created.\n";
}
