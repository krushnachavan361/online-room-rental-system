<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Rooms, PGs and flats from local owners';
$pdo = db();
$uid = auth_role() === 'customer' ? auth_id() : 0;

$featured = $pdo->query(property_select($uid) .
    "WHERE p.status = 'approved' AND p.is_available = 1 AND o.status = 'active' ORDER BY p.id DESC LIMIT 6")->fetchAll();

$totalListings = (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE status = 'approved'")->fetchColumn();
$totalCities   = (int)$pdo->query("SELECT COUNT(DISTINCT city) FROM properties WHERE status = 'approved'")->fetchColumn();
$totalOwners   = (int)$pdo->query("SELECT COUNT(*) FROM owners WHERE status = 'active'")->fetchColumn();

$catCount = [];
foreach ($pdo->query("SELECT category, COUNT(*) c FROM properties WHERE status = 'approved' AND is_available = 1 GROUP BY category") as $r) {
    $catCount[$r['category']] = (int)$r['c'];
}
$catIcon = ['Single Room' => 'door-closed', 'PG Accommodation' => 'people', '1 BHK' => 'house', '2 BHK' => 'houses',
            '3 BHK' => 'house-heart', 'Flat' => 'building', 'Shared Room' => 'person-lines-fill'];

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center gy-5">
            <div class="col-lg-7">
                <h1>Find a room that feels like yours.</h1>
                <p class="lead mt-3">Browse verified single rooms, PGs and flats listed directly by owners. Compare prices, message the owner and book in a few taps.</p>
                <div class="hero-stats">
                    <div><strong><?= $totalListings ?></strong><span>approved listings</span></div>
                    <div><strong><?= $totalCities ?></strong><span>cities</span></div>
                    <div><strong><?= $totalOwners ?></strong><span>local owners</span></div>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <svg class="hero-plan" viewBox="0 0 440 340" fill="none" stroke="#F2B33D" stroke-width="3" stroke-linecap="round" aria-hidden="true">
                    <rect x="20" y="20" width="400" height="300" rx="4"/>
                    <path d="M210 20V130M210 190V320"/>
                    <path d="M210 190H270M270 190A60 60 0 0 0 210 130"/>
                    <path d="M210 200H340M400 200H420"/>
                    <path d="M340 200V140M340 140A60 60 0 0 1 400 200"/>
                    <g stroke="#7fb3b0" stroke-width="2">
                        <rect x="40" y="40" width="90" height="110" rx="6"/><path d="M40 70H130"/>
                        <rect x="150" y="40" width="40" height="40" rx="4"/>
                        <rect x="40" y="230" width="120" height="50" rx="6"/>
                        <circle cx="320" cy="90" r="26"/><rect x="240" y="250" width="150" height="40" rx="4"/>
                    </g>
                    <g fill="#c4dcda" stroke="none" font-family="Figtree, sans-serif" font-size="13">
                        <text x="40" y="172">Bedroom</text><text x="40" y="304">Living</text>
                        <text x="262" y="60">Kitchen</text><text x="262" y="236">Balcony</text>
                    </g>
                </svg>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <form class="search-panel" action="<?= e(url('search.php')) ?>" method="get">
        <div class="row g-3 align-items-end">
            <div class="col-lg-4">
                <label class="form-label" for="hLoc">Where</label>
                <input type="text" id="hLoc" name="location" class="form-control" placeholder="Area, city or landmark">
            </div>
            <div class="col-md-6 col-lg-3">
                <label class="form-label" for="hCat">Type</label>
                <select id="hCat" name="category" class="form-select">
                    <option value="">Any type</option>
                    <?php foreach (CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 col-lg-3">
                <label class="form-label" for="hMax">Budget per month</label>
                <select id="hMax" name="max_price" class="form-select">
                    <option value="">Any budget</option>
                    <?php foreach ([5000, 10000, 15000, 25000, 50000] as $b): ?><option value="<?= $b ?>">Up to <?= e(money($b)) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 d-grid"><button class="btn btn-brand btn-lg" type="submit"><i class="bi bi-search me-1"></i>Search</button></div>
        </div>
    </form>
</div>

<section class="section">
    <div class="container">
        <div class="section-head"><h2>Browse by property type</h2><p class="text-muted mb-0">From a single bed to a three-bedroom family flat.</p></div>
        <div class="row g-3">
            <?php foreach (CATEGORIES as $c): ?>
                <div class="col-sm-6 col-lg-3">
                    <a class="cat-tile" href="<?= e(url('search.php?category=' . urlencode($c))) ?>">
                        <i class="bi bi-<?= e($catIcon[$c]) ?>"></i>
                        <span><strong><?= e($c) ?></strong><small><?= (int)($catCount[$c] ?? 0) ?> available</small></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end section-head">
            <div><h2>Newly listed</h2><p class="text-muted mb-0">Fresh listings, approved by our team.</p></div>
            <a href="<?= e(url('search.php')) ?>" class="btn btn-outline-brand">See all</a>
        </div>
        <?php if (!$featured): ?>
            <div class="empty panel"><i class="bi bi-house-door"></i><p class="mt-2 mb-0">No listings yet. Owners can add the first one.</p></div>
        <?php else: ?>
            <div class="row g-4"><?php foreach ($featured as $p) { include __DIR__ . '/includes/property_card.php'; } ?></div>
        <?php endif; ?>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="section-head"><h2>Move in, in three steps</h2></div>
        <div class="row g-3">
            <div class="col-md-4"><div class="step"><span class="step-no">1</span><h3 class="h5">Search and compare</h3><p class="text-muted mb-0">Filter by area, budget, type and facilities. Save the ones you like.</p></div></div>
            <div class="col-md-4"><div class="step"><span class="step-no">2</span><h3 class="h5">Talk to the owner</h3><p class="text-muted mb-0">Ask questions in chat and send a booking request with your move-in date.</p></div></div>
            <div class="col-md-4"><div class="step"><span class="step-no">3</span><h3 class="h5">Get confirmed</h3><p class="text-muted mb-0">Track your request. You are notified as soon as the owner approves.</p></div></div>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="owner-band row align-items-center g-3 mx-0">
            <div class="col-lg-8">
                <h2 class="h3">Have a room or flat to rent out?</h2>
                <p class="mb-0">List it for free, upload photos, set your own rent and approve the tenants you want.</p>
            </div>
            <div class="col-lg-4 text-lg-end"><a class="btn btn-brand btn-lg" href="<?= e(url('register.php?role=owner')) ?>">List your property</a></div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
