<?php
/** Expects $p (a row from property_select()). Echoes one responsive card column. */
$showFav = !auth() || auth_role() === 'customer';
$rating  = $p['rating'] !== null ? (float)$p['rating'] : 0.0;
?>
<div class="col-md-6 col-xl-4">
    <article class="pcard h-100">
        <div class="pcard-media">
            <a href="<?= e(url('property.php?id=' . (int)$p['id'])) ?>" tabindex="-1">
                <img src="<?= e(img_url($p['img'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
            </a>
            <span class="pcard-cat"><?= e($p['category']) ?></span>
            <?php if ($showFav): ?>
                <button type="button" class="fav-btn <?= !empty($p['is_fav']) ? 'is-fav' : '' ?>" data-id="<?= (int)$p['id'] ?>" aria-label="Save to favourites">
                    <i class="bi <?= !empty($p['is_fav']) ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                </button>
            <?php endif; ?>
        </div>
        <div class="pcard-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="pcard-price"><?= e(money($p['rent'])) ?><small>/month</small></div>
                <?php if ((int)$p['review_count'] > 0): ?>
                    <span class="pcard-rating"><i class="bi bi-star-fill"></i> <?= number_format($rating, 1) ?></span>
                <?php endif; ?>
            </div>
            <h3 class="pcard-title"><a href="<?= e(url('property.php?id=' . (int)$p['id'])) ?>"><?= e($p['title']) ?></a></h3>
            <p class="pcard-loc"><i class="bi bi-geo-alt"></i> <?= e($p['locality']) ?>, <?= e($p['city']) ?></p>
            <div class="pcard-meta">
                <span><i class="bi bi-door-open"></i> <?= (int)$p['bedrooms'] ?> bed</span>
                <span><i class="bi bi-droplet"></i> <?= (int)$p['bathrooms'] ?> bath</span>
                <span><i class="bi bi-lamp"></i> <?= e($p['furnishing']) ?></span>
            </div>
        </div>
    </article>
</div>
