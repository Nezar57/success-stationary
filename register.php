<?php
require_once __DIR__ . '/app/helpers.php';
$pageTitle = 'Register';

if (is_logged_in()) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'university' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old['name']       = trim($_POST['name'] ?? '');
    $old['email']      = trim($_POST['email'] ?? '');
    $old['phone']      = trim($_POST['phone'] ?? '');
    $old['university'] = trim($_POST['university'] ?? '');
    $pw   = $_POST['password'] ?? '';
    $pw2  = $_POST['password2'] ?? '';

    if ($old['name'] === '')                          $errors[] = 'Please enter your full name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($pw) < 6)                              $errors[] = 'Password must be at least 6 characters.';
    if ($pw !== $pw2)                                 $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$old['email']]);
        if ($chk->fetch()) {
            $errors[] = 'An account with that email already exists.';
        } else {
            $hash = password_hash($pw, PASSWORD_BCRYPT);
            $ins = db()->prepare(
                'INSERT INTO users (name, email, password, role, phone, university, loyalty_points)
                 VALUES (?,?,?,?,?,?,0)');
            $ins->execute([$old['name'], $old['email'], $hash, 'customer', $old['phone'] ?: null, $old['university'] ?: null]);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
            flash('Welcome to Success Stationary, ' . explode(' ', $old['name'])[0] . '!');
            header('Location: ' . base_url('index.php'));
            exit;
        }
    }
}

include __DIR__ . '/app/layout/header.php';
?>
<div class="auth-wrap">
    <h1>Create your account</h1>
    <p class="sub">Join Success Stationary and start earning loyalty points.</p>

    <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" required value="<?= e($old['name']) ?>">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= e($old['email']) ?>">
        </div>
        <div class="field">
            <label for="university">University (optional)</label>
            <input type="text" id="university" name="university" value="<?= e($old['university']) ?>">
        </div>
        <div class="field">
            <label for="phone">Phone (optional)</label>
            <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6">
        </div>
        <div class="field">
            <label for="password2">Confirm password</label>
            <input type="password" id="password2" name="password2" required minlength="6">
        </div>
        <button class="btn btn-block" type="submit">Create account</button>
    </form>

    <p class="auth-alt">Already have an account? <a href="<?= e(base_url('login.php')) ?>">Log in</a></p>
</div>
<?php include __DIR__ . '/app/layout/footer.php'; ?>
