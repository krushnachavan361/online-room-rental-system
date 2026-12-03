<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('owner');
$pdo = db();
$me  = auth_id();

$st = $pdo->prepare("SELECT COUNT(*) total, SUM(status='approved') approved, SUM(status='pending') pending, COALESCE(SUM(views),0) views FROM properties WHERE owner_id = ?");
$st->execute([$me]);
$ps = $st->fetch();

$st = $pdo->prepare("SELECT COUNT(*) total, SUM(status='pending') pending, COALESCE(SUM(CASE WHEN status='approved' THEN total_rent END),0) earnings FROM bookings WHERE owner_id = ?");
$st->execute([$me]);
$bs = $st->fetch();

$st = $pdo->prepare("SELECT b.*, p.title, u.name AS tenant, u.phone AS tenant_phone
    FROM bookings b JOIN properties p ON p.id = b.property_id JOIN users u ON u.id = b.user_id
    WHERE b.owner_id = ? ORDER BY b.id DESC LIMIT 6");
$st->execute([$me]);
$recent = $st->fetchAll();

$st = $pdo->prepare('SELECT id, title, views, status, is_available FROM properties WHERE owner_id = ? ORDER BY views DESC LIMIT 5');
$st->execute([$me]);
$top = $st->fetchAll();

$pageTitle = 'Owner dashboard';
require __DIR__ . '/../includes/dash_header.php';
?>
<?php if ((int)$bs['pending'] > 0): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center"><span><strong><?= (int)$bs['pending'] ?></strong> booking request<?= (int)$bs['pending'] > 1 ? 's are' : ' is' ?> waiting for your decision.</span>
        <a class="btn btn-sm btn-primary" href="<?= e(url('owner/bookings.php?status=pending')) ?>">Review</a></div>
<?php endif; ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-buildings"></i></span><div><strong><?= (int)$ps['total'] ?></strong><span>Total properties</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-patch-check"></i></span><div><strong><?= (int)$ps['approved'] ?></strong><span>Live listings</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-hourglass-split"></i></span><div><strong><?= (int)$ps['pending'] ?></strong><span>Awaiting admin approval</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-eye"></i></span><div><strong><?= (int)$ps['views'] ?></strong><span>Total views</span></div></div></div>
    <div class="col-6 col-xl-4"><div class="stat-card"><span class="stat-icon"><i class="bi bi-calendar-check"></i></span><div><strong><?= (int)$bs['total'] ?></strong><span>Booking requests</span></div></div></div>
    <div class="col-6 col-xl-4"><div class="stat-card"><span class="stat-icon"><i class="bi bi-bell"></i></span><div><strong><?= (int)$bs['pending'] ?></strong><span>Pending decisions</span></div></div></div>
    <div class="col-12 col-xl-4"><div class="stat-card"><span class="stat-icon"><i class="bi bi-currency-rupee"></i></span><div><strong><?= e(money($bs['earnings'])) ?></strong><span>Value of approved bookings</span></div></div></div>
</div>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Latest booking requests</h2><a href="<?= e(url('owner/bookings.php')) ?>">View all</a></div>
        <div class="table-card">
        <?php if (!$recent): ?><div class="empty"><i class="bi bi-inbox"></i><p class="mt-2 mb-0">No booking requests yet.</p></div>
        <?php else: ?><div class="table-responsive"><table class="table">
            <thead><tr><th>Tenant</th><th>Property</th><th>Move-in</th><th>Total</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($recent as $r): ?><tr>
                <td><strong><?= e($r['tenant']) ?></strong><div class="small text-muted"><?= e($r['tenant_phone']) ?></div></td>
                <td><?= e($r['title']) ?></td><td><?= e(date_fmt($r['check_in'])) ?></td><td><?= e(money($r['total_rent'])) ?></td><td><?= status_badge($r['status']) ?></td>
            </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Most viewed</h2><a class="btn btn-sm btn-brand" href="<?= e(url('owner/property_form.php')) ?>"><i class="bi bi-plus-lg"></i> Add</a></div>
        <div class="table-card">
            <?php if (!$top): ?><div class="empty"><i class="bi bi-house-add"></i><p class="mt-2 mb-0">Add your first property.</p></div>
            <?php else: foreach ($top as $t): ?>
                <a class="notif-item align-items-center justify-content-between" href="<?= e(url('owner/property_form.php?id=' . (int)$t['id'])) ?>">
                    <span class="text-truncate"><?= e($t['title']) ?><br><small class="text-muted"><?= status_badge($t['status']) ?></small></span>
                    <span class="text-nowrap"><i class="bi bi-eye"></i> <?= (int)$t['views'] ?></span>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
