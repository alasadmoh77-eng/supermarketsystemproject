<?php
include 'includes/header.php';
requireAdmin();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'])) die("CSRF Error");
    
    $action = $_POST['action'];
    $full_name = sanitize($_POST['full_name']);
    $username = sanitize($_POST['username']);
    $role = $_POST['role'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;

    try {
        if ($action === 'add') {
            $password = $_POST['password'];
            if(empty($password)) throw new Exception("كلمة المرور مطلوبة");
            
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$full_name, $username, $hashed, $role]);
            
            logAction($pdo, 'add_user', "أضاف مستخدم: $username");
            redirect('users.php', 'تم إضافة المستخدم بنجاح');

        } elseif ($action === 'edit' && $id) {
            $password = $_POST['password'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET full_name=?, username=?, password=?, role=?, is_active=? WHERE id=?");
                $stmt->execute([$full_name, $username, $hashed, $role, $is_active, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name=?, username=?, role=?, is_active=? WHERE id=?");
                $stmt->execute([$full_name, $username, $role, $is_active, $id]);
            }
            
            logAction($pdo, 'edit_user', "عدل بيانات مستخدم: $username");
            redirect('users.php', 'تم تعديل المستخدم بنجاح');

        } elseif ($action === 'delete' && $id) {
            if ($id == $_SESSION['user_id']) {
                echo "<script>alert('لا يمكن حذف الحساب الحالي');</script>";
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
                $stmt->execute([$id]);
                logAction($pdo, 'delete_user', "حذف مستخدم رقم: $id");
                redirect('users.php', 'تم حذف المستخدم');
            }
        }
    } catch (PDOException $e) {
        $error = "خطأ: " . $e->getMessage();
        if ($e->getCode() == 23000) $error = "اسم المستخدم موجود مسبقاً";
        echo "<script>alert('$error');</script>";
    } catch (Exception $e) {
        echo "<script>alert('".$e->getMessage()."');</script>";
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();
?>

<div class="d-flex justify-between align-center" style="margin-bottom: 2rem;">
    <div>
        <h1>إدارة المستخدمين</h1>
        <p class="text-muted">إضافة وتعديل صلاحيات المستخدمين</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()">+ إضافة مستخدم جديد</button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>الاسم الكامل</th>
                    <th>اسم المستخدم</th>
                    <th>الدور</th>
                    <th>الحالة</th>
                    <th>تاريخ التسجيل</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['full_name']) ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td>
                        <span class="badge" style="background: <?= $u['role']=='admin'?'var(--primary-color)':'#6c757d' ?>">
                            <?= $u['role']=='admin'?'مسؤول':'كاشير' ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $u['is_active']?'success':'error' ?>" 
                              style="color: <?= $u['is_active']?'var(--success)':'var(--danger)' ?>">
                            <?= $u['is_active']?'نشط':'معطل' ?>
                        </span>
                    </td>
                    <td><?= $u['created_at'] ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick='editUser(<?= json_encode($u) ?>)'>تعديل</button>
                        <?php if($u['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد؟ سيتم منع هذا المستخدم من الدخول.');">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-sm btn-danger">حذف</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- User Modal -->
<div id="userModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div class="card" style="width: 450px; max-width: 90%;">
        <div class="d-flex justify-between align-center mb-4">
            <h3 id="modalTitle">مستخدم جديد</h3>
            <button onclick="closeModal()" style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="userId">

            <div class="form-group">
                <label>الاسم الكامل</label>
                <input type="text" name="full_name" id="u_fullname" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>اسم المستخدم (للدخول)</label>
                <input type="text" name="username" id="u_username" class="form-control" required>
            </div>

            <div class="form-group">
                <label>كلمة المرور <small class="text-muted" id="passHint">(اتركها فارغة إذا لا تريد التغيير)</small></label>
                <input type="password" name="password" id="u_password" class="form-control">
            </div>

            <div class="form-group">
                <label>الصلاحية</label>
                <select name="role" id="u_role" class="form-control">
                    <option value="cashier">كاشير</option>
                    <option value="admin">مسؤول (Admin)</option>
                </select>
            </div>

            <div class="form-group" id="activeGroup" style="display:none;">
                <label>
                    <input type="checkbox" name="is_active" id="u_active" value="1" checked> 
                    حساب نشط
                </label>
            </div>

            <div class="text-center" style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary w-100">حفظ البيانات</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('userModal').style.display = 'flex';
    document.getElementById('formAction').value = 'add';
    document.getElementById('modalTitle').innerText = 'إضافة مستخدم';
    document.getElementById('u_fullname').value = '';
    document.getElementById('u_username').value = '';
    document.getElementById('u_password').value = '';
    document.getElementById('passHint').style.display = 'none';
    document.getElementById('u_password').required = true;
    document.getElementById('activeGroup').style.display = 'none';
}

function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}

function editUser(u) {
    openModal();
    document.getElementById('formAction').value = 'edit';
    document.getElementById('userId').value = u.id;
    document.getElementById('modalTitle').innerText = 'تعديل مستخدم';
    document.getElementById('u_fullname').value = u.full_name;
    document.getElementById('u_username').value = u.username;
    document.getElementById('u_password').value = '';
    document.getElementById('u_password').required = false;
    document.getElementById('passHint').style.display = 'inline';
    document.getElementById('u_role').value = u.role;
    
    document.getElementById('activeGroup').style.display = 'block';
    document.getElementById('u_active').checked = (u.is_active == 1);
}
</script>

<?php include 'includes/footer.php'; ?>
