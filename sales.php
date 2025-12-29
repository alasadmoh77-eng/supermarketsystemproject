<?php
include 'includes/header.php';

// Pagination setup
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Fetch Sales
$query = "SELECT s.*, u.full_name as user_name 
          FROM sales s 
          LEFT JOIN users u ON s.user_id = u.id 
          ORDER BY s.created_at DESC 
          LIMIT $limit OFFSET $offset";
$sales = $pdo->query($query)->fetchAll();

// Count total for pagination
$total_sales = $pdo->query("SELECT COUNT(*) FROM sales")->fetchColumn();
$total_pages = ceil($total_sales / $limit);
?>

<div class="d-flex justify-between align-center" style="margin-bottom: 2rem;">
    <div>
        <h1>سجل المبيعات والفواتير</h1>
        <p class="text-muted">عرض تفاصيل المبيعات السابقة</p>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>بواسطة</th>
                    <th>الإجمالي</th>
                    <th>الخصم</th>
                    <th>طريقة الدفع</th>
                    <th>التاريخ</th>
                    <th>تفاعلات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($sales as $s): ?>
                <tr>
                    <td>#<?= $s['invoice_no'] ?></td>
                    <td><?= htmlspecialchars($s['user_name']) ?></td>
                    <td><?= number_format($s['total_amount'], 2) ?></td>
                    <td><?= number_format($s['discount'], 2) ?></td>
                    <td>
                        <?php 
                        $method_map = ['cash' => 'نقد', 'card' => 'شبكة', 'mixed' => 'مختلط'];
                        echo $method_map[$s['payment_method']] ?? $s['payment_method'];
                        ?>
                    </td>
                    <td dir="ltr"><?= $s['created_at'] ?></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="viewInvoice(<?= $s['id'] ?>, '<?= $s['invoice_no'] ?>')">عرض التفاصيل</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Simple Pagination -->
    <div style="margin-top: 1rem; display: flex; gap: 5px; justify-content: center;">
        <?php for($i=1; $i<=$total_pages; $i++): ?>
            <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i == $page ? 'btn-primary' : 'btn-secondary' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
</div>

<!-- Invoice Details Modal -->
<div id="invoiceModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div class="card" style="width: 600px; max-width: 90%; max-height: 90vh; overflow-y: auto;">
        <div class="d-flex justify-between align-center mb-4">
            <h3>تفاصيل الفاتورة #<span id="modalInvoiceNo"></span></h3>
            <button onclick="document.getElementById('invoiceModal').style.display='none'" style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        
        <div id="invoiceItems" style="min-height: 100px;">
            جاري التحميل...
        </div>

        <div class="text-center" style="margin-top: 1.5rem;">
            <button class="btn btn-secondary" onclick="document.getElementById('invoiceModal').style.display='none'">إغلاق</button>
        </div>
    </div>
</div>

<script>
function viewInvoice(id, no) {
    document.getElementById('invoiceModal').style.display = 'flex';
    document.getElementById('modalInvoiceNo').innerText = no;
    document.getElementById('invoiceItems').innerHTML = 'جاري التحميل...';

    fetch('api/get_sale_details.php?id=' + id)
    .then(res => res.json())
    .then(data => {
        if(data.error) {
            document.getElementById('invoiceItems').innerHTML = '<p class="error">'+data.error+'</p>';
            return;
        }

        let html = `
        <table class="table" style="width:100%">
            <thead>
                <tr>
                    <th>المنتج</th>
                    <th>الكمية</th>
                    <th>السعر</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>`;
        
        data.forEach(item => {
            html += `
            <tr>
                <td>${item.product_name} <small class="text-muted">(${item.barcode})</small></td>
                <td>${item.qty}</td>
                <td>${parseFloat(item.price).toFixed(2)}</td>
                <td>${parseFloat(item.total).toFixed(2)}</td>
            </tr>`;
        });

        html += `</tbody></table>`;
        document.getElementById('invoiceItems').innerHTML = html;
    })
    .catch(err => {
        document.getElementById('invoiceItems').innerHTML = '<p class="error">حدث خطأ أثناء تحميل البيانات</p>';
        console.error(err);
    });
}
</script>

<?php include 'includes/footer.php'; ?>
