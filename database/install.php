<?php
/**
 * PetSmart installer (command line only).
 *
 *   php database/install.php            create tables + demo content
 *   php database/install.php --no-seed  create tables only
 *   php database/install.php --fresh    DROP all PetSmart tables first (destroys data!)
 *
 * The database driver and credentials come from config.php.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/bootstrap.php';

$args   = array_slice($argv, 1);
$fresh  = in_array('--fresh', $args, true);
$noSeed = in_array('--no-seed', $args, true);
$driver = config('db.driver', 'mysql');

echo "PetSmart installer ({$driver})\n";

// Create the MySQL database if it doesn't exist yet.
if ($driver === 'mysql') {
    $name = (string) config('db.database');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        fwrite(STDERR, "Invalid database name in config.php\n");
        exit(1);
    }
    $server = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', config('db.host'), (int) config('db.port', 3306)),
        config('db.username'),
        config('db.password'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "- database `{$name}` ready\n";
}

$pdo = db();

$tables = [
    'login_attempts', 'password_resets', 'contact_messages', 'reviews', 'order_items',
    'orders', 'adoption_requests', 'pets', 'products', 'categories', 'admins', 'users',
];

if ($fresh) {
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    }
    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS {$table}");
    }
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
    echo "- dropped existing tables\n";
}

/** Split a .sql file into statements (no semicolons inside our string literals). */
function sql_statements(string $file): array
{
    $sql = file_get_contents($file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $parts = preg_split('/;\s*(\r?\n|$)/', $sql);
    return array_values(array_filter(array_map('trim', $parts)));
}

$schema = __DIR__ . ($driver === 'sqlite' ? '/schema.sqlite.sql' : '/schema.mysql.sql');
foreach (sql_statements($schema) as $statement) {
    if (preg_match('/^(CREATE DATABASE|USE)\b/i', $statement)) {
        continue; // handled above using the configured database name
    }
    $pdo->exec($statement);
}
echo "- tables created\n";

if (!$noSeed) {
    if ((int) db_value('SELECT COUNT(*) FROM categories') === 0) {
        foreach (sql_statements(__DIR__ . '/seed.sql') as $statement) {
            $pdo->exec($statement);
        }
        echo "- demo content added\n";
    } else {
        echo "- demo content skipped (store already has data)\n";
    }
}

if ((int) db_value('SELECT COUNT(*) FROM admins') === 0) {
    echo "\nNo admin account yet. Open /admin/ in your browser to create the first one.\n";
}
echo "\nDone.\n";
