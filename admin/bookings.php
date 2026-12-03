<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pdo = db();

if (is_post()) {
    csrf_verify();
    $bid    = post_int('booking_id');
    $action = post('action');
    $st = $pdo->prepare('SELECT b.*, p.title FROM bookings b JOIN properties p ON p.id = b.property_id WHERE b.id = ?');
    $st->execute([$bid]);
    if ($b = $st->fetch()) {
        if ($action === 'cancel' && in_array($b['status'], ['pending', 'approved'], true)) {
            $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bid]);
            release_property_if_free((int)$b['property_id']);
            notify('customer', (int)$b['user_id'], 'Your booking for "' . $b['title'] . '" was cancelled by an administrator.', 'customer/bookings.php');
            notify('owner', (int)$b['owner_id'], 'A booking for "' . $b['title'] . '" was cancelled by an administrator.', 'owner/bookings.php');
            flash('success', 'Booking cancelled and both parties notified.');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM bookings WHERE id = ?')->execute([$bid]);
            if ($b['status'] === 'approved') release_property_if_free((int)$b['property_id']);
            flash('success', 'Booking record deleted.');
        }
    }
    redirect('admin/bookings.php');
}

$status = get_str('status');
$q      = mb_substr(get_str('q'), 0, 80);
$where = []; $params = [];
if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) { $where[] = 'b.status = ?'; $params[] = $status; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(p.title LIKE ? OR u.name LIKE ? OR o.name LIKE ?)';
    array_push($params, $like, $like, $like);
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$join = 'FROM bookings b JOIN properties p ON p.id = b.property_id JOIN users u ON u.id = b.user_id JOIN owners o ON o.id = b.owner_id';
$st = $pdo->prepare("SELECT COUNT(*) $join $w");
$st->execute($params);
[$page, $pages, $offset] = page_info((int)$st->fetchColumn(), 15);
$st = $pdo->prepare("SELECT b.*, p.title, u.name AS tenant, o.name AS owner_name $join $w ORDER BY b.id DESC LIMIT 15 OFFSET $offset");
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Manage bookings';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-outline-brand' ?>" href="?">All</a>
        <?php foreach (['pending', 'approved', 'rejected', 'cancelled'] as $s): ?><a class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-outline-brand' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
    </div>
    <form class="d-flex gap-2" method="get"><input type="hidden" name="status" value="<?= e($status) ?>">
        <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Property, tenant, owner" aria-label="Search"><button class="btn btn-sm btn-outline-brand"><i class="bi bi-search"></i></button></form>
</div>
<div class="table-card">
<?php if (!$rows): ?><div class="empty"><i class="bi bi-calendar-x"></i><p class="mt-2 mb-0">No bookings found.</p></div>
<?php else: ?><div class="table-responsive"><table class="table">
    <thead><tr><th>#</th><th>Property</th><th>Tenant</th><th>Owner</th><th>Move-in</th><th>Stay</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
        <td class="text-muted"><?= (int)$r['id'] ?></td>
        <td><a href="<?= e(url('property.php?id=' . (int)$r['property_id'])) ?>"><?= e($r['title']) ?></a></td>
        <td><?= e($r['tenant']) ?></td><td><?= e($r['owner_name']) ?></td>
        <td><?= e(date_fmt($r['check_in'])) ?></td><td><?= (int)$r['duration_months'] ?> mo</td><td><?= e(money($r['total_rent'])) ?></td><td><?= status_badge($r['status']) ?></td>
        <td class="text-end text-nowrap">
            <?php if (in_array($r['status'], ['pending', 'approved'], true)): ?>
                <form method="post" class="d-inline" data-confirm="Cancel this booking?"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-sm btn-outline-secondary">Cancel</button></form>
            <?php endif; ?>
            <form method="post" class="d-inline" data-confirm="Delete this booking record permanently?"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="bi bi-trash"></i></button></form>
        </td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
<div class="mt-3"><?= paginate($page, $pages) ?></div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
