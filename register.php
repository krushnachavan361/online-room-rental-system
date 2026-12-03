<?php
require_once __DIR__ . '/includes/functions.php';

if (auth()) redirect(ROLE_HOME[auth_role()]);

$role = $_POST['role'] ?? ($_GET['role'] ?? 'customer');
if (!in_array($role, ['customer', 'owner'], true)) $role = 'customer';

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'extra' => ''];

if (is_post()) {
    csrf_verify();
    $old = ['name' => post('name'), 'email' => strtolower(post('email')), 'phone' => post('phone'), 'extra' => post('extra')];
    $pass  = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $pass2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';

    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) $errors[] = 'Enter your full name (2 to 100 characters).';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) $errors[] = 'Enter a valid email address.';
    if (!valid_phone($old['phone'])) $errors[] = 'Enter a valid phone number (7 to 15 digits).';
    if (mb_strlen($old['extra']) > 200) $errors[] = ($role === 'owner' ? 'Address' : 'City') . ' is too long.';
    if ($p = password_problem($pass)) $errors[] = $p;
    if ($pass !== $pass2) $errors[] = 'The two passwords do not match.';

    if (!$errors) {
        $table = ROLE_TABLE[$role];
        $st = db()->prepare("SELECT COUNT(*) FROM $table WHERE email = ?");
        $st->execute([$old['email']]);
        if ((int)$st->fetchColumn() > 0) $errors[] = 'An account with this email already exists. Try signing in.';
    }

    if (!$errors) {
        $extraCol = $role === 'owner' ? 'address' : 'city';
        try {
            $st = db()->prepare("INSERT INTO " . ROLE_TABLE[$role] . " (name, email, phone, password, $extraCol) VALUES (?,?,?,?,?)");
            $st->execute([$old['name'], $old['email'], $old['phone'], password_hash($pass, PASSWORD_DEFAULT), $old['extra'] !== '' ? $old['extra'] : null]);
            $id = (int)db()->lastInsertId();
            if ($role === 'owner') {
                notify_admins('New owner registered: ' . $old['name'], 'admin/users.php?type=owners');
            }
            login_user($role, ['id' => $id, 'name' => $old['name']]);
            flash('success', 'Welcome to ' . APP_NAME . ', ' . $old['name'] . '!');
            redirect(ROLE_HOME[$role]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'We could not create your account. Please try again.';
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="container">
        <div class="auth-card row g-0 mx-auto" style="max-width: 980px;">
            <div class="col-lg-5 d-none d-lg-block">
                <div class="auth-aside">
                    <h2 class="h3 text-white"><?= $role === 'owner' ? 'List your property' : 'Find your next home' ?></h2>
                    <p><?= $role === 'owner' ? 'Reach tenants who are searching right now.' : 'Free to join. No broker fees.' ?></p>
                    <ul class="list-unstyled mt-4">
                        <?php if ($role === 'owner'): ?>
                            <li><i class="bi bi-images"></i>Add photos, rent and availability</li>
                            <li><i class="bi bi-person-check"></i>Approve the tenants you want</li>
                            <li><i class="bi bi-chat-dots"></i>Chat with tenants in one place</li>
                        <?php else: ?>
                            <li><i class="bi bi-search"></i>Filter by area, budget and facilities</li>
                            <li><i class="bi bi-heart"></i>Save favourites</li>
                            <li><i class="bi bi-calendar-check"></i>Book and track requests</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="p-4 p-md-5">
                    <h1 class="h3 mb-1">Create your account</h1>
                    <p class="text-muted">Already registered? <a href="<?= e(url('login.php?role=' . $role)) ?>">Sign in</a></p>
                    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="role-switch mb-3" style="grid-template-columns: repeat(2, 1fr);" role="radiogroup" aria-label="Account type">
                            <span><input type="radio" name="role" id="rc" value="customer" <?= $role === 'customer' ? 'checked' : '' ?>><label for="rc">I want to rent</label></span>
                            <span><input type="radio" name="role" id="ro" value="owner" <?= $role === 'owner' ? 'checked' : '' ?>><label for="ro">I own property</label></span>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="name">Full name</label>
                                <input class="form-control" id="name" name="name" value="<?= e($old['name']) ?>" required maxlength="100" autocomplete="name"></div>
                            <div class="col-md-6"><label class="form-label" for="phone">Phone</label>
                                <input class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>" required maxlength="15" inputmode="tel" autocomplete="tel"></div>
                            <div class="col-12"><label class="form-label" for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="150" autocomplete="email"></div>
                            <div class="col-12"><label class="form-label" for="extra"><?= $role === 'owner' ? 'Address (optional)' : 'Your city (optional)' ?></label>
                                <input class="form-control" id="extra" name="extra" value="<?= e($old['extra']) ?>" maxlength="200"></div>
                            <div class="col-md-6"><label class="form-label" for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                                <div class="form-text">At least 8 characters with letters and numbers.</div></div>
                            <div class="col-md-6"><label class="form-label" for="password2">Confirm password</label>
                                <input type="password" class="form-control" id="password2" name="password2" required minlength="8" autocomplete="new-password"></div>
                        </div>
                        <button class="btn btn-primary w-100 btn-lg mt-4" type="submit">Create account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
