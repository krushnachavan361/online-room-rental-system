<?php
require_once __DIR__ . '/includes/functions.php';
$role = auth_role();
if (!$role) { flash('warning', 'Please sign in to continue.'); redirect('login.php'); }
require_role($role);

$pdo  = db();
$type = ROLE_NOTIFY[$role];
$me   = auth_id();

// Open a notification: mark as read, then go to its page
if (isset($_GET['go']) && ctype_digit((string)$_GET['go'])) {
    $st = $pdo->prepare('SELECT * FROM notifications WHERE id = ? AND recipient_type = ? AND recipient_id = ?');
    $st->execute([(int)$_GET['go'], $type, $me]);
    if ($n = $st->fetch()) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([$n['id']]);
        $link = (string)$n['link'];
        if ($link !== '' && !preg_match('#^(https?:)?//#i', $link)) redirect($link);
    }
    redirect('notifications.php');
}

if (is_post()) {
    csrf_verify();
    $action = post('action');
    if ($action === 'read_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE recipient_type = ? AND recipient_id = ?')->execute([$type, $me]);
        flash('success', 'All notifications marked as read.');
    } elseif ($action === 'clear') {
        $pdo->prepare('DELETE FROM notifications WHERE recipient_type = ? AND recipient_id = ?')->execute([$type, $me]);
        flash('success', 'Notifications cleared.');
    }
    redirect('notifications.php');
}

$st = $pdo->prepare('SELECT * FROM notifications WHERE recipient_type = ? AND recipient_id = ? ORDER BY id DESC LIMIT 50');
$st->execute([$type, $me]);
$items = $st->fetchAll();

$pageTitle = 'Notifications';
require __DIR__ . '/includes/dash_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Your latest 50 updates.</p>
    <?php if ($items): ?>
    <div class="d-flex gap-2">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-outline-brand btn-sm">Mark all read</button></form>
        <form method="post" data-confirm="Delete all notifications?"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-outline-secondary btn-sm">Clear all</button></form>
    </div>
    <?php endif; ?>
</div>
<div class="table-card">
    <?php if (!$items): ?>
        <div class="empty"><i class="bi bi-bell"></i><p class="mt-2 mb-0">You are all caught up.</p></div>
    <?php else: foreach ($items as $n): ?>
        <a class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= e(url('notifications.php?go=' . (int)$n['id'])) ?>">
            <span class="stat-icon" style="width:40px;height:40px;font-size:1.1rem"><i class="bi bi-<?= $n['is_read'] ? 'bell' : 'bell-fill' ?>"></i></span>
            <span><span class="d-block <?= $n['is_read'] ? '' : 'fw-semibold' ?>"><?= e($n['message']) ?></span>
            <small class="text-muted"><?= e(date_fmt($n['created_at'], 'd M Y, h:i A')) ?></small></span>
        </a>
    <?php endforeach; endif; ?>
</div>
<?php require __DIR__ . '/includes/dash_footer.php'; ?>
