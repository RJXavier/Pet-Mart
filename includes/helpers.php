<?php
/**
 * General helpers: escaping, URLs, redirects, flash messages, CSRF, formatting.
 */

/** Escape a value for safe HTML output. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalize_path(string $path): string
{
    return rtrim(str_replace('\\', '/', $path), '/');
}

/**
 * URL path of the project root relative to the web server, e.g. "/PetSmart"
 * (or "" when the project is served from the document root).
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $configured = (string) config('app.url', '');
    if ($configured !== '') {
        $path = parse_url($configured, PHP_URL_PATH) ?: '';
        return $base = rtrim($path, '/');
    }

    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root    = realpath(ROOT_PATH) ?: ROOT_PATH;
    $docRoot = normalize_path($docRoot);
    $root    = normalize_path($root);

    if ($docRoot !== '' && stripos($root, $docRoot) === 0) {
        $relative = trim(substr($root, strlen($docRoot)), '/');
        if ($relative === '') {
            return $base = '';
        }
        $segments = array_map('rawurlencode', explode('/', $relative));
        return $base = '/' . implode('/', $segments);
    }

    // Fallback: derive from the script path (works for most Alias setups).
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $file   = normalize_path(realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    if ($file !== '' && stripos($file, $root) === 0) {
        $relFile = substr($file, strlen($root)); // e.g. /user/index.php
        if ($relFile !== '' && substr($script, -strlen($relFile)) === $relFile) {
            return $base = rtrim(substr($script, 0, -strlen($relFile)), '/');
        }
    }
    return $base = '';
}

/** Build an app URL: url('user/store.php', ['q' => 'food']). */
function url(string $path = '', array $query = []): string
{
    $url = base_path() . '/' . ltrim($path, '/');
    $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
    if ($query) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
    }
    return $url;
}

/** URL for an image stored as a project-relative path, with a placeholder fallback. */
function image_url(?string $path, string $fallback = 'user/img/logo.png'): string
{
    $path = trim((string) $path);
    if ($path === '' || !is_file(ROOT_PATH . '/' . $path)) {
        $path = $fallback;
    }
    return url($path);
}

/** Current request path relative to the project root, e.g. "user/cart.php?x=1". */
function current_path(): string
{
    $uri  = $_SERVER['REQUEST_URI'] ?? '/';
    $base = base_path();
    if ($base !== '' && stripos($uri, $base) === 0) {
        $uri = substr($uri, strlen($base));
    }
    return ltrim($uri, '/');
}

/** Only allow redirects to paths inside this app (prevents open redirects). */
function safe_next(?string $next, string $default): string
{
    $next = trim((string) $next);
    if (
        $next === ''
        || preg_match('#^[a-z][a-z0-9+.-]*:#i', $next)
        || strpos($next, '//') !== false
        || strpos($next, '\\') !== false
        || strpos($next, '..') !== false
    ) {
        return $default;
    }
    return ltrim($next, '/');
}

function redirect(string $path, array $query = []): void
{
    header('Location: ' . url($path, $query));
    exit;
}

function redirect_back(string $fallback): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed string from POST. */
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Trimmed string from GET. */
function query(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function query_int(string $key, int $default = 0): int
{
    $value = $_GET[$key] ?? null;
    return is_string($value) && ctype_digit($value) ? (int) $value : $default;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

// --------------------------------------------------------------- flashes ---
/** Queue a plain-text message for the next page (escaped automatically). */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => e($message)];
}

/** Queue a message containing trusted, server-built HTML. Never pass user input. */
function flash_html(string $type, string $html): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $html];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

/** Remember submitted form values so they can be re-filled after a redirect. */
function remember_input(array $except = ['password', 'password_confirmation', 'current_password', 'csrf_token']): void
{
    $_SESSION['_old'] = array_diff_key($_POST, array_flip($except));
}

function old(string $key, $default = ''): string
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }
    $value = $old[$key] ?? $default;
    return is_scalar($value) ? (string) $value : '';
}

// ------------------------------------------------------------------ CSRF ---
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Abort the request unless it carries a valid CSRF token. */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abort(419, 'Your session expired. Please go back, refresh the page and try again.');
    }
}

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $titles = [403 => 'Access denied', 404 => 'Page not found', 419 => 'Session expired', 500 => 'Server error'];
    $title = $titles[$code] ?? 'Error';
    $message = $message ?: ($code === 404 ? "We couldn't find what you were looking for." : 'Something went wrong.');
    $GLOBALS['error_code'] = $code;
    $GLOBALS['error_title'] = $title;
    $GLOBALS['error_message'] = $message;
    require ROOT_PATH . '/user/partials/error.php';
    exit;
}

// ------------------------------------------------------------ formatting ---
function money($amount): string
{
    return config('app.currency', 'Tk') . ' ' . number_format((float) $amount, 2);
}

function format_date(?string $value, string $format = 'M j, Y'): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : '';
}

function str_limit(?string $value, int $limit = 100): string
{
    $value = trim((string) $value);
    if (mb_strlen($value) <= $limit) {
        return $value;
    }
    return rtrim(mb_substr($value, 0, $limit - 1)) . '…';
}

function slugify(string $text): string
{
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $text !== '' ? $text : 'item';
}

function pet_age(int $months): string
{
    if ($months < 12) {
        return $months . ' month' . ($months === 1 ? '' : 's');
    }
    $years = intdiv($months, 12);
    $rest = $months % 12;
    $label = $years . ' year' . ($years === 1 ? '' : 's');
    return $rest ? $label . ' ' . $rest . ' mo' : $label;
}

function stars(float $rating): string
{
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="fas fa-star"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $html .= '<i class="far fa-star"></i>';
        }
    }
    return '<span class="stars" aria-label="' . e(number_format($rating, 1)) . ' out of 5">' . $html . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters ?: '?';
}

/** Label + CSS modifier for order / adoption / pet statuses. */
function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

// ------------------------------------------------------------ pagination ---
/** Returns [page, pages, offset]. */
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $perPage];
}

function pagination_links(string $path, int $page, int $pages, array $params = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $params['page'] = $i;
        $html .= $i === $page
            ? '<span class="current" aria-current="page">' . $i . '</span>'
            : '<a href="' . e(url($path, $params)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

// ------------------------------------------------------------ validation ---
function valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 190;
}

/** Returns an error message or null when the password is acceptable. */
function password_problem(string $password, string $confirmation): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    if ($password !== $confirmation) {
        return 'Passwords do not match.';
    }
    return null;
}

/** Status pill for the admin panel. */
function status_pill(string $status): string
{
    return '<span class="status-pill status-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function is_local_request(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/** Bootstrap-styled pagination for the admin panel. */
function admin_pagination(string $path, int $page, int $pages, array $params = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav aria-label="Pagination"><ul class="pagination justify-content-center mb-0">';
    for ($i = 1; $i <= $pages; $i++) {
        $params['page'] = $i;
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '">'
            . '<a class="page-link" href="' . e(url($path, $params)) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}
