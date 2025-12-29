<?php
include 'includes/header.php';
requireAdmin();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'])) die("CSRF Error");
    
    $action = $_POST['action'];
    $name = sanitize($_POST['name']);
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$name]);
            logAction($pdo, 'add_category', "أضاف قسم: $name");
            redirect('categories.php', 'تم إضافة القسم بنجاح');
        } elseif ($action === 'edit' && $id) {
            $stmt = $pdo->prepare("UPDATE categories SET name=? WHERE id=?");
            $stmt->execute([$name, $id]);
            logAction($pdo, 'edit_category', "عدل قسم: $name");
            redirect('categories.php', 'تم تعديل القسم بنجاح');
        } elseif ($action === 'delete' && $id) {
            // Check if category has products
            $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $check->execute([$id]);
            if ($check->fetchColumn() > 0) {
                echo "<script>alert('لا يمكن حذف القسم لأنه يحتوي على منتجات مرتبطة به');</script>";
            } else {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
                $stmt->execute([$id]);
                logAction($pdo, 'delete_category', "حذف قسم رقم: $id");
                redirect('categories.php', 'تم حذف القسم');
            }
        }
    } catch (PDOException $e) {
        $error = "خطأ في قاعدة البيانات: " . $e->getMessage();
        echo "<script>alert('$error');</script>";
    }
}

// Fetch Data
$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>

<div class="d-flex justify-between align-center" style="margin-bottom: 2rem;">
    <div>
        <h1>إدارة الأقسام</h1>
        <p class="text-muted">إضافة وتعديل وحذف أقسام المنتجات</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()">+ إضافة قسم جديد</button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>اسم القسم</th>
                    <th>عدد المنتجات</th>
                    <th>تاريخ الإضافة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($categories as $c): 
                    $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
                    $count->execute([$c['id']]);
                    $prod_count = $count->fetchColumn();
                ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><span class="badge"><?= $prod_count ?></span></td>
                    <td><?= $c['created_at'] ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick='editCategory(<?= json_encode($c) ?>)'>تعديل</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد؟');">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button class="btn btn-sm btn-danger">حذف</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Template -->
<div id="categoryModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div class="card" style="width: 400px; max-width: 90%;">
        <div class="d-flex justify-between align-center mb-4">
            <h3 id="modalTitle">قسم جديد</h3>
            <button onclick="closeModal()" style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="catId">

            <div class="form-group">
                <label>اسم القسم</label>
                <input type="text" name="name" id="c_name" class="form-control" required>
            </div>

            <div class="text-center" style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary w-100">حفظ البيانات</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('categoryModal').style.display = 'flex';
    document.getElementById('formAction').value = 'add';
    document.getElementById('modalTitle').innerText = 'إضافة قسم';
    document.getElementById('c_name').value = '';
}

function closeModal() {
    document.getElementById('categoryModal').style.display = 'none';
}

function editCategory(c) {
    openModal();
    document.getElementById('formAction').value = 'edit';
    document.getElementById('catId').value = c.id;
    document.getElementById('modalTitle').innerText = 'تعديل قسم';
    document.getElementById('c_name').value = c.name;
}
</script>

<?php include 'includes/footer.php'; ?>
