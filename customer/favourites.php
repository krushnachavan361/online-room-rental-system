<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('customer');
$me = auth_id();

$st = db()->prepare(property_select($me) . "WHERE p.status = 'approved' AND o.status = 'active'
    AND p.id IN (SELECT property_id FROM favourites WHERE user_id = ?) ORDER BY p.id DESC");
$st->execute([$me]);
$list = $st->fetchAll();

$pageTitle = 'Saved properties';
require __DIR__ . '/../includes/dash_header.php';
?>
<?php if (!$list): ?>
    <div class="panel empty"><i class="bi bi-heart"></i><h2 class="h5 mt-2">Nothing saved yet</h2><p>Tap the heart on any property to keep it here.</p><a class="btn btn-primary" href="<?= e(url('search.php')) ?>">Browse rooms</a></div>
<?php else: ?>
    <div class="row g-4" data-remove-on-unfav><?php foreach ($list as $p) { include __DIR__ . '/../includes/property_card.php'; } ?></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
