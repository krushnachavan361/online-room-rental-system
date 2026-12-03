<?php
require_once __DIR__ . '/includes/functions.php';
if (!is_post()) redirect('search.php');
require_role('customer');
csrf_verify();

$pdo = db();
$pid = post_int('property_id');
$rating = post_int('rating');
$comment = mb_substr(post('comment'), 0, 500);

$st = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND property_id = ? AND status = 'approved'");
$st->execute([auth_id(), $pid]);
if ((int)$st->fetchColumn() === 0) {
    flash('danger', 'You can review a property after the owner approves your booking.');
    redirect('property.php?id=' . $pid);
}
if ($rating < 1 || $rating > 5) {
    flash('danger', 'Choose a rating from 1 to 5 stars.');
    redirect('property.php?id=' . $pid . '#reviews');
}
$pdo->prepare('INSERT INTO reviews (property_id, user_id, rating, comment) VALUES (?,?,?,?)
               ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)')
    ->execute([$pid, auth_id(), $rating, $comment !== '' ? $comment : null]);

$st = $pdo->prepare('SELECT owner_id, title FROM properties WHERE id = ?');
$st->execute([$pid]);
if ($pr = $st->fetch()) {
    notify('owner', (int)$pr['owner_id'], auth()['name'] . ' rated "' . $pr['title'] . '" ' . $rating . '/5.', 'property.php?id=' . $pid . '#reviews');
}
flash('success', 'Thanks! Your review is saved.');
redirect('property.php?id=' . $pid . '#reviews');
