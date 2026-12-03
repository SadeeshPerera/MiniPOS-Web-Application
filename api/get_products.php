<?php
/**
 * api/get_products.php
 * ----------------------------------------------------------------------------
 * GET endpoint that fetches all products from the `products` table
 * and returns them as a JSON array for the POS Terminal and Inventory views.
 */

header('Content-Type: application/json; charset=UTF-8');

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Method not allowed. Use GET.'
    ]);
    exit();
}

require_once __DIR__ . '/db_connect.php';

try {
    $sql = "SELECT id, name, price, category, stock, image_url FROM products ORDER BY id ASC";
    $result = $conn->query($sql);

    $products = [];
    while ($row = $result->fetch_assoc()) {
        // Cast numeric fields so JavaScript receives true numbers in JSON
        $products[] = [
            'id'        => (int) $row['id'],
            'name'      => $row['name'],
            'price'     => (float) $row['price'],
            'category'  => $row['category'],
            'stock'     => (int) $row['stock'],
            'image_url' => $row['image_url'] ?? ''
        ];
    }

    echo json_encode($products);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Failed to fetch products from database.'
    ]);
}
