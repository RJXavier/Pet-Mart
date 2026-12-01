<?php
/**
 * Router for PHP's built-in development server:
 *
 *   php -S localhost:8000 router.php
 *
 * Applies the same protections as .htaccess (Apache) does.
 */
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

$blocked = '#^/(includes|database|storage)(/|$)|^/(config\.php|router\.php|README\.md)$|/\.|^/uploads/.*\.(php\d?|phtml|phar|html?|svg)$#i';
if (preg_match($blocked, $path) || strpos($path, '..') !== false) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

$file = __DIR__ . $path;
if ($path === '/' || is_dir($file)) {
    $index = rtrim($file, '/') . '/index.php';
    if (is_file($index)) {
        $_SERVER['SCRIPT_NAME'] = rtrim($path, '/') . '/index.php';
        $_SERVER['SCRIPT_FILENAME'] = $index;
        chdir(dirname($index));
        require $index;
        return true;
    }
    http_response_code(404);
    echo 'Not found';
    return true;
}

// Let the built-in server handle existing files (static assets and .php scripts).
if (is_file($file)) {
    return false;
}

http_response_code(404);
echo 'Not found';
return true;
