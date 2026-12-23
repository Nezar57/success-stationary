<?php
/**
 * Admin — Orders. List all orders, update status, view line items.
 * GET ?id=N -> detail view for one order.
 */
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'Orders';
$adminPage = 'orders';

$statuses = ['paid', 'processing', 'shipped', 'out_for_delivery', 'completed', 'cancelled'];

// ---- Status update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    check_csrf();
    $oid = (int)($_POST['id'] ?? 0);
    $new = $_POST['status'] ?? '';
    if (in_array($new, $statuses, true)) {
        db()->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $oid]);
        flash('Order #' . $oid . ' marked as ' . $new . '.');
    } else {
        flash('Invalid status.', 'error');
    }
    $back = !empty($_POST['return_detail']) ? 'admin/orders.php?id=' . $oid : 'admin/orders.php';
    header('Location: ' . base_url($back));
    exit;
}

$detailId = (int)($_GET['id'] ?? 0);

include __DIR__ . '/../app/layout/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/../app/layout/admin_nav.php'; ?>
    <div>
    <?php if ($detailId > 0):
        $stmt = db()->prepare('SELECT o.*, u.name AS customer, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?');
        $stmt->execute([$detailId]);
        $order = $stmt->fetch();
        if (!$order):
    ?>
        <p>Order not found. <a href="<?= e(base_url('admin/orders.php')) ?>">Back to orders</a></p>
    <?php else:
        $itStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $itStmt->execute([$detailId]);
        $items = $itStmt->fetchAll();
    ?>
        <div class="page-head">
            <h1 style="margin:0">Order #<?= (int)$order['id'] ?></h1>
            <a class="btn btn-outline" href="<?= e(base_url('admin/orders.php')) ?>">← All orders</a>
        </div>

        <div class="card" style="margin-bottom:16px">
            <p style="margin:0 0 6px"><strong>Customer:</strong> <?= e($order['customer']) ?> (<?= e($order['email']) ?>)</p>
            <p style="margin:0 0 6px"><strong>Placed:</strong> <?= e($order['created_at']) ?></p>
            <p style="margin:0 0 6px"><strong>Ship to:</strong> <?= e($order['shipping_name']) ?> — <?= e($order['shipping_addr']) ?></p>
            <p style="margin:0"><strong>Status:</strong> <span class="badge badge-status status-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></p>
        </div>

        <table class="data-table" style="margin-bottom:16px">
            <thead><tr><th>Item</th><th>Qty</th><th>Unit price</th><th>Line total</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['item_name']) ?></td>
                    <td><?= (int)$it['quantity'] ?></td>
                    <td><?= money($it['price']) ?></td>
                    <td><?= money($it['price'] * $it['quantity']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary" style="max-width:360px;margin-left:auto">
            <div class="summary-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
            <?php if ($order['discount'] > 0): ?>
                <div class="summary-row"><span>Points discount (<?= (int)$order['points_used'] ?> pts)</span><span>− <?= money($order['discount']) ?></span></div>
            <?php endif; ?>
            <div class="summary-row total"><span>Total paid</span><span><?= money($order['total']) ?></span></div>
            <div class="summary-row"><span>Points earned</span><span>+<?= (int)$order['points_earned'] ?></span></div>
        </div>

        <form method="post" style="margin-top:16px;display:flex;gap:8px;align-items:center">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
            <input type="hidden" name="return_detail" value="1">
            <label style="margin:0">Update status:
                <select name="status">
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= e($s) ?>" <?= $s === $order['status'] ? 'selected' : '' ?>><?= e(order_status_label($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn" type="submit">Save</button>
        </form>

    <?php endif; ?>
    <?php else:
        $orders = db()->query(
            'SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC'
        )->fetchAll();
    ?>
        <div class="page-head">
            <h1 style="margin:0">Orders <span style="color:var(--muted);font-weight:400">(<?= count($orders) ?>)</span></h1>
        </div>

        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Customer</th><th>Date</th><th>Total</th><th>Points</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td><?= e($o['customer']) ?></td>
                    <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                    <td><?= money($o['total']) ?></td>
                    <td>+<?= (int)$o['points_earned'] ?></td>
                    <td>
                        <form method="post" style="display:inline-flex;gap:6px;align-items:center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                            <select name="status" onchange="this.form.submit()">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= e($s) ?>" <?= $s === $o['status'] ? 'selected' : '' ?>><?= e(order_status_label($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td><a class="btn btn-sm btn-outline" href="<?= e(base_url('admin/orders.php?id=' . $o['id'])) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
