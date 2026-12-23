<?php
require_once __DIR__ . '/app/helpers.php';
$pageTitle = 'Study Bundles';

$bundles = db()->query('SELECT * FROM bundles ORDER BY id')->fetchAll();

// For each bundle, decode JSON items and compute the "à la carte" value.
foreach ($bundles as &$b) {
    $rawItems  = json_decode($b['items'] ?? '[]', true) ?: [];
    $b['items'] = [];
    $b['retail'] = 0.0;
    foreach ($rawItems as $it) {
        $ps = db()->prepare('SELECT id, name, price, image FROM products WHERE id = ?');
        $ps->execute([$it['product_id']]);
        $p = $ps->fetch();
        if ($p) {
            $b['items'][] = ['id' => $p['id'], 'name' => $p['name'],
                             'price' => (float)$p['price'], 'image' => $p['image'],
                             'quantity' => $it['qty']];
            $b['retail'] += $p['price'] * $it['qty'];
        }
    }
    $b['save'] = max(0, $b['retail'] - $b['price']);
}
unset($b);

include __DIR__ . '/app/layout/header.php';
?>
<section class="hero">
    <div>
        <h1>Curated study bundles</h1>
        <p>Hand-picked kits for each field of study — buy them together and save versus
           purchasing each item separately.</p>
    </div>
</section>

<div class="bundle-grid">
    <?php foreach ($bundles as $b): ?>
        <article class="bundle-card">
            <?php if ($b['image']): ?><?= product_img($b['image'], $b['name']) ?><?php endif; ?>
            <h3><?= e($b['name']) ?></h3>
            <p style="color:var(--muted);font-size:.92rem"><?= e($b['description']) ?></p>

            <ul class="bundle-includes">
                <?php foreach ($b['items'] as $it): ?>
                    <li>
                        <span><?= e($it['name']) ?><?= $it['quantity']>1 ? ' ×'.$it['quantity'] : '' ?></span>
                        <span style="color:var(--muted)"><?= money($it['price'] * $it['quantity']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="bundle-price">
                <span class="was"><?= money($b['retail']) ?></span>
                <span class="now"><?= money($b['price']) ?></span>
                <?php if ($b['save'] > 0): ?>
                    <span class="save-pill">Save <?= money($b['save']) ?></span>
                <?php endif; ?>
            </div>

            <form method="post" action="<?= e(base_url('cart.php')) ?>" style="margin-top:auto">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="type" value="bundle">
                <input type="hidden" name="id" value="<?= $b['id'] ?>">
                <button class="btn btn-accent btn-block" type="submit">Add bundle to cart</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/app/layout/footer.php'; ?>
