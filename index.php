<?php
/**
 * index.php
 * ----------------------------------------------------------------------------
 * Entry point router:
 * - Logged-in users are redirected straight to `pos.php`.
 * - Unauthenticated guests are redirected to `login.php`.
 */

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: pos.php');
    exit();
} else {
    header('Location: login.php');
    exit();
}
