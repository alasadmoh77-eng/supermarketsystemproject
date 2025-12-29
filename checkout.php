<?php
// api/checkout.php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (empty($input['items'])) {
    echo json_encode(['error' => 'السلة فارغة']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // 1. Create Sale
    $invoice_no = date('YmdHis') . rand(100,999);
    $total = $input['total'];
    $discount = $input['discount'] ?? 0;
    
    $stmt = $pdo->prepare("INSERT INTO sales (invoice_no, user_id, total_amount, discount, payment_method) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$invoice_no, $_SESSION['user_id'], $total, $discount, $input['paymentMethod']]);
    $sale_id = $pdo->lastInsertId();
    
    // 2. Add Items & Deduct Stock
    $stmtItem = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, total) VALUES (?, ?, ?, ?, ?)");
    $stmtStock = $pdo->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?");
    $stmtMovement = $pdo->prepare("INSERT INTO stock_movements (product_id, user_id, type, qty, reason) VALUES (?, ?, 'sale', ?, ?)");

    // FIFO Update for Batches (Expiry) - Advanced
    // For simplicity in this step, we just deduct from batches ordered by expiry date.
    $stmtBatchSearch = $pdo->prepare("SELECT id, qty_remaining FROM product_batches WHERE product_id = ? AND qty_remaining > 0 ORDER BY expiry_date ASC");
    $stmtBatchUpdate = $pdo->prepare("UPDATE product_batches SET qty_remaining = qty_remaining - ? WHERE id = ?");

    foreach ($input['items'] as $item) {
        // Add Sale Item
        $itemTotal = $item['qty'] * $item['price'];
        $stmtItem->execute([$sale_id, $item['id'], $item['qty'], $item['price'], $itemTotal]);
        
        // Deduct from Main Stock
        $stmtStock->execute([$item['qty'], $item['id']]);

        // Record Movement
        $stmtMovement->execute([$item['id'], $_SESSION['user_id'], $item['qty'], "بيع فاتورة #$invoice_no"]);

        // Handle Batches (FIFO)
        $qtyToDeduct = $item['qty'];
        $stmtBatchSearch->execute([$item['id']]);
        
        while ($qtyToDeduct > 0 && $batch = $stmtBatchSearch->fetch()) {
            if ($batch['qty_remaining'] >= $qtyToDeduct) {
                // This batch satisfies the rest
                $stmtBatchUpdate->execute([$qtyToDeduct, $batch['id']]);
                $qtyToDeduct = 0;
            } else {
                // Consume this batch fully
                $deduct = $batch['qty_remaining'];
                $stmtBatchUpdate->execute([$deduct, $batch['id']]);
                $qtyToDeduct -= $deduct;
            }
        }
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'invoice_no' => $invoice_no]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['error' => $e->getMessage()]);
}
?>
