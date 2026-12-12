<?php
/*
 * init.php — loaded at the top of every page.
 * Starts the session, loads the configuration, the database
 * connection and the helper functions.
 */

require_once __DIR__ . '/../config/config.php';

if (DEBUG_MODE) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// Secure session cookie: not readable by JavaScript, not sent by other sites
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_name('NEXUSSESSID');
session_start();

// Absolute path of the project folder (used for uploads)
define('ROOT_PATH', dirname(__DIR__));

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/conference.php';
