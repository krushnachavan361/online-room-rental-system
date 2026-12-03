<?php
/** Dashboard layout (sidebar + topbar). Expects $pageTitle. Role comes from the session. */
require_once __DIR__ . '/functions.php';
$role = auth_role();
$menus = [
    'admin' => [
        ['admin/dashboard.php',  'grid-1x2',       'Dashboard'],
        ['admin/users.php',      'people',         'Users & owners'],
        ['admin/properties.php', 'buildings',      'Properties'],
        ['admin/bookings.php',   'calendar-check', 'Bookings'],
        ['admin/reports.php',    'bar-chart-line', 'Reports'],
        ['notifications.php',    'bell',           'Notifications'],
        ['admin/profile.php',    'person-gear',    'Account'],
    ],
    'owner' => [
        ['owner/dashboard.php',     'grid-1x2',       'Dashboard'],
        ['owner/properties.php',    'buildings',      'My properties'],
        ['owner/property_form.php', 'plus-circle',    'Add property'],
        ['owner/bookings.php',      'calendar-check', 'Booking requests'],
        ['messages.php',            'chat-dots',      'Messages'],
        ['notifications.php',       'bell',           'Notifications'],
        ['owner/profile.php',       'person-gear',    'Profile'],
    ],
    'customer' => [
        ['customer/dashboard.php',  'grid-1x2',       'Dashboard'],
        ['search.php',              'search',         'Find a room'],
        ['customer/bookings.php',   'calendar-check', 'My bookings'],
        ['customer/favourites.php', 'heart',          'Saved properties'],
        ['messages.php',            'chat-dots',      'Messages'],
        ['notifications.php',       'bell',           'Notifications'],
        ['customer/profile.php',    'person-gear',    'Profile'],
    ],
];
$menuItems = $menus[$role] ?? [];
$current = basename($_SERVER['SCRIPT_NAME']);
$notifN  = unread_notifications();
$msgN    = unread_messages();
$roleLabel = ['admin' => 'Administrator', 'owner' => 'Property owner', 'customer' => 'Tenant'][$role] ?? '';
$pageTitle = $pageTitle ?? 'Dashboard';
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
<body class="dash">
<div class="dash-shell">
    <aside class="dash-side offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Sidebar">
        <div class="offcanvas-header d-lg-none">
            <span class="brand text-white"><span class="brand-mark"><i class="bi bi-key-fill"></i></span><?= e(APP_NAME) ?></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body flex-column p-0">
            <a class="brand text-white d-none d-lg-flex px-4 pt-4 pb-3" href="<?= e(url()) ?>"><span class="brand-mark"><i class="bi bi-key-fill"></i></span><?= e(APP_NAME) ?></a>
            <div class="side-role px-4"><?= e($roleLabel) ?></div>
            <nav class="side-nav">
                <?php foreach ($menuItems as [$href, $icon, $label]):
                    $active = basename($href) === $current; ?>
                    <a href="<?= e(url($href)) ?>" class="<?= $active ? 'active' : '' ?>">
                        <i class="bi bi-<?= e($icon) ?>"></i><span><?= e($label) ?></span>
                        <?php if ($label === 'Notifications' && $notifN > 0): ?><em><?= $notifN ?></em><?php endif; ?>
                        <?php if ($label === 'Messages' && $msgN > 0): ?><em><?= $msgN ?></em><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="side-foot">
                <a href="<?= e(url()) ?>"><i class="bi bi-house"></i><span>View website</span></a>
                <a href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-left"></i><span>Sign out</span></a>
            </div>
        </div>
    </aside>

    <div class="dash-main">
        <header class="dash-top">
            <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu"><i class="bi bi-list fs-4"></i></button>
            <h1 class="dash-title"><?= e($pageTitle) ?></h1>
            <div class="ms-auto d-flex align-items-center gap-2">
                <a class="btn btn-icon position-relative" href="<?= e(url('notifications.php')) ?>" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if ($notifN > 0): ?><span class="dot-count"><?= $notifN > 9 ? '9+' : $notifN ?></span><?php endif; ?>
                </a>
                <span class="avatar" title="<?= e(auth()['name'] ?? '') ?>"><?= e(mb_strtoupper(mb_substr(auth()['name'] ?? '?', 0, 1))) ?></span>
            </div>
        </header>
        <div class="dash-content">
            <?= flash_render() ?>
