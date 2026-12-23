<?php

define('DB_HOST', '127.0.0.1');
define('DB_NAME', is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : 'success_stationary_demo');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Store / loyalty configuration
define('SITE_NAME', 'Success Stationary');
define('CURRENCY', 'RM');
define('POINTS_PER_RINGGIT', 1);
define('POINT_VALUE', 0.10);


function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Ensure out_for_delivery is in the status ENUM (idempotent migration)
            $pdo->exec("ALTER TABLE orders MODIFY COLUMN status
                ENUM('paid','processing','shipped','out_for_delivery','completed','cancelled')
                NOT NULL DEFAULT 'paid'");
        } catch (PDOException $e) {
            if ($pdo === null) {
                http_response_code(500);
                die('Database connection failed. Please verify app/database.php and that the '
                    . DB_NAME . ' database has been imported. (' . htmlspecialchars($e->getMessage()) . ')');
            }
            // ALTER TABLE failed (e.g. table not yet created) — safe to ignore
        }
    }
    return $pdo;
}
