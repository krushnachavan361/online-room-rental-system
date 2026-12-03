<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pdo = db();

$type  = get_str('type') === 'owners' ? 'owners' : 'users';
$table = $type;                     // whitelisted above: 'users' or 'owners'
$q     = mb_substr(get_str('q'), 0, 80);

if (is_post()) {
    csrf_verify();
    $type  = post('type') === 'owners' ? 'owners' : 'users';
    $table = $type;
    $uid   = post_int('id');
    $action = post('action');
    $st = $pdo->prepare("SELECT id, name FROM $table WHERE id = ?");
    $st->execute([$uid]);
    if ($row = $st->fetch()) {
        if ($action === 'block' || $action === 'unblock') {
            $pdo->prepare("UPDATE $table SET status = ? WHERE id = ?")->execute([$action === 'block' ? 'blocked' : 'active', $uid]);
            flash('success', $row['name'] . ($action === 'block' ? ' has been blocked.' : ' has been re-activated.'));
        } elseif ($action === 'delete') {
            if ($type === 'owners') {
                $ids = $pdo->prepare('SELECT id FROM properties WHERE owner_id = ?');
                $ids->execute([$uid]);
                foreach ($ids->fetchAll(PDO::FETCH_COLUMN) as $pid) delete_property_files((int)$pid);
            }
            $pdo->prepare("DELETE FROM $table WHERE id = ?")->execute([$uid]);
            flash('success', $row['name'] . ' and all related data were deleted.');
        }
    }
    redirect('admin/users.php?type=' . $type);
}

$where = ''; $params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where = 'WHERE t.name LIKE ? OR t.email LIKE ? OR t.phone LIKE ?';
    $params = [$like, $like, $like];
}
$st = $pdo->prepare("SELECT COUNT(*) FROM $table t $where");
$st->execute($params);
[$page, $pages, $offset] = page_info((int)$st->fetchColumn(), 15);

$countSql = $type === 'owners'
    ? '(SELECT COUNT(*) FROM properties x WHERE x.owner_id = t.id)'
    : '(SELECT COUNT(*) FROM bookings x WHERE x.user_id = t.id)';
$st = $pdo->prepare("SELECT t.*, $countSql AS related FROM $table t $where ORDER BY t.id DESC LIMIT 15 OFFSET $offset");
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Users & owners';
require __DIR__ . '/../includes/dash_header.php';
?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="btn-group" role="group" aria-label="Account type">
        <a class="btn <?= $type === 'users' ? 'btn-primary' : 'btn-outline-brand' ?>" href="?type=users">Tenants</a>
        <a class="btn <?= $type === 'owners' ? 'btn-primary' : 'btn-outline-brand' ?>" href="?type=owners">Property owners</a>
    </div>
    <form class="d-flex gap-2" method="get"><input type="hidden" name="type" value="<?= e($type) ?>">
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name, email or phone" aria-label="Search"><button class="btn btn-outline-brand"><i class="bi bi-search"></i></button></form>
</div>
<div class="table-card">
<?php if (!$rows): ?><div class="empty"><i class="bi bi-people"></i><p class="mt-2 mb-0">No accounts found.</p></div>
<?php else: ?><div class="table-responsive"><table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th><?= $type === 'owners' ? 'Properties' : 'Bookings' ?></th><th>Joined</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
        <td><strong><?= e($r['name']) ?></strong><div class="small text-muted"><?= e($type === 'owners' ? $r['address'] : $r['city']) ?></div></td>
        <td><?= e($r['email']) ?></td><td><?= e($r['phone']) ?></td><td><?= (int)$r['related'] ?></td>
        <td class="small"><?= e(date_fmt($r['created_at'])) ?></td><td><?= status_badge($r['status']) ?></td>
        <td class="text-end text-nowrap">
            <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="<?= $r['status'] === 'active' ? 'block' : 'unblock' ?>">
                <button class="btn btn-sm <?= $r['status'] === 'active' ? 'btn-outline-secondary' : 'btn-outline-success' ?>"><?= $r['status'] === 'active' ? 'Block' : 'Unblock' ?></button></form>
            <form method="post" class="d-inline" data-confirm="Delete this account and everything linked to it? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="bi bi-trash"></i></button></form>
        </td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
<div class="mt-3"><?= paginate($page, $pages) ?></div>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
