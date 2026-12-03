<?php
/**
 * logout.php
 * ----------------------------------------------------------------------------
 * Destroys the active PHP session and redirects the user back to `login.php`.
 */

session_start();

// Clear all session variables
$_SESSION = [];

// Expire the session cookie in the browser if present
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy the server-side session
session_destroy();

header('Location: login.php?logged_out=1');
exit();
