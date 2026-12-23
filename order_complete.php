<?php
require_once __DIR__ . '/app/helpers.php';
require_login();
$pageTitle = 'Order Confirmed';

$u  = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $u['id']]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    include __DIR__ . '/app/layout/header.php';
    echo '<div class="flash flash-error">Order not found.</div>';
    include __DIR__ . '/app/layout/footer.php';
    exit;
}

// ---- Handle review submission ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    check_csrf();
    $pid = (int)($_POST['product_id'] ?? 0);

    // Order must be delivered and product must belong to this order.
    $eligStmt = db()->prepare(
        'SELECT COUNT(*) FROM order_items WHERE order_id = ? AND product_id = ?');
    $eligStmt->execute([$id, $pid]);
    if ($order['status'] !== 'completed' || !$eligStmt->fetchColumn()) {
        flash('You can only review products from a delivered order.', 'error');
        header('Location: ' . base_url('order_complete.php?id=' . $id . '#reviews'));
        exit;
    }

    // Prevent duplicate reviews.
    $dupStmt = db()->prepare('SELECT COUNT(*) FROM ratings WHERE product_id = ? AND user_id = ?');
    $dupStmt->execute([$pid, $u['id']]);
    if ($dupStmt->fetchColumn()) {
        flash('You have already reviewed that product.', 'error');
        header('Location: ' . base_url('order_complete.php?id=' . $id . '#reviews'));
        exit;
    }

    $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $title   = trim($_POST['title'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    $ins = db()->prepare(
        'INSERT INTO ratings (product_id, user_id, rating, title, comment, verified)
         VALUES (?,?,?,?,?,1)');
    $ins->execute([$pid, $u['id'], $rating, $title ?: null, $comment ?: null]);
    flash('Review posted — thank you!');
    header('Location: ' . base_url('order_complete.php?id=' . $id . '#reviews'));
    exit;
}

$its = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$its->execute([$id]);
$items = $its->fetchAll();

include __DIR__ . '/app/layout/header.php';
?>
<div class="summary" style="max-width:640px;margin:0 auto;text-align:center">
    <h1 style="margin:6px 0">Thank you, <?= e(explode(' ', $u['name'])[0]) ?>!</h1>
    <p style="color:var(--muted)">Your payment was successful and your order is confirmed.</p>
</div>

<?php
$trackStages = [
    'paid'             => ['label' => 'Order Placed'],
    'processing'       => ['label' => 'Processing'],
    'shipped'          => ['label' => 'Shipped'],
    'out_for_delivery' => ['label' => 'Out for Delivery'],
    'completed'        => ['label' => 'Delivered'],
];
$stageKeys  = array_keys($trackStages);
$currentIdx = array_search($order['status'], $stageKeys);
$isCancelled = $order['status'] === 'cancelled';
?>
<?php if (!$isCancelled): ?>
<div class="summary" style="max-width:640px;margin:22px auto">
    <h3 style="margin-bottom:20px">Delivery status</h3>
    <div class="delivery-track">
        <?php foreach ($trackStages as $key => $stage):
            $idx  = array_search($key, $stageKeys);
            $done = $currentIdx !== false && $idx < $currentIdx;
            $curr = $currentIdx !== false && $idx === $currentIdx;
        ?>
            <div class="delivery-step <?= $done ? 'done' : ($curr ? 'current' : '') ?>">
                <div class="delivery-step-dot"><?= $idx + 1 ?></div>
                <?php if ($idx < count($stageKeys) - 1): ?>
                    <div class="delivery-step-line <?= $done || $curr ? 'filled' : '' ?>"></div>
                <?php endif; ?>
                <div class="delivery-step-label"><?= $stage['label'] ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="summary" style="max-width:640px;margin:22px auto">
    <h3>Order #<?= (int)$order['id'] ?>
        <span class="badge badge-<?= e($order['status']) ?>" style="vertical-align:middle"><?= e(order_status_label($order['status'])) ?></span>
    </h3>
    <p style="color:var(--muted);font-size:.9rem;margin-bottom:12px">
        Placed <?= e(date('d M Y, g:i a', strtotime($order['created_at']))) ?> ·
        Ship to: <?= e($order['shipping_name']) ?>
    </p>

    <?php foreach ($items as $it): ?>
        <div class="summary-row">
            <span><?= e($it['item_name']) ?> ×<?= (int)$it['quantity'] ?></span>
            <span><?= money($it['price'] * $it['quantity']) ?></span>
        </div>
    <?php endforeach; ?>

    <div class="summary-row" style="border-top:1px solid var(--line);margin-top:6px;padding-top:12px">
        <span>Subtotal</span><span><?= money($order['subtotal']) ?></span>
    </div>
    <?php if ($order['discount'] > 0): ?>
        <div class="summary-row"><span>Points redeemed (<?= (int)$order['points_used'] ?> pts)</span><span>- <?= money($order['discount']) ?></span></div>
    <?php endif; ?>
    <div class="summary-row total"><span>Total paid</span><span><?= money($order['total']) ?></span></div>

    <div class="points-box" style="text-align:center">
        You earned <strong><?= (int)$order['points_earned'] ?> loyalty points</strong> on this order!<br>
        New balance: <strong><?= (int)$u['loyalty_points'] ?> points</strong>.
    </div>

    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a class="btn" href="<?= e(base_url('index.php')) ?>">Continue shopping</a>
        <a class="btn btn-outline" href="<?= e(base_url('profile.php')) ?>">View my orders</a>
    </div>
</div>

<?php if ($order['status'] === 'completed'): ?>
<?php
// Build list of reviewable products (items with a product_id only).
$reviewableItems = array_filter($items, fn($it) => !empty($it['product_id']));
if ($reviewableItems):
    // Check which products the user has already reviewed in this order.
    $reviewedIds = [];
    foreach ($reviewableItems as $it) {
        $rchk = db()->prepare('SELECT COUNT(*) FROM ratings WHERE product_id = ? AND user_id = ?');
        $rchk->execute([$it['product_id'], $u['id']]);
        if ($rchk->fetchColumn()) {
            $reviewedIds[] = (int)$it['product_id'];
        }
    }
?>
<div class="summary" style="max-width:640px;margin:22px auto" id="reviews">
    <h3>Write a review</h3>
    <p style="color:var(--muted);font-size:.9rem;margin-bottom:16px">Share your experience with the products you received.</p>

    <?php foreach ($reviewableItems as $it): ?>
        <?php $pid = (int)$it['product_id']; ?>
        <div style="border:1px solid var(--line);border-radius:8px;padding:16px;margin-bottom:16px">
            <div style="font-weight:700;margin-bottom:10px"><?= e($it['item_name']) ?></div>

            <?php if (in_array($pid, $reviewedIds, true)): ?>
                <div class="flash flash-info" style="margin:0">You have already reviewed this product.</div>
            <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="review">
                    <input type="hidden" name="product_id" value="<?= $pid ?>">
                    <div class="field">
                        <label>Your rating</label>
                        <select name="rating">
                            <option value="5">5 / 5 — Excellent</option>
                            <option value="4">4 / 5 — Good</option>
                            <option value="3">3 / 5 — Average</option>
                            <option value="2">2 / 5 — Poor</option>
                            <option value="1">1 / 5 — Terrible</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Headline</label>
                        <input type="text" name="title" maxlength="160" placeholder="Sum it up in a line">
                    </div>
                    <div class="field">
                        <label>Your review</label>
                        <textarea name="comment" rows="3" placeholder="Share your experience…"></textarea>
                    </div>
                    <button class="btn" type="submit">Post review</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/app/layout/footer.php'; ?>
