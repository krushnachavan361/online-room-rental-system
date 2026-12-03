<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pdo = db();

// ---- CSV export ----------------------------------------------------------------
if (get_str('export') === 'bookings') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bookings-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Property', 'Tenant', 'Owner', 'Move-in', 'Months', 'Total rent', 'Status', 'Requested']);
    $safe = function ($v) { $v = (string)$v; return $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v; };
    $rows = $pdo->query("SELECT b.id, p.title, u.name tenant, o.name owner_name, b.check_in, b.duration_months, b.total_rent, b.status, b.created_at
        FROM bookings b JOIN properties p ON p.id = b.property_id JOIN users u ON u.id = b.user_id JOIN owners o ON o.id = b.owner_id ORDER BY b.id DESC");
    foreach ($rows as $r) fputcsv($out, array_map($safe, array_values($r)));
    fclose($out);
    exit;
}

$months = last_months(6);
$first  = date('Y-m-01', strtotime('-5 months'));
$series = function (string $table) use ($pdo, $months, $first): array {
    $st = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM $table WHERE created_at >= ? GROUP BY ym");
    $st->execute([$first]);
    $out = array_fill_keys(array_keys($months), 0);
    foreach ($st->fetchAll() as $r) if (isset($out[$r['ym']])) $out[$r['ym']] = (int)$r['n'];
    return array_values($out);
};
$bookingSeries = $series('bookings');
$userSeries    = $series('users');

$statusCounts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) n FROM bookings GROUP BY status') as $r) $statusCounts[$r['status']] = (int)$r['n'];

$catRows  = $pdo->query("SELECT category, COUNT(*) n FROM properties WHERE status = 'approved' GROUP BY category ORDER BY n DESC")->fetchAll();
$cityRows = $pdo->query("SELECT city, COUNT(*) listings, ROUND(AVG(rent)) avg_rent FROM properties WHERE status = 'approved' GROUP BY city ORDER BY listings DESC LIMIT 8")->fetchAll();
$topOwners = $pdo->query("SELECT o.name,
    (SELECT COUNT(*) FROM properties p WHERE p.owner_id = o.id) AS props,
    (SELECT COUNT(*) FROM bookings b WHERE b.owner_id = o.id) AS bookings,
    (SELECT COALESCE(SUM(b.total_rent),0) FROM bookings b WHERE b.owner_id = o.id AND b.status = 'approved') AS approved_value
    FROM owners o ORDER BY approved_value DESC, bookings DESC LIMIT 5")->fetchAll();
$topViewed = $pdo->query("SELECT id, title, views FROM properties WHERE status = 'approved' ORDER BY views DESC LIMIT 5")->fetchAll();
$totals = $pdo->query("SELECT (SELECT COALESCE(SUM(total_rent),0) FROM bookings WHERE status='approved') revenue,
    (SELECT COALESCE(AVG(rent),0) FROM properties WHERE status='approved') avg_rent,
    (SELECT COUNT(*) FROM properties WHERE status='approved' AND is_available=1) available,
    (SELECT COUNT(*) FROM reviews) reviews")->fetch();

$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script>
var labels = ' . json_encode(array_values($months), JSON_HEX_TAG) . ';
new Chart(document.getElementById("trend"), {type:"line", data:{labels:labels, datasets:[
 {label:"Bookings", data:' . json_encode($bookingSeries) . ', borderColor:"#0d5c63", backgroundColor:"#0d5c63", tension:.3},
 {label:"New tenants", data:' . json_encode($userSeries) . ', borderColor:"#f2b33d", backgroundColor:"#f2b33d", tension:.3}]},
 options:{scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
new Chart(document.getElementById("status"), {type:"doughnut", data:{labels:' . json_encode(array_map('ucfirst', array_keys($statusCounts))) . ',
 datasets:[{data:' . json_encode(array_values($statusCounts)) . ', backgroundColor:["#f2b33d","#0d5c63","#c8372d","#9db5b8"]}]}});
</script>';

$pageTitle = 'Reports';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">System-wide figures, updated live.</p>
    <a class="btn btn-outline-brand" href="?export=bookings"><i class="bi bi-download me-1"></i>Export bookings (CSV)</a>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-currency-rupee"></i></span><div><strong><?= e(money($totals['revenue'])) ?></strong><span>Approved booking value</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-tag"></i></span><div><strong><?= e(money($totals['avg_rent'])) ?></strong><span>Average monthly rent</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-door-open"></i></span><div><strong><?= (int)$totals['available'] ?></strong><span>Available right now</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-star"></i></span><div><strong><?= (int)$totals['reviews'] ?></strong><span>Reviews</span></div></div></div>
</div>
<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="panel h-100"><h2>Growth, last 6 months</h2><canvas id="trend" height="120"></canvas></div></div>
    <div class="col-lg-4"><div class="panel h-100"><h2>Bookings by status</h2><canvas id="status"></canvas></div></div>
</div>
<div class="row g-4">
    <div class="col-lg-6"><h2 class="h5">Live listings by type</h2><div class="table-card"><table class="table">
        <thead><tr><th>Type</th><th class="text-end">Listings</th></tr></thead><tbody>
        <?php foreach ($catRows as $r): ?><tr><td><?= e($r['category']) ?></td><td class="text-end"><?= (int)$r['n'] ?></td></tr><?php endforeach; ?>
        <?php if (!$catRows): ?><tr><td colspan="2" class="text-muted">No approved listings.</td></tr><?php endif; ?></tbody></table></div></div>
    <div class="col-lg-6"><h2 class="h5">Cities</h2><div class="table-card"><table class="table">
        <thead><tr><th>City</th><th class="text-end">Listings</th><th class="text-end">Avg rent</th></tr></thead><tbody>
        <?php foreach ($cityRows as $r): ?><tr><td><?= e($r['city']) ?></td><td class="text-end"><?= (int)$r['listings'] ?></td><td class="text-end"><?= e(money($r['avg_rent'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$cityRows): ?><tr><td colspan="3" class="text-muted">No data.</td></tr><?php endif; ?></tbody></table></div></div>
    <div class="col-lg-7"><h2 class="h5">Top owners</h2><div class="table-card"><div class="table-responsive"><table class="table">
        <thead><tr><th>Owner</th><th class="text-end">Properties</th><th class="text-end">Bookings</th><th class="text-end">Approved value</th></tr></thead><tbody>
        <?php foreach ($topOwners as $r): ?><tr><td><?= e($r['name']) ?></td><td class="text-end"><?= (int)$r['props'] ?></td><td class="text-end"><?= (int)$r['bookings'] ?></td><td class="text-end"><?= e(money($r['approved_value'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div></div>
    <div class="col-lg-5"><h2 class="h5">Most viewed properties</h2><div class="table-card"><table class="table">
        <thead><tr><th>Property</th><th class="text-end">Views</th></tr></thead><tbody>
        <?php foreach ($topViewed as $r): ?><tr><td><a href="<?= e(url('property.php?id=' . (int)$r['id'])) ?>"><?= e($r['title']) ?></a></td><td class="text-end"><?= (int)$r['views'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
