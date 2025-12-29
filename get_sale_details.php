<?php
// api/get_sale_details.php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$sale_id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("
        SELECT si.*, p.name as product_name, p.barcode 
        FROM sale_items si 
        JOIN products p ON si.product_id = p.id 
        WHERE si.sale_id = ?
    ");
    $stmt->execute([$sale_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($items);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
