<?php
require_once __DIR__ . '/includes/functions.php';

$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
function fav_json(array $d): void { header('Content-Type: application/json'); echo json_encode($d); exit; }

if (!is_post()) redirect('search.php');

if (auth_role() !== 'customer') {
    if ($ajax) fav_json(['ok' => false, 'login' => true]);
    flash('warning', 'Sign in with a tenant account to save favourites.');
    redirect('login.php?role=customer');
}
require_role('customer');
csrf_verify();

$pid = post_int('property_id');
$pdo = db();
$st = $pdo->prepare("SELECT id FROM properties WHERE id = ? AND status = 'approved'");
$st->execute([$pid]);
if (!$st->fetchColumn()) {
    if ($ajax) fav_json(['ok' => false]);
    redirect('search.php');
}

$st = $pdo->prepare('SELECT id FROM favourites WHERE user_id = ? AND property_id = ?');
$st->execute([auth_id(), $pid]);
$existing = $st->fetchColumn();
if ($existing) {
    $pdo->prepare('DELETE FROM favourites WHERE id = ?')->execute([$existing]);
    $fav = false;
} else {
    $pdo->prepare('INSERT IGNORE INTO favourites (user_id, property_id) VALUES (?,?)')->execute([auth_id(), $pid]);
    $fav = true;
}
if ($ajax) fav_json(['ok' => true, 'fav' => $fav]);
flash('success', $fav ? 'Saved to your favourites.' : 'Removed from favourites.');
redirect('customer/favourites.php');
