<?php
/**
 * Admin — Create / Update a product.
 * GET  ?id=N  -> edit existing product
 * GET  (none) -> blank create form
 * POST       -> validate + save (insert or update)
 */
require_once __DIR__ . '/../app/helpers.php';
require_admin();

$adminPage = 'products';

$educationLevels = ['Primary School', 'High School', 'Foundation', 'Diploma', 'Degree', 'Postgraduate', 'All Levels'];

$existingCategories = db()->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;

// Default record for a fresh create.
$product = [
    'id'              => 0,
    'name'            => '',
    'description'     => '',
    'price'           => '',
    'category'        => '',
    'education_level' => 'All Levels',
    'subject'         => '',
    'brand'           => '',
    'stock_quantity'  => 0,
    'image'           => '',
];

if ($isEdit && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('Product not found.', 'error');
        header('Location: ' . base_url('admin/products.php'));
        exit;
    }
    $product = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Collect & sanitise input.
    $product['id']              = (int)($_POST['id'] ?? 0);
    $product['name']            = trim($_POST['name'] ?? '');
    $product['description']     = trim($_POST['description'] ?? '');
    $product['price']           = trim($_POST['price'] ?? '');
    $product['category']        = trim($_POST['category'] ?? '');
    $product['education_level'] = $_POST['education_level'] ?? 'All Levels';
    $product['subject']         = trim($_POST['subject'] ?? '');
    $product['brand']           = trim($_POST['brand'] ?? '');
    $product['stock_quantity']  = (int)($_POST['stock_quantity'] ?? 0);
    $product['image']           = trim($_POST['image'] ?? '');
    $isEdit = $product['id'] > 0;

    // Handle image upload
    if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $uploadDir = __DIR__ . '/../assets/uploads/products/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $filename = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $filename)) {
                $product['image'] = 'assets/uploads/products/' . $filename;
            }
        } else {
            $errors[] = 'Invalid image format. Allowed: JPG, PNG, GIF, WebP.';
        }
    }

    // Validation.
    if ($product['name'] === '')                          $errors[] = 'Product name is required.';
    if ($product['description'] === '')                   $errors[] = 'Description is required.';
    if (!is_numeric($product['price']) || $product['price'] < 0) $errors[] = 'Price must be a valid non-negative number.';
    if ($product['stock_quantity'] < 0)                   $errors[] = 'Stock cannot be negative.';
    if (!in_array($product['education_level'], $educationLevels, true)) $errors[] = 'Invalid education level.';

    if ($product['category'] === '') $errors[] = 'Category is required.';

    if ($product['subject'] === '') $product['subject'] = 'General';
    if ($product['brand'] === '')   $product['brand']   = 'Generic';

    if (!$errors) {
        if ($isEdit) {
            $stmt = db()->prepare(
                'UPDATE products SET name=?, description=?, price=?, category=?, education_level=?,
                 subject=?, brand=?, stock_quantity=?, image=? WHERE id=?'
            );
            $stmt->execute([
                $product['name'], $product['description'], $product['price'], $product['category'],
                $product['education_level'], $product['subject'], $product['brand'],
                $product['stock_quantity'], $product['image'], $product['id'],
            ]);
            flash('Product updated successfully.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO products (name, description, price, category, education_level, subject, brand, stock_quantity, image)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $product['name'], $product['description'], $product['price'], $product['category'],
                $product['education_level'], $product['subject'], $product['brand'],
                $product['stock_quantity'], $product['image'],
            ]);
            flash('Product created successfully.');
        }
        header('Location: ' . base_url('admin/products.php'));
        exit;
    }
}

$pageTitle = $isEdit ? 'Edit Product' : 'Add Product';
include __DIR__ . '/../app/layout/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/../app/layout/admin_nav.php'; ?>
    <div>
        <div class="page-head">
            <h1 style="margin:0"><?= $isEdit ? 'Edit Product #' . (int)$product['id'] : 'Add New Product' ?></h1>
            <a class="btn btn-outline" href="<?= e(base_url('admin/products.php')) ?>">← Back to products</a>
        </div>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <ul style="margin:0;padding-left:18px">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="card form-card" style="max-width:760px;padding:28px 32px">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">

            <div class="field">
                <label for="name">Product name</label>
                <input type="text" id="name" name="name" value="<?= e($product['name']) ?>" required>
            </div>

            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" required><?= e($product['description']) ?></textarea>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="price">Price (<?= e(CURRENCY) ?>)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" value="<?= e($product['price']) ?>" required>
                </div>
                <div class="field">
                    <label for="stock_quantity">Stock quantity</label>
                    <input type="number" id="stock_quantity" name="stock_quantity" min="0" value="<?= (int)$product['stock_quantity'] ?>" required>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" required
                           value="<?= e($product['category']) ?>"
                           placeholder="e.g. Textbooks" list="cat-list">
                    <datalist id="cat-list">
                        <?php foreach ($existingCategories as $cat): ?>
                            <option value="<?= e($cat) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="field">
                    <label for="education_level">Education level</label>
                    <select id="education_level" name="education_level">
                        <?php foreach ($educationLevels as $lvl): ?>
                            <option value="<?= e($lvl) ?>" <?= $lvl === $product['education_level'] ? 'selected' : '' ?>><?= e($lvl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" value="<?= e($product['subject']) ?>" placeholder="e.g. Engineering, General">
                </div>
                <div class="field">
                    <label for="brand">Brand</label>
                    <input type="text" id="brand" name="brand" value="<?= e($product['brand']) ?>" placeholder="e.g. Pearson, Casio">
                </div>
            </div>

            <div class="field">
                <label>Product image</label>
                <?php if ($product['image'] && preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $product['image'])): ?>
                    <div style="margin-bottom:10px">
                        <img src="<?= e(base_url($product['image'])) ?>" alt="Current image"
                             style="max-height:120px;max-width:220px;object-fit:contain;border:1px solid var(--line);border-radius:8px;padding:6px;background:#fff">
                    </div>
                <?php endif; ?>
                <input type="file" id="image_file" name="image_file" accept="image/jpeg,image/png,image/gif,image/webp"
                       style="padding:8px;border:1px solid var(--line);border-radius:9px;width:100%;background:#fff;font-family:inherit">
                <input type="hidden" name="image" value="<?= e($product['image']) ?>">
                <small style="color:var(--muted)">JPG, PNG, GIF or WebP. Leave empty to keep the current image.</small>
            </div>

            <div style="margin-top:8px">
                <button class="btn" type="submit"><?= $isEdit ? 'Save changes' : 'Create product' ?></button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
