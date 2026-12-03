<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('customer');
$pdo = db();
$me  = auth_id();

$st = $pdo->prepare("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='approved') approved FROM bookings WHERE user_id = ?");
$st->execute([$me]);
$b = $st->fetch();
$st = $pdo->prepare('SELECT COUNT(*) FROM favourites WHERE user_id = ?');
$st->execute([$me]);
$favCount = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT b.*, p.title, p.locality, p.city,
        (SELECT image_path FROM property_images i WHERE i.property_id = p.id ORDER BY is_primary DESC, id LIMIT 1) AS img
    FROM bookings b JOIN properties p ON p.id = b.property_id WHERE b.user_id = ? ORDER BY b.id DESC LIMIT 5");
$st->execute([$me]);
$recent = $st->fetchAll();

$suggest = $pdo->query(property_select($me) . "WHERE p.status = 'approved' AND p.is_available = 1 AND o.status = 'active' ORDER BY p.id DESC LIMIT 3")->fetchAll();

$pageTitle = 'Welcome, ' . explode(' ', auth()['name'])[0];
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-calendar-check"></i></span><div><strong><?= (int)$b['total'] ?></strong><span>Total bookings</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-hourglass-split"></i></span><div><strong><?= (int)$b['pending'] ?></strong><span>Awaiting owner</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-check2-circle"></i></span><div><strong><?= (int)$b['approved'] ?></strong><span>Approved</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-heart"></i></span><div><strong><?= $favCount ?></strong><span>Saved properties</span></div></div></div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Recent bookings</h2><a href="<?= e(url('customer/bookings.php')) ?>">View all</a></div>
<div class="table-card mb-4">
    <?php if (!$recent): ?>
        <div class="empty"><i class="bi bi-calendar-x"></i><p class="mt-2">You have not requested any bookings yet.</p><a class="btn btn-primary" href="<?= e(url('search.php')) ?>">Find a room</a></div>
    <?php else: ?>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Property</th><th>Move-in</th><th>Stay</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
            <tr>
                <td><div class="d-flex align-items-center gap-2"><img class="thumb" src="<?= e(img_url($r['img'])) ?>" alt="">
                    <div><a href="<?= e(url('property.php?id=' . (int)$r['property_id'])) ?>" class="fw-semibold"><?= e($r['title']) ?></a><div class="small text-muted"><?= e($r['locality']) ?>, <?= e($r['city']) ?></div></div></div></td>
                <td><?= e(date_fmt($r['check_in'])) ?></td><td><?= (int)$r['duration_months'] ?> mo</td><td><?= e(money($r['total_rent'])) ?></td><td><?= status_badge($r['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</div>

<?php if ($suggest): ?>
<h2 class="h5 mb-3">New on <?= e(APP_NAME) ?></h2>
<div class="row g-4"><?php foreach ($suggest as $p) { include __DIR__ . '/../includes/property_card.php'; } ?></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
