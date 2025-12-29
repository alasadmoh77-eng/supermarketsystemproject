<?php
// api/search_product.php
require_once '../config/database.php';

header('Content-Type: application/json');

$query = $_GET['q'] ?? '';

if (strlen($query) < 1) {
    echo json_encode([]);
    exit;
}

// Search by Barcode Exact or Name match
$stmt = $pdo->prepare("SELECT id, name, barcode, sell_price, stock_qty FROM products WHERE barcode = ? OR name LIKE ? LIMIT 10");
$stmt->execute([$query, "%$query%"]);
$products = $stmt->fetchAll();

echo json_encode($products);
?>
