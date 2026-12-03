<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('owner');
$pdo = db();
$me  = auth_id();

if (is_post()) {
    csrf_verify();
    $action = post('action');
    $bid    = post_int('booking_id');

    $st = $pdo->prepare("SELECT b.*, p.title FROM bookings b JOIN properties p ON p.id = b.property_id WHERE b.id = ? AND b.owner_id = ?");
    $st->execute([$bid, $me]);
    $bk = $st->fetch();

    if (!$bk || $bk['status'] !== 'pending' || !in_array($action, ['approve', 'reject'], true)) {
        flash('danger', 'This request can no longer be changed.');
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?")->execute([$bid]);
        notify('customer', (int)$bk['user_id'], 'Your booking request for "' . $bk['title'] . '" was declined.', 'customer/bookings.php');
        flash('success', 'Request rejected.');
    } else {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT is_available FROM properties WHERE id = ? FOR UPDATE');
            $lock->execute([$bk['property_id']]);
            if (!(int)$lock->fetchColumn()) {
                $pdo->rollBack();
                flash('warning', 'This property is marked as not available. Mark it available before approving.');
            } else {
                $pdo->prepare("UPDATE bookings SET status = 'approved' WHERE id = ?")->execute([$bid]);
                $pdo->prepare('UPDATE properties SET is_available = 0 WHERE id = ?')->execute([$bk['property_id']]);
                $others = $pdo->prepare("SELECT id, user_id FROM bookings WHERE property_id = ? AND status = 'pending' AND id <> ?");
                $others->execute([$bk['property_id'], $bid]);
                $others = $others->fetchAll();
                $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE property_id = ? AND status = 'pending' AND id <> ?")->execute([$bk['property_id'], $bid]);
                $pdo->commit();

                notify('customer', (int)$bk['user_id'], 'Good news! Your booking for "' . $bk['title'] . '" was approved.', 'customer/bookings.php');
                foreach ($others as $o) {
                    notify('customer', (int)$o['user_id'], 'Sorry, "' . $bk['title'] . '" was booked by another tenant.', 'customer/bookings.php');
                }
                flash('success', 'Booking approved. The property is now marked as not available' . ($others ? ' and other pending requests were declined.' : '.'));
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($ex->getMessage());
            flash('danger', 'Could not approve the booking. Please try again.');
        }
    }
    redirect('owner/bookings.php');
}

$filter = get_str('status');
$valid  = ['pending', 'approved', 'rejected', 'cancelled'];
$sql = "SELECT b.*, p.title, u.name AS tenant, u.phone AS tenant_phone, u.email AS tenant_email
        FROM bookings b JOIN properties p ON p.id = b.property_id JOIN users u ON u.id = b.user_id WHERE b.owner_id = ?";
$params = [$me];
if (in_array($filter, $valid, true)) { $sql .= ' AND b.status = ?'; $params[] = $filter; }
$st = $pdo->prepare($sql . ' ORDER BY (b.status = \'pending\') DESC, b.id DESC');
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Booking requests';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="mb-3 d-flex flex-wrap gap-2">
    <a class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-brand' ?>" href="?">All</a>
    <?php foreach ($valid as $s): ?><a class="btn btn-sm <?= $filter === $s ? 'btn-primary' : 'btn-outline-brand' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
</div>
<div class="table-card">
<?php if (!$rows): ?>
    <div class="empty"><i class="bi bi-inbox"></i><p class="mt-2 mb-0">No booking requests here.</p></div>
<?php else: ?>
<div class="table-responsive"><table class="table">
    <thead><tr><th>Tenant</th><th>Property</th><th>Move-in</th><th>Stay</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td style="min-width:190px"><strong><?= e($r['tenant']) ?></strong>
                <div class="small text-muted"><i class="bi bi-telephone"></i> <?= e($r['tenant_phone']) ?></div>
                <div class="small text-muted"><?= e($r['tenant_email']) ?></div></td>
            <td><a href="<?= e(url('property.php?id=' . (int)$r['property_id'])) ?>"><?= e($r['title']) ?></a></td>
            <td><?= e(date_fmt($r['check_in'])) ?></td>
            <td><?= (int)$r['duration_months'] ?> mo</td>
            <td><?= e(money($r['total_rent'])) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-brand" href="<?= e(url('messages.php?with=' . (int)$r['user_id'])) ?>" title="Message tenant"><i class="bi bi-chat-dots"></i></a>
                <?php if ($r['status'] === 'pending'): ?>
                    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-primary">Approve</button></form>
                    <form method="post" class="d-inline" data-confirm="Reject this request?"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-outline-danger">Reject</button></form>
                <?php endif; ?>
            </td>
        </tr>
        <?php if ($r['message']): ?><tr><td colspan="7" class="small text-muted border-0 pt-0">Note from tenant: <?= e($r['message']) ?></td></tr><?php endif; ?>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
