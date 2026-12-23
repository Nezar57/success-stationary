<?php
/**
 * Admin — Create / Update a user.
 * GET ?id=N -> edit; GET -> create; POST -> save.
 * On edit, password is optional (left blank = unchanged).
 */
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$adminPage = 'users';

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;

$user = [
    'id'             => 0,
    'name'           => '',
    'email'          => '',
    'role'           => 'customer',
    'phone'          => '',
    'university'     => '',
    'loyalty_points' => 0,
];

if ($isEdit && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('User not found.', 'error');
        header('Location: ' . base_url('admin/users.php'));
        exit;
    }
    $user = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $user['id']             = (int)($_POST['id'] ?? 0);
    $user['name']           = trim($_POST['name'] ?? '');
    $user['email']          = trim($_POST['email'] ?? '');
    $user['role']           = ($_POST['role'] ?? 'customer') === 'admin' ? 'admin' : 'customer';
    $user['phone']          = trim($_POST['phone'] ?? '');
    $user['university']     = trim($_POST['university'] ?? '');
    $user['loyalty_points'] = max(0, (int)($_POST['loyalty_points'] ?? 0));
    $password               = $_POST['password'] ?? '';
    $isEdit = $user['id'] > 0;

    if ($user['name'] === '')  $errors[] = 'Name is required.';
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (!$isEdit && strlen($password) < 6) $errors[] = 'Password must be at least 6 characters for a new user.';
    if ($isEdit && $password !== '' && strlen($password) < 6) $errors[] = 'New password must be at least 6 characters.';

    // Unique email check (excluding self on edit).
    if (!$errors) {
        $chk = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $chk->execute([$user['email'], $user['id']]);
        if ($chk->fetch()) $errors[] = 'That email is already registered to another user.';
    }

    // Prevent demoting the last admin.
    if (!$errors && $isEdit && $user['role'] !== 'admin') {
        $wasAdmin = db()->prepare('SELECT role FROM users WHERE id = ?');
        $wasAdmin->execute([$user['id']]);
        if ($wasAdmin->fetchColumn() === 'admin') {
            $admins = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            if ($admins <= 1) $errors[] = 'You cannot demote the last administrator.';
        }
    }

    if (!$errors) {
        if ($isEdit) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = db()->prepare('UPDATE users SET name=?, email=?, role=?, phone=?, university=?, loyalty_points=?, password=? WHERE id=?');
                $stmt->execute([$user['name'], $user['email'], $user['role'], $user['phone'], $user['university'], $user['loyalty_points'], $hash, $user['id']]);
            } else {
                $stmt = db()->prepare('UPDATE users SET name=?, email=?, role=?, phone=?, university=?, loyalty_points=? WHERE id=?');
                $stmt->execute([$user['name'], $user['email'], $user['role'], $user['phone'], $user['university'], $user['loyalty_points'], $user['id']]);
            }
            flash('User updated successfully.');
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db()->prepare('INSERT INTO users (name, email, password, role, phone, university, loyalty_points) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$user['name'], $user['email'], $hash, $user['role'], $user['phone'], $user['university'], $user['loyalty_points']]);
            flash('User created successfully.');
        }
        header('Location: ' . base_url('admin/users.php'));
        exit;
    }
}

$pageTitle = $isEdit ? 'Edit User' : 'Add User';
include __DIR__ . '/../app/layout/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/../app/layout/admin_nav.php'; ?>
    <div>
        <div class="page-head">
            <h1 style="margin:0"><?= $isEdit ? 'Edit User #' . (int)$user['id'] : 'Add New User' ?></h1>
            <a class="btn btn-outline" href="<?= e(base_url('admin/users.php')) ?>">← Back to users</a>
        </div>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <ul style="margin:0;padding-left:18px">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="card form-card" style="max-width:680px">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">

            <div class="form-grid-2">
                <div class="field">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?= e($user['name']) ?>" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($user['email']) ?>" required>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="customer" <?= $user['role'] === 'customer' ? 'selected' : '' ?>>Customer</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                </div>
                <div class="field">
                    <label for="loyalty_points">Loyalty points</label>
                    <input type="number" id="loyalty_points" name="loyalty_points" min="0" value="<?= (int)$user['loyalty_points'] ?>">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" value="<?= e($user['phone']) ?>">
                </div>
                <div class="field">
                    <label for="university">University</label>
                    <input type="text" id="university" name="university" value="<?= e($user['university']) ?>">
                </div>
            </div>

            <div class="field">
                <label for="password"><?= $isEdit ? 'New password (leave blank to keep current)' : 'Password' ?></label>
                <input type="password" id="password" name="password" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
            </div>

            <div style="margin-top:8px">
                <button class="btn" type="submit"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
