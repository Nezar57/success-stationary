</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <strong>Success Stationary</strong>
            <p>Educational essentials &amp; stationery for university students across Malaysia.</p>
        </div>
        <div>
            <h4>Shop</h4>
            <a href="<?= e(base_url('index.php')) ?>">Products</a>
            <a href="<?= e(base_url('bundles.php')) ?>">Bundles</a>
            <a href="<?= e(base_url('cart.php')) ?>">Cart</a>
        </div>
        <div>
            <h4>Account</h4>
            <?php if (is_logged_in()): ?>
                <a href="<?= e(base_url('profile.php')) ?>">My Profile</a>
                <a href="<?= e(base_url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(base_url('login.php')) ?>">Login</a>
                <a href="<?= e(base_url('register.php')) ?>">Register</a>
            <?php endif; ?>
        </div>
        <div>
            <h4>Loyalty</h4>
            <p>Earn 1 point per <?= e(CURRENCY) ?>1 spent.<br>Redeem 100 pts = <?= money(100 * POINT_VALUE) ?> off.</p>
        </div>
    </div>
    <div class="footer-bottom">&copy; <?= date('Y') ?> Success Stationary. A student-focused e-commerce demo.</div>
</footer>

<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
</body>
</html>
