<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('owner');
$pdo = db();
$me  = auth_id();
$errors = [];

if (is_post()) {
    csrf_verify();
    if (post('action') === 'profile') {
        $name = post('name'); $phone = post('phone'); $address = post('address');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter your full name.';
        if (!valid_phone($phone)) $errors[] = 'Enter a valid phone number.';
        if (mb_strlen($address) > 255) $errors[] = 'Address is too long.';
        if (!$errors) {
            $pdo->prepare('UPDATE owners SET name = ?, phone = ?, address = ? WHERE id = ?')->execute([$name, $phone, $address !== '' ? $address : null, $me]);
            $_SESSION['auth']['name'] = $name;
            flash('success', 'Profile updated.');
            redirect('owner/profile.php');
        }
    } elseif (post('action') === 'password') {
        $cur = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        $con = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
        $hash = $pdo->prepare('SELECT password FROM owners WHERE id = ?');
        $hash->execute([$me]);
        if (!password_verify($cur, (string)$hash->fetchColumn())) $errors[] = 'Your current password is incorrect.';
        elseif ($p1 = password_problem($new)) $errors[] = $p1;
        elseif ($new !== $con) $errors[] = 'The new passwords do not match.';
        if (!$errors) {
            $pdo->prepare('UPDATE owners SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me]);
            flash('success', 'Password changed.');
            redirect('owner/profile.php');
        }
    }
}

$st = $pdo->prepare('SELECT * FROM owners WHERE id = ?');
$st->execute([$me]);
$u = $st->fetch();

$pageTitle = 'Owner profile';
require __DIR__ . '/../includes/dash_header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-7"><div class="panel">
        <h2>Contact details</h2>
        <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="profile">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" value="<?= e($u['name']) ?>" required maxlength="100"></div>
                <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="<?= e($u['phone']) ?>" required maxlength="15"></div>
                <div class="col-12"><label class="form-label" for="email">Email</label><input class="form-control" id="email" value="<?= e($u['email']) ?>" disabled></div>
                <div class="col-12"><label class="form-label" for="address">Address</label><input class="form-control" id="address" name="address" value="<?= e($u['address']) ?>" maxlength="255"></div>
            </div>
            <button class="btn btn-primary mt-3">Save changes</button>
        </form>
    </div></div>
    <div class="col-lg-5"><div class="panel">
        <h2>Change password</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
            <div class="mb-3"><label class="form-label" for="current">Current password</label><input type="password" class="form-control" id="current" name="current" required autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label" for="new">New password</label><input type="password" class="form-control" id="new" name="new" required minlength="8" autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label" for="confirm">Confirm new password</label><input type="password" class="form-control" id="confirm" name="confirm" required minlength="8" autocomplete="new-password"></div>
            <button class="btn btn-outline-brand">Update password</button>
        </form>
    </div></div>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
