<?php
require_once __DIR__ . '/app/helpers.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = db()->prepare('SELECT *, category AS category_name FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Not found';
    include __DIR__ . '/app/layout/header.php';
    echo '<div class="flash flash-error">Product not found.</div>';
    echo '<a class="btn" href="' . e(base_url('index.php')) . '">Back to products</a>';
    include __DIR__ . '/app/layout/footer.php';
    exit;
}


$summary = product_rating_summary($id);

$rstmt = db()->prepare(
    'SELECT r.*, u.name AS author FROM ratings r JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ? ORDER BY r.verified DESC, r.created_at DESC');
$rstmt->execute([$id]);
$reviews = $rstmt->fetchAll();


$pageTitle = $product['name'];
include __DIR__ . '/app/layout/header.php';
?>
<p style="margin-bottom:14px"><a href="<?= e(base_url('index.php')) ?>">← Back to products</a></p>

<div class="detail">
    <div class="detail-media"><?= product_img($product['image'], $product['name']) ?></div>
    <div>
        <span class="card-cat"><?= e($product['category_name']) ?></span>
        <h1><?= e($product['name']) ?></h1>

        <div class="card-rating" style="font-size:1.05rem">
            <?php if ($summary['count']): ?>
                <span style="color:var(--accent)"><?= stars($summary['avg']) ?></span>
                <?= $summary['avg'] ?> · <a href="#reviews"><?= $summary['count'] ?> review<?= $summary['count']===1?'':'s' ?></a>
            <?php else: ?>
                <small style="color:var(--muted)">No reviews yet — be the first!</small>
            <?php endif; ?>
        </div>

        <div class="meta-row">
            <span class="tag"><?= e($product['education_level']) ?></span>
            <span class="tag"><?= e($product['subject']) ?></span>
            <span class="tag"><?= e($product['brand']) ?></span>
        </div>

        <div class="price"><?= money($product['price']) ?></div>
        <p class="desc"><?= e($product['description']) ?></p>

        <table class="spec-table">
            <tr><td>Category</td><td><?= e($product['category_name']) ?></td></tr>
            <tr><td>Education level</td><td><?= e($product['education_level']) ?></td></tr>
            <tr><td>Subject</td><td><?= e($product['subject']) ?></td></tr>
            <tr><td>Brand</td><td><?= e($product['brand']) ?></td></tr>
            <tr><td>Availability</td><td>
                <?php if ($product['stock_quantity'] > 0): ?>
                    <span style="color:var(--primary);font-weight:700"><?= (int)$product['stock_quantity'] ?> in stock</span>
                <?php else: ?>
                    <span class="stock-out">Sold out</span>
                <?php endif; ?>
            </td></tr>
        </table>

        <?php if ($product['stock_quantity'] > 0): ?>
            <form method="post" action="<?= e(base_url('cart.php')) ?>" class="qty-row">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="type" value="product">
                <input type="hidden" name="id" value="<?= $product['id'] ?>">
                <label for="qty" style="font-weight:700">Qty</label>
                <input type="number" id="qty" name="qty" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>">
                <button class="btn btn-accent" type="submit">Add to cart</button>
            </form>
        <?php else: ?>
            <button class="btn" disabled>Currently unavailable</button>
        <?php endif; ?>
    </div>
</div>

<!-- ---------- Reviews / testimonials ---------- -->
<h2 class="section-title" id="reviews">Ratings &amp; Testimonials</h2>

<?php if (!$reviews): ?>
    <p style="color:var(--muted);margin-bottom:18px">No reviews yet for this product.</p>
<?php else: ?>
    <?php foreach ($reviews as $r): ?>
        <div class="review">
            <div class="review-head">
                <div>
                    <span class="review-author"><?= e($r['author']) ?></span>
                    <?php if ($r['verified']): ?><span class="verified-badge">✓ Verified purchase</span><?php endif; ?>
                </div>
                <span class="review-date"><?= e(date('d M Y', strtotime($r['created_at']))) ?></span>
            </div>
            <div class="review-stars"><?= stars($r['rating']) ?></div>
            <?php if ($r['title']): ?><div class="review-title"><?= e($r['title']) ?></div><?php endif; ?>
            <?php if ($r['comment']): ?><p><?= e($r['comment']) ?></p><?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>


<?php include __DIR__ . '/app/layout/footer.php'; ?>
