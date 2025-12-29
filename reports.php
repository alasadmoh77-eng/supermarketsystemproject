<?php
include 'includes/header.php';
requireAdmin();

$sales = $pdo->query("SELECT s.*, u.full_name FROM sales s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC LIMIT 50")->fetchAll();
$totalSales = $pdo->query("SELECT SUM(total_amount) FROM sales")->fetchColumn();
$totalProfit = $pdo->query("SELECT SUM((si.price - p.cost_price) * si.qty) FROM sale_items si JOIN products p ON si.product_id = p.id")->fetchColumn();
?>

<h1>التقارير المالية</h1>

<div class="grid-4 mb-4">
    <div class="card">
        <h3>إجمالي المبيعات</h3>
        <h2 style="color:var(--primary-color)"><?= number_format($totalSales, 2) ?> ر.س</h2>
    </div>
    <div class="card">
        <h3>صافي الأرباح</h3>
        <h2 style="color:var(--success)"><?= number_format($totalProfit, 2) ?> ر.س</h2>
    </div>
</div>

<div class="card">
    <h3>سجل المبيعات (آخر 50)</h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>بواسطة</th>
                    <th>المبلغ</th>
                    <th>الخصم</th>
                    <th>طريقة الدفع</th>
                    <th>التاريخ</th>
                    <th>التفاصيل</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($sales as $s): ?>
                <tr>
                    <td>#<?= $s['invoice_no'] ?></td>
                    <td><?= htmlspecialchars($s['full_name']) ?></td>
                    <td><?= number_format($s['total_amount'], 2) ?></td>
                    <td><?= number_format($s['discount'], 2) ?></td>
                    <td>
                        <?php if($s['payment_method'] == 'cash'): ?>
                            <span class="badge" style="background:#dee2e6">كاش 💵</span>
                        <?php else: ?>
                            <span class="badge" style="background:#cff4fc">شبكة 💳</span>
                        <?php endif; ?>
                    </td>
                    <td><?= formatDate($s['created_at']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick="viewInvoice(<?= $s['id'] ?>)">عرض</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function viewInvoice(id) {
    alert('ميزة عرض تفاصيل الفاتورة ستتوفر قريباً (معتمدة على API).');
}
</script>

<?php include 'includes/footer.php'; ?>
