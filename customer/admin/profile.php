<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pdo = db();
$me  = auth_id();
$errors = [];

if (is_post()) {
    csrf_verify();
    if (post('action') === 'profile') {
        $name = post('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter your name.';
        if (!$errors) {
            $pdo->prepare('UPDATE admins SET name = ? WHERE id = ?')->execute([$name, $me]);
            $_SESSION['auth']['name'] = $name;
            flash('success', 'Name updated.');
            redirect('admin/profile.php');
        }
    } elseif (post('action') === 'password') {
        $cur = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        $con = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
        $h = $pdo->prepare('SELECT password FROM admins WHERE id = ?');
        $h->execute([$me]);
        if (!password_verify($cur, (string)$h->fetchColumn())) $errors[] = 'Your current password is incorrect.';
        elseif ($p1 = password_problem($new)) $errors[] = $p1;
        elseif ($new !== $con) $errors[] = 'The new passwords do not match.';
        if (!$errors) {
            $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me]);
            flash('success', 'Password changed.');
            redirect('admin/profile.php');
        }
    }
}
$st = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
$st->execute([$me]);
$u = $st->fetch();

$pageTitle = 'Admin account';
require __DIR__ . '/../includes/dash_header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-6"><div class="panel"><h2>Details</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
            <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e($u['name']) ?>" required maxlength="100"></div>
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" value="<?= e($u['email']) ?>" disabled></div>
            <button class="btn btn-primary">Save</button></form></div></div>
    <div class="col-lg-6"><div class="panel"><h2>Change password</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
            <div class="mb-3"><label class="form-label" for="current">Current password</label><input type="password" class="form-control" id="current" name="current" required autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label" for="new">New password</label><input type="password" class="form-control" id="new" name="new" required minlength="8" autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label" for="confirm">Confirm new password</label><input type="password" class="form-control" id="confirm" name="confirm" required minlength="8" autocomplete="new-password"></div>
            <button class="btn btn-outline-brand">Update password</button></form></div></div>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
