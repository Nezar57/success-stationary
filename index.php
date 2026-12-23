<?php
require_once __DIR__ . '/app/helpers.php';
$pageTitle = 'Products';

$category  = trim($_GET['category'] ?? '');
$level     = trim($_GET['level']    ?? '');
$subject   = trim($_GET['subject']  ?? '');
$brand     = trim($_GET['brand']    ?? '');
$search    = trim($_GET['q']        ?? '');
$sort      = $_GET['sort'] ?? 'newest';

$where  = [];
$params = [];
if ($category !== '') { $where[] = 'p.category = ?'; $params[] = $category; }
if ($level !== '')   { $where[] = 'p.education_level = ?'; $params[] = $level; }
if ($subject !== '') { $where[] = 'p.subject = ?';        $params[] = $subject; }
if ($brand !== '')   { $where[] = 'p.brand = ?';          $params[] = $brand; }
if ($search !== '')  { $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
                       $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = 'SELECT p.*, p.category AS category_name,
               (SELECT AVG(rating) FROM ratings r WHERE r.product_id = p.id) AS avg_rating,
               (SELECT COUNT(*)    FROM ratings r WHERE r.product_id = p.id) AS rating_count
        FROM products p';
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }

switch ($sort) {
    case 'price_low':  $sql .= ' ORDER BY p.price ASC'; break;
    case 'price_high': $sql .= ' ORDER BY p.price DESC'; break;
    case 'rating':     $sql .= ' ORDER BY avg_rating DESC'; break;
    case 'name':       $sql .= ' ORDER BY p.name ASC'; break;
    default:           $sql .= ' ORDER BY p.created_at DESC, p.id DESC';
}

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$levels     = ['Primary School', 'High School', 'Foundation', 'Diploma', 'Degree', 'Postgraduate', 'All Levels'];
$subjects   = db()->query("SELECT DISTINCT subject FROM products ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);
$brands     = db()->query("SELECT DISTINCT brand FROM products ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/app/layout/header.php';
?>
<section class="hero">
    <h1>Equip your mind. Excel every semester.</h1>
</section>

<div class="products-layout">

    <aside class="filters">
        <form id="filterForm" method="get" action="<?= e(base_url('index.php')) ?>">
            <h3>Filter products</h3>

            <div class="filter-group">
                <label for="q">Search</label>
                <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Title or keyword…">
            </div>

            <div class="filter-group">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= e($c) ?>" <?= $category === $c ? 'selected' : '' ?>>
                            <?= e($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="level">Education level</label>
                <select id="level" name="level">
                    <option value="">All levels</option>
                    <?php foreach ($levels as $lv): ?>
                        <option value="<?= e($lv) ?>" <?= $level === $lv ? 'selected' : '' ?>><?= e($lv) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="subject">Subject</label>
                <select id="subject" name="subject">
                    <option value="">All subjects</option>
                    <?php foreach ($subjects as $sb): ?>
                        <option value="<?= e($sb) ?>" <?= $subject === $sb ? 'selected' : '' ?>><?= e($sb) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="brand">Brand</label>
                <select id="brand" name="brand">
                    <option value="">All brands</option>
                    <?php foreach ($brands as $br): ?>
                        <option value="<?= e($br) ?>" <?= $brand === $br ? 'selected' : '' ?>><?= e($br) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-block">Apply filters</button>
            <a class="btn btn-outline btn-block" style="margin-top:8px" href="<?= e(base_url('index.php')) ?>">Reset</a>
        </form>
    </aside>

    <div>
        <div class="toolbar">
            <span class="count"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?> found</span>
            <form method="get" id="sortForm">
                <?php foreach (['category'=>$category,'level'=>$level,'subject'=>$subject,'brand'=>$brand,'q'=>$search] as $k=>$v): ?>
                    <?php if ($v !== '' && $v !== 0): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endif; ?>
                <?php endforeach; ?>
                <label style="font-size:.85rem;color:var(--muted);font-weight:700">Sort:
                    <select name="sort" onchange="document.getElementById('sortForm').submit()" style="padding:7px 9px;border:1px solid var(--line);border-radius:8px">
                        <option value="newest"     <?= $sort==='newest'?'selected':'' ?>>Newest</option>
                        <option value="price_low"  <?= $sort==='price_low'?'selected':'' ?>>Price: low → high</option>
                        <option value="price_high" <?= $sort==='price_high'?'selected':'' ?>>Price: high → low</option>
                        <option value="rating"     <?= $sort==='rating'?'selected':'' ?>>Top rated</option>
                        <option value="name"       <?= $sort==='name'?'selected':'' ?>>Name A–Z</option>
                    </select>
                </label>
            </form>
        </div>

        <?php if (!$products): ?>
            <div class="flash flash-info">No products match your filters. Try broadening your search.</div>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($products as $p): ?>
                    <article class="card">
                        <a href="<?= e(base_url('product.php?id=' . $p['id'])) ?>" style="text-decoration:none">
                            <div class="card-thumb"><?= product_img($p['image'], $p['name']) ?></div>
                        </a>
                        <div class="card-body">
                            <span class="card-cat"><?= e($p['category_name']) ?></span>
                            <h3 class="card-title">
                                <a href="<?= e(base_url('product.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a>
                            </h3>
                            <div class="card-meta">
                                <span class="tag"><?= e($p['education_level']) ?></span>
                                <span class="tag"><?= e($p['subject']) ?></span>
                                <span class="tag"><?= e($p['brand']) ?></span>
                            </div>
                            <div class="card-rating">
                                <?php if ($p['rating_count']): ?>
                                    <?= stars($p['avg_rating']) ?> <small>(<?= (int)$p['rating_count'] ?>)</small>
                                <?php else: ?>
                                    <small style="color:var(--muted)">No reviews yet</small>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer">
                                <span class="price"><?= money($p['price']) ?></span>
                                <?php if ($p['stock_quantity'] <= 0): ?>
                                    <span class="stock-out">Sold out</span>
                                <?php else: ?>
                                    <form method="post" action="<?= e(base_url('cart.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="type" value="product">
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <button class="btn btn-sm btn-accent" type="submit">Add</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <?php if ($p['stock_quantity'] > 0 && $p['stock_quantity'] <= 20): ?>
                                <div class="stock-low" style="margin-top:6px">Only <?= (int)$p['stock_quantity'] ?> left</div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/app/layout/footer.php'; ?>
