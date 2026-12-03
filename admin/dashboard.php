<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pdo = db();

$c = $pdo->query("SELECT
    (SELECT COUNT(*) FROM users) users, (SELECT COUNT(*) FROM owners) owners,
    (SELECT COUNT(*) FROM properties) props, (SELECT COUNT(*) FROM properties WHERE status='pending') pending_props,
    (SELECT COUNT(*) FROM bookings) bookings, (SELECT COUNT(*) FROM bookings WHERE status='pending') pending_bookings,
    (SELECT COALESCE(SUM(total_rent),0) FROM bookings WHERE status='approved') revenue")->fetch();

$months = last_months(6);
$st = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM bookings WHERE created_at >= ? GROUP BY ym");
$st->execute([date('Y-m-01', strtotime('-5 months'))]);
$bm = array_fill_keys(array_keys($months), 0);
foreach ($st->fetchAll() as $r) if (isset($bm[$r['ym']])) $bm[$r['ym']] = (int)$r['n'];

$pending = $pdo->query("SELECT p.id, p.title, p.category, p.rent, p.city, o.name AS owner FROM properties p JOIN owners o ON o.id = p.owner_id WHERE p.status = 'pending' ORDER BY p.id ASC LIMIT 6")->fetchAll();
$newUsers = $pdo->query("(SELECT name, 'Tenant' AS kind, created_at FROM users) UNION ALL (SELECT name, 'Owner', created_at FROM owners) ORDER BY created_at DESC LIMIT 6")->fetchAll();

$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script>
new Chart(document.getElementById("bkChart"), {type:"bar",
  data:{labels:' . json_encode(array_values($months), JSON_HEX_TAG) . ',datasets:[{label:"Bookings",data:' . json_encode(array_values($bm)) . ',backgroundColor:"#0d5c63",borderRadius:6}]},
  options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
</script>';

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-people"></i></span><div><strong><?= (int)$c['users'] ?></strong><span>Tenants</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-person-vcard"></i></span><div><strong><?= (int)$c['owners'] ?></strong><span>Owners</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-buildings"></i></span><div><strong><?= (int)$c['props'] ?></strong><span>Properties</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-hourglass-split"></i></span><div><strong><?= (int)$c['pending_props'] ?></strong><span>Awaiting approval</span></div></div></div>
    <div class="col-6 col-xl-4"><div class="stat-card"><span class="stat-icon"><i class="bi bi-calendar-check"></i></span><div><strong><?= (int)$c['bookings'] ?></strong><span>Total bookings</span></div></div></div>
    <div class="col-6 col-xl-4"><div class="stat-card"><span class="stat-icon"><i class="bi bi-bell"></i></span><div><strong><?= (int)$c['pending_bookings'] ?></strong><span>Pending bookings</span></div></div></div>
    <div class="col-12 col-xl-4"><div class="stat-card"><span class="stat-icon"><i class="bi bi-currency-rupee"></i></span><div><strong><?= e(money($c['revenue'])) ?></strong><span>Approved booking value</span></div></div></div>
</div>
<div class="row g-4">
    <div class="col-xl-7"><div class="panel h-100"><h2>Bookings in the last 6 months</h2><canvas id="bkChart" height="130"></canvas></div></div>
    <div class="col-xl-5">
        <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Listings to review</h2><a href="<?= e(url('admin/properties.php?status=pending')) ?>">View all</a></div>
        <div class="table-card">
        <?php if (!$pending): ?><div class="empty py-4"><i class="bi bi-check2-all"></i><p class="mt-2 mb-0">Nothing waiting. Nice.</p></div>
        <?php else: foreach ($pending as $p): ?>
            <a class="notif-item align-items-center justify-content-between" href="<?= e(url('property.php?id=' . (int)$p['id'])) ?>">
                <span class="text-truncate"><strong><?= e($p['title']) ?></strong><br><small class="text-muted"><?= e($p['category']) ?> &middot; <?= e($p['city']) ?> &middot; by <?= e($p['owner']) ?></small></span>
                <span class="text-nowrap fw-semibold"><?= e(money($p['rent'])) ?></span>
            </a>
        <?php endforeach; endif; ?>
        </div>
    </div>
    <div class="col-12">
        <h2 class="h5 mb-2">Newest members</h2>
        <div class="table-card"><div class="table-responsive"><table class="table">
            <thead><tr><th>Name</th><th>Type</th><th>Joined</th></tr></thead><tbody>
            <?php foreach ($newUsers as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['kind']) ?></td><td><?= e(date_fmt($u['created_at'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
