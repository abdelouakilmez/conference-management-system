<?php
/*
 * logout.php — ends the organizer session (POST + CSRF token only,
 * so another website cannot log the organizer out with a link).
 */
require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();

    session_start();
    flash('success', 'You have been logged out.');
}

redirect('login.php');
