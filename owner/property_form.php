<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('owner');
$pdo = db();
$me  = auth_id();

$id   = get_int('id');
$prop = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM properties WHERE id = ? AND owner_id = ?');
    $st->execute([$id, $me]);
    $prop = $st->fetch();
    if (!$prop) { flash('danger', 'Property not found.'); redirect('owner/properties.php'); }
}

$errors = [];
$f = [
    'title' => $prop['title'] ?? '', 'category' => $prop['category'] ?? CATEGORIES[0], 'description' => $prop['description'] ?? '',
    'city' => $prop['city'] ?? 'Nagpur', 'locality' => $prop['locality'] ?? '', 'address' => $prop['address'] ?? '',
    'rent' => $prop['rent'] ?? '', 'deposit' => $prop['deposit'] ?? '0', 'bedrooms' => $prop['bedrooms'] ?? '1',
    'bathrooms' => $prop['bathrooms'] ?? '1', 'area_sqft' => $prop['area_sqft'] ?? '', 'furnishing' => $prop['furnishing'] ?? FURNISHINGS[0],
    'preferred_for' => $prop['preferred_for'] ?? PREFERRED[0], 'is_available' => $prop['is_available'] ?? 1,
];
$facSel = $prop ? facilities_list($prop['facilities']) : [];

