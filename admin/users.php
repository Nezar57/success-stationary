<?php
/**
 * Admin — Manage users (Read + Delete).
 */
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'Manage Users';
$adminPage = 'users';

// ---- Delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $me = current_user();

    if ($id === (int)$me['id']) {
        flash('You cannot delete the account you are currently signed in with.', 'error');
    } else {
        // Keep at least one admin in the system.
        $target = db()->prepare('SELECT role FROM users WHERE id = ?');
        $target->execute([$id]);
        $role = $target->fetchColumn();

        if ($role === 'admin') {
            $admins = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            if ($admins <= 1) {
                flash('Cannot delete the last remaining administrator.', 'error');
                header('Location: ' . base_url('admin/users.php'));
                exit;
            }
        }
        try {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            flash('User deleted (their orders were removed too).');
        } catch (Throwable $ex) {
            flash('Could not delete that user.', 'error');
        }
    }
    header('Location: ' . base_url('admin/users.php'));
    exit;
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT u.*,
               (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count
        FROM users u';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE u.name LIKE ? OR u.email LIKE ?';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= ' ORDER BY u.id ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../app/layout/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/../app/layout/admin_nav.php'; ?>
    <div>
        <div class="page-head">
            <h1 style="margin:0">Users <span style="color:var(--muted);font-weight:400">(<?= count($users) ?>)</span></h1>
            <a class="btn" href="<?= e(base_url('admin/user_edit.php')) ?>">+ Add user</a>
        </div>

        <form method="get" style="margin-bottom:16px;display:flex;gap:8px;max-width:420px">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search name or email…"
                   style="flex:1;padding:10px;border:1px solid var(--line);border-radius:8px">
            <button class="btn" type="submit">Search</button>
        </form>

        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>University</th><th>Points</th><th>Orders</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-customer' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td><?= e($u['university'] ?: '—') ?></td>
                    <td><?= (int)$u['loyalty_points'] ?></td>
                    <td><?= (int)$u['order_count'] ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-sm btn-outline" href="<?= e(base_url('admin/user_edit.php?id=' . $u['id'])) ?>">Edit</a>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete this user and all their orders?">Delete</button>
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
