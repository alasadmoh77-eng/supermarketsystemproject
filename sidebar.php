<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="brand-name">SmartMarket 🛒</div>
    </div>
    <ul class="sidebar-menu">
        <li>
            <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">
                <i>📊</i> لوحة التحكم
            </a>
        </li>
        
        <?php if(isAdmin()): ?>
        <li>
            <a href="products.php" class="<?= $current_page == 'products.php' ? 'active' : '' ?>">
                <i>📦</i> المنتجات
            </a>
        </li>
        <li>
            <a href="categories.php" class="<?= $current_page == 'categories.php' ? 'active' : '' ?>">
                <i>🏷️</i> الأقسام
            </a>
        </li>
        <li>
            <a href="suppliers.php" class="<?= $current_page == 'suppliers.php' ? 'active' : '' ?>">
                <i>🚚</i> الموردين
            </a>
        </li>
        <li>
            <a href="stock.php" class="<?= $current_page == 'stock.php' ? 'active' : '' ?>">
                <i>📉</i> المخزون والصلاحية
            </a>
        </li>
        <?php endif; ?>

        <li>
            <a href="pos.php" class="<?= $current_page == 'pos.php' ? 'active' : '' ?>">
                <i>💻</i> نقطة البيع (POS)
            </a>
        </li>

        <li>
            <a href="sales.php" class="<?= $current_page == 'sales.php' ? 'active' : '' ?>">
                <i>📃</i> المبيعات والفواتير
            </a>
        </li>

        <?php if(isAdmin()): ?>
        <li>
            <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
                <i>📈</i> التقارير
            </a>
        </li>
        <li>
            <a href="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">
                <i>👥</i> المستخدمين
            </a>
        </li>
        <?php endif; ?>
    </ul>
</aside>
