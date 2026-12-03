<?php
/**
 * api/db_connect.php
 * ----------------------------------------------------------------------------
 * Establishes a MySQLi connection to the `minipos_db` database using
 * standard XAMPP default credentials (localhost, root, empty password).
 * Returns a clean JSON error response if the connection fails.
 */

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';          // Default XAMPP MySQL password is empty
$db_name = 'minipos_db';

$conn = null;
$db_connect_error = null;

try {
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('The PHP mysqli extension is not enabled.');
    }

    // Enable exceptions on MySQLi errors for clean try/catch error handling
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    $db_connect_error = 'Database connection failed. Make sure MySQL is running in XAMPP and database.sql has been imported.';

    // Allow HTML pages (like login/signup) to display a friendly message if desired
    if (defined('DB_SILENT_ERROR') && DB_SILENT_ERROR === true) {
        $conn = null;
    } else {
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status'  => 'error',
            'message' => $db_connect_error
        ]);
        exit();
    }
}
