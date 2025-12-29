<?php
include 'includes/header.php';
requireAdmin();

// Handle New Stock Receipt
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'])) die("CSRF Error");
    
    $barcode = sanitize($_POST['barcode']);
    // Find Product ID
    $stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ?");
    $stmt->execute([$barcode]);
    $product_id = $stmt->fetchColumn();

    if(!$product_id) {
        echo "<script>alert('المنتج غير موجود (الباركود غير صحيح)'); window.location.href='stock.php';</script>";
        exit;
    }

    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $qty = (int)$_POST['qty'];
    $expiry_date = $_POST['expiry_date'];
    
    try {
        $pdo->beginTransaction();

        // 1. Add Batch
        $stmt = $pdo->prepare("INSERT INTO product_batches (product_id, supplier_id, expiry_date, qty_original, qty_remaining) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$product_id, $supplier_id, $expiry_date, $qty, $qty]);

        // 2. Update Product Total Stock
        $stmt = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?");
        $stmt->execute([$qty, $product_id]);

        // 3. Log Movement
        $stmt = $pdo->prepare("INSERT INTO stock_movements (product_id, user_id, type, qty, reason) VALUES (?, ?, 'purchase', ?, 'استلام مخزون جديد')");
        $stmt->execute([$product_id, $_SESSION['user_id'], $qty]);

        $pdo->commit();
        logAction($pdo, 'add_stock', "أضاف مخزون للمنتج $product_id بالكمية $qty");
        redirect('stock.php', 'تم إضافة المخزون بنجاح');

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "<script>alert('خطأ: " . $e->getMessage() . "');</script>";
    }
}

// Fetch Batches (with product info)
$query = "SELECT b.*, p.name as product_name, p.barcode, s.name as supplier_name 
          FROM product_batches b 
          JOIN products p ON b.product_id = p.id 
          LEFT JOIN suppliers s ON b.supplier_id = s.id 
          WHERE b.qty_remaining > 0
          ORDER BY b.expiry_date ASC";
$batches = $pdo->query($query)->fetchAll();

// Fetch Products & Suppliers for Form
$products = $pdo->query("SELECT id, name, barcode FROM products ORDER BY name")->fetchAll();
$suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-between align-center" style="margin-bottom: 2rem;">
    <div>
        <h1>المخزون والصلاحية</h1>
        <p class="text-muted">متابعة تواريخ انتهاء الصلاحية وإضافة مخزون جديد</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()">+ استلام بضاعة (إضافة مخزون)</button>
</div>

<!-- Stock Batches Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>المنتج</th>
                    <th>المورد</th>
                    <th>الكمية المتبقية</th>
                    <th>تاريخ الانتهاء</th>
                    <th>الحالة</th>
                    <th>تاريخ الاستلام</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($batches as $b): 
                    $days_left = (strtotime($b['expiry_date']) - time()) / (60 * 60 * 24);
                    $status_class = $days_left < 30 ? 'error' : ($days_left < 90 ? 'warning' : 'success');
                    $status_text = $days_left < 0 ? 'منتهي' : ($days_left < 30 ? 'قريب الانتهاء' : 'صالح');
                ?>
                <tr>
                    <td><?= $b['id'] ?></td>
                    <td><?= htmlspecialchars($b['product_name']) ?> <small>(<?= $b['barcode'] ?>)</small></td>
                    <td><?= htmlspecialchars($b['supplier_name'] ?? '-') ?></td>
                    <td class="font-bold"><?= $b['qty_remaining'] ?></td>
                    <td dir="ltr"><?= $b['expiry_date'] ?></td>
                    <td>
                        <span class="badge" style="
                            background-color: var(--<?= $status_class == 'error' ? 'danger' : ($status_class == 'warning' ? 'warning' : 'success') ?>);
                            color: #fff;">
                            <?= $status_text ?>
                        </span>
                    </td>
                    <td><?= date('Y-m-d', strtotime($b['received_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Stock Modal -->
<div id="stockModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div class="card" style="width: 500px; max-width: 90%;">
        <div class="d-flex justify-between align-center mb-4">
            <h3>استلام مخزون جديد</h3>
            <button onclick="closeModal()" style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

            <div class="form-group">
                <label>المنتج (اسم أو باركود)</label>
                <input list="products_list" name="barcode" class="form-control" placeholder="ابحث عن المنتج..." required>
                <datalist id="products_list">
                    <?php foreach($products as $p): ?>
                        <option value="<?= $p['barcode'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                    <?php endforeach; ?>
                </datalist>
                <small class="text-muted">اختر المنتج أو امسح الباركود</small>
            </div>

            <div class="form-group">
                <label>المورد (اختياري)</label>
                <select name="supplier_id" class="form-control">
                    <option value="">-- بدون مورد --</option>
                    <?php foreach($suppliers as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="d-flex gap-4">
                <div class="form-group" style="flex:1">
                    <label>الكمية المستلمة</label>
                    <input type="number" name="qty" class="form-control" min="1" required>
                </div>
                <div class="form-group" style="flex:1">
                    <label>تاريخ الانتهاء</label>
                    <input type="date" name="expiry_date" class="form-control" required>
                </div>
            </div>

            <div class="text-center" style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary w-100">حفظ وإضافة للمخزون</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('stockModal').style.display = 'flex';
}
function closeModal() {
    document.getElementById('stockModal').style.display = 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
