<?php
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'Admin Dashboard';
$adminPage = 'index';

$pdo = db();
$stats = [
    'users'    => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "customer"')->fetchColumn(),
    'products' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders'   => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'revenue'  => (float)$pdo->query(
        "SELECT COALESCE(SUM(oi.price * oi.quantity), 0)
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id
         WHERE o.status != 'cancelled'"
    )->fetchColumn(),
    'lowstock' => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock_quantity <= 20')->fetchColumn(),
    'reviews'  => (int)$pdo->query('SELECT COUNT(*) FROM ratings')->fetchColumn(),
];

$recent = $pdo->query(
    'SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC LIMIT 8')->fetchAll();

$low = $pdo->query('SELECT id, name, stock_quantity FROM products WHERE stock_quantity <= 20 ORDER BY stock_quantity ASC LIMIT 8')->fetchAll();

include __DIR__ . '/../app/layout/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/../app/layout/admin_nav.php'; ?>
    <div>
        <div class="page-head"><h1 style="margin:0">Dashboard</h1></div>

        <div class="stat-grid">
            <div class="stat-card" style="--card-accent:var(--primary)">
                <div class="stat-lbl">Customers</div>
                <div class="stat-num"><?= $stats['users'] ?></div>
            </div>
            <div class="stat-card" style="--card-accent:var(--accent)">
                <div class="stat-lbl">Products</div>
                <div class="stat-num"><?= $stats['products'] ?></div>
            </div>
            <div class="stat-card" style="--card-accent:#1a4fa0">
                <div class="stat-lbl">Orders</div>
                <div class="stat-num"><?= $stats['orders'] ?></div>
            </div>
            <div class="stat-card" style="--card-accent:#16623f">
                <div class="stat-lbl">Total revenue</div>
                <div class="stat-num"><span class="stat-currency">RM</span><?= number_format($stats['revenue'], 2) ?></div>
            </div>
            <div class="stat-card" style="--card-accent:var(--danger)">
                <div class="stat-lbl">Low-stock items</div>
                <div class="stat-num" style="color:var(--danger)"><?= $stats['lowstock'] ?></div>
            </div>
            <div class="stat-card" style="--card-accent:#5b21b6">
                <div class="stat-lbl">Reviews</div>
                <div class="stat-num"><?= $stats['reviews'] ?></div>
            </div>
        </div>

        <h2 class="section-title">Recent orders</h2>
        <?php if (!$recent): ?>
            <p style="color:var(--muted)">No orders yet.</p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>#</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $o): ?>
                    <tr>
                        <td>#<?= (int)$o['id'] ?></td>
                        <td><?= e($o['customer']) ?></td>
                        <td><?= e(date('d M Y, g:i a', strtotime($o['created_at']))) ?></td>
                        <td><?= money($o['total']) ?></td>
                        <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2 class="section-title">Low stock alerts</h2>
        <?php if (!$low): ?>
            <p style="color:var(--muted)">All products are well stocked.</p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Product</th><th>Stock</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($low as $p): ?>
                    <tr>
                        <td><?= e($p['name']) ?></td>
                        <td><span class="<?= $p['stock_quantity'] <= 0 ? 'stock-out' : 'stock-low' ?>"><?= (int)$p['stock_quantity'] ?></span></td>
                        <td><a class="btn btn-sm btn-outline" href="<?= e(base_url('admin/product_edit.php?id=' . $p['id'])) ?>">Restock</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
