<?php
require_once __DIR__ . '/app/helpers.php';
$pageTitle = 'Your Cart';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $type = ($_POST['type'] ?? 'product') === 'bundle' ? 'bundle' : 'product';
        $pid  = (int)($_POST['id'] ?? 0);
        $qty  = max(1, (int)($_POST['qty'] ?? 1));
        if ($pid) {
            $table = $type === 'bundle' ? 'bundles' : 'products';
            $chk = db()->prepare("SELECT name FROM $table WHERE id = ?");
            $chk->execute([$pid]);
            if ($name = $chk->fetchColumn()) {
                cart_add($type, $pid, $qty);
                flash('Added "' . $name . '" to your cart.');
            }
        }

        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }

    if ($action === 'update') {
        foreach (($_POST['qty'] ?? []) as $key => $qty) {
            cart_update($key, (int)$qty);
        }
        flash('Cart updated.');
        header('Location: ' . base_url('cart.php'));
        exit;
    }

    if ($action === 'remove') {
        cart_remove($_POST['key'] ?? '');
        flash('Item removed.');
        header('Location: ' . base_url('cart.php'));
        exit;
    }

    if ($action === 'select_checkout') {
        $selected = array_values(array_intersect(
            $_POST['selected_keys'] ?? [],
            array_keys(cart())
        ));
        if (empty($selected)) {
            flash('Please select at least one item to checkout.', 'error');
            header('Location: ' . base_url('cart.php'));
            exit;
        }
        $_SESSION['cart_selected'] = $selected;
        header('Location: ' . base_url('checkout.php'));
        exit;
    }
}

$cart = cart_detailed();
include __DIR__ . '/app/layout/header.php';
?>
<h1 class="section-title" style="margin-top:0">Your Shopping Cart</h1>

<?php if (!$cart['lines']): ?>
    <div class="flash flash-info">Your cart is empty.</div>
    <a class="btn" href="<?= e(base_url('index.php')) ?>">Browse the products &rarr;</a>
<?php else: ?>
<div class="cart-grid">
    <div>
        <?php foreach ($cart['lines'] as $l): ?>
            <form id="rm_<?= e($l['key']) ?>" method="post" action="<?= e(base_url('cart.php')) ?>" style="display:none">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="key" value="<?= e($l['key']) ?>">
            </form>
        <?php endforeach; ?>

        <form id="updateForm" method="post" action="<?= e(base_url('cart.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll" title="Select all" checked></th>
                        <th></th><th>Item</th><th>Type</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cart['lines'] as $l): ?>
                    <tr>
                        <td><input type="checkbox" class="item-check" name="selected_keys[]"
                                   value="<?= e($l['key']) ?>"
                                   data-total="<?= $l['line_total'] ?>" checked></td>
                        <td class="thumb"><?= product_img($l['image'], $l['name']) ?></td>
                        <td>
                            <?php if ($l['type'] === 'product'): ?>
                                <a href="<?= e(base_url('product.php?id=' . $l['id'])) ?>"><?= e($l['name']) ?></a>
                            <?php else: ?>
                                <?= e($l['name']) ?> <span class="tag">Bundle</span>
                            <?php endif; ?>
                            <?php if ($l['type']==='product' && $l['stock'] !== null && $l['qty'] > $l['stock']): ?>
                                <div class="stock-out" style="font-size:.78rem">Only <?= $l['stock'] ?> in stock</div>
                            <?php endif; ?>
                        </td>
                        <td><?= ucfirst($l['type']) ?></td>
                        <td><?= money($l['price']) ?></td>
                        <td><input class="cart-qty" type="number" name="qty[<?= e($l['key']) ?>]" value="<?= (int)$l['qty'] ?>" min="0"></td>
                        <td><strong><?= money($l['line_total']) ?></strong></td>
                        <td>
                            <button class="btn btn-sm btn-danger" type="submit" form="rm_<?= e($l['key']) ?>"
                                    data-confirm="Remove this item from your cart?">&#10005;</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
                <button class="btn btn-outline" type="submit">&#8635; Update quantities</button>
                <a class="btn btn-outline" href="<?= e(base_url('index.php')) ?>">Continue shopping</a>
            </div>
        </form>
    </div>

    <aside class="summary">
        <h3>Order summary</h3>
        <div class="summary-row"><span>Selected items</span><span id="summaryCount"><?= count($cart['lines']) ?></span></div>
        <div class="summary-row total"><span>Subtotal</span><span id="summarySubtotal"><?= money($cart['subtotal']) ?></span></div>
        <div class="points-box">
            You'll earn <strong id="summaryPoints"><?= (int)floor($cart['subtotal'] * POINTS_PER_RINGGIT) ?></strong> points on this order.
        </div>
        <button type="submit" id="checkoutBtn" name="action" value="select_checkout"
                form="updateForm" class="btn btn-block">Proceed to checkout &rarr;</button>
    </aside>
</div>
<?php endif; ?>
<script>
(function () {
    var checks    = document.querySelectorAll('.item-check');
    var selectAll = document.getElementById('selectAll');
    var countEl   = document.getElementById('summaryCount');
    var subtotalEl= document.getElementById('summarySubtotal');
    var pointsEl  = document.getElementById('summaryPoints');
    var checkoutBtn = document.getElementById('checkoutBtn');
    var ppr = <?= POINTS_PER_RINGGIT ?>;

    function update() {
        var total = 0, count = 0;
        checks.forEach(function (cb) {
            if (cb.checked) { total += parseFloat(cb.dataset.total); count++; }
        });
        if (countEl)    countEl.textContent    = count;
        if (subtotalEl) subtotalEl.textContent = 'RM ' + total.toFixed(2);
        if (pointsEl)   pointsEl.textContent   = Math.floor(total * ppr);
        if (checkoutBtn) checkoutBtn.disabled  = count === 0;
        if (selectAll)   selectAll.checked     = count === checks.length;
    }

    checks.forEach(function (cb) { cb.addEventListener('change', update); });

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checks.forEach(function (cb) { cb.checked = selectAll.checked; });
            update();
        });
    }
}());
</script>
<?php include __DIR__ . '/app/layout/footer.php'; ?>
