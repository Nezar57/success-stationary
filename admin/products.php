<?php
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'Manage Products';
$adminPage = 'products';

// ---- Delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    try {
        $del = db()->prepare('DELETE FROM products WHERE id = ?');
        $del->execute([$id]);
        flash('Product deleted.');
    } catch (Throwable $ex) {
        flash('Could not delete: it may be referenced by a bundle. Remove it from bundles first.', 'error');
    }
    header('Location: ' . base_url('admin/products.php'));
    exit;
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT *, category AS category_name FROM products p';
$params = [];
if ($search !== '') { $sql .= ' WHERE p.name LIKE ?'; $params[] = "%$search%"; }
$sql .= ' ORDER BY p.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

include __DIR__ . '/../app/layout/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/../app/layout/admin_nav.php'; ?>
    <div>
        <div class="page-head">
            <h1 style="margin:0">Products <span style="color:var(--muted);font-weight:400">(<?= count($products) ?>)</span></h1>
            <a class="btn" href="<?= e(base_url('admin/product_edit.php')) ?>">+ Add product</a>
        </div>

        <form method="get" style="margin-bottom:16px;display:flex;gap:8px;max-width:420px">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search products…"
                   style="flex:1;padding:10px;border:1px solid var(--line);border-radius:8px">
            <button class="btn" type="submit">Search</button>
        </form>

        <table class="data-table">
            <thead>
                <tr><th>ID</th><th></th><th>Name</th><th>Category</th><th>Level</th><th>Subject</th><th>Brand</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= (int)$p['id'] ?></td>
                    <td style="font-size:1.4rem;line-height:1">
                        <?php if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $p['image'] ?? '')): ?>
                            <img src="<?= e(base_url($p['image'])) ?>" alt="" style="height:40px;width:40px;object-fit:cover;border-radius:6px;display:block">
                        <?php else: ?>
                            <?= e($p['image'] ?: '') ?>
                        <?php endif; ?>
                    </td>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td><?= e($p['education_level']) ?></td>
                    <td><?= e($p['subject']) ?></td>
                    <td><?= e($p['brand']) ?></td>
                    <td><?= money($p['price']) ?></td>
                    <td><span class="<?= $p['stock_quantity'] <= 0 ? 'stock-out' : ($p['stock_quantity'] <= 20 ? 'stock-low' : '') ?>"><?= (int)$p['stock_quantity'] ?></span></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-sm btn-outline" href="<?= e(base_url('admin/product_edit.php?id=' . $p['id'])) ?>">Edit</a>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete this product permanently?">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
