<?php
include 'includes/header.php';
requireAdmin();

// Handle Form Types
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'])) die("CSRF Error");
    
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    
    // Add Supplier
    if ($_POST['action'] === 'add') {
        $stmt = $pdo->prepare("INSERT INTO suppliers (name, phone, address) VALUES (?, ?, ?)");
        $stmt->execute([$name, $phone, $address]);
        header("Location: suppliers.php"); 
        exit;
    }
    
    // Delete
    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM suppliers WHERE id=?")->execute([$id]);
        header("Location: suppliers.php");
        exit;
    }
}

$suppliers = $pdo->query("SELECT * FROM suppliers")->fetchAll();
?>

<div class="d-flex justify-between align-center mb-4">
    <h1>إدارة الموردين</h1>
    <button class="btn btn-primary" onclick="document.getElementById('addSupModal').style.display='flex'">+ مورد جديد</button>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>اسم المورد</th>
                <th>رقم الهاتف</th>
                <th>العنوان</th>
                <th>إجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($suppliers as $s): ?>
            <tr>
                <td><?= $s['id'] ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= htmlspecialchars($s['phone']) ?></td>
                <td><?= htmlspecialchars($s['address']) ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('حذف المورد؟ سيتم حذف سجلاته!');" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <button class="btn btn-sm btn-danger">&times;</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Modal -->
<div id="addSupModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div class="card" style="width: 400px;">
        <h3>إضافة مورد جديد</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label>اسم المورد</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>الهاتف</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="form-group">
                <label>العنوان</label>
                <input type="text" name="address" class="form-control">
            </div>
            
            <button type="submit" class="btn btn-primary w-100">حفظ</button>
            <button type="button" class="btn btn-secondary w-100 mt-2" onclick="document.getElementById('addSupModal').style.display='none'">إلغاء</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
