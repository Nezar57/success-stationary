<?php
/* Renders the admin sidebar. Expects $adminPage to mark the active link. */
$adminPage = $adminPage ?? '';
$links = [
    'index'    => ['Dashboard',  'index.php'],
    'products' => ['Products',   'products.php'],
    'bundles'  => ['Bundles',    'bundles.php'],
    'users'    => ['Users',      'users.php'],
    'orders'   => ['Orders',     'orders.php'],
];
?>
<aside class="admin-side">
    <?php foreach ($links as $key => [$label, $file]): ?>
        <a class="<?= $adminPage === $key ? 'active' : '' ?>" href="<?= e(base_url('admin/' . $file)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</aside>
