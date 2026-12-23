<?php
require_once __DIR__ . '/app/helpers.php';
require_login();
$pageTitle = 'My Profile';
$u = current_user();

// ---- Handle profile update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $university = trim($_POST['university'] ?? '');
    if ($name !== '') {
        $up = db()->prepare('UPDATE users SET name = ?, phone = ?, university = ? WHERE id = ?');
        $up->execute([$name, $phone ?: null, $university ?: null, $u['id']]);
        flash('Profile updated.');
        header('Location: ' . base_url('profile.php'));
        exit;
    }
}

// ---- Order history ----
$ostmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$ostmt->execute([$u['id']]);
$orders = $ostmt->fetchAll();

include __DIR__ . '/app/layout/header.php';
?>
<div class="profile-head">
    <div class="avatar"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></div>
    <div>
        <h1 style="margin:0"><?= e($u['name']) ?></h1>
        <p style="opacity:.9;margin:0"><?= e($u['email']) ?> · <?= e(ucfirst($u['role'])) ?></p>
        <?php if ($u['university']): ?><p style="opacity:.85;margin:0;font-size:.9rem"><?= e($u['university']) ?></p><?php endif; ?>
    </div>
    <div class="profile-points">
        <div class="num"><?= (int)$u['loyalty_points'] ?></div>
        <div>loyalty points</div>
        <div style="font-size:.78rem;opacity:.85;margin-top:4px">≈ <?= money($u['loyalty_points'] * POINT_VALUE) ?> value</div>
    </div>
</div>

<div class="cart-grid">
    <div>
        <h2 class="section-title" style="margin-top:0">Order history</h2>
        <?php if (!$orders): ?>
            <div class="flash flash-info">You haven't placed any orders yet.</div>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Pts earned</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <?php
                        $ci = db()->prepare('SELECT COUNT(*) FROM order_items WHERE order_id = ?');
                        $ci->execute([$o['id']]);
                        $n = (int)$ci->fetchColumn();
                    ?>
                    <tr>
                        <td>#<?= (int)$o['id'] ?></td>
                        <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                        <td><?= $n ?></td>
                        <td><?= money($o['total']) ?></td>
                        <td>+<?= (int)$o['points_earned'] ?></td>
                        <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
                        <td><a class="btn btn-sm btn-outline" href="<?= e(base_url('order_complete.php?id=' . $o['id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <aside class="summary">
        <h3>Account details</h3>
        <form method="post">
            <?= csrf_field() ?>
            <div class="field">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= e($u['name']) ?>" required>
            </div>
            <div class="field">
                <label for="university">University</label>
                <input type="text" id="university" name="university" value="<?= e($u['university']) ?>">
            </div>
            <div class="field">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?= e($u['phone']) ?>">
            </div>
            <button class="btn btn-block" type="submit">Save changes</button>
        </form>
    </aside>
</div>
<?php include __DIR__ . '/app/layout/footer.php'; ?>
