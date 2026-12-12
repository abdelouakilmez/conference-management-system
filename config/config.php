<?php
/*
 * NEXUS — configuration
 * ---------------------------------------------------------------
 * Edit these values to match your MySQL server.
 * XAMPP default: user "root" with an empty password.
 *
 * This folder is protected by config/.htaccess so the browser can
 * never download this file. On a real server, move the "config"
 * folder outside the public web root and update the path in
 * includes/init.php.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'nexus_conference');
define('DB_USER', 'root');
define('DB_PASS', '');

// Official slogan (brand identity, not editable from the dashboard)
define('SITE_SLOGAN', 'Connecting Research. Shaping Tomorrow.');

// Upload limits
define('MAX_CERTIFICATE_SIZE', 5 * 1024 * 1024); // 5 MB
define('MAX_PHOTO_SIZE', 3 * 1024 * 1024);       // 3 MB

// Show detailed PHP errors (set to false for a public server)
define('DEBUG_MODE', true);

// Timezone used for the countdown and the dates
date_default_timezone_set('Africa/Algiers');
