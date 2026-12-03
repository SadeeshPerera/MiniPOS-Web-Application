<?php
/**
 * api/checkout.php
 * ----------------------------------------------------------------------------
 * POST endpoint that processes a POS cart checkout inside a MySQL transaction.
 * Locks each purchased product row (`FOR UPDATE`), verifies sufficient stock,
 * and deducts purchased quantities atomically using prepared statements.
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

// Parse JSON cart payload: { "cart": [ { "id": 101, "qty": 2 }, ... ] }
$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);

if (!is_array($data) || empty($data['cart']) || !is_array($data['cart'])) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Cart is empty or invalid.'
    ]);
    exit();
}

// Aggregate quantities per product ID in case the same item appears multiple times
$quantitiesById = [];
foreach ($data['cart'] as $item) {
    $productId = isset($item['id']) ? (int) $item['id'] : 0;
    $qty       = isset($item['qty']) ? (int) $item['qty'] : 0;

    if ($productId <= 0 || $qty <= 0) {
        http_response_code(400);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Invalid product ID or quantity in cart.'
        ]);
        exit();
    }

    if (!isset($quantitiesById[$productId])) {
        $quantitiesById[$productId] = 0;
    }
    $quantitiesById[$productId] += $qty;
}

try {
    // Start database transaction so all stock updates succeed together or roll back together
    $conn->begin_transaction();

    // Lock product rows during transaction to prevent race conditions
    $checkStmt  = $conn->prepare("SELECT name, stock FROM products WHERE id = ? FOR UPDATE");
    $updateStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

    foreach ($quantitiesById as $productId => $requestedQty) {
        // 1. Check current stock in database
        $checkStmt->bind_param('i', $productId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $product = $result->fetch_assoc();

        if (!$product) {
            throw new RuntimeException("Product ID #{$productId} does not exist.");
        }

        $availableStock = (int) $product['stock'];
        if ($availableStock < $requestedQty) {
            throw new RuntimeException(
                "Insufficient stock for {$product['name']} (Available: {$availableStock}, Requested: {$requestedQty})."
            );
        }

        // 2. Deduct purchased quantity
        $updateStmt->bind_param('ii', $requestedQty, $productId);
        $updateStmt->execute();
    }

    $checkStmt->close();
    $updateStmt->close();

    // Commit all stock deductions permanently
    $conn->commit();

    echo json_encode([
        'status'  => 'success',
        'message' => 'Checkout completed and stock updated successfully.'
    ]);
} catch (RuntimeException $e) {
    // Validation / stock error: undo any partial changes in this transaction
    $conn->rollback();
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ]);
} catch (Exception $e) {
    // Unexpected database error: roll back safely
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Server error occurred while processing checkout.'
    ]);
}