if (is_post()) {
    csrf_verify();
    $action = post('action', 'save');

    // ---- image actions on an existing property -----------------------------------
    if ($prop && in_array($action, ['delete_image', 'primary_image'], true)) {
        $iid = post_int('image_id');
        $st = $pdo->prepare('SELECT * FROM property_images WHERE id = ? AND property_id = ?');
        $st->execute([$iid, $id]);
        if ($img = $st->fetch()) {
            if ($action === 'delete_image') {
                delete_image_file($img['image_path']);
                $pdo->prepare('DELETE FROM property_images WHERE id = ?')->execute([$iid]);
                ensure_primary_image($id);
                flash('success', 'Photo removed.');
            } else {
                $pdo->prepare('UPDATE property_images SET is_primary = 0 WHERE property_id = ?')->execute([$id]);
                $pdo->prepare('UPDATE property_images SET is_primary = 1 WHERE id = ?')->execute([$iid]);
                flash('success', 'Cover photo updated.');
            }
        }
        redirect('owner/property_form.php?id=' . $id);
    }

    // ---- save property ------------------------------------------------------------
    foreach (['title', 'description', 'city', 'locality', 'address', 'rent', 'deposit', 'bedrooms', 'bathrooms', 'area_sqft'] as $k) $f[$k] = post($k);
    $f['category']      = post('category');
    $f['furnishing']    = post('furnishing');
    $f['preferred_for'] = post('preferred_for');
    $f['is_available']  = isset($_POST['is_available']) ? 1 : 0;
    $facSel = [];
    foreach ((array)($_POST['facilities'] ?? []) as $x) {
        if (is_string($x) && in_array($x, FACILITIES, true)) $facSel[] = $x;
    }

    if (mb_strlen($f['title']) < 5 || mb_strlen($f['title']) > 150) $errors[] = 'Title must be 5 to 150 characters.';
    if (!in_array($f['category'], CATEGORIES, true)) $errors[] = 'Choose a valid property type.';
    if (mb_strlen($f['description']) < 20 || mb_strlen($f['description']) > 3000) $errors[] = 'Description must be 20 to 3000 characters.';
    if (mb_strlen($f['city']) < 2 || mb_strlen($f['city']) > 80) $errors[] = 'Enter the city.';
    if (mb_strlen($f['locality']) < 2 || mb_strlen($f['locality']) > 120) $errors[] = 'Enter the locality or area.';
    if (mb_strlen($f['address']) < 5 || mb_strlen($f['address']) > 255) $errors[] = 'Enter the full address.';
    if (!is_numeric($f['rent']) || (float)$f['rent'] <= 0 || (float)$f['rent'] > 10000000) $errors[] = 'Enter a valid monthly rent.';
    if (!is_numeric($f['deposit']) || (float)$f['deposit'] < 0 || (float)$f['deposit'] > 100000000) $errors[] = 'Enter a valid security deposit (0 or more).';
    foreach (['bedrooms' => 'bedrooms', 'bathrooms' => 'bathrooms'] as $k => $label) {
        if (!ctype_digit($f[$k]) || (int)$f[$k] > 20) $errors[] = "Enter a valid number of $label.";
    }
    if ($f['area_sqft'] !== '' && (!ctype_digit($f['area_sqft']) || (int)$f['area_sqft'] > 100000)) $errors[] = 'Area must be a whole number of square feet.';
    if (!in_array($f['furnishing'], FURNISHINGS, true)) $errors[] = 'Choose a furnishing option.';
    if (!in_array($f['preferred_for'], PREFERRED, true)) $errors[] = 'Choose who the property is suitable for.';

    if (!$errors) {
        $vals = [
            $f['title'], $f['description'], $f['category'], $f['city'], $f['locality'], $f['address'],
            round((float)$f['rent'], 2), round((float)$f['deposit'], 2), (int)$f['bedrooms'], (int)$f['bathrooms'],
            $f['area_sqft'] !== '' ? (int)$f['area_sqft'] : null, $f['furnishing'], $f['preferred_for'],
            implode(',', $facSel), $f['is_available'],
        ];
        try {
            if ($prop) {
                $pdo->prepare("UPDATE properties SET title=?, description=?, category=?, city=?, locality=?, address=?, rent=?, deposit=?,
                    bedrooms=?, bathrooms=?, area_sqft=?, furnishing=?, preferred_for=?, facilities=?, is_available=?,
                    status='pending', admin_remark=NULL WHERE id=? AND owner_id=?")
                    ->execute(array_merge($vals, [$id, $me]));
                $pid = $id;
                notify_admins('Listing updated and awaiting re-approval: ' . $f['title'], 'admin/properties.php?status=pending');
            } else {
                $pdo->prepare("INSERT INTO properties (title, description, category, city, locality, address, rent, deposit,
                    bedrooms, bathrooms, area_sqft, furnishing, preferred_for, facilities, is_available, owner_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute(array_merge($vals, [$me]));
                $pid = (int)$pdo->lastInsertId();
                notify_admins('New listing awaiting approval: ' . $f['title'], 'admin/properties.php?status=pending');
            }
            $upErr = isset($_FILES['images']) ? save_property_images($pid, $_FILES['images']) : [];
            ensure_primary_image($pid);
            foreach ($upErr as $ue) flash('warning', $ue);
            flash('success', $prop ? 'Property updated. It will be visible again after admin approval.' : 'Property submitted. It goes live once an admin approves it.');
            redirect($upErr ? 'owner/property_form.php?id=' . $pid : 'owner/properties.php');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $errors[] = 'Could not save the property. Please try again.';
        }
    }
}

$images = [];
if ($prop) {
    $st = $pdo->prepare('SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id');
    $st->execute([$id]);
    $images = $st->fetchAll();
}

$pageTitle = $prop ? 'Edit property' : 'Add property';
require __DIR__ . '/../includes/dash_header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<?php if ($prop && $images): ?>
<div class="panel mb-4">
    <h2>Photos</h2>
    <div class="row g-3">
        <?php foreach ($images as $im): ?>
            <div class="col-6 col-md-4 col-xl-3">
                <div class="border rounded-3 overflow-hidden">
                    <img src="<?= e(img_url($im['image_path'])) ?>" alt="" style="width:100%;aspect-ratio:4/3;object-fit:cover">
                    <div class="p-2 d-flex justify-content-between align-items-center gap-1">
                        <?php if ($im['is_primary']): ?><span class="badge badge-soft-success">Cover</span>
                        <?php else: ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="primary_image"><input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>">
                                <button class="btn btn-sm btn-outline-brand">Make cover</button></form>
                        <?php endif; ?>
                        <form method="post" data-confirm="Remove this photo?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_image"><input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" aria-label="Remove photo"><i class="bi bi-trash"></i></button></form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="panel mb-4">
                <h2>Basic details</h2>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="title">Listing title</label>
                        <input class="form-control" id="title" name="title" value="<?= e($f['title']) ?>" required minlength="5" maxlength="150" placeholder="e.g. Sunlit single room near Sitabuldi"></div>
                    <div class="col-md-6"><label class="form-label" for="category">Property type</label>
                        <select class="form-select" id="category" name="category" required>
                            <?php foreach (CATEGORIES as $c): ?><option <?= $f['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-md-6"><label class="form-label" for="furnishing">Furnishing</label>
                        <select class="form-select" id="furnishing" name="furnishing">
                            <?php foreach (FURNISHINGS as $c): ?><option <?= $f['furnishing'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-12"><label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="5" required minlength="20" maxlength="3000"><?= e($f['description']) ?></textarea></div>
                </div>
            </div>
            <div class="panel mb-4">
                <h2>Location</h2>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="city">City</label><input class="form-control" id="city" name="city" value="<?= e($f['city']) ?>" required maxlength="80"></div>
                    <div class="col-md-6"><label class="form-label" for="locality">Locality / area</label><input class="form-control" id="locality" name="locality" value="<?= e($f['locality']) ?>" required maxlength="120"></div>
                    <div class="col-12"><label class="form-label" for="address">Full address</label><input class="form-control" id="address" name="address" value="<?= e($f['address']) ?>" required maxlength="255"></div>
                </div>
            </div>
            <div class="panel">
                <h2>Facilities</h2>
                <div class="row">
                    <?php foreach (FACILITIES as $i => $fc): ?>
                        <div class="col-6 col-md-4"><div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="facilities[]" id="f<?= $i ?>" value="<?= e($fc) ?>" <?= in_array($fc, $facSel, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="f<?= $i ?>"><?= e($fc) ?></label></div></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="panel mb-4">
                <h2>Pricing and size</h2>
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="rent">Rent / month (₹)</label><input type="number" min="1" step="1" class="form-control" id="rent" name="rent" value="<?= e($f['rent']) ?>" required></div>
                    <div class="col-6"><label class="form-label" for="deposit">Deposit (₹)</label><input type="number" min="0" step="1" class="form-control" id="deposit" name="deposit" value="<?= e($f['deposit']) ?>" required></div>
                    <div class="col-4"><label class="form-label" for="bedrooms">Beds</label><input type="number" min="0" max="20" class="form-control" id="bedrooms" name="bedrooms" value="<?= e($f['bedrooms']) ?>" required></div>
                    <div class="col-4"><label class="form-label" for="bathrooms">Baths</label><input type="number" min="0" max="20" class="form-control" id="bathrooms" name="bathrooms" value="<?= e($f['bathrooms']) ?>" required></div>
                    <div class="col-4"><label class="form-label" for="area_sqft">Sq ft</label><input type="number" min="0" class="form-control" id="area_sqft" name="area_sqft" value="<?= e($f['area_sqft']) ?>"></div>
                    <div class="col-12"><label class="form-label" for="preferred_for">Suitable for</label>
                        <select class="form-select" id="preferred_for" name="preferred_for"><?php foreach (PREFERRED as $c): ?><option <?= $f['preferred_for'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
                    <div class="col-12"><div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_available" name="is_available" value="1" <?= $f['is_available'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_available">Available for booking</label></div></div>
                </div>
            </div>
            <div class="panel mb-4">
                <h2>Add photos</h2>
                <input type="file" class="form-control" id="imageInput" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                <div class="form-text">JPG, PNG or WebP, up to 3 MB each, <?= MAX_IMAGES_PER_PROPERTY ?> photos maximum. The first photo becomes the cover.</div>
                <div id="imagePreview" class="mt-2"></div>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit"><?= $prop ? 'Save changes' : 'Submit for approval' ?></button>
            <?php if ($prop): ?><p class="small text-muted mt-2">Saving details sends the listing back to the admin for a quick re-check.</p><?php endif; ?>
        </div>
    </div>
</form>
<?php require __DIR__ . '/../includes/dash_footer.php'; ?>
