<?php
/**
 * api/add_product.php
 * ----------------------------------------------------------------------------
 * POST endpoint that inserts a new product into the `products` table
 * using MySQLi prepared statements to prevent SQL injection.
 */

header('Content-Type: application/json; charset=UTF-8');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Method not allowed. Use POST.'
    ]);
    exit();
}

require_once __DIR__ . '/db_connect.php';

// Read JSON request body sent by Fetch API (fallback to $_POST if form-encoded)
$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);
if (!is_array($data)) {
    $data = $_POST;
}

$name     = trim($data['name'] ?? '');
$category = strtolower(trim($data['category'] ?? ''));
$price    = $data['price'] ?? null;
$stock    = $data['stock'] ?? null;
$imageUrl = trim($data['image_url'] ?? $data['image'] ?? '');

// Validate required fields
if ($name === '' || $category === '' || !is_numeric($price) || !is_numeric($stock)) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Please provide valid name, category, price, and stock quantity.'
    ]);
    exit();
}

$priceFloat = (float) $price;
$stockInt   = (int) $stock;

if ($priceFloat < 0 || $stockInt < 0) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Price and stock quantity cannot be negative.'
    ]);
    exit();
}

try {
    // Prepared statement protects against SQL injection
    $stmt = $conn->prepare(
        "INSERT INTO products (name, price, category, stock, image_url) VALUES (?, ?, ?, ?, ?)"
    );
    // Parameter types: s = string, d = double/float, s = string, i = integer, s = string
    $stmt->bind_param('sdsis', $name, $priceFloat, $category, $stockInt, $imageUrl);
    $stmt->execute();

    $newProductId = (int) $conn->insert_id;
    $stmt->close();

    http_response_code(201);
    echo json_encode([
        'status'  => 'success',
        'message' => 'Product added successfully.',
        'id'      => $newProductId
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Failed to save product to database.'
    ]);
}
