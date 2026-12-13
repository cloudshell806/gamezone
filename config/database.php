<?php
/**
 * =====================================================================
 *  GAMEZONE - Database layer (PDO singleton)
 *  File: config/database.php
 *  All queries in the app go through db() and use prepared statements
 *  to prevent SQL injection.
 * =====================================================================
 */

declare(strict_types=1);

/**
 * Return the shared PDO connection (creates it on first call).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        error_log('GameZone DB error: ' . $e->getMessage());
        if (DEBUG_MODE) {
            die('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        // Actionable, password-free diagnostics (also logged in full).
        $target = htmlspecialchars(
            sprintf('%s:%s / db "%s" / user "%s"', DB_HOST, DB_PORT, DB_NAME, DB_USER),
            ENT_QUOTES,
            'UTF-8'
        );
        $hint = '';
        if (str_contains($e->getMessage(), 'Unknown database')) {
            $hint = 'The database does not exist yet — import database/gamezone.sql in phpMyAdmin.';
        } elseif (str_contains($e->getMessage(), 'Connection refused') || str_contains($e->getMessage(), 'server')) {
            $hint = 'MySQL is not running — start MySQL in the XAMPP Control Panel.';
        } elseif (str_contains($e->getMessage(), 'Access denied')) {
            $hint = 'Wrong username/password — XAMPP default is root with an empty password (config/config.php).';
        } else {
            $hint = 'Check config/config.php credentials and import database/gamezone.sql.';
        }
        die(
            'Database connection failed (' . $target . '). '
            . $hint
            . ' Full error: storage/logs/php-error.log'
        );
    }

    return $pdo;
}

/**
 * Run a prepared statement with optional bindings and return the statement.
 */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Fetch a single row (or null).
 */
function qRow(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/**
 * Fetch all rows.
 */
function qAll(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/**
 * Fetch a single scalar value.
 */
function qVal(string $sql, array $params = [], mixed $default = null): mixed
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? $default : $v;
}
