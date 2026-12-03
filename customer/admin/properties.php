<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pdo = db();

if (is_post()) {
    csrf_verify();
    $pid    = post_int('property_id');
    $action = post('action');
    $st = $pdo->prepare('SELECT id, owner_id, title FROM properties WHERE id = ?');
    $st->execute([$pid]);
    if ($p = $st->fetch()) {
        if ($action === 'approve') {
            $pdo->prepare("UPDATE properties SET status = 'approved', admin_remark = NULL WHERE id = ?")->execute([$pid]);
            notify('owner', (int)$p['owner_id'], 'Your listing "' . $p['title'] . '" was approved and is now live.', 'property.php?id=' . $pid);
            flash('success', 'Listing approved.');
        } elseif ($action === 'reject') {
            $remark = mb_substr(post('remark'), 0, 255);
            if ($remark === '') {
                flash('danger', 'Add a short reason so the owner knows what to fix.');
            } else {
                $pdo->prepare("UPDATE properties SET status = 'rejected', admin_remark = ? WHERE id = ?")->execute([$remark, $pid]);
                notify('owner', (int)$p['owner_id'], 'Your listing "' . $p['title'] . '" was rejected: ' . $remark, 'owner/property_form.php?id=' . $pid);
                flash('success', 'Listing rejected.');
            }
        } elseif ($action === 'toggle') {
            $pdo->prepare('UPDATE properties SET is_available = 1 - is_available WHERE id = ?')->execute([$pid]);
            flash('success', 'Availability changed.');
        } elseif ($action === 'delete') {
            delete_property_files($pid);
            $pdo->prepare('DELETE FROM properties WHERE id = ?')->execute([$pid]);
            notify('owner', (int)$p['owner_id'], 'Your listing "' . $p['title'] . '" was removed by an administrator.');
            flash('success', 'Listing deleted.');
        }
    }
    redirect('admin/properties.php' . (isset($_POST['back']) && is_string($_POST['back']) && preg_match('/^[a-z0-9=&%_\-]*$/i', $_POST['back']) && $_POST['back'] !== '' ? '?' . $_POST['back'] : ''));
}

$status = get_str('status');
$q      = mb_substr(get_str('q'), 0, 80);
$where = []; $params = [];
if (in_array($status, ['pending', 'approved', 'rejected'], true)) { $where[] = 'p.status = ?'; $params[] = $status; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(p.title LIKE ? OR p.city LIKE ? OR p.locality LIKE ? OR o.name LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$st = $pdo->prepare("SELECT COUNT(*) FROM properties p JOIN owners o ON o.id = p.owner_id $w");
$st->execute($params);
[$page, $pages, $offset] = page_info((int)$st->fetchColumn(), 12);

$st = $pdo->prepare("SELECT p.*, o.name AS owner_name,
    (SELECT image_path FROM property_images i WHERE i.property_id = p.id ORDER BY is_primary DESC, id LIMIT 1) AS img
    FROM properties p JOIN owners o ON o.id = p.owner_id $w ORDER BY (p.status = 'pending') DESC, p.id DESC LIMIT 12 OFFSET $offset");
$st->execute($params);
$rows = $st->fetchAll();
$back = http_build_query(array_filter(['status' => $status, 'q' => $q, 'page' => $page > 1 ? $page : null]));

$pageTitle = 'Manage properties';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-outline-brand' ?>" href="?">All</a>
        <?php foreach (['pending', 'approved', 'rejected'] as $s): ?><a class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-outline-brand' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
    </div>
    <form class="d-flex gap-2" method="get"><input type="hidden" name="status" value="<?= e($status) ?>">
        <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Title, city, owner" aria-label="Search"><button class="btn btn-sm btn-outline-brand"><i class="bi bi-search"></i></button></form>
</div>
<div class="table-card">
<?php if (!$rows): ?><div class="empty"><i class="bi bi-buildings"></i><p class="mt-2 mb-0">No properties match.</p></div>
<?php else: ?><div class="table-responsive"><table class="table">
    <thead><tr><th>Property</th><th>Owner</th><th>Rent</th><th>Approval</th><th>Available</th><th style="min-width:300px">Actions</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
        <td style="min-width:240px"><div class="d-flex align-items-center gap-2"><img class="thumb" src="<?= e(img_url($r['img'])) ?>" alt="">
            <div><a class="fw-semibold" href="<?= e(url('property.php?id=' . (int)$r['id'])) ?>"><?= e($r['title']) ?></a><div class="small text-muted"><?= e($r['category']) ?> &middot; <?= e($r['locality']) ?>, <?= e($r['city']) ?></div></div></div></td>
        <td><?= e($r['owner_name']) ?></td><td><?= e(money($r['rent'])) ?></td>
        <td><?= status_badge($r['status']) ?><?php if ($r['admin_remark']): ?><div class="small text-muted"><?= e($r['admin_remark']) ?></div><?php endif; ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="toggle">
            <button class="btn btn-sm <?= $r['is_available'] ? 'btn-outline-success' : 'btn-outline-secondary' ?>"><?= $r['is_available'] ? 'Yes' : 'No' ?></button></form></td>
        <td>
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <?php if ($r['status'] !== 'approved'): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-primary">Approve</button></form>
                <?php endif; ?>
                <?php if ($r['status'] !== 'rejected'): ?>
                    <form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject">
                        <input class="form-control form-control-sm" style="width:130px" name="remark" maxlength="255" required placeholder="Reason" aria-label="Rejection reason"><button class="btn btn-sm btn-outline-danger">Reject</button></form>
                <?php endif; ?>
                <form method="post" data-confirm="Delete this listing and its photos permanently?"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="property_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete">
                    <button class="btn btn-sm btn-outline-secondary" aria-label="Delete"><i class="bi bi-trash"></i></button></form>
            </div>
        </td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
<div class="mt-3"><?= paginate($page, $pages) ?></div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
