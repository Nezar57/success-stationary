<?php
require_once __DIR__ . '/app/helpers.php';
require_login();
check_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('cart.php'));
    exit;
}

$u    = current_user();
$rawCart = cart();
$selected = $_SESSION['cart_selected'] ?? null;
$cart = $selected !== null
    ? array_filter($rawCart, fn($v, $k) => in_array($k, $selected), ARRAY_FILTER_USE_BOTH)
    : $rawCart;

if (!$cart) {
    flash('Your cart is empty.', 'info');
    header('Location: ' . base_url('cart.php'));
    exit;
}

$shippingName = trim($_POST['shipping_name'] ?? '');
$shippingAddr = trim($_POST['shipping_addr'] ?? '');
$pointsToUse  = max(0, (int)($_POST['points_to_use'] ?? 0));

if ($shippingName === '' || $shippingAddr === '') {
    flash('Please complete your shipping details.', 'error');
    header('Location: ' . base_url('checkout.php'));
    exit;
}

$pdo = db();
try {
    $pdo->beginTransaction();

    // Lock the user row to safely read/update loyalty points.
    $ustmt = $pdo->prepare('SELECT * FROM users WHERE id = ? FOR UPDATE');
    $ustmt->execute([$u['id']]);
    $user = $ustmt->fetch();

    $subtotal   = 0.0;
    $orderLines = [];   // rows for order_items
    $stockOps   = [];   // [product_id => qtyToDecrement]

    foreach ($cart as $line) {
        $qty = (int)$line['qty'];
        if ($qty < 1) continue;

        if ($line['type'] === 'product') {
            $ps = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
            $ps->execute([$line['id']]);
            $p = $ps->fetch();
            if (!$p) throw new RuntimeException('A product in your cart no longer exists.');

            $need = $qty;
            $stockOps[$p['id']] = ($stockOps[$p['id']] ?? 0) + $need;
            if ($stockOps[$p['id']] > $p['stock_quantity']) {
                throw new RuntimeException('Insufficient stock for "' . $p['name'] . '". Only ' . $p['stock_quantity'] . ' available.');
            }
            $subtotal += $p['price'] * $qty;
            $orderLines[] = ['product_id' => $p['id'], 'name' => $p['name'], 'qty' => $qty, 'price' => (float)$p['price']];

        } else { // bundle
            $bs = $pdo->prepare('SELECT * FROM bundles WHERE id = ? FOR UPDATE');
            $bs->execute([$line['id']]);
            $b = $bs->fetch();
            if (!$b) throw new RuntimeException('A bundle in your cart no longer exists.');

            // Expand bundle JSON items to validate & decrement stock.
            $rawItems = json_decode($b['items'] ?? '[]', true) ?: [];
            foreach ($rawItems as $comp) {
                $ps2 = $pdo->prepare('SELECT id, name, stock_quantity FROM products WHERE id = ? FOR UPDATE');
                $ps2->execute([$comp['product_id']]);
                $cp = $ps2->fetch();
                if (!$cp) continue;
                $need = $comp['qty'] * $qty;
                $stockOps[$cp['id']] = ($stockOps[$cp['id']] ?? 0) + $need;
                if ($stockOps[$cp['id']] > $cp['stock_quantity']) {
                    throw new RuntimeException('Insufficient stock to fulfil the "' . $b['name'] . '" bundle (item: ' . $cp['name'] . ').');
                }
            }
            $subtotal += $b['price'] * $qty;
            $orderLines[] = ['product_id' => null, 'name' => '[Bundle] ' . $b['name'], 'qty' => $qty, 'price' => (float)$b['price']];
        }
    }

    $subtotal = round($subtotal, 2);

    // ---- Loyalty redemption (server-side validated) ----
    $maxByBalance = (int)$user['loyalty_points'];
    $maxByOrder   = (int)floor($subtotal / POINT_VALUE);
    $pointsToUse  = min($pointsToUse, $maxByBalance, $maxByOrder);
    $discount     = round($pointsToUse * POINT_VALUE, 2);
    $total        = round($subtotal - $discount, 2);
    $pointsEarned = (int)floor($subtotal * POINTS_PER_RINGGIT);

    // ---- Persist the order ----
    $ins = $pdo->prepare(
        'INSERT INTO orders (user_id, subtotal, points_used, discount, total, points_earned, status, shipping_name, shipping_addr)
         VALUES (?,?,?,?,?,?,?,?,?)');
    $ins->execute([$user['id'], $subtotal, $pointsToUse, $discount, $total, $pointsEarned, 'paid', $shippingName, $shippingAddr]);
    $orderId = (int)$pdo->lastInsertId();

    $li = $pdo->prepare('INSERT INTO order_items (order_id, product_id, item_name, quantity, price) VALUES (?,?,?,?,?)');
    foreach ($orderLines as $ol) {
        $li->execute([$orderId, $ol['product_id'], $ol['name'], $ol['qty'], $ol['price']]);
    }

    // ---- Decrement stock ----
    $dec = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');
    foreach ($stockOps as $pid => $qtyDown) {
        $dec->execute([$qtyDown, $pid]);
    }

    // ---- Update loyalty points: subtract used, add earned ----
    $newBalance = $user['loyalty_points'] - $pointsToUse + $pointsEarned;
    $up = $pdo->prepare('UPDATE users SET loyalty_points = ? WHERE id = ?');
    $up->execute([$newBalance, $user['id']]);

    $pdo->commit();

    if ($selected !== null) {
        foreach ($selected as $key) { cart_remove($key); }
        unset($_SESSION['cart_selected']);
    } else {
        cart_clear();
    }
    flash('Payment successful! Order #' . $orderId . ' is confirmed.');
    header('Location: ' . base_url('order_complete.php?id=' . $orderId));
    exit;

} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('Order could not be completed: ' . $ex->getMessage(), 'error');
    header('Location: ' . base_url('cart.php'));
    exit;
}
