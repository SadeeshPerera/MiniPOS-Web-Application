<?php
/**
 * signup.php
 * ----------------------------------------------------------------------------
 * Displays the user registration form and any validation feedback returned
 * by `signup.inc.php`.
 */

session_start();

// Logged-in users don't need to register again
if (isset($_SESSION['user_id'])) {
    header('Location: pos.php');
    exit();
}

$errorCode = $_GET['error'] ?? '';
$errorText = '';

switch ($errorCode) {
    case 'emptyinput':
        $errorText = 'Please fill in all fields.';
        break;
    case 'invaliduid':
        $errorText = 'Username must be 3–50 characters using only letters, numbers, or underscores.';
        break;
    case 'invalidemail':
        $errorText = 'Please enter a valid email address.';
        break;
    case 'shortpassword':
        $errorText = 'Password must be at least 6 characters long.';
        break;
    case 'passwordmismatch':
        $errorText = 'Passwords do not match.';
        break;
    case 'usertaken':
        $errorText = 'Username or email is already registered.';
        break;
    case 'dberror':
        $errorText = 'Database connection error. Ensure MySQL is running and database.sql is imported.';
        break;
}

include_once 'header.php';
?>

<div class="form">
  <h1>Register</h1>

  <?php if ($errorText !== ''): ?>
    <div class="alert-error"><?= htmlspecialchars($errorText) ?></div>
  <?php endif; ?>

  <form action="signup.inc.php" method="post">
    <input type="text" id="usern" name="uid" placeholder="Username" required>
    <input type="email" id="em" name="email" placeholder="Email" required>
    <input type="password" id="password" name="psw" placeholder="Password (min. 6 chars)" required>
    <input type="password" id="password_repeat" name="pswr" placeholder="Re-Enter the Password" required>

    <input type="submit" value="Register">
  </form>

  <p>Already have an account? <a href="login.php">Log in</a></p>
</div>

<?php
include_once 'footer.php';
?>
