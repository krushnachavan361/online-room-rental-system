<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();
$uid = auth_role() === 'customer' ? auth_id() : 0;

// ---- read & validate filters -------------------------------------------------
$loc      = mb_substr(get_str('location'), 0, 100);
$category = get_str('category');
$furnish  = get_str('furnishing');
$pref     = get_str('preferred');
$min      = get_str('min_price');
$max      = get_str('max_price');
$sort     = get_str('sort', 'newest');
$facSel   = [];
foreach ((array)($_GET['facilities'] ?? []) as $f) {
    if (is_string($f) && in_array($f, FACILITIES, true)) $facSel[] = $f;
}
if (!in_array($category, CATEGORIES, true)) $category = '';
if (!in_array($furnish, FURNISHINGS, true)) $furnish = '';
if (!in_array($pref, PREFERRED, true)) $pref = '';
$min = ctype_digit($min) ? $min : '';
$max = ctype_digit($max) ? $max : '';
$sorts = ['newest' => 'p.id DESC', 'price_asc' => 'p.rent ASC, p.id DESC', 'price_desc' => 'p.rent DESC, p.id DESC', 'popular' => 'p.views DESC, p.id DESC'];
if (!isset($sorts[$sort])) $sort = 'newest';

// ---- build query -------------------------------------------------------------
$where  = ["p.status = 'approved'", 'p.is_available = 1', "o.status = 'active'"];
$params = [];
if ($loc !== '') {
    $like = '%' . addcslashes($loc, '%_\\') . '%';
    $where[] = '(p.city LIKE ? OR p.locality LIKE ? OR p.address LIKE ? OR p.title LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
if ($category !== '') { $where[] = 'p.category = ?';   $params[] = $category; }
if ($furnish !== '')  { $where[] = 'p.furnishing = ?'; $params[] = $furnish; }
if ($pref !== '')     { $where[] = "(p.preferred_for = ? OR p.preferred_for = 'Anyone')"; $params[] = $pref; }
if ($min !== '')      { $where[] = 'p.rent >= ?'; $params[] = $min; }
if ($max !== '')      { $where[] = 'p.rent <= ?'; $params[] = $max; }
foreach ($facSel as $f) { $where[] = 'FIND_IN_SET(?, p.facilities) > 0'; $params[] = $f; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$perPage = 9;
$page    = max(1, get_int('page', 1));
$st = $pdo->prepare("SELECT COUNT(*) FROM properties p JOIN owners o ON o.id = p.owner_id $whereSql");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$st = $pdo->prepare(property_select($uid) . "$whereSql ORDER BY {$sorts[$sort]} LIMIT $perPage OFFSET $offset");
$st->execute($params);
$list = $st->fetchAll();

$pageTitle = 'Browse rooms and flats';
require __DIR__ . '/includes/header.php';
?>
<div class="page-banner">
    <div class="container"><h1>Rooms and flats for rent</h1></div>
</div>
<div class="container py-4">
    <div class="row g-4">
        <aside class="col-lg-3">
            <button class="btn btn-outline-brand w-100 d-lg-none mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#filters"><i class="bi bi-sliders me-1"></i>Filters</button>
            <form method="get" id="filters" class="filter-box collapse d-lg-block">
                <div class="mb-3">
                    <label class="form-label" for="location">Location</label>
                    <input class="form-control" id="location" name="location" value="<?= e($loc) ?>" placeholder="Area, city or landmark">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="category">Property type</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All types</option>
                        <?php foreach (CATEGORIES as $c): ?><option <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Monthly rent (₹)</label>
                    <div class="row g-2">
                        <div class="col-6"><input type="number" min="0" class="form-control" name="min_price" value="<?= e($min) ?>" placeholder="Min" aria-label="Minimum rent"></div>
                        <div class="col-6"><input type="number" min="0" class="form-control" name="max_price" value="<?= e($max) ?>" placeholder="Max" aria-label="Maximum rent"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="furnishing">Furnishing</label>
                    <select class="form-select" id="furnishing" name="furnishing">
                        <option value="">Any</option>
                        <?php foreach (FURNISHINGS as $f): ?><option <?= $furnish === $f ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="preferred">Suitable for</label>
                    <select class="form-select" id="preferred" name="preferred">
                        <option value="">Anyone</option>
                        <?php foreach (array_slice(PREFERRED, 1) as $f): ?><option <?= $pref === $f ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <span class="form-label d-block">Facilities</span>
                    <?php foreach (FACILITIES as $i => $f): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="facilities[]" value="<?= e($f) ?>" id="fac<?= $i ?>" <?= in_array($f, $facSel, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="fac<?= $i ?>"><?= e($f) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="sort" value="<?= e($sort) ?>">
                <div class="d-grid gap-2">
                    <button class="btn btn-primary" type="submit">Apply filters</button>
                    <a class="btn btn-outline-secondary" href="<?= e(url('search.php')) ?>">Clear all</a>
                </div>
            </form>
        </aside>

        <section class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <p class="mb-0"><strong><?= $total ?></strong> <?= $total === 1 ? 'property' : 'properties' ?> found</p>
                <form method="get" class="d-flex align-items-center gap-2">
                    <?php foreach ($_GET as $k => $v): if ($k === 'sort' || $k === 'page') continue;
                        if (is_array($v)): foreach ($v as $vv): if (is_string($vv)): ?>
                            <input type="hidden" name="<?= e($k) ?>[]" value="<?= e($vv) ?>">
                        <?php endif; endforeach; elseif (is_string($v)): ?>
                            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                        <?php endif; endforeach; ?>
                    <label for="sort" class="small text-muted mb-0">Sort by</label>
                    <select id="sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Rent: low to high</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Rent: high to low</option>
                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most viewed</option>
                    </select>
                </form>
            </div>
            <?php if (!$list): ?>
                <div class="panel empty"><i class="bi bi-search"></i>
                    <h2 class="h5 mt-2">No properties match these filters</h2>
                    <p class="mb-3">Try a wider budget, remove a facility or search a nearby area.</p>
                    <a class="btn btn-primary" href="<?= e(url('search.php')) ?>">Clear filters</a>
                </div>
            <?php else: ?>
                <div class="row g-4"><?php foreach ($list as $p) { include __DIR__ . '/includes/property_card.php'; } ?></div>
                <div class="mt-4"><?= paginate($page, $pages) ?></div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
