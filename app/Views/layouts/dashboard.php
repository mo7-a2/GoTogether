<?php
/**
 * GoTogether — Dashboard layout (all four roles)
 * Path: app/Views/layouts/dashboard.php
 * Sidebar items differ per role. Buttons/links are cosmetic only — every route
 * is protected server-side by Auth+Role middleware.
 */
$role = $authRole ?? '';
$name = $authName ?? '';

$menus = [
    'passenger' => [
        ['Dashboard', '/passenger/dashboard', 'dashboard'],
        ['Book a ride', '/passenger/book', 'book'],
        ['My rides', '/passenger/rides', 'rides'],
        ['Complaints', '/complaints', 'complaints'],
    ],
    'driver' => [
        ['Dashboard', '/driver/dashboard', 'dashboard'],
        ['My trips', '/driver/trips', 'trips'],
        ['Complaints', '/complaints', 'complaints'],
    ],
    'operations' => [['Dashboard', '/operations/dashboard', 'dashboard']],
    'admin' => [['Dashboard', '/admin/dashboard', 'dashboard']],
];
$menus['passenger'][] = ['Other transport', '/alternative-transport', 'alternatives'];
$menus['passenger'][] = ['Ratings', '/ratings', 'ratings'];
$menus['driver'][] = ['Ratings', '/ratings', 'ratings'];
foreach (['operations', 'admin'] as $staff) {
    $menus[$staff][] = ['Rides', '/operations/rides', 'rides'];
    $menus[$staff][] = ['Complaints', '/operations/complaints', 'complaints'];
}
$menus['admin'][] = ['Users', '/admin/users', 'users'];
$menus['admin'][] = ['Fare settings', '/admin/fare-settings', 'fare'];
foreach ($menus as &$menu) {
    $menu[] = ['My profile', '/profile', 'profile'];
}
unset($menu);
$items = $menus[$role] ?? [];
$section = $section ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dashboard — GoTogether') ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="gt-body">
<nav class="navbar gt-navbar py-2">
    <div class="container-fluid px-3">
        <a class="gt-brand" href="<?= e(url('/')) ?>"><span class="gt-logo">GT</span> GoTogether</a>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="gt-badge-role"><?= e($role) ?></span>
            <span class="text-white-50 small d-none d-md-inline"><?= e($name) ?></span>
            <form method="post" action="<?= e(url('/logout')) ?>" class="d-inline">
                <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                <button class="btn btn-sm btn-outline-light" type="submit">Sign out</button>
            </form>
        </div>
    </div>
</nav>

<div class="gt-shell">
    <aside class="gt-sidebar">
        <div class="gt-side-label"><?= e(ucfirst($role)) ?> menu</div>
        <nav class="nav flex-column">
            <?php foreach ($items as [$label, $path, $key]): ?>
                <a class="nav-link <?= $section === $key ? 'active' : '' ?>"
                   href="<?= e(url($path)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <hr>
        <div class="gt-side-label">Demo data</div>
        <p class="small gt-muted px-2 mb-0">
            All records are fictional demonstration data. Payments and tracking are simulated.
        </p>
    </aside>

    <main class="gt-main">
        <?php foreach (($flash ?? []) as $type => $message): ?>
            <div class="alert alert-<?= e($type === 'success' ? 'success' : ($type === 'info' ? 'info' : 'danger')) ?> alert-dismissible fade show" role="alert">
                <?= e($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>

        <?= $content /* our own trusted template output */ ?>
    </main>
</div>

<script src="<?= e(asset('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
