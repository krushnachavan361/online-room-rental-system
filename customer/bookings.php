<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('customer');
$pdo = db();
$me  = auth_id();

if (is_post()) {
    csrf_verify();
    if (post('action') === 'cancel') {
        $bid = post_int('booking_id');
        $st = $pdo->prepare("SELECT b.*, p.title FROM bookings b JOIN properties p ON p.id = b.property_id WHERE b.id = ? AND b.user_id = ? AND b.status IN ('pending','approved')");
        $st->execute([$bid, $me]);
        if ($bk = $st->fetch()) {
            $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bid]);
            release_property_if_free((int)$bk['property_id']);
            notify('owner', (int)$bk['owner_id'], auth()['name'] . ' cancelled the booking for "' . $bk['title'] . '".', 'owner/bookings.php');
            flash('success', 'Booking cancelled.');
        } else {
            flash('danger', 'That booking cannot be cancelled.');
        }
    }
    redirect('customer/bookings.php');
}

$filter = get_str('status');
$valid  = ['pending', 'approved', 'rejected', 'cancelled'];
$sql = "SELECT b.*, p.title, p.locality, p.city, o.name AS owner_name, o.phone AS owner_phone,
        (SELECT image_path FROM property_images i WHERE i.property_id = p.id ORDER BY is_primary DESC, id LIMIT 1) AS img
        FROM bookings b JOIN properties p ON p.id = b.property_id JOIN owners o ON o.id = b.owner_id WHERE b.user_id = ?";
$params = [$me];
if (in_array($filter, $valid, true)) { $sql .= ' AND b.status = ?'; $params[] = $filter; }
$st = $pdo->prepare($sql . ' ORDER BY b.id DESC');
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'My bookings';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="mb-3 d-flex flex-wrap gap-2">
    <a class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-brand' ?>" href="?">All</a>
    <?php foreach ($valid as $s): ?><a class="btn btn-sm <?= $filter === $s ? 'btn-primary' : 'btn-outline-brand' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
</div>
<div class="table-card">
<?php if (!$rows): ?>
    <div class="empty"><i class="bi bi-calendar-x"></i><p class="mt-2">No bookings here yet.</p><a class="btn btn-primary" href="<?= e(url('search.php')) ?>">Find a room</a></div>
<?php else: ?>
<div class="table-responsive"><table class="table">
    <thead><tr><th>Property</th><th>Owner</th><th>Move-in</th><th>Stay</th><th>Total rent</th><th>Status</th><th>Requested</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td style="min-width:230px"><div class="d-flex align-items-center gap-2"><img class="thumb" src="<?= e(img_url($r['img'])) ?>" alt="">
                <div><a class="fw-semibold" href="<?= e(url('property.php?id=' . (int)$r['property_id'])) ?>"><?= e($r['title']) ?></a><div class="small text-muted"><?= e($r['locality']) ?>, <?= e($r['city']) ?></div></div></div></td>
            <td><?= e($r['owner_name']) ?><?php if ($r['status'] === 'approved'): ?><div class="small text-muted"><i class="bi bi-telephone"></i> <?= e($r['owner_phone']) ?></div><?php endif; ?></td>
            <td><?= e(date_fmt($r['check_in'])) ?></td>
            <td><?= (int)$r['duration_months'] ?> mo</td>
            <td><?= e(money($r['total_rent'])) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="small text-muted"><?= e(date_fmt($r['created_at'])) ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-brand" href="<?= e(url('messages.php?with=' . (int)$r['owner_id'])) ?>" title="Message owner"><i class="bi bi-chat-dots"></i></a>
                <?php if ($r['status'] === 'approved'): ?><a class="btn btn-sm btn-outline-brand" href="<?= e(url('property.php?id=' . (int)$r['property_id'] . '#reviews')) ?>">Review</a><?php endif; ?>
                <?php if (in_array($r['status'], ['pending', 'approved'], true)): ?>
                    <form method="post" class="d-inline" data-confirm="Cancel this booking?"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel"><input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                <?php endif; ?>
            </td>
        </tr>
        <?php if ($r['message']): ?><tr><td colspan="8" class="small text-muted border-0 pt-0">Your note: <?= e($r['message']) ?></td></tr><?php endif; ?>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
