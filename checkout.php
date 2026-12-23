<?php
require_once __DIR__ . '/app/helpers.php';
require_login();
$pageTitle = 'Checkout';

$u = current_user();
$cart = cart_detailed();

$selected = $_SESSION['cart_selected'] ?? null;
if ($selected !== null) {
    $cart['lines'] = array_values(array_filter($cart['lines'], fn($l) => in_array($l['key'], $selected)));
    $cart['subtotal'] = round(array_sum(array_column($cart['lines'], 'line_total')), 2);
}

if (!$cart['lines']) {
    flash('Your cart is empty.', 'info');
    header('Location: ' . base_url('cart.php'));
    exit;
}

$subtotal     = $cart['subtotal'];
$maxRedeemPts = min((int)$u['loyalty_points'], (int)floor($subtotal / POINT_VALUE));

include __DIR__ . '/app/layout/header.php';
?>
<h1 class="section-title" style="margin-top:0">Secure Checkout</h1>

<form method="post" action="<?= e(base_url('order_handler.php')) ?>">
    <?= csrf_field() ?>
    <div class="cart-grid">
        <div>
            <div class="summary" style="margin-bottom:22px">
                <h3>Shipping details</h3>
                <div class="field">
                    <label for="shipping_name">Full name</label>
                    <input type="text" id="shipping_name" name="shipping_name" required value="<?= e($u['name']) ?>">
                </div>
                <div class="field">
                    <label for="shipping_addr">Delivery address</label>
                    <textarea id="shipping_addr" name="shipping_addr" rows="3" required placeholder="Street, postcode, city, state"><?= e($u['university'] ? '' : '') ?></textarea>
                </div>
            </div>

            <div class="summary">
                <h3>Payment (simulated)</h3>
                <p style="color:var(--muted);font-size:.9rem;margin-bottom:14px">
                    This is a demonstration gateway. No real card is charged. Choose a method to simulate a successful payment.
                </p>
                <div class="field">
                    <label for="payment">Payment method</label>
                    <select id="payment" name="payment_method" required>
                        <option value="card">Credit / Debit Card</option>
                        <option value="fpx">Online Banking (FPX)</option>
                        <option value="ewallet">E-Wallet</option>
                    </select>
                </div>
                <div class="field">
                    <label for="card">Card / Account number</label>
                    <input type="text" id="card" name="card_number" placeholder="4242 4242 4242 4242" inputmode="numeric">
                </div>
            </div>
        </div>

        <aside class="summary">
            <h3>Your order</h3>
            <?php foreach ($cart['lines'] as $l): ?>
                <div class="summary-row">
                    <span><?= e($l['name']) ?> ×<?= (int)$l['qty'] ?></span>
                    <span><?= money($l['line_total']) ?></span>
                </div>
            <?php endforeach; ?>

            <div class="summary-row" style="border-top:1px solid var(--line);margin-top:6px;padding-top:12px">
                <span>Subtotal</span><span><?= money($subtotal) ?></span>
            </div>

            <div class="points-box">
                You have <strong><?= (int)$u['loyalty_points'] ?> points</strong>.
                <?php if ($maxRedeemPts > 0): ?>
                    <div class="field" style="margin:10px 0 0">
                        <label for="points_to_use">Redeem points (max <?= $maxRedeemPts ?>)</label>
                        <input type="number" id="points_to_use" name="points_to_use" value="0"
                               min="0" max="<?= $maxRedeemPts ?>"
                               data-value="<?= POINT_VALUE ?>" data-subtotal="<?= $subtotal ?>" data-max="<?= $maxRedeemPts ?>">
                        <small style="color:var(--muted)"><?= (int)(1/POINT_VALUE) ?> points = <?= money(1) ?></small>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="points_to_use" value="0">
                    <div style="font-size:.85rem;color:var(--muted);margin-top:6px">Not enough points to redeem on this order yet.</div>
                <?php endif; ?>
            </div>

            <div class="summary-row"><span>Points discount</span><span id="previewDiscount">- RM 0.00</span></div>
            <div class="summary-row total"><span>Total</span><span id="previewTotal"><?= money($subtotal) ?></span></div>
            <div style="font-size:.85rem;color:var(--muted);margin:6px 0 14px">
                You'll earn <strong><?= (int)floor($subtotal * POINTS_PER_RINGGIT) ?> points</strong> after this purchase.
            </div>

            <button class="btn btn-accent btn-block" type="submit">Pay <?= money($subtotal) ?> &amp; place order</button>
        </aside>
    </div>
</form>
<?php include __DIR__ . '/app/layout/footer.php'; ?>
