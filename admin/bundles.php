<?php
require_once __DIR__ . '/../app/helpers.php';
$pdo = db();

// Delete Logic
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM bundles WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: bundles.php?deleted=1");
    exit;
}

// Create Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = [];
    foreach ($_POST['product_ids'] as $i => $pid) {
        $qty = (int)($_POST['quantities'][$i] ?? 0);
        if ($pid && $qty > 0) {
            $items[] = ['product_id' => (int)$pid, 'qty' => $qty];
        }
    }
    $stmt = $pdo->prepare("INSERT INTO bundles (name, description, price, image, items) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_POST['name'], $_POST['description'], $_POST['price'], $_POST['image'], json_encode($items)]);
    header("Location: bundles.php?success=1");
    exit;
}

$adminPage = 'bundles';
$products = $pdo->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
$existing_bundles = $pdo->query('SELECT * FROM bundles ORDER BY id DESC')->fetchAll();
include __DIR__ . '/../app/layout/header.php';
?>

<div class="admin-layout">
    <?php include __DIR__ . '/../app/layout/admin_nav.php'; ?>
    <div>
        <div class="page-head"><h1 style="margin:0">Manage Bundles</h1></div>

        <?php if (isset($_GET['success'])): ?>
            <div class="flash flash-success">Bundle created successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="flash flash-error">Bundle deleted.</div>
        <?php endif; ?>

        <div class="summary" style="max-width:560px;margin-bottom:36px">
            <h3 style="margin-bottom:20px">Create New Bundle</h3>
            <form method="POST" action="">
                <div class="field">
                    <label>Bundle name</label>
                    <input type="text" name="name" placeholder="e.g. Starter Study Kit" required>
                </div>
                <div class="field">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Short description of the bundle" required></textarea>
                </div>
                <div class="form-grid-2">
                    <div class="field">
                        <label>Price (RM)</label>
                        <input type="number" step="0.01" min="0" name="price" placeholder="0.00" required>
                    </div>
                    <div class="field">
                        <label>Image path (optional)</label>
                        <input type="text" name="image">
                    </div>
                </div>

                <label style="display:block;font-size:.85rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:10px">Select products</label>
                <?php for ($i = 0; $i < 4; $i++): ?>
                    <div style="display:flex;gap:10px;margin-bottom:10px;align-items:center">
                        <select name="product_ids[]" style="flex:1;padding:10px 11px;border:1px solid var(--line);border-radius:9px;font-size:.96rem;font-family:inherit;background:#fff">
                            <option value="">Select a product…</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="quantities[]" value="1" min="1"
                               style="width:72px;padding:10px;border:1px solid var(--line);border-radius:9px;font-size:.96rem;text-align:center">
                    </div>
                <?php endfor; ?>

                <button type="submit" class="btn btn-accent" style="margin-top:8px">Save Bundle</button>
            </form>
        </div>

        <h2 class="section-title">Existing Bundles</h2>
        <table class="data-table">
            <thead><tr><th>ID</th><th>Name</th><th>Price</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach($existing_bundles as $eb): ?>
                <tr>
                    <td>#<?= $eb['id'] ?></td>
                    <td><?= e($eb['name']) ?></td>
                    <td><?= money($eb['price']) ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline" href="bundle_edit.php?id=<?= $eb['id'] ?>">Edit</a>
                        <a class="btn btn-sm" style="background:var(--danger);color:white;" href="?delete=<?= $eb['id'] ?>" onclick="return confirm('Delete this bundle?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
