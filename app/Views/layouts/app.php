<?php
/**
 * GoTogether — Public layout (landing, errors)
 * Path: app/Views/layouts/app.php
 * All dynamic output through e(); all links/assets through url()/asset()
 * so both deployment layouts work.
 */
$role = $authRole ?? null;
$name = $authName ?? null;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'GoTogether') ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="gt-body">
<nav class="navbar navbar-expand-lg gt-navbar py-2">
    <div class="container">
        <a class="gt-brand" href="<?= e(url('/')) ?>">
            <span class="gt-logo">GT</span> GoTogether
        </a>
        <div class="ms-auto d-flex align-items-center gap-2">
            <?php if ($role === null): ?>
                <a class="btn btn-sm btn-outline-light" href="<?= e(url('/login')) ?>">Sign in</a>
                <a class="btn btn-sm btn-light" href="<?= e(url('/register')) ?>">Create account</a>
            <?php else: ?>
                <span class="gt-badge-role"><?= e($role) ?></span>
                <a class="btn btn-sm btn-outline-light" href="<?= e(url(match ($role) {
                    'passenger' => '/passenger/dashboard', 'driver' => '/driver/dashboard',
                    'operations' => '/operations/dashboard', 'admin' => '/admin/dashboard', default => '/'
                })) ?>">Dashboard</a>
                <form method="post" action="<?= e(url('/logout')) ?>" class="d-inline">
                    <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                    <button class="btn btn-sm btn-outline-light" type="submit">Sign out</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php foreach (($flash ?? []) as $type => $message): ?>
        <div class="alert alert-<?= e($type === 'success' ? 'success' : ($type === 'info' ? 'info' : 'danger')) ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>

    <?= $content /* our own trusted template output */ ?>
</main>

<footer class="text-center py-4">
    <p class="gt-muted small mb-0">
        GoTogether &middot; SW302 Web Engineering project &middot; Demonstration data —
        simulated tracking and payments are labelled as such, never live GPS or real charges.
    </p>
</footer>

<script src="<?= e(asset('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
