<?php
require_once __DIR__ . '/includes/functions.php';
$pdo  = db();
$id   = get_int('id');
$role = auth_role();
$me   = auth_id();

$st = $pdo->prepare('SELECT p.*, o.name AS owner_name, o.phone AS owner_phone, o.status AS owner_status, o.created_at AS owner_since
                     FROM properties p JOIN owners o ON o.id = p.owner_id WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();

$isOwnerOfIt = $p && $role === 'owner' && (int)$p['owner_id'] === $me;
$isAdmin     = $role === 'admin';
$public      = $p && $p['status'] === 'approved' && $p['owner_status'] === 'active';
if (!$p || !($public || $isOwnerOfIt || $isAdmin)) {
    http_response_code(404);
    $pageTitle = 'Property not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container py-5"><div class="panel empty"><i class="bi bi-house-slash"></i><h1 class="h4 mt-2">This listing is not available</h1><p>It may have been removed or is awaiting approval.</p><a class="btn btn-primary" href="' . e(url('search.php')) . '">Browse other rooms</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

if (!$isOwnerOfIt && !$isAdmin) {
    $pdo->prepare('UPDATE properties SET views = views + 1 WHERE id = ?')->execute([$id]);
}

$images = $pdo->prepare('SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id ASC');
$images->execute([$id]);
$images = $images->fetchAll();

$rv = $pdo->prepare('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.property_id = ? ORDER BY r.id DESC');
$rv->execute([$id]);
$reviews = $rv->fetchAll();
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

$isFav = false; $canReview = false; $myReview = null; $openBooking = null;
if ($role === 'customer') {
    $q = $pdo->prepare('SELECT COUNT(*) FROM favourites WHERE user_id = ? AND property_id = ?');
    $q->execute([$me, $id]);
    $isFav = (int)$q->fetchColumn() > 0;

    $q = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND property_id = ? AND status = 'approved'");
    $q->execute([$me, $id]);
    $canReview = (int)$q->fetchColumn() > 0;

    $q = $pdo->prepare('SELECT * FROM reviews WHERE user_id = ? AND property_id = ?');
    $q->execute([$me, $id]);
    $myReview = $q->fetch() ?: null;

    $q = $pdo->prepare("SELECT * FROM bookings WHERE user_id = ? AND property_id = ? AND status IN ('pending','approved') ORDER BY id DESC LIMIT 1");
    $q->execute([$me, $id]);
    $openBooking = $q->fetch() ?: null;
}

$similar = $pdo->prepare(property_select($role === 'customer' ? $me : 0) .
    "WHERE p.id <> ? AND p.city = ? AND p.status = 'approved' AND p.is_available = 1 AND o.status = 'active'
     ORDER BY (p.category = ?) DESC, ABS(p.rent - ?) ASC LIMIT 3");
$similar->execute([$id, $p['city'], $p['category'], $p['rent']]);
$similar = $similar->fetchAll();

$here = 'property.php?id=' . $id;
$loginLink = url('login.php?role=customer&next=' . urlencode($here));
$pageTitle = $p['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= e(url()) ?>">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('search.php?category=' . urlencode($p['category']))) ?>"><?= e($p['category']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($p['locality']) ?></li>
    </ol></nav>

    <?php if ($p['status'] !== 'approved'): ?>
        <div class="alert alert-warning">This listing is <strong><?= e($p['status']) ?></strong> and is only visible to you.<?= $p['admin_remark'] ? ' Admin remark: ' . e($p['admin_remark']) : '' ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="gallery-main"><img id="galleryMain" src="<?= e(img_url($images[0]['image_path'] ?? null)) ?>" alt="<?= e($p['title']) ?>"></div>
            <?php if (count($images) > 1): ?>
                <div class="gallery-thumbs" aria-label="Photo thumbnails">
                    <?php foreach ($images as $i => $im): ?>
                        <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-src="<?= e(img_url($im['image_path'])) ?>" aria-label="Show photo <?= $i + 1 ?>"><img src="<?= e(img_url($im['image_path'])) ?>" alt=""></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="panel mt-4">
                <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                    <div>
                        <span class="badge badge-soft-success mb-2"><?= e($p['category']) ?></span>
                        <h1 class="h3 mb-1"><?= e($p['title']) ?></h1>
                        <p class="text-muted mb-0"><i class="bi bi-geo-alt"></i> <?= e($p['address']) ?>, <?= e($p['locality']) ?>, <?= e($p['city']) ?></p>
                    </div>
                    <?php if ($role === 'customer' || !$role): ?>
                        <button type="button" class="btn btn-outline-brand fav-btn-lg fav-btn position-static <?= $isFav ? 'is-fav' : '' ?>" style="width:auto;height:auto;border-radius:10px;padding:.5rem 1rem;box-shadow:none;border:1px solid var(--teal);background:#fff" data-id="<?= $id ?>">
                            <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if ($reviews): ?><div class="mt-2"><?= stars((float)$avg) ?> <span class="small text-muted"><?= number_format($avg, 1) ?> (<?= count($reviews) ?> reviews)</span></div><?php endif; ?>

                <div class="row g-3 mt-2">
                    <div class="col-6 col-md-3"><div class="fact"><small>Bedrooms</small><strong><?= (int)$p['bedrooms'] ?></strong></div></div>
                    <div class="col-6 col-md-3"><div class="fact"><small>Bathrooms</small><strong><?= (int)$p['bathrooms'] ?></strong></div></div>
                    <div class="col-6 col-md-3"><div class="fact"><small>Area</small><strong><?= $p['area_sqft'] ? (int)$p['area_sqft'] . ' sq ft' : '-' ?></strong></div></div>
                    <div class="col-6 col-md-3"><div class="fact"><small>Furnishing</small><strong><?= e($p['furnishing']) ?></strong></div></div>
                    <div class="col-6 col-md-3"><div class="fact"><small>Suitable for</small><strong><?= e($p['preferred_for']) ?></strong></div></div>
                    <div class="col-6 col-md-3"><div class="fact"><small>Security deposit</small><strong><?= e(money($p['deposit'])) ?></strong></div></div>
                    <div class="col-6 col-md-3"><div class="fact"><small>Status</small><strong><?= $p['is_available'] ? 'Available' : 'Not available' ?></strong></div></div>
                    <div class="col-6 col-md-3"><div class="fact"><small>Views</small><strong><?= (int)$p['views'] ?></strong></div></div>
                </div>
            </div>

            <div class="panel mt-4">
                <h2>About this property</h2>
                <p class="mb-0" style="white-space: pre-line;"><?= e($p['description']) ?></p>
            </div>

            <?php $facs = facilities_list($p['facilities']); if ($facs): ?>
            <div class="panel mt-4">
                <h2>Facilities</h2>
                <?php foreach ($facs as $f): ?><span class="facility"><i class="bi <?= e(facility_icon($f)) ?>"></i><?= e($f) ?></span><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="panel mt-4" id="reviews">
                <h2>Reviews</h2>
                <?php if ($role === 'customer' && $canReview): ?>
                    <form method="post" action="<?= e(url('review.php')) ?>" class="border rounded-3 p-3 mb-3 bg-light">
                        <?= csrf_field() ?><input type="hidden" name="property_id" value="<?= $id ?>">
                        <div class="fw-semibold mb-1"><?= $myReview ? 'Update your review' : 'Rate your stay' ?></div>
                        <div class="rate-input mb-2">
                            <?php for ($s = 5; $s >= 1; $s--): ?>
                                <input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>" <?= ($myReview && (int)$myReview['rating'] === $s) ? 'checked' : '' ?> required>
                                <label for="star<?= $s ?>" title="<?= $s ?> stars"><i class="bi bi-star-fill"></i></label>
                            <?php endfor; ?>
                        </div>
                        <textarea class="form-control mb-2" name="comment" rows="2" maxlength="500" placeholder="Share a few words about your experience"><?= e($myReview['comment'] ?? '') ?></textarea>
                        <button class="btn btn-primary btn-sm" type="submit">Save review</button>
                    </form>
                <?php endif; ?>
                <?php if (!$reviews): ?>
                    <p class="text-muted mb-0">No reviews yet. Tenants with an approved booking can leave one.</p>
                <?php else: foreach ($reviews as $r): ?>
                    <div class="border-top py-3">
                        <div class="d-flex justify-content-between"><strong><?= e($r['name']) ?></strong><small class="text-muted"><?= e(date_fmt($r['created_at'])) ?></small></div>
                        <?= stars((float)$r['rating']) ?>
                        <?php if ($r['comment']): ?><p class="mb-0 mt-1"><?= e($r['comment']) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="booking-card">
                <div class="panel">
                    <div class="pcard-price" style="font-size:1.8rem"><?= e(money($p['rent'])) ?><small>/month</small></div>
                    <p class="text-muted small">Deposit <?= e(money($p['deposit'])) ?> &middot; Listed by <?= e($p['owner_name']) ?></p>
                    <hr>
                    <?php if ($role === 'customer'): ?>
                        <?php if ($openBooking): ?>
                            <div class="alert alert-info mb-0">You already have a <strong><?= e($openBooking['status']) ?></strong> request for this property.
                                <a href="<?= e(url('customer/bookings.php')) ?>">View booking</a></div>
                        <?php elseif (!$p['is_available'] || $p['status'] !== 'approved'): ?>
                            <div class="alert alert-secondary mb-0">This property is not taking bookings right now.</div>
                        <?php else: ?>
                            <form method="post" action="<?= e(url('book.php')) ?>" class="needs-validation" novalidate>
                                <?= csrf_field() ?><input type="hidden" name="property_id" value="<?= $id ?>">
                                <div class="mb-3"><label class="form-label" for="check_in">Move-in date</label>
                                    <input type="date" class="form-control" id="check_in" name="check_in" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 year')) ?>" required></div>
                                <div class="mb-3"><label class="form-label" for="months">Stay duration</label>
                                    <select class="form-select" id="months" name="months">
                                        <?php foreach ([1, 3, 6, 9, 11, 12, 24] as $m): ?><option value="<?= $m ?>"><?= $m ?> month<?= $m > 1 ? 's' : '' ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="mb-3"><label class="form-label" for="bmsg">Note to owner (optional)</label>
                                    <textarea class="form-control" id="bmsg" name="message" rows="2" maxlength="500"></textarea></div>
                                <button class="btn btn-brand w-100 btn-lg" type="submit">Request to book</button>
                            </form>
                        <?php endif; ?>
                    <?php elseif (!$role): ?>
                        <a class="btn btn-brand w-100 btn-lg" href="<?= e($loginLink) ?>">Sign in to book</a>
                        <p class="small text-muted text-center mt-2 mb-0">No account? <a href="<?= e(url('register.php')) ?>">Register free</a></p>
                    <?php elseif ($isOwnerOfIt): ?>
                        <a class="btn btn-primary w-100" href="<?= e(url('owner/property_form.php?id=' . $id)) ?>">Edit this listing</a>
                    <?php elseif ($isAdmin): ?>
                        <a class="btn btn-primary w-100" href="<?= e(url('admin/properties.php')) ?>">Back to admin</a>
                    <?php else: ?>
                        <div class="alert alert-secondary mb-0">Sign in with a tenant account to book.</div>
                    <?php endif; ?>
                </div>

                <div class="panel mt-3">
                    <h2>Contact owner</h2>
                    <?php if ($role === 'customer'): ?>
                        <form method="post" action="<?= e(url('messages.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="partner" value="<?= (int)$p['owner_id'] ?>">
                            <input type="hidden" name="property_id" value="<?= $id ?>">
                            <textarea class="form-control mb-2" name="body" rows="3" maxlength="1000" required placeholder="Hi, is this still available? Can I visit this weekend?"></textarea>
                            <button class="btn btn-outline-brand w-100" type="submit"><i class="bi bi-chat-dots me-1"></i>Send message</button>
                        </form>
                    <?php elseif (!$role): ?>
                        <p class="text-muted small">Sign in to message <?= e($p['owner_name']) ?> directly.</p>
                        <a class="btn btn-outline-brand w-100" href="<?= e($loginLink) ?>">Sign in to chat</a>
                    <?php else: ?>
                        <p class="text-muted small mb-0">Messaging is available to tenant accounts.</p>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>

    <?php if ($similar): ?>
        <h2 class="h4 mt-5 mb-3">Similar properties in <?= e($p['city']) ?></h2>
        <div class="row g-4"><?php foreach ($similar as $p2) { $p = $p2; include __DIR__ . '/includes/property_card.php'; } ?></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
