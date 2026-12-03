<?php
require_once __DIR__ . '/includes/functions.php';
$role = require_any(['customer', 'owner']);
$pdo  = db();
$me   = auth_id();

$isUser      = $role === 'customer';
$meCol       = $isUser ? 'user_id' : 'owner_id';
$otherCol    = $isUser ? 'owner_id' : 'user_id';
$otherTable  = $isUser ? 'owners' : 'users';
$mySender    = $isUser ? 'user' : 'owner';
$otherRole   = $isUser ? 'owner' : 'customer';

// ---- send a message ------------------------------------------------------------
if (is_post()) {
    csrf_verify();
    $partner = post_int('partner');
    $body    = post('body');
    $pid     = post_int('property_id');

    $st = $pdo->prepare("SELECT id, name FROM $otherTable WHERE id = ? AND status = 'active'");
    $st->execute([$partner]);
    $other = $st->fetch();

    if (!$other) {
        flash('danger', 'That person could not be found.');
        redirect('messages.php');
    }
    if ($body === '' || mb_strlen($body) > 1000) {
        flash('danger', 'Write a message of up to 1000 characters.');
        redirect('messages.php?with=' . $partner);
    }

    $userId  = $isUser ? $me : $partner;
    $ownerId = $isUser ? $partner : $me;

    if (!$isUser) {
        // Owners can only write to tenants who messaged them or requested a booking
        $st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM messages WHERE user_id = ? AND owner_id = ?) + (SELECT COUNT(*) FROM bookings WHERE user_id = ? AND owner_id = ?)');
        $st->execute([$userId, $ownerId, $userId, $ownerId]);
        if ((int)$st->fetchColumn() === 0) {
            flash('danger', 'You can message tenants who have contacted you or booked your property.');
            redirect('messages.php');
        }
    }

    $propId = null;
    if ($pid) {
        $st = $pdo->prepare('SELECT id FROM properties WHERE id = ? AND owner_id = ?');
        $st->execute([$pid, $ownerId]);
        $propId = $st->fetchColumn() ?: null;
    }

    // Only notify when the other side has nothing unread from me (avoids notification spam)
    $st = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE user_id = ? AND owner_id = ? AND sender = ? AND is_read = 0');
    $st->execute([$userId, $ownerId, $mySender]);
    $alreadyUnread = (int)$st->fetchColumn() > 0;

    $pdo->prepare('INSERT INTO messages (user_id, owner_id, property_id, sender, body) VALUES (?,?,?,?,?)')
        ->execute([$userId, $ownerId, $propId, $mySender, $body]);

    if (!$alreadyUnread) {
        notify($otherRole, $partner, 'New message from ' . auth()['name'] . '.', 'messages.php?with=' . $me);
    }
    redirect('messages.php?with=' . $partner);
}

// ---- conversation list ---------------------------------------------------------
$st = $pdo->prepare("SELECT t.id, t.name, MAX(m.id) AS last_id,
        SUM(CASE WHEN m.sender <> ? AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread
    FROM messages m JOIN $otherTable t ON t.id = m.$otherCol
    WHERE m.$meCol = ? GROUP BY t.id, t.name ORDER BY last_id DESC");
$st->execute([$mySender, $me]);
$convos = $st->fetchAll();

$with = get_int('with', $convos ? (int)$convos[0]['id'] : 0);
$partnerRow = null;
if ($with) {
    $st = $pdo->prepare("SELECT id, name FROM $otherTable WHERE id = ?");
    $st->execute([$with]);
    $partnerRow = $st->fetch() ?: null;
}

$thread = [];
if ($partnerRow) {
    // Mark incoming messages as read before the sidebar badge is drawn
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE $meCol = ? AND $otherCol = ? AND sender <> ? AND is_read = 0")
        ->execute([$me, $with, $mySender]);
    $st = $pdo->prepare("SELECT m.*, p.title AS ptitle FROM messages m LEFT JOIN properties p ON p.id = m.property_id
                         WHERE m.$meCol = ? AND m.$otherCol = ? ORDER BY m.id ASC LIMIT 200");
    $st->execute([$me, $with]);
    $thread = $st->fetchAll();
}

$pageTitle = 'Messages';
require __DIR__ . '/includes/dash_header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="table-card chat-list">
            <div class="p-3 fw-semibold border-bottom">Conversations</div>
            <?php if (!$convos): ?>
                <div class="empty py-4"><i class="bi bi-chat-dots"></i>
                    <p class="mt-2 mb-0 small"><?= $isUser ? 'Open a property and use "Contact owner" to start a chat.' : 'Tenant messages will appear here.' ?></p></div>
            <?php else: foreach ($convos as $c): ?>
                <a href="<?= e(url('messages.php?with=' . (int)$c['id'])) ?>" class="<?= (int)$c['id'] === $with ? 'active' : '' ?>">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
                    <span class="flex-grow-1 text-truncate"><?= e($c['name']) ?></span>
                    <?php if ((int)$c['unread'] > 0 && (int)$c['id'] !== $with): ?><span class="badge text-bg-danger"><?= (int)$c['unread'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="table-card">
            <?php if (!$partnerRow): ?>
                <div class="empty"><i class="bi bi-chat-square-text"></i><p class="mt-2 mb-0">Select a conversation to read it.</p></div>
            <?php else: ?>
                <div class="p-3 border-bottom d-flex align-items-center gap-2">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr($partnerRow['name'], 0, 1))) ?></span>
                    <div><strong><?= e($partnerRow['name']) ?></strong><div class="small text-muted"><?= $isUser ? 'Property owner' : 'Tenant' ?></div></div>
                </div>
                <div class="chat-thread" id="chatThread">
                    <?php if (!$thread): ?><p class="text-muted text-center my-auto">No messages yet. Say hello below.</p><?php endif; ?>
                    <?php foreach ($thread as $m): $mine = $m['sender'] === $mySender; ?>
                        <div class="bubble <?= $mine ? 'me' : '' ?>">
                            <?= nl2br(e($m['body'])) ?>
                            <small><?= $m['ptitle'] ? 'Re: ' . e($m['ptitle']) . ' &middot; ' : '' ?><?= e(date_fmt($m['created_at'], 'd M, h:i A')) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" class="p-3 border-top d-flex gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="partner" value="<?= (int)$partnerRow['id'] ?>">
                    <input class="form-control" name="body" maxlength="1000" required placeholder="Write a message" aria-label="Message" autocomplete="off">
                    <button class="btn btn-primary" type="submit" aria-label="Send"><i class="bi bi-send"></i></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/dash_footer.php'; ?>
