<?php
require_once __DIR__ . '/includes/functions.php';

if (auth()) redirect(ROLE_HOME[auth_role()]);

$role = $_POST['role'] ?? ($_GET['role'] ?? 'customer');
if (!isset(ROLE_TABLE[$role])) $role = 'customer';

// Optional safe return path (internal pages only)
$next = $_POST['next'] ?? ($_GET['next'] ?? '');
if (!is_string($next) || !preg_match('#^[a-z0-9_\-/]+\.php(\?[a-z0-9_=&%\-]*)?$#i', $next)) $next = '';

$error = '';
$email = '';
if (is_post()) {
    csrf_verify();
    $email = strtolower(post('email'));
    $pass  = $_POST['password'] ?? '';
    $pass  = is_string($pass) ? $pass : '';

    $_SESSION['login_fail'] = $_SESSION['login_fail'] ?? ['n' => 0, 't' => time()];
    if (time() - $_SESSION['login_fail']['t'] > 600) $_SESSION['login_fail'] = ['n' => 0, 't' => time()];

    if ($_SESSION['login_fail']['n'] >= 5) {
        $error = 'Too many failed attempts. Please wait 10 minutes and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Enter a valid email and your password.';
    } else {
        $st = db()->prepare('SELECT * FROM ' . ROLE_TABLE[$role] . ' WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $row = $st->fetch();
        // Always run a verification to keep timing similar for unknown emails
        $hash = $row['password'] ?? '$2y$12$AHDNpszCEIcwq5BvnR6EFOYJH5SvxPaV/xrDMVrKBif9XPNnWlDMa';
        $ok   = password_verify($pass, $hash) && $row;

        if (!$ok) {
            $_SESSION['login_fail']['n']++;
            $error = 'Email or password is incorrect for this account type.';
        } elseif (($row['status'] ?? 'active') !== 'active') {
            $error = 'This account has been blocked. Please contact support.';
        } else {
            if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE ' . ROLE_TABLE[$role] . ' SET password = ? WHERE id = ?')
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            }
            unset($_SESSION['login_fail']);
            login_user($role, $row);
            redirect($next !== '' ? $next : ROLE_HOME[$role]);
        }
    }
}

$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="container">
        <div class="auth-card row g-0 mx-auto" style="max-width: 940px;">
            <div class="col-lg-5 d-none d-lg-block">
                <div class="auth-aside">
                    <h2 class="h3 text-white">Welcome back</h2>
                    <p>Pick up where you left off.</p>
                    <ul class="list-unstyled mt-4">
                        <li><i class="bi bi-calendar-check"></i>Track your booking requests</li>
                        <li><i class="bi bi-heart"></i>Revisit saved properties</li>
                        <li><i class="bi bi-chat-dots"></i>Reply to owners and tenants</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="p-4 p-md-5">
                    <h1 class="h3 mb-1">Sign in</h1>
                    <p class="text-muted">Choose your account type, then enter your details.</p>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="next" value="<?= e($next) ?>">
                        <div class="role-switch mb-3" role="radiogroup" aria-label="Account type">
                            <?php foreach (['customer' => 'Tenant', 'owner' => 'Owner', 'admin' => 'Admin'] as $k => $label): ?>
                                <span><input type="radio" name="role" id="r_<?= $k ?>" value="<?= $k ?>" <?= $role === $k ? 'checked' : '' ?>><label for="r_<?= $k ?>"><?= $label ?></label></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="password">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                        </div>
                        <button class="btn btn-primary w-100 btn-lg" type="submit">Sign in</button>
                    </form>
                    <p class="text-center text-muted mt-4 mb-0">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
