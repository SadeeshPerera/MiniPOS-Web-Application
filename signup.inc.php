<?php
/**
 * signup.inc.php
 * ----------------------------------------------------------------------------
 * Handles POST submissions from `signup.php`:
 * 1. Validates username, email, and matching passwords.
 * 2. Checks for duplicate username/email via a prepared statement.
 * 3. Hashes the password using `password_hash()` (bcrypt).
 * 4. Inserts the new user into `users` and redirects to `login.php`.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: signup.php');
    exit();
}

$username       = trim($_POST['uid'] ?? '');
$email          = trim($_POST['email'] ?? '');
$password       = $_POST['psw'] ?? '';
$passwordRepeat = $_POST['pswr'] ?? '';

// 1. Check for empty inputs
if ($username === '' || $email === '' || $password === '' || $passwordRepeat === '') {
    header('Location: signup.php?error=emptyinput');
    exit();
}

// 2. Validate username format (letters, numbers, underscores; 3 to 50 chars)
if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
    header('Location: signup.php?error=invaliduid');
    exit();
}

// 3. Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: signup.php?error=invalidemail');
    exit();
}

// 4. Enforce minimum password length
if (strlen($password) < 6) {
    header('Location: signup.php?error=shortpassword');
    exit();
}

// 5. Confirm passwords match
if ($password !== $passwordRepeat) {
    header('Location: signup.php?error=passwordmismatch');
    exit();
}

// 6. Connect to database
define('DB_SILENT_ERROR', true);
require_once __DIR__ . '/api/db_connect.php';

if (!$conn) {
    header('Location: signup.php?error=dberror');
    exit();
}

try {
    // 7. Check if username or email is already taken
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $checkStmt->bind_param('ss', $username, $email);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
        header('Location: signup.php?error=usertaken');
        exit();
    }

    // 8. Hash password securely and insert user record
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insertStmt = $conn->prepare(
        "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)"
    );
    $insertStmt->bind_param('sss', $username, $email, $passwordHash);
    $insertStmt->execute();
    $insertStmt->close();

    // Redirect to login page with success banner
    header('Location: login.php?signup=success');
    exit();
} catch (Exception $e) {
    header('Location: signup.php?error=dberror');
    exit();
}
