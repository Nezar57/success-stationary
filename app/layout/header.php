<?php
require_once __DIR__ . '/../helpers.php';
$u = current_user();
$pageTitle = $pageTitle ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='74' font-size='77' font-weight='bold'>SS</text></svg>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <?php if ($u && $u['role'] === 'admin'): ?>
            <span class="brand">
                <span class="brand-text"><?= e(SITE_NAME) ?></span>
            </span>
        <?php else: ?>
            <a class="brand" href="<?= e(base_url('index.php')) ?>">
                <span class="brand-text"><?= e(SITE_NAME) ?></span>
            </a>
        <?php endif; ?>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">Menu</button>

        <nav class="main-nav" id="mainNav">
            <?php if (!$u || $u['role'] !== 'admin'): ?>
                <a href="<?= e(base_url('index.php')) ?>">Products</a>
                <a href="<?= e(base_url('bundles.php')) ?>">Bundles</a>
                <a class="cart-link" href="<?= e(base_url('cart.php')) ?>">
                    Cart <span class="cart-badge" id="cartBadge"><?= cart_count() ?></span>
                </a>
            <?php endif; ?>
            <?php if ($u): ?>
                <?php if ($u['role'] === 'admin'): ?>
                    <a href="<?= e(base_url('admin/index.php')) ?>">Admin</a>
                <?php else: ?>
                    <a href="<?= e(base_url('profile.php')) ?>"><?= e(explode(' ', $u['name'])[0]) ?>
                        <span class="points-pill"><?= (int)$u['loyalty_points'] ?> pts</span>
                    </a>
                <?php endif; ?>
                <a href="<?= e(base_url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(base_url('login.php')) ?>">Login</a>
                <a class="btn-nav" href="<?= e(base_url('register.php')) ?>">Sign&nbsp;up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container page">
<?php foreach (get_flashes() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
