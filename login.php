<?php
require_once __DIR__ . '/app/helpers.php';
$pageTitle = 'Login';

if (is_logged_in()) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$error    = '';
$redirect = $_GET['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim($_POST['email'] ?? '');
    $pw    = $_POST['password'] ?? '';
    $redirect = $_POST['redirect'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pw, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['role'] = $user['role'];
        flash('Welcome back, ' . explode(' ', $user['name'])[0] . '!');
        // Safe local redirect only.
        if ($redirect && strpos($redirect, '://') === false && $redirect[0] === '/') {
            header('Location: ' . $redirect);
        } elseif ($user['role'] === 'admin') {
            header('Location: ' . base_url('admin/index.php'));
        } else {
            header('Location: ' . base_url('index.php'));
        }
        exit;
    }
    $error = 'Invalid email or password.';
}

include __DIR__ . '/app/layout/header.php';
?>
<div class="auth-wrap">
    <h1>Welcome back</h1>
    <p class="sub">Log in to your Success Stationary account.</p>

    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button class="btn btn-block" type="submit">Log in</button>
    </form>

    <p class="auth-alt">New here? <a href="<?= e(base_url('register.php')) ?>">Create an account</a></p>

    <?php if (DB_NAME === 'success_stationary_demo'): ?>
    <div class="demo-creds">
        <strong>Demo accounts</strong> (password for all: <code>DemoStore2026!</code>)<br>
        Admin: <code>admin@example.test</code><br>
        Customer: <code>student@example.test</code>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/app/layout/footer.php'; ?>
