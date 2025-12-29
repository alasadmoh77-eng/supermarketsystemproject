<?php include 'includes/header.php'; ?>

<!-- Dashboard Content -->
<div class="grid-4">
    <?php if(isAdmin()): 
        // Admin Stats
        $salesToday = $pdo->query("SELECT SUM(total_amount) FROM sales WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?: 0;
        $profitToday = $pdo->query("
            SELECT SUM((si.price - p.cost_price) * si.qty) 
            FROM sale_items si 
            JOIN products p ON si.product_id = p.id 
            JOIN sales s ON si.sale_id = s.id 
            WHERE DATE(s.created_at) = CURDATE()
        ")->fetchColumn() ?: 0;
        $lowStock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_qty <= min_stock")->fetchColumn();
        $expired = $pdo->query("SELECT COUNT(*) FROM product_batches WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
    ?>
    <div class="card stat-card">
        <div>
            <h4>مبيعات اليوم</h4>
            <h2 style="color: var(--primary-color);"><?= number_format($salesToday, 2) ?></h2>
        </div>
        <div class="stat-icon">💰</div>
    </div>
    
    <div class="card stat-card">
        <div>
            <h4>أرباح اليوم (تقريبي)</h4>
            <h2 style="color: var(--success);"><?= number_format($profitToday, 2) ?></h2>
        </div>
        <div class="stat-icon" style="color: var(--success); background: rgba(25, 135, 84, 0.1);">📈</div>
    </div>

    <div class="card stat-card">
        <div>
            <h4>منخفض المخزون</h4>
            <h2 style="color: var(--warning);"><?= $lowStock ?></h2>
        </div>
        <div class="stat-icon" style="color: var(--warning); background: rgba(255, 193, 7, 0.1);">⚠️</div>
    </div>

    <div class="card stat-card">
        <div>
            <h4>قرب الانتهاء (7 أيام)</h4>
            <h2 style="color: var(--danger);"><?= $expired ?></h2>
        </div>
        <div class="stat-icon" style="color: var(--danger); background: rgba(220, 53, 69, 0.1);">⏳</div>
    </div>

    <?php else: ?>
        <div class="card" style="grid-column: span 4; text-align: center; padding: 3rem;">
            <h2>مرحباً بك في نظام الكاشير</h2>
            <p>يمكنك البدء بالبيع من خلال صفحة نقطة البيع POST.</p>
            <a href="pos.php" class="btn btn-primary btn-lg" style="margin-top: 1rem;">الذهاب للكاشير 💻</a>
        </div>
    <?php endif; ?>
</div>

<?php if(isAdmin()): ?>
<div class="card">
    <div class="d-flex justify-between align-center" style="margin-bottom: 1.5rem;">
        <h3>آخر العمليات</h3>
        <a href="reports.php" class="btn btn-sm btn-secondary">عرض الكل</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>بواسطة</th>
                    <th>المبلغ</th>
                    <th>التاريخ</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query("SELECT s.*, u.full_name FROM sales s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC LIMIT 5");
                while ($sale = $stmt->fetch()):
                ?>
                <tr>
                    <td>#<?= $sale['invoice_no'] ?></td>
                    <td><?= htmlspecialchars($sale['full_name']) ?></td>
                    <td><?= number_format($sale['total_amount'], 2) ?></td>
                    <td><?= formatDate($sale['created_at']) ?></td>
                    <td><span class="badge success" style="color:var(--success)">مكتمل</span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
