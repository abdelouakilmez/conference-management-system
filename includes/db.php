<?php
/*
 * db.php — PDO database connection.
 * Call db() anywhere to get the same PDO object.
 */

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw errors
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // arrays with column names
                PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
            ]);
        } catch (PDOException $e) {
            // Never show the real error (it can contain credentials) to visitors
            error_log('Database connection failed: ' . $e->getMessage());
            service_unavailable('check config/config.php, start MySQL in XAMPP and import database/nexus_conference.sql.');
        }
    }

    return $pdo;
}

/**
 * Stops the page with a simple "service unavailable" message.
 * The technical hint is shown only in DEBUG_MODE (never to real visitors).
 */
function service_unavailable(string $developerHint): void // always ends the script with exit
{
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service unavailable</title></head>'
       . '<body style="font-family:sans-serif;padding:40px;background:#F7F8F5;color:#123C35">'
       . '<h1>NEXUS Conference</h1><p>The website cannot reach its data right now.</p>';
    if (DEBUG_MODE) {
        echo '<p style="color:#66736E">Developer hint: ' . htmlspecialchars($developerHint, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '</body></html>';
    exit;
}
