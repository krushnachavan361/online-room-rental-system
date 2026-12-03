</main>
<footer class="site-footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-5">
                <a class="brand text-white" href="<?= e(url()) ?>"><span class="brand-mark"><i class="bi bi-key-fill"></i></span><?= e(APP_NAME) ?></a>
                <p class="mt-3 mb-0 footer-muted">Verified rooms, PGs and flats from local owners. Search, book and move in without the broker.</p>
            </div>
            <div class="col-6 col-lg-3">
                <h6>Find a place</h6>
                <ul class="list-unstyled footer-links">
                    <?php foreach (array_slice(CATEGORIES, 0, 4) as $c): ?>
                        <li><a href="<?= e(url('search.php?category=' . urlencode($c))) ?>"><?= e($c) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h6>Account</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= e(url('login.php')) ?>">Sign in</a></li>
                    <li><a href="<?= e(url('register.php')) ?>">Register as tenant</a></li>
                    <li><a href="<?= e(url('register.php?role=owner')) ?>">Register as owner</a></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary-subtle my-4">
        <p class="small footer-muted mb-0">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
