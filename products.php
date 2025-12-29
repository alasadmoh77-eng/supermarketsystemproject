<?php
include 'includes/header.php';
requireAdmin();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'])) die("CSRF Error");
    
    $action = $_POST['action'];
    $name = sanitize($_POST['name']);
    $barcode = sanitize($_POST['barcode']);
    $category_id = (int)$_POST['category_id'];
    $cost_price = (float)$_POST['cost_price'];
    $sell_price = (float)$_POST['sell_price'];
    $min_stock = (int)$_POST['min_stock'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO products (name, barcode, category_id, cost_price, sell_price, min_stock) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $barcode, $category_id, $cost_price, $sell_price, $min_stock]);
            logAction($pdo, 'add_product', "أضاف المنتج: $name");
            redirect('products.php', 'تم إضافة المنتج بنجاح');
        } elseif ($action === 'edit' && $id) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, barcode=?, category_id=?, cost_price=?, sell_price=?, min_stock=? WHERE id=?");
            $stmt->execute([$name, $barcode, $category_id, $cost_price, $sell_price, $min_stock, $id]);
            logAction($pdo, 'edit_product', "عدل المنتج: $name");
            redirect('products.php', 'تم تعديل المنتج بنجاح');
        } elseif ($action === 'delete' && $id) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
            $stmt->execute([$id]);
            logAction($pdo, 'delete_product', "حذف المنتج رقم: $id");
            redirect('products.php', 'تم حذف المنتج');
        }
    } catch (PDOException $e) {
        $error = "خطأ في قاعدة البيانات: " . $e->getMessage(); // In prod, check for duplicate entry code 23000
        if ($e->getCode() == 23000) $error = "الباركود موجود مسبقاً!";
        echo "<script>alert('$error');</script>";
    }
}

// Fetch Data
$search = $_GET['search'] ?? '';
$query = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.name LIKE ? OR p.barcode LIKE ?";
$stmt = $pdo->prepare($query);
$stmt->execute(["%$search%", "%$search%"]);
$products = $stmt->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>

<div class="d-flex justify-between align-center" style="margin-bottom: 2rem;">
    <div>
        <h1>إدارة المنتجات</h1>
        <p class="text-muted">إضافة وتعديل وحذف المنتجات</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addModal')">+ إضافة منتج جديد</button>
</div>

<div class="card">
    <div class="form-group">
        <input type="text" class="form-control" placeholder="بحث عن منتج..." value="<?= htmlspecialchars($search) ?>" 
        onkeyup="if(event.key === 'Enter') window.location.href='?search='+this.value">
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>الباركود</th>
                    <th>اسم المنتج</th>
                    <th>القسم</th>
                    <th>السعر (بيع)</th>
                    <th>المخزون</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($products as $p): ?>
                <tr>
                    <td><?= $p['barcode'] ?></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['category_name'] ?? '-') ?></td>
                    <td><?= number_format($p['sell_price'], 2) ?></td>
                    <td>
                        <span class="badge <?= $p['stock_qty'] <= $p['min_stock'] ? 'error' : 'success' ?>" 
                              style="color: <?= $p['stock_qty'] <= $p['min_stock'] ? 'var(--danger)' : 'var(--primary-color)' ?>">
                            <?= $p['stock_qty'] ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick='editProduct(<?= json_encode($p) ?>)'>تعديل</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد؟');">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn btn-sm btn-danger">حذف</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Template (Hidden by default) -->
<div id="productModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div class="card" style="width: 500px; max-width: 90%;">
        <div class="d-flex justify-between align-center mb-4">
            <h3 id="modalTitle">منتج جديد</h3>
            <button onclick="closeModal('productModal')" style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="productId">

            <div class="form-group">
                <label>الباركود</label>
                <input type="text" name="barcode" id="p_barcode" class="form-control" required>
            </div>
            <div class="form-group">
                <label>اسم المنتج</label>
                <input type="text" name="name" id="p_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>القسم</label>
                <select name="category_id" id="p_category" class="form-control">
                    <?php foreach($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="d-flex gap-4">
                <div class="form-group" style="flex:1">
                    <label>سعر الشراء</label>
                    <input type="number" step="0.01" name="cost_price" id="p_cost" class="form-control" required>
                </div>
                <div class="form-group" style="flex:1">
                    <label>سعر البيع</label>
                    <input type="number" step="0.01" name="sell_price" id="p_sell" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>حد التنبيه (Low Stock)</label>
                <input type="number" name="min_stock" id="p_min" class="form-control" value="5">
            </div>

            <div class="text-center" style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary w-100">حفظ البيانات</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('productModal').style.display = 'flex';
    document.getElementById('formAction').value = 'add';
    document.getElementById('modalTitle').innerText = 'إضافة منتج';
    document.getElementById('p_barcode').value = '';
    document.getElementById('p_name').value = '';
    document.getElementById('p_cost').value = '';
    document.getElementById('p_sell').value = '';
}

function closeModal() {
    document.getElementById('productModal').style.display = 'none';
}

function editProduct(p) {
    openModal();
    document.getElementById('formAction').value = 'edit';
    document.getElementById('productId').value = p.id;
    document.getElementById('modalTitle').innerText = 'تعديل منتج';
    
    document.getElementById('p_barcode').value = p.barcode;
    document.getElementById('p_name').value = p.name;
    document.getElementById('p_category').value = p.category_id;
    document.getElementById('p_cost').value = p.cost_price;
    document.getElementById('p_sell').value = p.sell_price;
    document.getElementById('p_min').value = p.min_stock;
}
</script>

<?php include 'includes/footer.php'; ?>
