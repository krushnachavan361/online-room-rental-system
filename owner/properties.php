<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('owner');
$pdo = db();
$me  = auth_id();

if (is_post()) {
    csrf_verify();
    $action = post('action');
    $pid    = post_int('property_id');
    $st = $pdo->prepare('SELECT * FROM properties WHERE id = ? AND owner_id = ?');
    $st->execute([$pid, $me]);
    $prop = $st->fetch();

    if (!$prop) {
        flash('danger', 'Property not found.');
    } elseif ($action === 'delete') {
        delete_property_files($pid);
        $pdo->prepare('DELETE FROM properties WHERE id = ? AND owner_id = ?')->execute([$pid, $me]);
        flash('success', 'Property deleted.');
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE properties SET is_available = 1 - is_available WHERE id = ?')->execute([$pid]);
        flash('success', $prop['is_available'] ? 'Marked as not available.' : 'Marked as available.');
    } elseif ($action === 'rent') {
        $rent = post('rent');
        if (!is_numeric($rent) || (float)$rent <= 0 || (float)$rent > 10000000) {
            flash('danger', 'Enter a valid monthly rent.');
        } else {
            $pdo->prepare('UPDATE properties SET rent = ? WHERE id = ?')->execute([round((float)$rent, 2), $pid]);
            flash('success', 'Rent updated to ' . money($rent) . '.');
        }
    }
    redirect('owner/properties.php');
}

$st = $pdo->prepare("SELECT p.*, (SELECT image_path FROM property_images i WHERE i.property_id = p.id ORDER BY is_primary DESC, id LIMIT 1) AS img,
        (SELECT COUNT(*) FROM bookings b WHERE b.property_id = p.id AND b.status = 'pending') AS pending_bookings
    FROM properties p WHERE p.owner_id = ? ORDER BY p.id DESC");
$st->execute([$me]);
$rows = $st->fetchAll();

$pageTitle = 'My properties';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0"><?= count($rows) ?> listing<?= count($rows) === 1 ? '' : 's' ?></p>
    <a class="btn btn-brand" href="<?= e(url('owner/property_form.php')) ?>"><i class="bi bi-plus-lg me-1"></i>Add property</a>
</div>
<div class="table-card">
<?php if (!$rows): ?>
    <div class="empty"><i class="bi bi-house-add"></i><h2 class="h5 mt-2">No properties yet</h2><p>Add a room or flat with photos and it goes live after admin approval.</p><a class="btn btn-primary" href="<?= e(url('owner/property_form.php')) ?>">Add your first property</a></div>
<?php else: ?>
<div class="table-responsive"><table class="table">
    <thead><tr><th>Property</th><th>Type</th><th style="min-width:190px">Monthly rent</th><th>Approval</th><th>Availability</th><th>Views</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td style="min-width:240px"><div class="d-flex align-items-center gap-2"><img class="thumb" src="<?= e(img_url($r['img'])) ?>" alt="">
                <div><a class="fw-semibold" href="<?= e(url('property.php?id=' . (int)$r['id'])) ?>"><?= e($r['title']) ?></a>
                <div class="small text-muted"><?= e($r['locality']) ?>, <?= e($r['city']) ?></div>
                <?php if ((int)$r['pending_bookings'] > 0): ?><a class="small" href="<?= e(url('owner/bookings.php?status=pending')) ?>"><?= (int)$r['pending_bookings'] ?> pending request(s)</a><?php endif; ?></div></div></td>
            <td><?= e($r['category']) ?></td>
            <td><form method="post" class="input-group input-group-sm"><?= csrf_field() ?>
                <input type="hidden" name="action" value="rent"><input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
                <span class="input-group-text">₹</span><input type="number" min="1" step="1" class="form-control" name="rent" value="<?= e((int)$r['rent']) ?>" aria-label="Monthly rent">
                <button class="btn btn-outline-brand" title="Save rent"><i class="bi bi-check2"></i></button></form></td>
            <td><?= status_badge($r['status']) ?><?php if ($r['status'] === 'rejected' && $r['admin_remark']): ?><div class="small text-danger mt-1"><?= e($r['admin_remark']) ?></div><?php endif; ?></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm <?= $r['is_available'] ? 'btn-outline-success' : 'btn-outline-secondary' ?>"><?= $r['is_available'] ? 'Available' : 'Not available' ?></button></form></td>
            <td><?= (int)$r['views'] ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-brand" href="<?= e(url('owner/property_form.php?id=' . (int)$r['id'])) ?>"><i class="bi bi-pencil"></i> Edit</a>
                <form method="post" class="d-inline" data-confirm="Delete this property and its photos permanently?"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="bi bi-trash"></i></button></form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
