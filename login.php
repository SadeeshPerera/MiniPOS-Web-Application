<?php
/**
 * login.php
 * ----------------------------------------------------------------------------
 * Authenticates a user by username or email using MySQLi prepared statements
 * and `password_verify()`, then starts an authenticated PHP session.
 */

session_start();

// Redirect already logged-in users directly to the POS interface
if (isset($_SESSION['user_id'])) {
    header('Location: pos.php');
    exit();
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    define('DB_SILENT_ERROR', true);
    require_once __DIR__ . '/api/db_connect.php';

    if (!$conn) {
        $errorMessage = $db_connect_error;
    } else {
        $identifier = trim($_POST['fname'] ?? '');
        $password   = $_POST['passw'] ?? '';

        if ($identifier === '' || $password === '') {
            $errorMessage = 'Please enter both your username/email and password.';
        } else {
            try {
                // Look up user by either username or email using a prepared statement
                $stmt = $conn->prepare(
                    "SELECT id, username, email, password_hash FROM users WHERE username = ? OR email = ? LIMIT 1"
                );
                $stmt->bind_param('ss', $identifier, $identifier);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();

                // Verify password against stored bcrypt hash
                if ($user && password_verify($password, $user['password_hash'])) {
                    // Regenerate session ID to prevent session fixation attacks
                    session_regenerate_id(true);
                    $_SESSION['user_id']  = (int) $user['id'];
                    $_SESSION['username'] = $user['username'];

                    header('Location: pos.php');
                    exit();
                } else {
                    $errorMessage = 'Invalid email/username or password.';
                }
            } catch (Exception $e) {
                $errorMessage = 'Database error occurred. Please ensure database.sql is imported.';
            }
        }
    }
}

include_once 'header.php';
?>

<div class="form">
  <h1>Welcome To SKY System.</h1>

  <?php if (isset($_GET['signup']) && $_GET['signup'] === 'success'): ?>
    <div class="alert-success">Account registered successfully! Please log in below.</div>
  <?php endif; ?>

  <?php if (isset($_GET['logged_out'])): ?>
    <div class="alert-success">You have been logged out safely.</div>
  <?php endif; ?>

  <?php if ($errorMessage !== ''): ?>
    <div class="alert-error"><?= htmlspecialchars($errorMessage) ?></div>
  <?php endif; ?>

  <form action="login.php" method="post">
    <input type="text" id="name" name="fname" placeholder="Email / Username"
           value="<?= htmlspecialchars($_POST['fname'] ?? '') ?>" required>
    <input type="password" id="password" name="passw" placeholder="Password" required>

    <input type="submit" value="Login">
  </form>

  <p>New Here ? <a href="signup.php">Register</a></p>
</div>

<?php
include_once 'footer.php';
?>
