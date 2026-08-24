<?php
/**
 * config/database.php
 * Returns a shared PDO connection. All errors are caught and logged to
 * logs/database.log rather than being exposed to the visitor.
 */

function db(): PDO {
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, // real prepared statements — SQL injection protection
        ]);
        return $pdo;
    } catch (PDOException $e) {
        khs_log('database', 'Connection failed: ' . $e->getMessage());
        http_response_code(500);
        if (APP_DEBUG) {
            die('<h1>Database connection failed</h1><p>' . htmlspecialchars($e->getMessage()) . '</p><p>See logs/database.log</p>');
        }
        die('<h1>Service temporarily unavailable</h1><p>Please try again shortly.</p>');
    }
}

/**
 * Run a query safely, logging (and re-throwing as a friendly message)
 * on failure instead of letting raw SQL errors reach the browser.
 */
function db_query(string $sql, array $params = []): PDOStatement {
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        khs_log('database', 'Query failed: ' . $e->getMessage(), ['sql' => $sql]);
        throw new RuntimeException('A database error occurred. It has been logged for review.');
    }
}
