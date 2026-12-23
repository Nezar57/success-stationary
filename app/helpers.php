<?php
/**
 * Shared helper functions used across the whole application.
 */

require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*  Output / formatting helpers  */

/** Escape a string for safe HTML output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Format a number as currency, e.g. RM 189.90 */
function money($amount): string
{
    return CURRENCY . ' ' . number_format((float)$amount, 2);
}

/** Render a 5-star rating row from a numeric value (0-5). */
function stars($value): string
{
    $value = max(0, min(5, (float)$value));
    return round($value, 1) . ' / 5';
}

/*  Session / auth helpers  */

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached === null) {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $cached = $stmt->fetch() ?: null;
    }
    return $cached;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

/** Force login; redirect to login page if not authenticated. */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])));
        exit;
    }
}

/** Force admin; 403 if not an admin. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('403 Forbidden — administrator access required.');
    }
}

/*  CSRF protection  */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            die('Session expired or invalid request token. Please go back and try again.');
        }
    }
}

/*  URL helper  */

/**
 * Build a URL relative to the application root, so the project
 * works whether deployed at domain root or in a sub-folder.
 */
function base_url(string $path = ''): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    // If we are inside /admin, step back to the app root.
    if (substr($dir, -6) === '/admin') {
        $dir = substr($dir, 0, -6);
    }
    $dir = rtrim($dir, '/');
    return ($dir === '' ? '' : $dir) . '/' . ltrim($path, '/');
}

/*  Cart helpers (session based)  */

function cart(): array
{
    return $_SESSION['cart'] ?? [];   // [ key => ['type'=>'product'|'bundle','id'=>int,'qty'=>int] ]
}

function cart_count(): int
{
    $n = 0;
    foreach (cart() as $line) {
        $n += $line['qty'];
    }
    return $n;
}

function cart_add(string $type, int $id, int $qty = 1): void
{
    $key = $type . '_' . $id;
    $cart = cart();
    if (isset($cart[$key])) {
        $cart[$key]['qty'] += $qty;
    } else {
        $cart[$key] = ['type' => $type, 'id' => $id, 'qty' => $qty];
    }
    $_SESSION['cart'] = $cart;
}

function cart_update(string $key, int $qty): void
{
    $cart = cart();
    if (isset($cart[$key])) {
        if ($qty <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key]['qty'] = $qty;
        }
        $_SESSION['cart'] = $cart;
    }
}

function cart_remove(string $key): void
{
    $cart = cart();
    unset($cart[$key]);
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

/**
 * Resolve cart lines into detailed rows with live pricing & names.
 * Returns ['lines' => [...], 'subtotal' => float].
 */
function cart_detailed(): array
{
    $lines = [];
    $subtotal = 0.0;
    foreach (cart() as $key => $line) {
        if ($line['type'] === 'product') {
            $stmt = db()->prepare('SELECT id, name, price, stock_quantity, image FROM products WHERE id = ?');
            $stmt->execute([$line['id']]);
            $p = $stmt->fetch();
            if (!$p) continue;
            $lineTotal = $p['price'] * $line['qty'];
            $lines[] = [
                'key' => $key, 'type' => 'product', 'id' => $p['id'],
                'name' => $p['name'], 'price' => (float)$p['price'],
                'qty' => $line['qty'], 'stock' => (int)$p['stock_quantity'],
                'image' => $p['image'], 'line_total' => $lineTotal,
            ];
        } else { // bundle
            $stmt = db()->prepare('SELECT id, name, price, image FROM bundles WHERE id = ?');
            $stmt->execute([$line['id']]);
            $b = $stmt->fetch();
            if (!$b) continue;
            $lineTotal = $b['price'] * $line['qty'];
            $lines[] = [
                'key' => $key, 'type' => 'bundle', 'id' => $b['id'],
                'name' => $b['name'], 'price' => (float)$b['price'],
                'qty' => $line['qty'], 'stock' => null,
                'image' => $b['image'], 'line_total' => $lineTotal,
            ];
        }
        $subtotal += $lineTotal;
    }
    return ['lines' => $lines, 'subtotal' => round($subtotal, 2)];
}

/** Human-readable label for an order status. */
function order_status_label(string $status): string
{
    return [
        'paid'             => 'Order Placed',
        'processing'       => 'Processing',
        'shipped'          => 'Shipped',
        'out_for_delivery' => 'Out for Delivery',
        'completed'        => 'Delivered',
        'cancelled'        => 'Cancelled',
    ][$status] ?? ucwords(str_replace('_', ' ', $status));
}

/**
 * Render a product image: <img> for file paths, plain text otherwise.
 */
function product_img(string $image, string $alt = ''): string
{
    if ($image && preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $image)) {
        return '<img src="' . e(base_url($image)) . '" alt="' . e($alt) . '" loading="lazy">';
    }
    return e($image ?: 'No image');
}

/** Aggregate product ratings: ['avg'=>float,'count'=>int]. */
function product_rating_summary(int $productId): array
{
    $stmt = db()->prepare('SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM ratings WHERE product_id = ?');
    $stmt->execute([$productId]);
    $row = $stmt->fetch();
    return ['avg' => round((float)($row['avg'] ?? 0), 1), 'count' => (int)($row['cnt'] ?? 0)];
}

/** Flash message helpers. */
function flash(string $msg, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
