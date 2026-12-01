<?php
/**
 * Customer and admin authentication, plus login throttling.
 */

const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_LOCK_MINUTES = 15;

// ------------------------------------------------------------- customers ---
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = $_SESSION['user_id'] ?? null;
    $user = $id ? db_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
    if ($id && !$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
}

/** Redirect guests to the sign-in page, remembering where they wanted to go. */
function require_login(string $message = 'Please sign in to continue.'): array
{
    $user = current_user();
    if (!$user) {
        flash('info', $message);
        redirect('user/login.php', ['next' => current_path()]);
    }
    return $user;
}

// ---------------------------------------------------------------- admins ---
function current_admin(): ?array
{
    static $admin = false;
    if ($admin !== false) {
        return $admin;
    }
    $id = $_SESSION['admin_id'] ?? null;
    $admin = $id ? db_one('SELECT * FROM admins WHERE id = ?', [$id]) : null;
    if ($id && !$admin) {
        unset($_SESSION['admin_id']);
    }
    return $admin;
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    db_exec('UPDATE admins SET last_login_at = ? WHERE id = ?', [now(), $admin['id']]);
}

function logout_admin(): void
{
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        redirect('admin/index.php');
    }
    return $admin;
}

// ------------------------------------------------------------ throttling ---
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function too_many_attempts(string $scope, string $identifier): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_LOCK_MINUTES * 60);
    $count = (int) db_value(
        'SELECT COUNT(*) FROM login_attempts
         WHERE scope = ? AND attempted_at > ? AND (identifier = ? OR ip = ?)',
        [$scope, $since, strtolower($identifier), client_ip()]
    );
    return $count >= MAX_LOGIN_ATTEMPTS * 2
        || (int) db_value(
            'SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND attempted_at > ? AND identifier = ?',
            [$scope, $since, strtolower($identifier)]
        ) >= MAX_LOGIN_ATTEMPTS;
}

function record_failed_attempt(string $scope, string $identifier): void
{
    db_insert('login_attempts', [
        'scope'        => $scope,
        'identifier'   => strtolower(substr($identifier, 0, 190)),
        'ip'           => client_ip(),
        'attempted_at' => now(),
    ]);
    // Opportunistic cleanup of old rows.
    if (random_int(1, 20) === 1) {
        db_exec('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}

function clear_attempts(string $scope, string $identifier): void
{
    db_exec('DELETE FROM login_attempts WHERE scope = ? AND identifier = ?', [$scope, strtolower($identifier)]);
}
