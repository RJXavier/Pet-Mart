<?php
/**
 * Database access via PDO (MySQL or SQLite). Always use bound parameters.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $driver = config('db.driver', 'mysql');
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if ($driver === 'sqlite') {
            $path = config('db.sqlite_path');
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                config('db.host', '127.0.0.1'),
                (int) config('db.port', 3306),
                config('db.database', 'pet_smart')
            );
            $pdo = new PDO($dsn, config('db.username'), config('db.password'), $options);
        }
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        http_response_code(503);
        $hint = config('app.debug') ? '<p style="color:#888">' . e($e->getMessage()) . '</p>' : '';
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database unavailable</title></head>'
            . '<body style="font-family:Montserrat,Arial,sans-serif;text-align:center;padding:4rem 1rem;color:#312f3a">'
            . '<h1 style="color:#e32f2f">Database unavailable</h1>'
            . '<p>PetSmart could not connect to its database. Check <code>config.php</code> and make sure '
            . 'the database has been installed (see README.md).</p>' . $hint . '</body></html>';
        exit;
    }

    return $pdo;
}

function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_value(string $sql, array $params = [])
{
    $value = db_query($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

/** Run an UPDATE/DELETE and return affected row count. */
function db_exec(string $sql, array $params = []): int
{
    return db_query($sql, $params)->rowCount();
}

/** Insert a row from an associative array and return the new id. */
function db_insert(string $table, array $data): int
{
    $columns = array_keys($data);
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $table,
        implode(', ', $columns),
        implode(', ', array_map(fn ($c) => ':' . $c, $columns))
    );
    db_query($sql, $data);
    return (int) db()->lastInsertId();
}

/** Update a row by id from an associative array. */
function db_update(string $table, int $id, array $data): int
{
    $sets = implode(', ', array_map(fn ($c) => $c . ' = :' . $c, array_keys($data)));
    $data['id'] = $id;
    return db_exec("UPDATE {$table} SET {$sets} WHERE id = :id", $data);
}

/** Run a callback inside a transaction; rolls back on any exception. */
function db_transaction(callable $callback)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
