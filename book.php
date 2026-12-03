<?php
require_once __DIR__ . '/includes/functions.php';
if (!is_post()) redirect('search.php');
require_role('customer');
csrf_verify();

$pdo = db();
$pid = post_int('property_id');
$back = 'property.php?id=' . $pid;

$st = $pdo->prepare("SELECT p.*, o.status AS owner_status FROM properties p JOIN owners o ON o.id = p.owner_id WHERE p.id = ?");
$st->execute([$pid]);
$p = $st->fetch();
if (!$p || $p['status'] !== 'approved' || $p['owner_status'] !== 'active' || !(int)$p['is_available']) {
    flash('danger', 'This property is not available for booking.');
    redirect('search.php');
}

$checkIn = post('check_in');
$months  = post_int('months', 1);
$note    = mb_substr(post('message'), 0, 500);

$d = DateTime::createFromFormat('Y-m-d', $checkIn);
$validDate = $d && $d->format('Y-m-d') === $checkIn;
if (!$validDate || $checkIn < date('Y-m-d') || $checkIn > date('Y-m-d', strtotime('+1 year'))) {
    flash('danger', 'Choose a move-in date between today and one year from now.');
    redirect($back);
}
if ($months < 1 || $months > 24) {
    flash('danger', 'Choose a stay between 1 and 24 months.');
    redirect($back);
}

$st = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND property_id = ? AND status IN ('pending','approved')");
$st->execute([auth_id(), $pid]);
if ((int)$st->fetchColumn() > 0) {
    flash('warning', 'You already have an active request for this property.');
    redirect('customer/bookings.php');
}

$total = (float)$p['rent'] * $months;
$pdo->prepare('INSERT INTO bookings (property_id, user_id, owner_id, check_in, duration_months, total_rent, message) VALUES (?,?,?,?,?,?,?)')
    ->execute([$pid, auth_id(), $p['owner_id'], $checkIn, $months, $total, $note !== '' ? $note : null]);

notify('owner', (int)$p['owner_id'], auth()['name'] . ' requested to book "' . $p['title'] . '".', 'owner/bookings.php');
flash('success', 'Booking request sent. You will be notified when the owner responds.');
redirect('customer/bookings.php');
