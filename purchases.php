<?php
include 'includes/header.php';
requireAdmin();

// Handle New Purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'])) die("CSRF Error");

    $supplier_id = $_POST['supplier_id'];
    $product_id = $_POST['product_id'];
    $qty = (int)$_POST['qty'];
    $cost = (float)$_POST['cost_price'];
    $expiry = $_POST['expiry_date'];

    if ($qty > 0 && $product_id) {
        try {
            $pdo->beginTransaction();

            // 1. Create Purchase Record (Simplified: 1 item per invoice for this Basic UI)
            $stmt = $pdo->prepare("INSERT INTO purchases (supplier_id, user_id, total) VALUES (?, ?, ?)");
            $stmt->execute([$supplier_id, $_SESSION['user_id'], $qty * $cost]);
            $purchase_id = $pdo->lastInsertId();

            // 2. Add Item
            $stmtItem = $pdo->prepare("INSERT INTO purchase_items (purchase_id, product_id, qty, cost_price) VALUES (?, ?, ?, ?)");
            $stmtItem->execute([$purchase_id, $product_id, $qty, $cost]);

            // 3. Update Product Stock & Cost
            $stmtProd = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ?, cost_price = ? WHERE id = ?");
            $stmtProd->execute([$qty, $cost, $product_id]);

            // 4. Create Batch (Expiry)
            $stmtBatch = $pdo->prepare("INSERT INTO product_batches (product_id, supplier_id, expiry_date, qty_original, qty_remaining) VALUES (?, ?, ?, ?, ?)");
            $stmtBatch->execute([$product_id, $supplier_id, $expiry, $qty, $qty]);

            // 5. Audit Movement
            $stmtMov = $pdo->prepare("INSERT INTO stock_movements (product_id, user_id, type, qty, reason) VALUES (?, ?, 'purchase', ?, ?)");
            $stmtMov->execute([$product_id, $_SESSION['user_id'], $qty, "فاتورة شراء #$purchase_id"]);

            $pdo->commit();
            redirect('purchases.php', 'تم تسجيل عملية الشراء وإضافة المخزون');
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
        }
    }
}

$suppliers = $pdo->query("SELECT * FROM suppliers")->fetchAll();
$products = $pdo->query("SELECT * FROM products")->fetchAll();
$recent = $pdo->query("SELECT p.*, s.name as supplier_name, u.full_name FROM purchases p LEFT JOIN suppliers s ON p.supplier_id = s.id JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 10")->fetchAll();
?>

<h1>إدارة المشتريات (توهيد المخزون)</h1>

<div class="card mb-4">
    <h3>تسجيل فاتورة جديدة</h3>
    <form method="POST" class="grid-4" style="align-items: end;">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        
        <div class="form-group">
            <label>المورد</label>
            <select name="supplier_id" class="form-control" required>
                <?php foreach($suppliers as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= $s['name'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>المنتج</label>
            <select name="product_id" class="form-control" required>
                <?php foreach($products as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= $p['name'] ?> (<?= $p['stock_qty'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>الكمية</label>
            <input type="number" name="qty" class="form-control" min="1" required>
        </div>

        <div class="form-group">
            <label>سعر التكلفة (للقطعة)</label>
            <input type="number" name="cost_price" step="0.01" class="form-control" required>
        </div>

        <div class="form-group">
            <label>تاريخ الصلاحية</label>
            <input type="date" name="expiry_date" class="form-control" required value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary w-100">حفظ وإضافة للمخزون</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>آخر عمليات التوريد</h3>
    <table class="table">
        <thead>
            <tr>
                <th>رقم العملية</th>
                <th>المورد</th>
                <th>الموظف</th>
                <th>التكلفة الاجمالية</th>
                <th>التاريخ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($recent as $r): ?>
            <tr>
                <td>#<?= $r['id'] ?></td>
                <td><?= htmlspecialchars($r['supplier_name']) ?></td>
                <td><?= htmlspecialchars($r['full_name']) ?></td>
                <td><?= number_format($r['total'], 2) ?></td>
                <td><?= formatDate($r['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>
