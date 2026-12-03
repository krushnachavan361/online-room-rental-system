<?php
require_once __DIR__ . '/functions.php';
$a         = auth();
$pageTitle = $pageTitle ?? 'Find your next room';
$navCount  = $a ? unread_notifications() : 0;
$current   = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand brand" href="<?= e(url()) ?>"><span class="brand-mark"><i class="bi bi-key-fill"></i></span><?= e(APP_NAME) ?></a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-2"></i>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="<?= e(url()) ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link <?= $current === 'search.php' ? 'active' : '' ?>" href="<?= e(url('search.php')) ?>">Browse rooms</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">Property types</a>
                    <ul class="dropdown-menu">
                        <?php foreach (CATEGORIES as $c): ?>
                            <li><a class="dropdown-item" href="<?= e(url('search.php?category=' . urlencode($c))) ?>"><?= e($c) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php if (!$a || $a['role'] !== 'owner'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('register.php?role=owner')) ?>">List your property</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($a): ?>
                    <a class="btn btn-icon position-relative" href="<?= e(url('notifications.php')) ?>" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        <?php if ($navCount > 0): ?><span class="dot-count"><?= $navCount > 9 ? '9+' : $navCount ?></span><?php endif; ?>
                    </a>
                    <a class="btn btn-outline-brand" href="<?= e(url(ROLE_HOME[$a['role']])) ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                    <a class="btn btn-brand" href="<?= e(url('logout.php')) ?>">Sign out</a>
                <?php else: ?>
                    <a class="btn btn-outline-brand" href="<?= e(url('login.php')) ?>">Sign in</a>
                    <a class="btn btn-brand" href="<?= e(url('register.php')) ?>">Create account</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main>
<?php $fl = flash_render(); if ($fl !== ''): ?><div class="container pt-3"><?= $fl ?></div><?php endif; ?>
